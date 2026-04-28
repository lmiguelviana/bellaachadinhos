#!/bin/bash
# =============================================================================
# deploy.sh — Deploy do ModaFem em Ubuntu + EasyPanel
# =============================================================================
# Uso:
#   chmod +x deploy.sh
#   sudo ./deploy.sh
# =============================================================================

set -e  # Para na primeira falha

MODAFEM_DIR="/var/www/modafem"
PHP_USER="www-data"

echo ""
echo "============================================="
echo "  VIANA PROMO — Deploy Ubuntu + EasyPanel"
echo "============================================="
echo ""

# ── 1. Dependências do sistema ────────────────────────────────────────────────
echo "[1/6] Instalando dependências do sistema..."
apt-get update -qq
apt-get install -y -qq python3 python3-pip php php-sqlite3 php-mbstring php-curl apache2

# Habilita mod_rewrite (para URLs limpas do painel)
a2enmod rewrite
echo "      ✅ Dependências OK"

# ── 2. Dependências Python ────────────────────────────────────────────────────
echo "[2/6] Instalando dependências Python..."
pip3 install -q requests openai
echo "      ✅ Python OK"

# ── 3. Permissões de pasta ────────────────────────────────────────────────────
echo "[3/6] Configurando permissões..."
mkdir -p "$MODAFEM_DIR/storage"
mkdir -p "$MODAFEM_DIR/uploads"
mkdir -p "$MODAFEM_DIR/database"

chown -R "$PHP_USER:$PHP_USER" "$MODAFEM_DIR/storage"
chown -R "$PHP_USER:$PHP_USER" "$MODAFEM_DIR/uploads"
chown -R "$PHP_USER:$PHP_USER" "$MODAFEM_DIR/database"

chmod 755 "$MODAFEM_DIR/storage"
chmod 755 "$MODAFEM_DIR/uploads"
chmod 755 "$MODAFEM_DIR/database"
echo "      ✅ Permissões OK"

# ── 4. Apache Virtual Host ────────────────────────────────────────────────────
echo "[4/6] Configurando Apache Virtual Host..."
cat > /etc/apache2/sites-available/modafem.conf <<EOF
<VirtualHost *:80>
    ServerName viana.local
    DocumentRoot $MODAFEM_DIR

    <Directory $MODAFEM_DIR>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog \${APACHE_LOG_DIR}/lojamiguel_error.log
    CustomLog \${APACHE_LOG_DIR}/lojamiguel_access.log combined
</VirtualHost>
EOF

a2ensite modafem.conf
systemctl reload apache2
echo "      ✅ Apache OK"

# ── 5. Cron Job (a cada 6 horas) ─────────────────────────────────────────────
echo "[5/6] Configurando Cron Job..."
PYTHON_PATH=$(which python3)
CRON_JOB="0 */6 * * * $PHP_USER $PYTHON_PATH $MODAFEM_DIR/bot/main.py >> /dev/null 2>&1"
CRON_FILE="/etc/cron.d/modafem"

echo "$CRON_JOB" > "$CRON_FILE"
chmod 644 "$CRON_FILE"
echo "      ✅ Cron criado: roda a cada 6h como $PHP_USER"

# ── 6. Verificação final ──────────────────────────────────────────────────────
echo "[6/6] Verificação final..."
python3 --version
php --version | head -1
apache2 -v | head -1

echo ""
echo "============================================="
echo "  ✅ Deploy concluído!"
echo "============================================="
echo ""
echo "  Próximos passos:"
echo "  1. Configure as variáveis em: http://SEU_IP/lojamiguel/config"
echo "     - Evolution API URL, Key, Instance"
echo "     - Mercado Livre Client ID/Secret"
echo "  2. Acesse: http://SEU_IP/lojamiguel/"
echo "  3. Login: admin / viana2024"
echo ""
echo "  Cron ativo: $CRON_FILE"
echo "  Logs do bot: $MODAFEM_DIR/storage/bot.log"
echo ""
