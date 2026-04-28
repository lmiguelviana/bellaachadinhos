"""
config.py — Lê as configurações salvas no banco SQLite do ModaFem.
O bot reutiliza o mesmo banco do painel PHP para não duplicar estado.
"""
import sqlite3
import os
import logging
import datetime
import zoneinfo
from logging.handlers import RotatingFileHandler

_TZ_BRT = zoneinfo.ZoneInfo('America/Sao_Paulo')


class _BRTFormatter(logging.Formatter):
    """Formata timestamps sempre em America/Sao_Paulo, independente do SO."""
    def formatTime(self, record, datefmt=None):
        dt = datetime.datetime.fromtimestamp(record.created, tz=_TZ_BRT)
        return dt.strftime(datefmt or '%Y-%m-%d %H:%M:%S')

# Caminho do banco — relativo à raiz do projeto
DB_PATH = os.path.join(os.path.dirname(__file__), '..', 'database', 'modafem.db')
LOG_PATH = os.path.join(os.path.dirname(__file__), '..', 'storage', 'bot.log')

def setup_logging(name: str) -> logging.Logger:
    """Configura o logger. Se bot.log estiver bloqueado, usa só console."""
    logger = logging.getLogger(name)
    if not logger.handlers:
        logger.setLevel(logging.INFO)
        fmt = _BRTFormatter(
            '%(asctime)s [%(levelname)s] [%(name)s] %(message)s',
            datefmt='%Y-%m-%d %H:%M:%S'
        )

        # Handler de arquivo com rotação: 5MB × 5 arquivos = ~25MB máximo
        # delay=True: não abre o arquivo até o primeiro write (resolve issue no Windows com múltiplos processos)
        try:
            os.makedirs(os.path.dirname(LOG_PATH), exist_ok=True)
            fh = RotatingFileHandler(
                LOG_PATH, mode='a', maxBytes=5 * 1024 * 1024,
                backupCount=5, encoding='utf-8', delay=True,
            )
            fh.setFormatter(fmt)
            logger.addHandler(fh)
        except PermissionError:
            pass  # outro processo segurando o arquivo — só console

        sh = logging.StreamHandler()
        sh.setFormatter(fmt)
        logger.addHandler(sh)

    return logger


def get(chave: str, default: str = '') -> str:
    """Lê um valor da tabela config."""
    try:
        conn = sqlite3.connect(DB_PATH)
        row = conn.execute(
            'SELECT valor FROM config WHERE chave = ?', (chave,)
        ).fetchone()
        conn.close()
        return row[0] if row else default
    except Exception:
        return default


def get_all() -> dict:
    """Retorna todas as configurações como dicionário."""
    try:
        conn = sqlite3.connect(DB_PATH)
        rows = conn.execute('SELECT chave, valor FROM config').fetchall()
        conn.close()
        return {r[0]: r[1] for r in rows}
    except Exception:
        return {}


def set_value(chave: str, valor: str) -> None:
    """Salva um valor na tabela config (upsert)."""
    conn = sqlite3.connect(DB_PATH)
    conn.execute(
        'INSERT OR REPLACE INTO config (chave, valor) VALUES (?, ?)',
        (chave, valor)
    )
    conn.commit()
    conn.close()


