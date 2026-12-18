<?php
require __DIR__ . '/inc/bootstrap.php';

$cfg = get_config();
$action = $_POST['action'] ?? ($_GET['action'] ?? '');

if (empty($cfg['fallback']['pow_enabled'])) {
    json_out(['ok' => false, 'msg' => '工作量验证未开启']);
}

$difficulty = max(0, (int)$cfg['fallback']['pow_difficulty']);

if ($action === 'make') {
    $challenge = bin2hex(random_bytes(16));
    $_SESSION['pow'] = [
        'challenge' => $challenge,
        'difficulty' => $difficulty,
        'used' => false,
        'time' => time()
    ];
    json_out(['ok' => true, 'challenge' => $challenge, 'difficulty' => $difficulty]);
}

if ($action === 'check') {
    $p = $_SESSION['pow'] ?? null;
    $challenge = trim((string)($_POST['challenge'] ?? ''));
    $nonce = trim((string)($_POST['nonce'] ?? ''));
    if (!$p || $p['used'] || $challenge !== $p['challenge'] || time() - $p['time'] > 600) {
        json_out(['ok' => false, 'msg' => '挑战已失效，请刷新重试']);
    }
    if ($nonce === '' || strlen($nonce) > 32 || !preg_match('/^[A-Za-z0-9_\-]+$/', $nonce)) {
        json_out(['ok' => false, 'msg' => '提交数据不合法']);
    }
    $hash = hash('sha256', $challenge . $nonce);
    $prefix = str_repeat('0', $p['difficulty']);
    if (strncmp($hash, $prefix, $p['difficulty']) === 0) {
        $_SESSION['pow']['used'] = true;
        $_SESSION['gate_verified'] = true;
        json_out(['ok' => true, 'hash' => $hash]);
    }
    json_out(['ok' => false, 'msg' => '工作量证明校验失败']);
}

http_response_code(400);
json_out(['ok' => false, 'msg' => '未知操作']);
