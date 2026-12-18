<?php
/**
 * GoCaptcha open-source slide captcha endpoint (Apache-2.0 backend).
 *
 * It is the third fallback in the chain: Geetest -> ALTCHA -> GoCaptcha -> PoW.
 * The answer stays in the PHP session and each challenge is single-use.
 */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/lib/gocaptcha/autoload.php';

use Phgors\GoCaptcha\Assets\DefaultAssets;
use Phgors\GoCaptcha\Base\RangeVal;
use Phgors\GoCaptcha\Base\Size;
use Phgors\GoCaptcha\Slide\SlideOptions;
use Phgors\GoCaptcha\Slide\GraphImage;
use Phgors\GoCaptcha\Slide\SlideBuilder;
use Phgors\GoCaptcha\Slide\SlideValidator;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

function gc_out($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$cfg = get_config();
$enabled = !empty($cfg['fallback']['gocaptcha_enabled']) && gocaptcha_available();
if (!$enabled) {
    gc_out(['ok' => false, 'msg' => 'GoCaptcha 验证未启用'], 503);
}

$action = isset($_POST['action']) ? (string)$_POST['action'] : (isset($_GET['action']) ? (string)$_GET['action'] : '');
if ($action === 'make') {
    // Lightweight abuse guard; normal visitors request one or two challenges.
    if (empty($_SESSION['gocaptcha_rate'])) {
        $_SESSION['gocaptcha_rate'] = ['count' => 0, 'time' => time()];
    }
    if (time() - $_SESSION['gocaptcha_rate']['time'] > 60) {
        $_SESSION['gocaptcha_rate'] = ['count' => 0, 'time' => time()];
    }
    $_SESSION['gocaptcha_rate']['count']++;
    if ($_SESSION['gocaptcha_rate']['count'] > 30) {
        gc_out(['ok' => false, 'msg' => '请求过于频繁，请稍候重试'], 429);
    }

    try {
        $graphs = array_map(function ($dir) {
            return new GraphImage($dir . '/overlay.png', $dir . '/mask.png', $dir . '/shadow.png');
        }, DefaultAssets::tileSets());
        if (!$graphs) {
            gc_out(['ok' => false, 'msg' => '滑动验证素材缺失，请使用 PoW'], 500);
        }
        $options = (new SlideOptions())
            ->withImageSize(new Size(260, 190))
            ->withRangeGraphSize(new RangeVal(44, 56));
        $captcha = SlideBuilder::make()
            ->setOptions($options)
            ->setBackgrounds(DefaultAssets::backgrounds())
            ->setGraphs($graphs)
            ->build();
        $data = $captcha->generate();
        $block = $data->getBlock();
        $token = bin2hex(random_bytes(16));
        $_SESSION['gocaptcha'] = [
            'token' => $token,
            'block' => $block->toArray(),
            'time' => time(),
            'used' => false
        ];
        gc_out([
            'ok' => true,
            'token' => $token,
            'image' => $data->getMasterImage()->toBase64(),
            'thumb' => $data->getTileImage()->toBase64(),
            'thumbX' => 0,
            'thumbY' => $block->getY(),
            'thumbWidth' => $block->getWidth(),
            'thumbHeight' => $block->getHeight(),
            'width' => 260,
            'height' => 190
        ]);
    } catch (Throwable $e) {
        gc_out(['ok' => false, 'msg' => '滑动验证生成失败，请使用 PoW'], 500);
    }
}

if ($action === 'check') {
    $cap = isset($_SESSION['gocaptcha']) && is_array($_SESSION['gocaptcha']) ? $_SESSION['gocaptcha'] : null;
    $token = isset($_POST['token']) ? trim((string)$_POST['token']) : '';
    $x = isset($_POST['x']) ? (int)$_POST['x'] : -1;
    $y = isset($_POST['y']) ? (int)$_POST['y'] : -1;
    if (!$cap || !empty($cap['used']) || $token === '' || !hash_equals((string)$cap['token'], $token) || time() - (int)$cap['time'] > 300) {
        unset($_SESSION['gocaptcha']);
        gc_out(['ok' => false, 'msg' => '验证已失效，请重新尝试'], 400);
    }
    if ($x < 0 || $x > 260 || $y < 0 || $y > 190) {
        gc_out(['ok' => false, 'msg' => '滑动位置无效，请重试'], 400);
    }
    $valid = false;
    try {
        $valid = SlideValidator::validate($cap['block'], $x, $y, 5);
    } catch (Throwable $e) {
        $valid = false;
    }
    if (!$valid) {
        $_SESSION['gocaptcha']['used'] = true;
        unset($_SESSION['gocaptcha']);
        gc_out(['ok' => false, 'msg' => '拼图位置不正确，已更换题目', 'refresh' => true], 400);
    }
    unset($_SESSION['gocaptcha']);
    $_SESSION['gate_verified'] = true;
    gc_out(['ok' => true]);
}

gc_out(['ok' => false, 'msg' => '未知操作'], 400);
