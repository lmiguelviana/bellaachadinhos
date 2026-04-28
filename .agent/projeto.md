# ModaFem — Contexto do Projeto
> ⚠️ OBRIGATÓRIO: Após qualquer alteração, atualize este arquivo E o `docs/sistema.md`.
> Última atualização: 2026-04-28 — Limites de coleta/envio por ciclo; config.php reorganizada

## Objetivo
Plataforma autônoma de curadoria e marketing de afiliados de **moda feminina**. Busca ofertas de roupas, calçados, bolsas e acessórios no Mercado Livre e Magazine Luiza, gera copy de vendas com IA (OpenRouter) ou template fixo, e envia automaticamente para grupos WhatsApp via Evolution API — sem intervenção manual. Portal público em `/` exibe as ofertas enviadas (branding **ModaFem**).

## Tech Stack
- **Frontend:** PHP 8+ com SQLite via PDO, Tailwind CSS CDN, Vanilla JS
- **Bot:** Python 3.9+ — `requests`, `openai` (client OpenRouter), `zoneinfo` (stdlib)
- **Banco:** SQLite (`database/modafem.db`) — compartilhado entre PHP e Python
- **APIs:** Evolution API (WhatsApp), Mercado Livre API pública, OpenRouter, Magalu (scraping __NEXT_DATA__), Shopee Affiliate API (GraphQL, SHA256 `appid+ts+payload+secret`)
- **Background (VPS/Docker):** `setsid python3 script.py > /dev/null 2>&1 &` — cria nova sessão, completamente independente do Apache/PHP
- **Background (Windows/XAMPP):** `cmd /C start /B /LOW` — Python roda desacoplado

## Design System
- **Cor primária:** Rose (`rose-500`, `rose-600`) — #c49090 / #e11d48
- **Cor secundária:** Nude / Blush (`#fdf5f5`) — fundo e contrastes
- **Neutra escura:** Stone-800 — footers e menus de alto contraste
- **Neutra clara:** Stone-50 / Stone-100
- **🚫 Proibido:** Roxo, violeta, índigo em qualquer elemento visual
- **Fontes:** Playfair Display (títulos) + Inter (corpo)
- **Componentes:** `.btn-primary`, `.input`, `.label` (via `assets/app.css`)
- **APIs:** sempre retornam `{ "ok": true/false, ... }` via `jsonResponse()`

## Estrutura de Arquivos

```
viana/
├── portal.php          # Portal público ModaFem (sem login) — rota raiz `/`
├── index.php           # Dashboard admin — rota `/v-admin`
├── slides.php          # Admin: gestão de slides do portal
├── links.php           # Links manuais de afiliado
├── grupos.php          # Grupos WhatsApp
├── agenda.php          # Agendamentos de disparo
├── historico.php       # Log de envios
├── fila.php            # Fila de ofertas (Enviar / Adiar / Remover / Rejeitar)
├── config.php          # Configurações — 6 seções: WhatsApp · ML · Magalu · Shopee · Bot · Logo
├── usuarios.php        # Gestão de usuários
├── perfil.php          # Perfil (foto, nome, senha)
├── logs.php            # Logs ao vivo (polling 4s, UTF-8 seguro)
├── linktree.php        # Admin: gestão de links do bio (tipo Linktree)
├── bio.php             # Página pública tipo Linktree — rota `/bio`
├── termos.php          # Termos de Uso & Privacidade — rota `/termos`
├── 404.php             # Página 404 personalizada ModaFem
├── login.php / logout.php
│
├── bot/
│   ├── main.py             # Orquestrador (pipeline completo ou steps isolados)
│   ├── coletor.py          # ML API → blacklist → dedup por preço + nome_norm 7d → moda feminina (~100 keywords)
│   ├── coletor_magalu.py   # Magalu scraping (__NEXT_DATA__) → dedup → moda feminina (~90 keywords)
│   ├── coletor_shopee.py   # Shopee API GraphQL → generateShortLink → dedup → moda feminina (~80 keywords)
│   ├── gerador.py          # IA (OpenRouter) OU template fixo (linguagem de moda feminina)
│   ├── enriquecedor.py     # Download imagens → /uploads/
│   ├── emissor.py          # Evolution API → historico → status=enviada (pausa configurável)
│   ├── config.py           # get(), set_value(), setup_logging() [_BRTFormatter para BRT]
│   └── requirements.txt
│
├── api/
│   ├── bot_run.php               # Dispara main.py via setsid (VPS) / cmd start /B /LOW (Windows)
│   ├── health.php                # Health check público (200/503) — banco, lock, última execução do bot
│   ├── oferta_enviar.php         # Envio manual: gera template em PHP se mensagem_ia vazia
│   ├── testar_ia.php             # Ping OpenRouter
│   ├── log_tail.php              # Últimas 500 linhas do log em JSON
│   ├── fila.php                  # rejeitar (blacklist) | adiar | remover (sem blacklist) | aprovar
│   ├── fila_limpar.php           # Limpar rejeitadas → salva blacklist ANTES de apagar
│   ├── bio.php                   # CRUD bio_links (criar/editar/toggle/deletar/perfil)
│   ├── upload_logo.php           # Upload logo do sistema (JPG/PNG/WebP/SVG, max 2MB)
│   ├── links.php                 # CRUD links
│   ├── grupos.php                # CRUD grupos
│   ├── grupos_wpp.php            # Lista grupos Evolution API ao vivo
│   ├── agenda.php                # CRUD agendamentos
│   ├── enviar.php                # Disparo manual (link → grupo)
│   ├── upload.php                # Upload de imagem
│   ├── slides.php                # CRUD slides do portal
│   ├── ml_auth.php               # OAuth callback ML
│   ├── ml_refresh.php            # Renova access_token via refresh_token
│   ├── whatsapp_reconectar.php   # Logout + QR code (action=status|logout|qrcode)
│   ├── cron_test.php             # Simula/força execução do cron
│   └── usuarios.php              # CRUD usuários
│
├── app/
│   ├── db.php          # getDB() — busy_timeout ANTES de journal_mode (crítico!)
│   ├── evolution.php   # Classe EvolutionAPI (suporta GET/POST/DELETE)
│   ├── helpers.php     # Layout, sidebar, toast(), jsonResponse(), BASE dinâmico
│   └── auth.php        # requireLogin(), currentUser()
│
├── storage/
│   ├── bot.log         # Log do Python (FileHandler append — sem rotação)
│   └── bot.lock        # Lock anti-execução-dupla
│
├── uploads/            # Imagens (manuais, bot, slides, logos, avatares)
├── assets/app.css      # Design system (rose/blush — moda feminina)
└── database/modafem.db   # SQLite central
```

## Banco de Dados (SQLite)

### Tabelas
`config` | `links` | `grupos` | `agendamentos` | `historico` | `usuarios` | `ofertas` | `blacklist` | `slides` | `bio_links`

### Tabela `blacklist`
```sql
CREATE TABLE blacklist (
    produto_id_externo TEXT PRIMARY KEY,
    motivo TEXT NOT NULL DEFAULT 'rejeitado',
    criado_em DATETIME NOT NULL DEFAULT (datetime('now','localtime'))
)
```

### Chaves importantes em `config`
| Chave | Padrão | Descrição |
|-------|--------|-----------|
| `usar_ia` | `0` | `1`=OpenRouter, `0`=template fixo |
| `mensagem_padrao` | (interno) | Template com `{NOME}` `{PRECO_DE}` `{PRECO_POR}` `{DESCONTO}` `{EMOJI}` `{LINK}` |
| `bot_desconto_minimo` | `10` | % mínimo de desconto |
| `bot_preco_maximo` | `500` | R$ máximo |
| `bot_intervalo_entre_ofertas` | `0` | Pausa em minutos entre envios |
| `bot_dias_min_reenvio` | `30` | Dias mínimos antes de recoletar um produto já enviado |
| `bot_queda_minima_pct` | `5` | Queda % mínima de preço para recoletar após a janela mínima |
| `bot_ativo` | `0` | Liga/desliga agendamento automático |
| `bot_intervalo_horas` | `6` | Intervalo entre execuções |
| `portal_banner_ativo` | `1` | Exibe banner hero no topo do portal |
| `portal_banner_titulo` | `Melhores Ofertas de Moda Feminina` | Título do banner do portal |
| `portal_banner_subtitulo` | `Roupas, bolsas e acessórios...` | Subtítulo do banner do portal |
| `ml_limite_por_passada` | `0` | Máx. produtos novos do ML por rodada (0=ilimitado) |
| `magalu_smttag` | `''` | ID de parceiro Magalu |
| `magalu_ativo` | `0` | Liga/desliga coleta Magalu |
| `magalu_limite_por_passada` | `0` | Máx. produtos novos do Magalu por rodada (0=ilimitado) |
| `shopee_app_id` | `''` | APP ID da API de afiliados Shopee |
| `shopee_app_secret` | `''` | APP Secret da API de afiliados Shopee (SHA256 plain) |
| `shopee_ativo` | `0` | Liga/desliga coleta Shopee |
| `shopee_limite_por_passada` | `50` | Máx. produtos novos da Shopee por rodada |
| `bot_max_envios_por_ciclo` | `0` | Máx. ofertas enviadas ao WhatsApp por ciclo (0=ilimitado) |
| `system_logo_url` | `''` | URL pública do logo enviado |
| `system_logo_path` | `''` | Caminho físico do logo no servidor |
| `bio_nome` | `ModaFem Ofertas` | Nome exibido na página /bio |
| `bio_descricao` | `''` | Descrição exibida no /bio |
| `bio_avatar_path` | `''` | Caminho do avatar do /bio |

### Status do Pipeline de Ofertas
```
nova → pronta → enviada
nova → erro_ia
qualquer → adiada         (esconde sem blacklist; pode enviar manualmente depois)
qualquer → rejeitada → [blacklist]
```

## Categorias de Moda (Bot)

### Mercado Livre — Highlights
| ID | Categoria |
|----|-----------|
| MLB1430 | Moda Feminina |
| MLB1196 | Bolsas Femininas |
| MLB1455 | Calçados Femininos |

### Keywords (100 termos) — ML & Magalu
**Vestidos:** vestido feminino, vestido midi, vestido longo, vestido casual, vestido festa, vestido floral, vestido plus size...
**Blusas/Tops:** blusa feminina, cropped, camisa feminina, regata, body, top feminino...
**Calças:** calça jeans, legging, pantalona, cargo, flare, wide leg...
**Saias:** saia midi, saia longa, saia jeans, plissada, evasê...
**Conjuntos:** conjunto moletom, cropped, plus size...
**Casacos:** casaco, jaqueta, blazer, sobretudo, cardigan, kimono...
**Bolsas:** bolsa de couro, tote, clutch, tiracolo, mochila, carteira...
**Calçados:** sandália, scarpin, tênis, sapatilha, ankle boot, mule, bota...
**Acessórios:** brinco, colar, pulseira, anel, cinto, óculos de sol...

## Regras Críticas de Implementação

### SQLite Concorrência
```php
// ORDEM OBRIGATÓRIA — busy_timeout ANTES do journal_mode
$pdo->exec('PRAGMA busy_timeout=15000');
$pdo->exec('PRAGMA journal_mode=WAL');
```

### BASE_URL Dinâmico (multi-ambiente)
```php
define('BASE', rtrim(getenv('APP_BASE') !== false ? (string)getenv('APP_BASE') : '/lojamiguel', '/')); // Ambiente Local: /lojamiguel | VPS: ""
```

### Background Execution
```php
// VPS/Docker
exec(sprintf('setsid python3 %s > /dev/null 2>&1 &', escapeshellarg($script)));
// Windows/XAMPP
$cmd = sprintf('cmd /C start /B /LOW "" "%s" "%s"', $python, $script);
```

## URLs do Painel
| Rota | Arquivo | Acesso |
|------|---------|--------|
| `/` | `portal.php` | Público |
| `/bio` | `bio.php` | Público (Linktree) |
| `/termos` | `termos.php` | Público |
| `/v-admin` | `index.php` | Admin |
| `/fila` | `fila.php` | Admin |
| `/slides` | `slides.php` | Admin |
| `/linktree` | `linktree.php` | Admin |
| `/links` | `links.php` | Admin |
| `/grupos` | `grupos.php` | Admin |
| `/agenda` | `agenda.php` | Admin |
| `/historico` | `historico.php` | Admin |
| `/logs` | `logs.php` | Admin |
| `/config` | `config.php` | Admin |
| `/perfil` | `perfil.php` | Admin |
| `/usuarios` | `usuarios.php` | Admin |

1. Configurar APP_ID e APP_SECRET da Shopee quando chegarem (Config → Shopee) e ativar coleta
2. Cadastrar no parceiromagalu.com.br e inserir smttag no Config → Magalu
3. Métricas de bot no Dashboard (cards de coletadas/enviadas hoje por fonte ML/MGZ/SHP)
4. Expansão de categorias para moda íntima e banho
5. Suporte a Amazon além de ML/Magalu/Shopee

