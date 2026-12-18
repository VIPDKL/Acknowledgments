<?php
require __DIR__ . '/inc/bootstrap.php';

$cfg = get_config();
$needVerify = !empty($cfg['geetest']['enabled']) && $cfg['geetest']['captcha_id'] !== '';
$useAltcha = !empty($cfg['fallback']['altcha_enabled']) && altcha_available();
$useGocaptcha = !empty($cfg['fallback']['gocaptcha_enabled']) && gocaptcha_available();
$usePow = !empty($cfg['fallback']['pow_enabled']);
$verified = !empty($_SESSION['gate_verified']);
$locked = ($needVerify || $useAltcha || $useGocaptcha || $usePow) && !$verified;
$next = isset($_GET['next']) && is_string($_GET['next']) ? $_GET['next'] : '';
if (!preg_match('/^person\.php\?id=[A-Za-z0-9_-]{1,40}(?:&from=\d{1,6})?$/', $next)) $next = '';
if (!$locked && $next !== '') {
    header('Location: ' . $next, true, 302);
    exit;
}
$payload = null;
$total = 0;
$page = 1;
$pages = 1;
$perPage = (int)$cfg['display']['per_page'];
if (!$locked) {
    $thanks = get_thanks();
    $activeMembers = [];
    foreach ($thanks['members'] as $member) {
        if (!empty($member['active'])) $activeMembers[] = $member;
    }
    $total = count($activeMembers);
    $pages = $perPage > 0 ? max(1, (int)ceil($total / $perPage)) : 1;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $page = max(1, min($pages, $page));
    $offset = $perPage > 0 ? ($page - 1) * $perPage : 0;
    $pageMembers = $perPage > 0 ? array_slice($activeMembers, $offset, $perPage) : $activeMembers;
    $bioLimit = (int)$cfg['display']['bio_limit'];
    foreach ($pageMembers as $i => $member) {
        $bio = (string)$member['bio'];
        $isLong = $cfg['display']['bio_mode'] !== 'full' && $bioLimit > 0 && text_length($bio) > $bioLimit;
        $pageMembers[$i]['bio_long'] = $isLong;
        $pageMembers[$i]['bio_excerpt'] = $isLong ? rtrim(text_slice($bio, 0, $bioLimit)) : $bio;
        $pageMembers[$i]['tag_list'] = member_tags($member['tags']);
        unset($pageMembers[$i]['admin_note']);
        $detailHref = 'person.php?id=' . rawurlencode($member['id']) . '&from=' . $page;
        if ($cfg['display']['bio_mode'] === 'custom') {
            $custom = safe_detail_url($member['detail_url']);
            if ($custom !== '') $detailHref = $custom;
        }
        $pageMembers[$i]['detail_href'] = $detailHref;
        $pageMembers[$i]['detail_external'] = (bool)preg_match('/^https?:\/\//i', $detailHref);
    }
    $payload = [
        'config' => ['site' => $cfg['site'], 'display' => $cfg['display']],
        'thanks' => ['groups' => $thanks['groups'], 'members' => $pageMembers],
        'pagination' => ['total' => $total, 'offset' => $offset, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage]
    ];
}
?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="<?= h($cfg['site']['theme']) ?>">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($cfg['site']['title']) ?></title>
<!--[if lt IE 9]><script>(function(){var t='main header footer section aside nav article'.split(' ');for(var i=0;i<t.length;i++)document.createElement(t[i]);})();</script><![endif]-->
<link rel="stylesheet" href="assets/app.css?v=10">
<link rel="stylesheet" href="assets/front-theme.css?v=10">
<link rel="stylesheet" href="assets/gate-theme.css?v=10">
<?php if ($locked && $useGocaptcha): ?>
<link rel="stylesheet" href="assets/vendor/gocaptcha/gocaptcha.global.css">
<?php endif; ?>
<!--[if lt IE 9]><link rel="stylesheet" href="assets/legacy-ie.css?v=10"><![endif]-->
<style>
:root{
  --accent:<?= h($cfg['site']['accent']) ?>;
  --bg-light:<?= h($cfg['site']['bg_light']) ?>;
  --bg-dark:<?= h($cfg['site']['bg_dark']) ?>;
}
html.theme-light body{background:<?= h($cfg['site']['bg_light']) ?>;color:#292c28}
html.theme-dark body{background:<?= h($cfg['site']['bg_dark']) ?>;color:#ece9e1}
html.theme-dark .card,html.theme-dark .gate-card{background:#1d211f;border-color:#343a36}
html.theme-dark .hero-subtitle,html.theme-dark .card-msg,html.theme-dark .footer{color:#aaa99f}
.card-avatar,.gate-btn{background:<?= h($cfg['site']['accent']) ?>}
.card-tag,.card-link{color:<?= h($cfg['site']['accent']) ?>}
.spot-dot.active{background:<?= h($cfg['site']['accent']) ?>}
</style>
</head>
<body class="<?= $locked ? 'is-locked' : '' ?>">
<?php if (!$locked): ?>
<button id="themeToggle" class="theme-toggle" type="button" aria-label="切换主题" <?= empty($cfg['site']['toggle']) ? 'style="display:none"' : '' ?>>
  <span class="icon-sun">深色</span><span class="icon-moon">浅色</span>
</button>
<main class="page">
  <header class="hero">
    <div class="hero-copy">
      <p class="hero-kicker"><span></span><?= h($cfg['site']['kicker']) ?></p>
      <h1 class="hero-title"><?= h($cfg['site']['title']) ?></h1>
      <p class="hero-subtitle"><?= h($cfg['site']['subtitle']) ?></p>
    </div>
    <?php if (!empty($cfg['site']['show_count'])): ?>
    <div class="hero-meta"><strong id="memberCount"><?= $total ?></strong><span>位鸣谢对象</span><small>每一份支持，皆有回响</small></div>
    <?php endif; ?>
  </header>
  <div id="board" class="board" data-mode="<?= h($cfg['display']['mode']) ?>"
       data-animation="<?= h($cfg['display']['animation']) ?>"
       data-direction="<?= h($cfg['display']['flow_direction']) ?>"
       data-flow-speed="<?= (int)$cfg['display']['flow_speed'] ?>"
       data-spotlight-interval="<?= (int)$cfg['display']['spotlight_interval'] ?>"
       data-card-size="<?= h($cfg['display']['card_size']) ?>"
       data-show-avatar="<?= empty($cfg['display']['show_avatar']) ? '0' : '1' ?>"
       data-show-group="<?= empty($cfg['display']['show_group']) ? '0' : '1' ?>"
       data-show-age="<?= empty($cfg['display']['show_age']) ? '0' : '1' ?>"
       data-show-role="<?= empty($cfg['display']['show_role']) ? '0' : '1' ?>"
       data-show-tags="<?= empty($cfg['display']['show_tags']) ? '0' : '1' ?>"
       data-show-contact="<?= empty($cfg['display']['show_contact']) ? '0' : '1' ?>"
       data-bio-more-text="<?= h($cfg['display']['bio_more_text']) ?>"
       data-show-link="<?= empty($cfg['display']['show_link']) ? '0' : '1' ?>"
       data-show-index="<?= empty($cfg['display']['show_index']) ? '0' : '1' ?>"></div>
  <?php if ($perPage > 0 && $pages > 1): ?>
  <nav class="pagination" aria-label="名单分页">
    <a class="page-link page-prev<?= $page <= 1 ? ' disabled' : '' ?>" href="?page=<?= max(1, $page - 1) ?>"<?= $page <= 1 ? ' aria-disabled="true" tabindex="-1"' : '' ?>>上一页</a>
    <?php foreach (pagination_items($page, $pages) as $pageItem): ?>
      <?php if ($pageItem === '…'): ?><span class="page-ellipsis">…</span>
      <?php else: ?><a class="page-link page-number<?= $pageItem === $page ? ' active' : '' ?>" href="?page=<?= $pageItem ?>"<?= $pageItem === $page ? ' aria-current="page"' : '' ?>><?= $pageItem ?></a><?php endif; ?>
    <?php endforeach; ?>
    <a class="page-link page-next<?= $page >= $pages ? ' disabled' : '' ?>" href="?page=<?= min($pages, $page + 1) ?>"<?= $page >= $pages ? ' aria-disabled="true" tabindex="-1"' : '' ?>>下一页</a>
    <span class="pagination-info">第 <?= $page ?> / <?= $pages ?> 页 · 共 <?= $total ?> 人</span>
  </nav>
  <?php endif; ?>
  <footer class="footer"><?= h($cfg['site']['footer']) ?></footer>
</main>
<script>window.__DATA__ = <?= json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="assets/compat.js?v=10"></script>
<script src="assets/app.js?v=10"></script>
<?php else: ?>
<?php $useGeetest = $needVerify; ?>
<div id="gate" class="gate"
     data-geetest="<?= $useGeetest ? '1' : '0' ?>"
     data-captcha-id="<?= h($cfg['geetest']['captcha_id']) ?>"
     data-altcha="<?= $useAltcha ? '1' : '0' ?>"
     data-gocaptcha="<?= $useGocaptcha ? '1' : '0' ?>"
     data-pow="<?= $usePow ? '1' : '0' ?>"
     data-next="<?= h($next) ?>">
  <div class="gate-card">
    <div class="gate-kicker">PRIVATE DIRECTORY</div>
    <div class="gate-logo"><span></span></div>
    <h2><?= h($cfg['site']['title']) ?></h2>
    <p>请完成安全验证后查看鸣谢名单</p>

    <div class="gate-panel" id="panel-geetest">
      <button id="gateBtn" type="button" class="gate-btn">点击进行在线验证</button>
    </div>

    <div class="gate-panel" id="panel-altcha" hidden>
      <div class="altcha-host" id="altchaHost">
        <altcha-widget id="altchaWidget"
          challenge="altcha.php"
          type="checkbox"
          auto="off"
          name="altcha"
          language="zh-cn"></altcha-widget>
      </div>
      <p class="altcha-note"><span>ALTCHA</span> 开源 · 本地计算 · 无追踪</p>
      <noscript><p class="altcha-noscript">当前浏览器未启用 JavaScript，请使用下方备用验证。</p></noscript>
    </div>

    <div class="gate-panel" id="panel-gocaptcha" hidden>
      <div class="gocaptcha-wrap" id="gocaptchaMount"></div>
      <p class="gocaptcha-note"><span>GoCaptcha</span> 开源 · 本地滑块 · 不访问第三方</p>
      <noscript><p class="altcha-noscript">当前浏览器未启用 JavaScript，请使用下方备用验证。</p></noscript>
    </div>

    <div class="gate-panel" id="panel-pow" hidden>
      <p class="pow-line">计算目标：SHA-256 前 <b id="powDiff">-</b> 位为 0</p>
      <button id="powBtn" type="button" class="gate-btn">开始计算验证</button>
      <p id="powStatus" class="pow-status"></p>
    </div>

    <p id="gateMsg" class="gate-msg"></p>
    <div class="gate-switch">
      <a href="javascript:void(0)" id="switchAltcha" class="gate-link" hidden>开源验证</a>
      <a href="javascript:void(0)" id="switchGocaptcha" class="gate-link" hidden>滑块验证</a>
      <a href="javascript:void(0)" id="switchPow" class="gate-link" hidden>计算验证</a>
      <a href="javascript:void(0)" id="switchOnline" class="gate-link" hidden>在线验证</a>
    </div>
  </div>
</div>
<?php if ($useGeetest): ?>
<script src="https://static.geetest.com/v4/gt4.js"></script>
<?php endif; ?>
<script src="assets/compat.js?v=10"></script>
<script>
(function () {
  var modern = !!(window.customElements && window.Promise && window.fetch);
  if (!modern || !document.createElement) return;
<?php if ($useAltcha): ?>
  document.write('<scr' + 'ipt src="assets/vendor/altcha/altcha.min.js?v=10"><\/scr' + 'ipt>');
  document.write('<scr' + 'ipt src="assets/vendor/altcha/zh-cn.js?v=10"><\/scr' + 'ipt>');
<?php endif; ?>
<?php if ($useGocaptcha): ?>
  document.write('<scr' + 'ipt src="assets/vendor/gocaptcha/gocaptcha.global.js?v=10"><\/scr' + 'ipt>');
<?php endif; ?>
})();
</script>
<script src="assets/gate.js?v=10"></script>
<?php endif; ?>
</body>
</html>
