<?php
/**
 * ALTCHA open-source CAPTCHA endpoint.
 *
 * The browser widget fetches a signed challenge from here and returns its
 * solution to action=verify. Everything runs on this host: no account, API
 * key, tracking service or external request is involved.
 */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/lib/altcha/autoload.php';

use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\ChallengeOptions;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

function altcha_out($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function altcha_prune() {
    $now = time();
    if (empty($_SESSION['altcha_issued']) || !is_array($_SESSION['altcha_issued'])) {
        $_SESSION['altcha_issued'] = [];
        return;
    }
    foreach ($_SESSION['altcha_issued'] as $sig => $item) {
        if (empty($item['expires']) || $item['expires'] < $now || !empty($item['used'])) {
            unset($_SESSION['altcha_issued'][$sig]);
        }
    }
    if (count($_SESSION['altcha_issued']) > 20) {
        $_SESSION['altcha_issued'] = array_slice($_SESSION['altcha_issued'], -20, null, true);
    }
}

$cfg = get_config();
$enabled = !empty($cfg['fallback']['altcha_enabled']) && altcha_available();
$secret = (string)$cfg['fallback']['altcha_secret'];
$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : 'challenge');

if (!$enabled) {
    altcha_out(['error' => 'ALTCHA 验证未启用'], 503);
}

altcha_prune();

if ($action === 'probe') {
    altcha_out(['ok' => true]);
}

if ($action === 'challenge') {
    if (!empty($_SESSION['altcha_rate']) && $_SESSION['altcha_rate']['count'] > 80 && time() - $_SESSION['altcha_rate']['time'] < 60) {
        altcha_out(['error' => '请求过于频繁，请稍候重试'], 429);
    }
    $_SESSION['altcha_rate'] = [
        'count' => empty($_SESSION['altcha_rate']['count']) ? 1 : $_SESSION['altcha_rate']['count'] + 1,
        'time' => empty($_SESSION['altcha_rate']['time']) ? time() : $_SESSION['altcha_rate']['time']
    ];

    try {
        $challenge = Altcha::createChallenge(new ChallengeOptions([
            'hmacKey' => $secret,
            'maxNumber' => 60000,
            'saltLength' => 16,
            'params' => ['expires' => time() + 300]
        ]));
        $expires = time() + 300;
        $_SESSION['altcha_issued'][$challenge->signature] = [
            'expires' => $expires,
            'used' => false
        ];
        altcha_out($challenge);
    } catch (Throwable $e) {
        altcha_out(['error' => '验证挑战生成失败'], 500);
    }
}

if ($action === 'verify') {
    if (empty($_SESSION['altcha_attempt'])) {
        $_SESSION['altcha_attempt'] = ['count' => 0, 'time' => time()];
    }
    if (time() - $_SESSION['altcha_attempt']['time'] > 300) {
        $_SESSION['altcha_attempt'] = ['count' => 0, 'time' => time()];
    }
    $_SESSION['altcha_attempt']['count']++;
    if ($_SESSION['altcha_attempt']['count'] > 15) {
        altcha_out(['ok' => false, 'msg' => '验证尝试过多，请稍后重试'], 429);
    }

    $payload = isset($_POST['altcha']) ? (string)$_POST['altcha'] : '';
    if ($payload === '' || strlen($payload) > 8192) {
        altcha_out(['ok' => false, 'msg' => '验证数据为空'], 400);
    }

    $decoded = json_decode(base64_decode($payload), true);
    $signature = is_array($decoded) && isset($decoded['signature']) ? (string)$decoded['signature'] : '';
    $issued = $signature !== '' && isset($_SESSION['altcha_issued'][$signature]) ? $_SESSION['altcha_issued'][$signature] : null;

    if (!$issued || !empty($issued['used']) || $issued['expires'] < time()) {
        altcha_out(['ok' => false, 'msg' => '验证已失效，请重新验证'], 400);
    }

    $valid = false;
    try {
        $valid = Altcha::verifySolution($payload, $secret, true);
    } catch (Throwable $e) {
        $valid = false;
    }

    if (!$valid) {
        altcha_out(['ok' => false, 'msg' => '人机验证未通过，请重试'], 400);
    }

    // Single use: the challenge cannot be redeemed again from this session.
    $_SESSION['altcha_issued'][$signature]['used'] = true;
    unset($_SESSION['altcha_issued'][$signature]);
    $_SESSION['gate_verified'] = true;
    altcha_out(['ok' => true]);
}

altcha_out(['error' => '未知操作'], 400);
