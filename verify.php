<?php
require __DIR__ . '/inc/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    json_out(['ok' => false, 'msg' => '请求方式不正确']);
}

$cfg = get_config();
if (empty($cfg['geetest']['enabled']) || $cfg['geetest']['captcha_id'] === '' || $cfg['geetest']['captcha_key'] === '') {
    json_out(['ok' => false, 'msg' => '验证服务未开启或未配置完整']);
}

$fields = ['lot_number', 'captcha_output', 'pass_token', 'gen_time'];
$input = [];
foreach ($fields as $f) {
    $input[$f] = trim((string)($_POST[$f] ?? ''));
    if ($input[$f] === '') {
        json_out(['ok' => false, 'msg' => '验证数据不完整，请重试']);
    }
}

$signToken = hash_hmac('sha256', $input['lot_number'], $cfg['geetest']['captcha_key']);
$body = [
    'captcha_id' => $cfg['geetest']['captcha_id'],
    'lot_number' => $input['lot_number'],
    'captcha_output' => $input['captcha_output'],
    'pass_token' => $input['pass_token'],
    'gen_time' => $input['gen_time'],
    'sign_token' => $signToken
];

$resp = http_post_json('https://verify.geetest.com/v4/validate', $body);
$data = json_decode((string)$resp['body'], true);

if (is_array($data) && ($data['result'] ?? '') === 'success') {
    session_regenerate_id(true);
    $_SESSION['gate_verified'] = true;
    json_out(['ok' => true]);
}

json_out(['ok' => false, 'msg' => '验证未通过，请重新尝试']);
