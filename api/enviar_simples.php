<?php
/**
 * api/enviar_simples.php — Envia oferta via GET (sem AJAX, redireciona de volta)
 */
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/helpers.php';

requireLogin();

set_time_limit(900);
ignore_user_abort(true);

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE . '/fila?erro=ID inválido');
    exit;
}

$db = getDB();
$stmt = $db->prepare("SELECT * FROM ofertas WHERE id = ? AND status != 'rejeitada'");
$stmt->execute([$id]);
$o = $stmt->fetch();

if (!$o) {
    header('Location: ' . BASE . '/fila?erro=Oferta não encontrada');
    exit;
}

$grupos = $db->query("SELECT * FROM grupos WHERE ativo = 1")->fetchAll();
if (empty($grupos)) {
    header('Location: ' . BASE . '/fila?erro=Nenhum grupo ativo');
    exit;
}

$evo_url = rtrim(getConfig('evolution_url'), '/');
$evo_instance = getConfig('evolution_instance');
$evo_apikey = getConfig('evolution_apikey');

if (!$evo_url || !$evo_instance || !$evo_apikey) {
    header('Location: ' . BASE . '/fila?erro=Evolution API não configurada');
    exit;
}

$texto = $o['mensagem_ia'] ?? '';
if (empty($texto)) {
    $template = getConfig('mensagem_padrao') ?: "{EMOJI} *{NOME}*\n\n~~R$ {PRECO_DE}~~ por apenas *R$ {PRECO_POR}* 🏷️ *{DESCONTO}% OFF*\n\n🔗 link de afiliado — comprar por aqui me ajuda sem custo extra pra você\n👉 {LINK}";
    $texto = str_replace(
        ['{EMOJI}', '{NOME}', '{PRECO_DE}', '{PRECO_POR}', '{DESCONTO}', '{LINK}'],
        ['👗', $o['nome'], number_format($o['preco_de'], 2, ',', '.'), number_format($o['preco_por'], 2, ',', '.'), $o['desconto_pct'], '{LINK}'],
        $template
    );
    $db->prepare("UPDATE ofertas SET mensagem_ia=?, status='pronta' WHERE id=? AND status!='enviada'")
       ->execute([$texto, $id]);
}

$texto = str_replace('{LINK}', $o['url_afiliado'], $texto);
$headers = ['Content-Type: application/json', "apikey: $evo_apikey"];
$enviados = 0;

foreach ($grupos as $g) {
    $temImagemLocal = !empty($o['imagem_path']) && file_exists($o['imagem_path']);
    $temImagemUrl   = !empty($o['imagem_url']);
    $url = ($temImagemLocal || $temImagemUrl)
        ? "$evo_url/message/sendMedia/$evo_instance"
        : "$evo_url/message/sendText/$evo_instance";

    if ($temImagemLocal || $temImagemUrl) {
        $payload = [
            'number'    => $g['group_jid'],
            'caption'   => $texto,
            'media'     => $temImagemLocal ? base64_encode(file_get_contents($o['imagem_path'])) : $o['imagem_url'],
            'mediatype' => 'image',
            'mimetype'  => 'image/jpeg',
            'fileName'  => 'oferta.jpg',
        ];
    } else {
        $payload = [
            'number' => $g['group_jid'],
            'text'   => $texto,
        ];
    }
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $resp = curl_exec($ch);
    $curlErr = curl_error($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = json_decode($resp, true) ?: [];
    $ok = ($http >= 200 && $http < 300)
        || isset($data['key'])
        || (($data['status'] ?? '') === 'PENDING');
    
    if ($ok) {
        $enviados++;
        $db->prepare('INSERT INTO historico (link_id, grupo_id, status, mensagem_erro) VALUES (NULL, ?, ?, NULL)')
           ->execute([$g['id'], 'sucesso']);
    } else {
        $erro = $curlErr ?: ($data['message'] ?? $data['error'] ?? $resp ?? "HTTP $http");
        $db->prepare('INSERT INTO historico (link_id, grupo_id, status, mensagem_erro) VALUES (NULL, ?, ?, ?)')
           ->execute([$g['id'], 'erro', substr((string)$erro, 0, 500)]);
    }
}

if ($enviados > 0) {
    $db->prepare("UPDATE ofertas SET status='enviada', enviado_em=datetime('now','localtime') WHERE id=?")->execute([$id]);
    header('Location: ' . BASE . '/fila?msg=Enviada para ' . $enviados . ' grupo(s)');
} else {
    header('Location: ' . BASE . '/fila?erro=Falha ao enviar');
}
exit;
