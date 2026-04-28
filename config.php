<?php
require_once __DIR__ . '/app/db.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/helpers.php';
require_once __DIR__ . '/app/evolution.php';

$msg     = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') csrfVerify();

// ── WhatsApp ────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_evolution'])) {
    setConfig('evolution_url',      trim($_POST['evolution_url']      ?? ''));
    setConfig('evolution_apikey',   trim($_POST['evolution_apikey']   ?? ''));
    setConfig('evolution_instance', trim($_POST['evolution_instance'] ?? ''));
    $msg = 'Configurações da Evolution API salvas!';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['testar'])) {
    setConfig('evolution_url',      trim($_POST['evolution_url']      ?? ''));
    setConfig('evolution_apikey',   trim($_POST['evolution_apikey']   ?? ''));
    setConfig('evolution_instance', trim($_POST['evolution_instance'] ?? ''));
    $api    = new EvolutionAPI();
    $result = $api->testConnection();
    if ($result['ok']) {
        $state = $result['data']['instance']['state'] ?? $result['data']['state'] ?? 'open';
        $msg   = "✅ Conexão OK! Estado: {$state}";
    } else {
        $msg     = 'Erro: ' . $result['error'];
        $msgType = 'error';
    }
}

// ── Mercado Livre ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_ml'])) {
    setConfig('ml_client_id',         trim($_POST['ml_client_id']      ?? ''));
    setConfig('ml_client_secret',     trim($_POST['ml_client_secret']  ?? ''));
    setConfig('ml_partner_id',        trim($_POST['ml_partner_id']     ?? ''));
    setConfig('ml_limite_por_passada',(string)max(0, (int)($_POST['ml_limite_por_passada'] ?? 0)));
    $msg = 'Configurações do Mercado Livre salvas!';
}

// ── Magazine Luiza ───────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_magalu'])) {
    setConfig('magalu_smttag',            trim($_POST['magalu_smttag'] ?? ''));
    setConfig('magalu_ativo',             isset($_POST['magalu_ativo']) ? '1' : '0');
    setConfig('magalu_limite_por_passada',(string)max(0, (int)($_POST['magalu_limite_por_passada'] ?? 0)));
    $msg = 'Configurações do Magalu salvas!';
}

// ── Shopee ───────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_shopee'])) {
    setConfig('shopee_app_id',            trim($_POST['shopee_app_id']     ?? ''));
    setConfig('shopee_app_secret',        trim($_POST['shopee_app_secret'] ?? ''));
    setConfig('shopee_ativo',             isset($_POST['shopee_ativo']) ? '1' : '0');
    setConfig('shopee_limite_por_passada',(string)max(1, min(1000, (int)($_POST['shopee_limite_por_passada'] ?? 50))));
    $msg = 'Configurações da Shopee salvas!';
}

// ── Bot & Automação ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_bot'])) {
    setConfig('openrouter_apikey',         trim($_POST['openrouter_apikey'] ?? ''));
    setConfig('openrouter_model',          trim($_POST['openrouter_model']  ?? 'minimax/minimax-01:free'));
    setConfig('usar_ia',                   isset($_POST['usar_ia']) ? '1' : '0');
    setConfig('mensagem_padrao',           trim($_POST['mensagem_padrao'] ?? ''));
    setConfig('bot_desconto_minimo',       trim($_POST['bot_desconto_minimo']         ?? '10'));
    setConfig('bot_preco_maximo',          trim($_POST['bot_preco_maximo']            ?? '500'));
    setConfig('bot_intervalo_entre_ofertas',trim($_POST['bot_intervalo_entre_ofertas'] ?? '0'));
    setConfig('bot_dias_min_reenvio',      trim($_POST['bot_dias_min_reenvio']        ?? '30'));
    setConfig('bot_queda_minima_pct',      trim($_POST['bot_queda_minima_pct']        ?? '5'));
    setConfig('bot_max_envios_por_ciclo',  (string)max(0, (int)($_POST['bot_max_envios_por_ciclo'] ?? 0)));
    setConfig('bot_ativo',                 isset($_POST['bot_ativo']) ? '1' : '0');
    setConfig('bot_intervalo_horas',       trim($_POST['bot_intervalo_horas'] ?? '6'));
    setConfig('portal_banner_ativo',       isset($_POST['portal_banner_ativo']) ? '1' : '0');
    setConfig('portal_banner_titulo',      trim($_POST['portal_banner_titulo']    ?? ''));
    setConfig('portal_banner_subtitulo',   trim($_POST['portal_banner_subtitulo'] ?? ''));

    $labels = $_POST['portal_link_label'] ?? [];
    $urls   = $_POST['portal_link_url']   ?? [];
    $icons  = $_POST['portal_link_icon']  ?? [];
    $linksPortal = [];
    for ($i = 0; $i < max(count($labels), count($urls), count($icons)); $i++) {
        $label = trim((string)($labels[$i] ?? ''));
        $url   = trim((string)($urls[$i] ?? ''));
        $icon  = trim((string)($icons[$i] ?? 'link'));
        if ($label === '' && $url === '') continue;
        if ($url === '') continue;
        $linksPortal[] = [
            'label' => $label !== '' ? $label : 'Link',
            'url'   => $url,
            'icon'  => in_array($icon, ['whatsapp','instagram','telegram','tiktok','youtube','link'], true) ? $icon : 'link',
        ];
    }
    setConfig('portal_social_links', json_encode(array_slice($linksPortal, 0, 8), JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
    $msg = 'Configurações do Bot salvas!';
}

// ── Leitura de configs ────────────────────────────────────────────────────────
$evo_url      = getConfig('evolution_url');
$evo_apikey   = getConfig('evolution_apikey');
$evo_instance = getConfig('evolution_instance');

$ml_id        = getConfig('ml_client_id');
$ml_secret    = getConfig('ml_client_secret');
$ml_partner   = getConfig('ml_partner_id');
$ml_token       = getConfig('ml_access_token');
$ml_refresh     = getConfig('ml_refresh_token');
$ml_expires     = (int)getConfig('ml_token_expires');
$ml_user_id     = getConfig('ml_user_id');
$ml_token_vivo  = $ml_token !== '' && $ml_expires > time();
$ml_tem_refresh = $ml_refresh !== '';
$ml_conectado   = $ml_token_vivo || $ml_tem_refresh;
$ml_limite      = getConfig('ml_limite_por_passada')  ?: '0';

$magalu_smttag = getConfig('magalu_smttag');
$magalu_ativo  = getConfig('magalu_ativo') === '1';
$magalu_limite = getConfig('magalu_limite_por_passada') ?: '0';

$shopee_app_id           = getConfig('shopee_app_id');
$shopee_app_secret       = getConfig('shopee_app_secret');
$shopee_ativo            = getConfig('shopee_ativo') === '1';
$shopee_limite           = getConfig('shopee_limite_por_passada') ?: '50';
$shopee_configurado      = $shopee_app_id !== '' && $shopee_app_secret !== '';

$or_key       = getConfig('openrouter_apikey');
$or_model     = getConfig('openrouter_model') ?: 'minimax/minimax-01:free';
$usar_ia      = getConfig('usar_ia') !== '0';
$msg_padrao   = getConfig('mensagem_padrao') ?: "{EMOJI} *{NOME}*\n\n~~R\$ {PRECO_DE}~~ por apenas *R\$ {PRECO_POR}* 🏷️ *{DESCONTO}% OFF*\n\n🔗 link de afiliado — comprar por aqui me ajuda sem custo extra pra você\n👉 {LINK}";

$desconto_min        = getConfig('bot_desconto_minimo')          ?: '10';
$preco_max           = getConfig('bot_preco_maximo')             ?: '500';
$intervalo_ofertas   = getConfig('bot_intervalo_entre_ofertas')  ?: '0';
$dias_min_reenvio    = getConfig('bot_dias_min_reenvio')         ?: '30';
$queda_minima_pct    = getConfig('bot_queda_minima_pct')         ?: '5';
$bot_max_envios      = getConfig('bot_max_envios_por_ciclo')     ?: '0';
$bot_ativo           = getConfig('bot_ativo') === '1';
$bot_intervalo       = getConfig('bot_intervalo_horas')          ?: '6';
$bot_ultimo_run      = getConfig('bot_ultimo_run');
$bot_proximo_run     = $bot_ultimo_run && $bot_ativo
    ? date('d/m H:i', strtotime($bot_ultimo_run) + (int)$bot_intervalo * 3600)
    : null;

$portal_banner_ativo      = getConfig('portal_banner_ativo') !== '0';
$portal_banner_titulo     = getConfig('portal_banner_titulo')     ?: 'Melhores Ofertas de Moda Feminina';
$portal_banner_subtitulo  = getConfig('portal_banner_subtitulo') ?: 'Roupas, bolsas e acessórios com descontos todo dia';

$system_logo_url  = getConfig('system_logo_url');
$system_logo_path = getConfig('system_logo_path');
$tem_logo_sistema = $system_logo_url && file_exists($system_logo_path);

$portalSocialDefault = [
    ['label' => 'Grupo WhatsApp', 'url' => 'https://chat.whatsapp.com/CgfC84iFsQf1j5x6sqgJFz?mode=gi_t', 'icon' => 'whatsapp'],
    ['label' => '@modafem', 'url' => 'https://www.instagram.com/modafem/', 'icon' => 'instagram'],
];
$portalSocialLinks = json_decode(getConfig('portal_social_links') ?: '[]', true);
if (!is_array($portalSocialLinks) || empty($portalSocialLinks)) {
    $portalSocialLinks = $portalSocialDefault;
}
while (count($portalSocialLinks) < 5) {
    $portalSocialLinks[] = ['label' => '', 'url' => '', 'icon' => 'link'];
}
$portalIconOptions = [
    'whatsapp'  => 'WhatsApp',
    'instagram' => 'Instagram',
    'telegram'  => 'Telegram',
    'tiktok'    => 'TikTok',
    'youtube'   => 'YouTube',
    'link'      => 'Link',
];

$ml_auth_url = 'https://auth.mercadolivre.com.br/authorization?response_type=code'
    . '&client_id=' . urlencode($ml_id)
    . '&redirect_uri=' . urlencode('https://www.google.com/');

$modelos = [
    'minimax/minimax-m2.5:free'                   => ['label' => 'MiniMax M2.5',          'badge' => 'GRÁTIS', 'grupo' => 'Gratuitos'],
    'openai/gpt-oss-120b:free'                    => ['label' => 'GPT OSS 120B',           'badge' => 'GRÁTIS', 'grupo' => 'Gratuitos'],
    'nvidia/nemotron-nano-12b-v2-vl:free'         => ['label' => 'Nvidia Nemotron 12B',    'badge' => 'GRÁTIS', 'grupo' => 'Gratuitos'],
    'z-ai/glm-4.5-air:free'                       => ['label' => 'GLM 4.5 Air',            'badge' => 'GRÁTIS', 'grupo' => 'Gratuitos'],
    'minimax/minimax-01:free'                     => ['label' => 'MiniMax 01',             'badge' => 'GRÁTIS', 'grupo' => 'Gratuitos'],
    'moonshotai/moonlight-16b-a3b-instruct:free'  => ['label' => 'Kimi (Moonshot)',        'badge' => 'GRÁTIS', 'grupo' => 'Gratuitos'],
    'deepseek/deepseek-chat-v3-0324'              => ['label' => 'DeepSeek V3',            'badge' => '~R$0,01/dia', 'grupo' => 'Baratos'],
    'google/gemini-flash-1.5'                     => ['label' => 'Gemini Flash 1.5',       'badge' => 'Pago',   'grupo' => 'Baratos'],
    'meta-llama/llama-3.3-70b-instruct'           => ['label' => 'LLaMA 3.3 70B',         'badge' => 'Pago',   'grupo' => 'Baratos'],
    'anthropic/claude-sonnet-4-5'                 => ['label' => 'Claude Sonnet 4.5',      'badge' => 'Premium','grupo' => 'Premium'],
    'openai/gpt-4o-mini'                          => ['label' => 'GPT-4o Mini',            'badge' => 'Premium','grupo' => 'Premium'],
];

layoutStart('config', 'Configurações');
toast();
?>

<div class="max-w-2xl space-y-5">

<?php if ($msg): ?>
<div class="px-4 py-3 rounded-lg text-sm font-medium <?= $msgType === 'success'
    ? 'bg-emerald-50 text-emerald-800 border border-emerald-200'
    : 'bg-red-50 text-red-800 border border-red-200' ?>">
    <?= htmlspecialchars($msg) ?>
</div>
<?php endif; ?>

<?php
/* ─────────────────────────── HELPER: card header ─────────────────────────── */
function cfgHeader(string $icon_path, string $title, string $subtitle,
                   string $icon_bg = 'bg-emerald-50', string $icon_color = 'text-emerald-600',
                   string $badge = ''): void { ?>
<div class="px-6 py-4 border-b border-gray-100 flex items-center gap-3">
    <div class="w-8 h-8 <?= $icon_bg ?> rounded-lg flex items-center justify-center flex-shrink-0">
        <svg class="w-4 h-4 <?= $icon_color ?>" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="<?= $icon_path ?>"/>
        </svg>
    </div>
    <div class="flex-1 min-w-0">
        <h2 class="text-sm font-semibold text-gray-900"><?= $title ?></h2>
        <p class="text-xs text-gray-500"><?= $subtitle ?></p>
    </div>
    <?php if ($badge): ?><?= $badge ?><?php endif; ?>
</div>
<?php } ?>


<!-- ══════════════════════════════════════════════════════════════════════════
     1. WHATSAPP
     ═══════════════════════════════════════════════════════════════════════ -->
<div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
    <?php cfgHeader(
        'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
        'WhatsApp — Evolution API', 'Conexão com o seu número de WhatsApp'
    ); ?>
    <form method="POST" class="p-6 space-y-4">
        <?= csrfField() ?>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="label">URL da API</label>
                <input type="url" name="evolution_url" value="<?= htmlspecialchars($evo_url) ?>"
                    placeholder="https://api.seudominio.com" class="input">
                <p class="text-xs text-gray-400 mt-1">Sem barra no final</p>
            </div>
            <div>
                <label class="label">API Key Global</label>
                <input type="text" name="evolution_apikey" value="<?= htmlspecialchars($evo_apikey) ?>"
                    placeholder="sua-api-key" class="input">
            </div>
            <div>
                <label class="label">Nome da Instância</label>
                <input type="text" name="evolution_instance" value="<?= htmlspecialchars($evo_instance) ?>"
                    placeholder="minha-instancia" class="input">
            </div>
        </div>
        <div class="flex flex-wrap gap-2 pt-1">
            <button type="submit" name="salvar_evolution" class="btn-primary">Salvar</button>
            <button type="submit" name="testar"
                class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium px-4 py-2 rounded-lg transition">
                Testar Conexão
            </button>
            <button type="button" onclick="abrirModalReconectar()"
                class="flex items-center gap-2 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium px-4 py-2 rounded-lg transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0a8 8 0 10-16 0 8 8 0 0016 0z"/>
                </svg>
                Reconectar WhatsApp
            </button>
        </div>
    </form>
</div>

<!-- Modal: Reconectar WhatsApp -->
<div id="modal-reconectar" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 hidden">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-gray-900">Reconectar WhatsApp</h3>
            <button onclick="fecharModalReconectar()" class="text-gray-400 hover:text-gray-600 transition">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div id="qr-tela-confirmar" class="p-6">
            <div class="flex items-start gap-3 bg-amber-50 border border-amber-200 rounded-lg p-4 mb-5">
                <svg class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <p class="text-sm text-amber-800">Isso vai <strong>desconectar o número atual</strong>. Você precisará escanear um novo QR code.</p>
            </div>
            <div class="flex gap-3">
                <button onclick="fecharModalReconectar()" class="flex-1 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium py-2 rounded-lg transition">Cancelar</button>
                <button onclick="executarLogout()" class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold py-2 rounded-lg transition">Continuar</button>
            </div>
        </div>
        <div id="qr-tela-loading" class="p-6 text-center hidden">
            <div class="w-16 h-16 border-4 border-emerald-200 border-t-emerald-600 rounded-full animate-spin mx-auto mb-4"></div>
            <p class="text-sm text-gray-600" id="qr-loading-msg">Desconectando número atual...</p>
        </div>
        <div id="qr-tela-qrcode" class="p-6 text-center hidden">
            <p class="text-sm font-semibold text-gray-800 mb-1">Escaneie com o WhatsApp</p>
            <p class="text-xs text-gray-500 mb-4">Abra o WhatsApp → Menu → Aparelhos conectados → Conectar aparelho</p>
            <div class="inline-block p-3 bg-white border-2 border-gray-200 rounded-xl shadow-inner mb-4">
                <img id="qr-img" src="" alt="QR Code" class="w-48 h-48 object-contain">
            </div>
            <p class="text-xs text-gray-400" id="qr-timer">Atualizando QR code...</p>
        </div>
        <div id="qr-tela-ok" class="p-6 text-center hidden">
            <div class="w-16 h-16 bg-emerald-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <p class="text-base font-semibold text-gray-800 mb-1">WhatsApp Conectado!</p>
            <p class="text-sm text-gray-500 mb-5">Número reconectado com sucesso.</p>
            <button onclick="fecharModalReconectar()" class="btn-primary w-full">Fechar</button>
        </div>
        <div id="qr-tela-erro" class="p-6 text-center hidden">
            <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </div>
            <p class="text-base font-semibold text-gray-800 mb-1">Erro</p>
            <p class="text-sm text-red-600 mb-5" id="qr-erro-msg"></p>
            <div class="flex gap-3">
                <button onclick="fecharModalReconectar()" class="flex-1 bg-white border border-gray-300 text-gray-700 text-sm font-medium py-2 rounded-lg">Fechar</button>
                <button onclick="iniciarQRFlow()" class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold py-2 rounded-lg">Tentar novamente</button>
            </div>
        </div>
    </div>
</div>


<!-- ══════════════════════════════════════════════════════════════════════════
     FONTES DE COLETA
     ═══════════════════════════════════════════════════════════════════════ -->
<p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-1">Fontes de Coleta</p>

<!-- ── 2. Mercado Livre ───────────────────────────────────────────────────── -->
<div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
    <?php
    if ($ml_token_vivo) {
        $badge = '<span class="text-xs font-semibold px-3 py-1 rounded-full bg-emerald-100 text-emerald-700">✓ Conectado</span>';
    } elseif ($ml_tem_refresh) {
        $badge = '<span class="text-xs font-semibold px-3 py-1 rounded-full bg-amber-100 text-amber-700">⟳ Token expirado</span>';
    } else {
        $badge = '<span class="text-xs font-semibold px-3 py-1 rounded-full bg-red-100 text-red-700">✗ Não conectado</span>';
    }
    cfgHeader(
        'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z',
        'Mercado Livre', 'Credenciais de app + conta de afiliado',
        'bg-yellow-50', 'text-yellow-600', $badge
    ); ?>

    <!-- Credenciais e limite -->
    <form method="POST" class="p-6 space-y-4">
        <?= csrfField() ?>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="label">Client ID</label>
                <input type="text" name="ml_client_id" value="<?= htmlspecialchars($ml_id) ?>"
                    placeholder="123456789" class="input">
            </div>
            <div>
                <label class="label">Client Secret</label>
                <input type="password" name="ml_client_secret" value="<?= htmlspecialchars($ml_secret) ?>"
                    placeholder="••••••••" class="input">
            </div>
            <div>
                <label class="label">Partner ID (Afiliado)</label>
                <input type="text" name="ml_partner_id" value="<?= htmlspecialchars($ml_partner) ?>"
                    placeholder="Seu ID de afiliado" class="input">
                <p class="text-xs text-gray-400 mt-1">
                    Em <a href="https://afiliados.mercadolivre.com.br" target="_blank" class="text-emerald-600 hover:underline">afiliados.mercadolivre.com.br</a> → Meu painel
                </p>
            </div>
            <div>
                <label class="label">Produtos por passada <span class="text-gray-400 font-normal">(0 = ilimitado)</span></label>
                <input type="number" name="ml_limite_por_passada" value="<?= htmlspecialchars($ml_limite) ?>"
                    min="0" max="500" step="1" class="input">
                <p class="text-xs text-gray-400 mt-1">Máx. produtos novos do ML por rodada do bot.</p>
            </div>
        </div>
        <button type="submit" name="salvar_ml" class="btn-primary">Salvar Mercado Livre</button>
    </form>

    <!-- Conectar conta OAuth -->
    <div class="border-t border-gray-100 p-6">
        <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-4">Conectar Conta</h3>

        <?php if ($ml_token_vivo): ?>
        <div class="flex items-center gap-3 p-3 bg-emerald-50 border border-emerald-200 rounded-lg mb-4">
            <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-sm text-emerald-800 flex-1">Token ativo — válido até <strong><?= date('d/m H:i', $ml_expires) ?></strong>.</p>
        </div>
        <?php elseif ($ml_tem_refresh): ?>
        <div class="flex items-center gap-3 p-3 bg-amber-50 border border-amber-200 rounded-lg mb-4">
            <svg class="w-5 h-5 text-amber-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <p class="text-sm text-amber-800 flex-1">Token de 6h expirado. Clique em <strong>Renovar</strong> para restaurar sem reconectar.</p>
        </div>
        <?php endif; ?>

        <?php if ($ml_tem_refresh): ?>
        <button type="button" onclick="renovarToken()" id="btn-ml-refresh"
            class="flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg transition mb-5">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            Renovar Token Agora
        </button>
        <?php endif; ?>

        <div class="bg-amber-50 border border-amber-200 rounded-lg px-4 py-3 mb-5 text-xs text-amber-800">
            ⚠️ O código de autorização é de <strong>uso único</strong>. Se usar o sistema local <em>e</em> online, precisa autorizar em cada ambiente separadamente.
        </div>

        <!-- Passo 1 -->
        <div class="flex gap-4 mb-4">
            <div class="w-6 h-6 bg-emerald-600 text-white rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 mt-0.5">1</div>
            <div class="flex-1">
                <p class="text-sm font-semibold text-gray-800 mb-1">Autorize no Mercado Livre</p>
                <p class="text-xs text-gray-500 mb-2">Clique, faça login e aceite as permissões.</p>
                <?php if ($ml_id): ?>
                    <a href="<?= htmlspecialchars($ml_auth_url) ?>" target="_blank"
                       class="inline-flex items-center gap-2 bg-yellow-400 hover:bg-yellow-500 text-yellow-900 font-semibold px-4 py-2 rounded-lg text-sm transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        Autorizar no Mercado Livre
                    </a>
                <?php else: ?>
                    <p class="text-xs text-red-600">⚠️ Preencha o Client ID acima e salve primeiro.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Passo 2 -->
        <div class="flex gap-4 mb-4">
            <div class="w-6 h-6 bg-emerald-600 text-white rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 mt-0.5">2</div>
            <div class="flex-1">
                <p class="text-sm font-semibold text-gray-800 mb-1">Copie o código da URL do Google</p>
                <code class="block bg-gray-100 text-gray-600 text-xs px-3 py-2 rounded-lg font-mono">
                    https://www.google.com/?code=<strong class="text-emerald-700">COPIE_ESTE_CODIGO</strong>&state=...
                </code>
            </div>
        </div>

        <!-- Passo 3 -->
        <div class="flex gap-4">
            <div class="w-6 h-6 bg-emerald-600 text-white rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 mt-0.5">3</div>
            <div class="flex-1">
                <p class="text-sm font-semibold text-gray-800 mb-2">Cole o código abaixo e conecte</p>
                <div class="flex gap-2">
                    <input type="text" id="ml-code-input" placeholder="Cole o código aqui (TG-...)"
                        class="input flex-1 font-mono text-xs">
                    <button onclick="conectarML()" class="btn-primary whitespace-nowrap" id="btn-ml-connect">
                        Conectar
                    </button>
                </div>
                <p id="ml-connect-msg" class="text-xs mt-2 hidden"></p>
            </div>
        </div>
    </div>
</div>

<!-- ── 3. Magazine Luiza ──────────────────────────────────────────────────── -->
<div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
    <?php cfgHeader(
        'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z',
        'Magazine Luiza', 'Coleta de ofertas via scraping com link de afiliado',
        'bg-blue-50', 'text-blue-600'
    ); ?>
    <form method="POST" class="p-6 space-y-4">
        <?= csrfField() ?>

        <label class="flex items-center justify-between p-4 border rounded-xl cursor-pointer
            <?= $magalu_ativo ? 'border-blue-400 bg-blue-50' : 'border-gray-200 bg-gray-50' ?>">
            <div>
                <p class="text-sm font-semibold text-gray-800">Coleta ativa</p>
                <p class="text-xs text-gray-500 mt-0.5">Busca produtos no Magalu a cada ciclo do bot</p>
            </div>
            <div class="relative">
                <input type="checkbox" name="magalu_ativo" id="magalu_ativo" value="1" <?= $magalu_ativo ? 'checked' : '' ?> class="sr-only">
                <div class="w-11 h-6 rounded-full transition-colors <?= $magalu_ativo ? 'bg-blue-500' : 'bg-gray-300' ?>"
                     id="track-magalu-ativo">
                    <div class="absolute top-1 w-4 h-4 bg-white rounded-full shadow transition-transform <?= $magalu_ativo ? 'translate-x-6' : 'translate-x-1' ?>"
                         id="thumb-magalu-ativo"></div>
                </div>
            </div>
        </label>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="label">smttag (ID de afiliado)</label>
                <input type="text" name="magalu_smttag" value="<?= htmlspecialchars($magalu_smttag) ?>"
                    placeholder="seu-smttag-aqui" class="input">
                <p class="text-xs text-gray-400 mt-1">Em <strong>parceiromagalu.com.br</strong> após aprovação. Comissão 17–19%.</p>
            </div>
            <div>
                <label class="label">Produtos por passada <span class="text-gray-400 font-normal">(0 = ilimitado)</span></label>
                <input type="number" name="magalu_limite_por_passada" value="<?= htmlspecialchars($magalu_limite) ?>"
                    min="0" max="500" step="1" class="input">
                <p class="text-xs text-gray-400 mt-1">Máx. produtos novos do Magalu por rodada.</p>
            </div>
        </div>

        <button type="submit" name="salvar_magalu" class="btn-primary">Salvar Magazine Luiza</button>
    </form>
</div>

<!-- ── 4. Shopee ──────────────────────────────────────────────────────────── -->
<div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
    <?php
    $shopee_badge = $shopee_configurado
        ? '<span class="text-xs font-semibold px-3 py-1 rounded-full bg-emerald-100 text-emerald-700">✓ Credenciais OK</span>'
        : '<span class="text-xs font-semibold px-3 py-1 rounded-full bg-amber-100 text-amber-700">Aguardando credenciais</span>';
    cfgHeader(
        'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z',
        'Shopee', 'Coleta via API GraphQL de afiliados',
        'bg-orange-50', 'text-orange-500', $shopee_badge
    ); ?>
    <form method="POST" class="p-6 space-y-4">
        <?= csrfField() ?>

        <label class="flex items-center justify-between p-4 border rounded-xl cursor-pointer
            <?= $shopee_ativo ? 'border-orange-400 bg-orange-50' : 'border-gray-200 bg-gray-50' ?>">
            <div>
                <p class="text-sm font-semibold text-gray-800">Coleta ativa</p>
                <p class="text-xs text-gray-500 mt-0.5">Busca produtos de moda feminina na Shopee a cada ciclo</p>
            </div>
            <div class="relative">
                <input type="checkbox" name="shopee_ativo" id="shopee_ativo" value="1" <?= $shopee_ativo ? 'checked' : '' ?>
                    onchange="toggleShopeeAtivo(this.checked)" class="sr-only">
                <div class="w-11 h-6 rounded-full transition-colors <?= $shopee_ativo ? 'bg-orange-500' : 'bg-gray-300' ?>"
                     id="track-shopee-ativo">
                    <div class="absolute top-1 w-4 h-4 bg-white rounded-full shadow transition-transform <?= $shopee_ativo ? 'translate-x-6' : 'translate-x-1' ?>"
                         id="thumb-shopee-ativo"></div>
                </div>
            </div>
        </label>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="label">APP ID</label>
                <input type="text" name="shopee_app_id" value="<?= htmlspecialchars($shopee_app_id) ?>"
                    placeholder="Painel Open API da Shopee" class="input">
            </div>
            <div>
                <label class="label">APP Secret</label>
                <input type="password" name="shopee_app_secret" value="<?= htmlspecialchars($shopee_app_secret) ?>"
                    placeholder="Chave secreta" class="input">
                <p class="text-xs text-gray-400 mt-1">
                    Em <strong>affiliate.shopee.com.br → Open API</strong> após aprovação (~2 semanas).
                </p>
            </div>
            <div>
                <label class="label">Produtos por passada</label>
                <input type="number" name="shopee_limite_por_passada" value="<?= htmlspecialchars($shopee_limite) ?>"
                    min="1" max="1000" step="1" class="input">
                <p class="text-xs text-gray-400 mt-1">Máx. produtos novos da Shopee por rodada.</p>
            </div>
        </div>

        <button type="submit" name="salvar_shopee" class="btn-primary">Salvar Shopee</button>
    </form>
</div>


<!-- ══════════════════════════════════════════════════════════════════════════
     5. BOT & AUTOMAÇÃO
     ═══════════════════════════════════════════════════════════════════════ -->
<p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-1">Bot & Automação</p>

<div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
    <?php cfgHeader(
        'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17H4a2 2 0 01-2-2V5a2 2 0 012-2h16a2 2 0 012 2v10a2 2 0 01-2 2h-1',
        'Bot & Automação', 'Filtros · Envio · Geração de texto · Agendamento'
    ); ?>

    <form method="POST" class="divide-y divide-gray-100">
        <?= csrfField() ?>

        <!-- 5A. Filtros de Oferta -->
        <div class="p-6">
            <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-4">Filtros de Oferta</h3>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="label">Desconto mínimo</label>
                    <div class="relative">
                        <input type="number" name="bot_desconto_minimo" value="<?= htmlspecialchars($desconto_min) ?>"
                            min="1" max="99" class="input pr-8">
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">%</span>
                    </div>
                </div>
                <div>
                    <label class="label">Preço máximo</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">R$</span>
                        <input type="number" name="bot_preco_maximo" value="<?= htmlspecialchars($preco_max) ?>"
                            min="10" class="input pl-9">
                    </div>
                </div>
            </div>
        </div>

        <!-- 5B. Anti-spam / Reenvio -->
        <div class="p-6">
            <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-4">Anti-reenvio de Produtos Repetidos</h3>
            <p class="text-xs text-gray-500 mb-4">Evita reenviar o mesmo produto por variação mínima de preço (ex: R$29,99 → R$30,02).</p>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="label">Janela mínima entre envios</label>
                    <div class="relative">
                        <input type="number" name="bot_dias_min_reenvio" value="<?= htmlspecialchars($dias_min_reenvio) ?>"
                            min="1" max="365" class="input pr-12">
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">dias</span>
                    </div>
                    <p class="text-xs text-gray-400 mt-1">Produto enviado nos últimos X dias não é recoletado.</p>
                </div>
                <div>
                    <label class="label">Queda mínima para recoletar</label>
                    <div class="relative">
                        <input type="number" name="bot_queda_minima_pct" value="<?= htmlspecialchars($queda_minima_pct) ?>"
                            min="0" max="100" step="0.5" class="input pr-8">
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">%</span>
                    </div>
                    <p class="text-xs text-gray-400 mt-1">Após a janela, só recoleta se o preço caiu pelo menos X%.</p>
                </div>
            </div>
        </div>

        <!-- 5C. Envio -->
        <div class="p-6">
            <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-4">Envio para WhatsApp</h3>
            <div class="space-y-4">
                <div>
                    <label class="label">Intervalo entre ofertas</label>
                    <div class="flex flex-wrap gap-2 mt-1">
                        <?php foreach ([0=>'Sem pausa',2=>'2 min',5=>'5 min',10=>'10 min',15=>'15 min',30=>'30 min',60=>'1 hora'] as $min => $label): ?>
                            <label class="flex items-center gap-2 px-3 py-2 border rounded-lg cursor-pointer text-sm transition
                                <?= (int)$intervalo_ofertas === $min ? 'border-emerald-400 bg-emerald-50 font-semibold text-emerald-700' : 'border-gray-200 hover:border-gray-300 text-gray-700' ?>">
                                <input type="radio" name="bot_intervalo_entre_ofertas" value="<?= $min ?>"
                                    <?= (int)$intervalo_ofertas === $min ? 'checked' : '' ?> class="accent-emerald-600">
                                <?= $label ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="text-xs text-gray-400 mt-2">Pausa entre o envio de cada oferta.</p>
                </div>
                <div>
                    <label class="label">Máx. ofertas enviadas por ciclo <span class="text-gray-400 font-normal">(0 = ilimitado)</span></label>
                    <input type="number" name="bot_max_envios_por_ciclo" value="<?= htmlspecialchars($bot_max_envios) ?>"
                        min="0" max="500" step="1" class="input" style="max-width:140px">
                    <p class="text-xs text-gray-400 mt-1">Limita quantas ofertas o bot envia pro WhatsApp em cada rodada.</p>
                </div>
            </div>
        </div>

        <!-- 5D. Geração de Texto -->
        <div class="p-6">
            <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-4">Geração de Texto</h3>

            <label class="flex items-center justify-between p-4 border rounded-xl cursor-pointer mb-4
                <?= $usar_ia ? 'border-emerald-400 bg-emerald-50' : 'border-gray-200 bg-gray-50' ?>">
                <div>
                    <p class="text-sm font-semibold text-gray-800">Usar IA para criar mensagens</p>
                    <p class="text-xs text-gray-500 mt-0.5">Desligado: usa o modelo de mensagem abaixo</p>
                </div>
                <div class="relative">
                    <input type="checkbox" name="usar_ia" id="usar_ia" value="1" <?= $usar_ia ? 'checked' : '' ?>
                        onchange="toggleIA(this.checked)" class="sr-only">
                    <div id="toggle-track" class="w-11 h-6 rounded-full transition-colors <?= $usar_ia ? 'bg-emerald-500' : 'bg-gray-300' ?>">
                        <div id="toggle-thumb" class="absolute top-1 w-4 h-4 bg-white rounded-full shadow transition-transform <?= $usar_ia ? 'translate-x-6' : 'translate-x-1' ?>"></div>
                    </div>
                </div>
            </label>

            <!-- Sem IA: template -->
            <div id="bloco-template" class="<?= $usar_ia ? 'hidden' : '' ?>">
                <label class="label">Modelo de mensagem</label>
                <textarea name="mensagem_padrao" rows="5" class="input font-mono text-xs"
                    placeholder="{EMOJI} *{NOME}*&#10;~~R$ {PRECO_DE}~~ por *R$ {PRECO_POR}* — {DESCONTO}% OFF&#10;👉 {LINK}"><?= htmlspecialchars($msg_padrao) ?></textarea>
                <p class="text-xs text-gray-400 mt-1">Variáveis: <code>{NOME}</code> <code>{PRECO_DE}</code> <code>{PRECO_POR}</code> <code>{DESCONTO}</code> <code>{LINK}</code> <code>{EMOJI}</code></p>
            </div>

            <!-- Com IA: OpenRouter -->
            <div id="bloco-ia" class="space-y-4 <?= $usar_ia ? '' : 'hidden' ?>">
                <div>
                    <label class="label">API Key — OpenRouter</label>
                    <div class="flex gap-2">
                        <input type="password" name="openrouter_apikey" value="<?= htmlspecialchars($or_key) ?>"
                            placeholder="sk-or-..." class="input flex-1">
                        <button type="button" onclick="testarIA()"
                            class="flex items-center gap-1.5 px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium rounded-lg transition whitespace-nowrap">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            Testar IA
                        </button>
                    </div>
                    <p class="text-xs text-gray-400 mt-1">
                        Crie em <a href="https://openrouter.ai/keys" target="_blank" class="text-emerald-600 hover:underline">openrouter.ai/keys</a> — modelos gratuitos disponíveis
                    </p>
                    <div id="ia-test-result" class="hidden mt-2 p-3 rounded-lg text-xs font-medium"></div>
                </div>

                <div>
                    <label class="label">Modelo de IA</label>
                    <div class="space-y-1 mt-1">
                        <?php
                        $grupos_modelo = ['Gratuitos' => [], 'Baratos' => [], 'Premium' => []];
                        foreach ($modelos as $id => $m) $grupos_modelo[$m['grupo']][$id] = $m;
                        foreach ($grupos_modelo as $grupo_nome => $grupo_modelos): ?>
                        <p class="text-xs font-semibold text-gray-400 mt-3 mb-1"><?= $grupo_nome ?></p>
                        <?php foreach ($grupo_modelos as $model_id => $m):
                            $ativo = $or_model === $model_id;
                            $is_free = str_contains($model_id, ':free'); ?>
                        <label class="flex items-center gap-3 p-3 border rounded-lg cursor-pointer transition
                            <?= $ativo ? 'border-emerald-400 bg-emerald-50' : 'border-gray-200 hover:border-gray-300 hover:bg-gray-50' ?>">
                            <input type="radio" name="openrouter_model" value="<?= $model_id ?>"
                                <?= $ativo ? 'checked' : '' ?> class="accent-emerald-600">
                            <span class="flex-1 text-sm text-gray-700"><?= $m['label'] ?></span>
                            <span class="text-xs font-semibold px-2 py-0.5 rounded <?= $is_free ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' ?>"><?= $m['badge'] ?></span>
                        </label>
                        <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5E. Agendamento -->
        <div class="p-6">
            <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-4">Agendamento Automático</h3>

            <label class="flex items-center justify-between p-4 border rounded-xl cursor-pointer mb-4
                <?= $bot_ativo ? 'border-emerald-400 bg-emerald-50' : 'border-gray-200 bg-gray-50' ?>">
                <div>
                    <p class="text-sm font-semibold text-gray-800">Rodar bot automaticamente</p>
                    <p class="text-xs text-gray-500 mt-0.5">
                        <?php if ($bot_ativo && $bot_ultimo_run): ?>
                            Último run: <strong><?= date('d/m H:i', strtotime($bot_ultimo_run)) ?></strong>
                            <?php if ($bot_proximo_run): ?> · Próximo: <strong><?= $bot_proximo_run ?></strong><?php endif; ?>
                        <?php elseif ($bot_ativo): ?>
                            Ativo — aguardando primeiro ciclo
                        <?php else: ?>
                            Desativado — bot só roda manualmente
                        <?php endif; ?>
                    </p>
                </div>
                <div class="relative">
                    <input type="checkbox" name="bot_ativo" id="bot_ativo" value="1" <?= $bot_ativo ? 'checked' : '' ?>
                        onchange="toggleBotAtivo(this.checked)" class="sr-only">
                    <div class="w-11 h-6 rounded-full transition-colors <?= $bot_ativo ? 'bg-emerald-500' : 'bg-gray-300' ?>"
                         id="track-bot-ativo">
                        <div class="absolute top-1 w-4 h-4 bg-white rounded-full shadow transition-transform <?= $bot_ativo ? 'translate-x-6' : 'translate-x-1' ?>"
                             id="thumb-bot-ativo"></div>
                    </div>
                </div>
            </label>

            <div>
                <label class="label">Intervalo entre execuções</label>
                <div class="flex flex-wrap gap-2 mt-1">
                    <?php foreach ([1=>'1h',2=>'2h',3=>'3h',6=>'6h',12=>'12h',24=>'24h'] as $h => $label): ?>
                        <label class="flex items-center gap-2 px-3 py-2 border rounded-lg cursor-pointer text-sm transition
                            <?= (int)$bot_intervalo === $h ? 'border-emerald-400 bg-emerald-50 font-semibold text-emerald-700' : 'border-gray-200 hover:border-gray-300 text-gray-700' ?>">
                            <input type="radio" name="bot_intervalo_horas" value="<?= $h ?>"
                                <?= (int)$bot_intervalo === $h ? 'checked' : '' ?> class="accent-emerald-600">
                            <?= $label ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="text-xs text-gray-400 mt-2">O cron verifica a cada 30 min e dispara quando o intervalo for atingido.</p>
            </div>

            <div class="flex items-center gap-3 mt-4 pt-4 border-t border-gray-100">
                <button type="button" onclick="testarCron(false)"
                    class="flex items-center gap-2 px-4 py-2 border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-sm font-medium rounded-lg transition">
                    <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    Simular
                </button>
                <button type="button" onclick="testarCron(true)"
                    class="flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    Forçar Agora
                </button>
                <span class="text-xs text-gray-400">Simular mostra o que faria. Forçar ignora o intervalo e dispara.</span>
            </div>
            <div id="cron-result" class="hidden mt-3 bg-gray-900 rounded-lg p-3">
                <pre id="cron-result-text" class="text-xs text-emerald-400 font-mono whitespace-pre-wrap"></pre>
            </div>
        </div>

        <!-- 5F. Portal público -->
        <div class="p-6">
            <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-4">Banner do Portal Público</h3>
            <div class="flex items-center justify-between mb-4">
                <p class="text-xs text-gray-500">Texto exibido no topo de <a href="<?= BASE ?>/portal" target="_blank" class="text-emerald-600 hover:underline">/portal</a></p>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="portal_banner_ativo" id="portal_banner_ativo" value="1" <?= $portal_banner_ativo ? 'checked' : '' ?> class="sr-only peer">
                    <div class="w-10 h-5 rounded-full transition-colors peer-checked:bg-emerald-500 bg-gray-300
                        after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-transform peer-checked:after:translate-x-5"></div>
                </label>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="label">Título</label>
                    <input type="text" name="portal_banner_titulo"
                        value="<?= htmlspecialchars($portal_banner_titulo, ENT_QUOTES, 'UTF-8') ?>"
                        class="input" placeholder="Melhores Ofertas de Moda Feminina">
                </div>
                <div>
                    <label class="label">Subtítulo</label>
                    <input type="text" name="portal_banner_subtitulo"
                        value="<?= htmlspecialchars($portal_banner_subtitulo, ENT_QUOTES, 'UTF-8') ?>"
                        class="input" placeholder="Roupas e acessórios com descontos todo dia">
                </div>
            </div>
        </div>

        <!-- 5G. Links do portal -->
        <div class="p-6">
            <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-4">Links da Tela Inicial</h3>
            <p class="text-xs text-gray-500 mb-4">Edite os botões sociais exibidos no cabeçalho e no rodapé do portal. Deixe a URL vazia para ocultar uma linha.</p>
            <div class="space-y-3">
                <?php foreach (array_slice($portalSocialLinks, 0, 8) as $link):
                    $iconAtual = $link['icon'] ?? 'link';
                ?>
                <div class="grid grid-cols-1 md:grid-cols-[160px_1fr_150px] gap-3">
                    <div>
                        <label class="label">Texto</label>
                        <input type="text" name="portal_link_label[]"
                            value="<?= htmlspecialchars($link['label'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            class="input" placeholder="Instagram">
                    </div>
                    <div>
                        <label class="label">URL</label>
                        <input type="url" name="portal_link_url[]"
                            value="<?= htmlspecialchars($link['url'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            class="input" placeholder="https://...">
                    </div>
                    <div>
                        <label class="label">Ícone</label>
                        <select name="portal_link_icon[]" class="input">
                            <?php foreach ($portalIconOptions as $value => $label): ?>
                            <option value="<?= $value ?>" <?= $iconAtual === $value ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="px-6 py-4 bg-gray-50">
            <button type="submit" name="salvar_bot" class="btn-primary">Salvar Bot & Automação</button>
        </div>
    </form>
</div>


<!-- ══════════════════════════════════════════════════════════════════════════
     6. LOGO & VISUAL
     ═══════════════════════════════════════════════════════════════════════ -->
<p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-1">Visual</p>

<div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
    <?php cfgHeader(
        'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
        'Logo do Sistema', 'Exibido na barra lateral e no portal'
    ); ?>
    <div class="p-6">
        <div class="flex items-center gap-6">
            <div class="w-20 h-20 rounded-xl border border-gray-200 bg-gray-50 flex items-center justify-center overflow-hidden flex-shrink-0" id="logo-preview-container">
                <?php if ($tem_logo_sistema): ?>
                    <img src="<?= htmlspecialchars($system_logo_url) ?>" alt="Logo" class="w-full h-full object-contain" id="logo-preview-img">
                <?php else: ?>
                    <div class="w-full h-full bg-emerald-600 flex items-center justify-center text-white font-black text-3xl" id="logo-preview-fallback">V</div>
                <?php endif; ?>
            </div>
            <div class="flex-1">
                <input type="file" id="logo-input" accept="image/png, image/jpeg, image/webp, image/svg+xml" class="hidden" onchange="previewLogo(this)">
                <div class="flex items-center gap-3 mb-2">
                    <label for="logo-input" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium px-4 py-2 rounded-lg cursor-pointer transition">
                        Escolher imagem...
                    </label>
                    <button type="button" id="btn-salvar-logo" onclick="uploadLogo()" class="btn-primary py-2 hidden">
                        Salvar Logo
                    </button>
                </div>
                <p class="text-xs text-gray-500 mb-1">Formatos: JPG, PNG, WebP, SVG · Máx. 2MB</p>
                <p id="logo-upload-msg" class="text-xs font-semibold hidden"></p>
            </div>
        </div>
    </div>
</div>

</div><!-- /max-w-2xl -->

<script>
function conectarML() {
    let raw  = document.getElementById('ml-code-input').value.trim();
    const msg = document.getElementById('ml-connect-msg');
    const btn = document.getElementById('btn-ml-connect');
    if (!raw) { alert('Cole o código ou a URL completa primeiro!'); return; }
    let code = raw;
    if (raw.includes('code=')) {
        const match = raw.match(/[?&]code=([^&]+)/);
        code = match ? match[1] : raw;
    }
    btn.disabled    = true;
    btn.textContent = 'Conectando...';
    msg.className   = 'text-xs mt-2 text-gray-500';
    msg.textContent = '⏳ Trocando código por token no ML...';
    fetch(BASE + '/api/ml_auth.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({code})
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled    = false;
        btn.textContent = 'Conectar';
        if (data.ok) {
            msg.className   = 'text-xs mt-2 text-emerald-700 font-semibold';
            msg.textContent = '✅ ' + data.message;
            setTimeout(() => location.reload(), 2000);
        } else {
            msg.className   = 'text-xs mt-2 text-red-600';
            msg.textContent = '❌ ' + data.error;
        }
    })
    .catch(() => {
        btn.disabled    = false;
        btn.textContent = 'Conectar';
        msg.className   = 'text-xs mt-2 text-red-600';
        msg.textContent = '❌ Erro de rede. Tente novamente.';
    });
}

function renovarToken() {
    const btn = document.getElementById('btn-ml-refresh');
    if (btn) { btn.disabled = true; btn.textContent = 'Renovando...'; }
    fetch(BASE + '/api/ml_refresh.php', { method: 'POST' })
        .then(r => r.json())
        .then(data => {
            if (data.ok) {
                alert('✅ ' + data.message);
                location.reload();
            } else {
                alert('❌ ' + data.error);
                if (btn) { btn.disabled = false; btn.textContent = 'Renovar Token Agora'; }
            }
        })
        .catch(() => {
            alert('❌ Erro de rede ao tentar renovar o token.');
            if (btn) { btn.disabled = false; btn.textContent = 'Renovar Token Agora'; }
        });
}

function toggleIA(on) {
    document.getElementById('bloco-ia').classList.toggle('hidden', !on);
    document.getElementById('bloco-template').classList.toggle('hidden', on);
    const track = document.getElementById('toggle-track');
    const thumb = document.getElementById('toggle-thumb');
    track.className = `w-11 h-6 rounded-full transition-colors ${on ? 'bg-emerald-500' : 'bg-gray-300'}`;
    thumb.className = `absolute top-1 w-4 h-4 bg-white rounded-full shadow transition-transform ${on ? 'translate-x-6' : 'translate-x-1'}`;
}

function testarIA() {
    const box = document.getElementById('ia-test-result');
    box.className = 'mt-2 p-3 rounded-lg text-xs font-medium bg-gray-100 text-gray-600';
    box.classList.remove('hidden');
    box.textContent = '⏳ Testando conexão com a IA...';
    fetch(BASE + '/api/testar_ia.php', {method: 'POST'})
        .then(r => r.json())
        .then(data => {
            if (data.ok) {
                box.className = 'mt-2 p-3 rounded-lg text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200';
                box.textContent = `✅ ${data.message}  (modelo: ${data.modelo})`;
            } else {
                box.className = 'mt-2 p-3 rounded-lg text-xs font-medium bg-red-50 text-red-700 border border-red-200';
                box.textContent = '❌ ' + (data.error || 'Erro desconhecido');
            }
        })
        .catch(() => {
            box.className = 'mt-2 p-3 rounded-lg text-xs font-medium bg-red-50 text-red-700 border border-red-200';
            box.textContent = '❌ Erro de rede ao testar IA.';
        });
}

function testarCron(force) {
    const box = document.getElementById('cron-result');
    const pre = document.getElementById('cron-result-text');
    box.classList.remove('hidden');
    pre.textContent = force ? 'Forçando execução...' : 'Simulando cron...';
    fetch(BASE + '/api/cron_test.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({force})
    })
    .then(r => r.json())
    .then(data => { pre.textContent = data.linhas.join('\n'); })
    .catch(() => { pre.textContent = '❌ Erro de rede.'; });
}

// ── QR Code / Reconectar ─────────────────────────────────────────────────────
let _qrPollTimer = null, _qrRefreshTimer = null;

function mostrarTela(id) {
    ['confirmar','loading','qrcode','ok','erro'].forEach(t =>
        document.getElementById('qr-tela-' + t).classList.add('hidden')
    );
    document.getElementById('qr-tela-' + id).classList.remove('hidden');
}
function abrirModalReconectar() {
    mostrarTela('confirmar');
    document.getElementById('modal-reconectar').classList.remove('hidden');
}
function fecharModalReconectar() {
    clearTimeout(_qrPollTimer); clearTimeout(_qrRefreshTimer);
    _qrPollTimer = _qrRefreshTimer = null;
    document.getElementById('modal-reconectar').classList.add('hidden');
}
function qrPost(action) {
    return fetch(BASE + '/api/whatsapp_reconectar.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('input[name=csrf_token]')?.value ?? ''
        },
        body: JSON.stringify({action})
    }).then(r => r.json());
}
async function executarLogout() {
    mostrarTela('loading');
    document.getElementById('qr-loading-msg').textContent = 'Desconectando número atual...';
    try {
        const r = await qrPost('logout');
        if (!r.ok) { mostrarErro(r.error); return; }
        await iniciarQRFlow();
    } catch(e) { mostrarErro('Erro de rede ao desconectar.'); }
}
async function iniciarQRFlow() {
    clearTimeout(_qrPollTimer); clearTimeout(_qrRefreshTimer);
    mostrarTela('loading');
    document.getElementById('qr-loading-msg').textContent = 'Gerando QR code...';
    try {
        const r = await qrPost('qrcode');
        if (r.connected) { mostrarTela('ok'); return; }
        if (!r.ok) { mostrarErro(r.error); return; }
        document.getElementById('qr-img').src = r.base64;
        mostrarTela('qrcode');
        iniciarPolling(); agendarRefreshQR();
    } catch(e) { mostrarErro('Erro de rede ao gerar QR.'); }
}
function iniciarPolling() {
    _qrPollTimer = setTimeout(async () => {
        try {
            const r = await qrPost('status');
            if (r.ok && r.state === 'open') { clearTimeout(_qrRefreshTimer); mostrarTela('ok'); }
            else iniciarPolling();
        } catch(e) { iniciarPolling(); }
    }, 3000);
}
function agendarRefreshQR(segundos = 30) {
    let restante = segundos;
    const tick = () => {
        if (document.getElementById('qr-tela-qrcode').classList.contains('hidden')) return;
        restante--;
        const el = document.getElementById('qr-timer');
        if (el) el.textContent = restante > 0 ? `QR code expira em ${restante}s` : 'Atualizando...';
        if (restante <= 0) { iniciarQRFlow(); return; }
        _qrRefreshTimer = setTimeout(tick, 1000);
    };
    _qrRefreshTimer = setTimeout(tick, 1000);
}
function mostrarErro(msg) {
    document.getElementById('qr-erro-msg').textContent = msg;
    mostrarTela('erro');
}
document.getElementById('modal-reconectar').addEventListener('click', function(e) {
    if (e.target === this) fecharModalReconectar();
});

// ── Toggles ──────────────────────────────────────────────────────────────────
function toggleShopeeAtivo(on) {
    const label = document.getElementById('shopee_ativo').closest('label');
    const track = document.getElementById('track-shopee-ativo');
    const thumb = document.getElementById('thumb-shopee-ativo');
    label.className = (on
        ? 'flex items-center justify-between p-4 border rounded-xl cursor-pointer border-orange-400 bg-orange-50'
        : 'flex items-center justify-between p-4 border rounded-xl cursor-pointer border-gray-200 bg-gray-50');
    track.className = `w-11 h-6 rounded-full transition-colors ${on ? 'bg-orange-500' : 'bg-gray-300'}`;
    thumb.className = `absolute top-1 w-4 h-4 bg-white rounded-full shadow transition-transform ${on ? 'translate-x-6' : 'translate-x-1'}`;
}
function toggleBotAtivo(on) {
    const label = document.getElementById('bot_ativo').closest('label');
    const track = document.getElementById('track-bot-ativo');
    const thumb = document.getElementById('thumb-bot-ativo');
    label.className = (on
        ? 'flex items-center justify-between p-4 border rounded-xl cursor-pointer mb-4 border-emerald-400 bg-emerald-50'
        : 'flex items-center justify-between p-4 border rounded-xl cursor-pointer mb-4 border-gray-200 bg-gray-50');
    track.className = `w-11 h-6 rounded-full transition-colors ${on ? 'bg-emerald-500' : 'bg-gray-300'}`;
    thumb.className = `absolute top-1 w-4 h-4 bg-white rounded-full shadow transition-transform ${on ? 'translate-x-6' : 'translate-x-1'}`;
}

// ── Logo upload ───────────────────────────────────────────────────────────────
let selectedLogoFile = null;
function previewLogo(input) {
    const file = input.files[0];
    if (!file) return;
    selectedLogoFile = file;
    document.getElementById('btn-salvar-logo').classList.remove('hidden');
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('logo-preview-container').innerHTML =
            `<img src="${e.target.result}" alt="Preview" class="w-full h-full object-contain">`;
    };
    reader.readAsDataURL(file);
}
async function uploadLogo() {
    if (!selectedLogoFile) return;
    const btn = document.getElementById('btn-salvar-logo');
    const msg = document.getElementById('logo-upload-msg');
    btn.disabled = true; btn.textContent = 'Salvando...';
    msg.classList.remove('hidden','text-emerald-600','text-red-600');
    msg.classList.add('text-gray-500');
    msg.textContent = '⏳ Fazendo upload...';
    const formData = new FormData();
    formData.append('logo', selectedLogoFile);
    try {
        const res  = await fetch(BASE + '/api/upload_logo.php', {method:'POST', body:formData});
        const data = await res.json();
        if (data.ok) {
            msg.classList.replace('text-gray-500','text-emerald-600');
            msg.textContent = '✅ Logo atualizado!';
            btn.classList.add('hidden');
            setTimeout(() => location.reload(), 1000);
        } else {
            msg.classList.replace('text-gray-500','text-red-600');
            msg.textContent = '❌ ' + (data.error || 'Erro no upload');
            btn.disabled = false; btn.textContent = 'Salvar Logo';
        }
    } catch(e) {
        msg.classList.replace('text-gray-500','text-red-600');
        msg.textContent = '❌ Erro de rede.';
        btn.disabled = false; btn.textContent = 'Salvar Logo';
    }
}
</script>

<?php layoutEnd(); ?>
