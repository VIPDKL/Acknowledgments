<?php
require __DIR__ . '/inc/bootstrap.php';

$cfg = get_config();
$gateEnabled = (!empty($cfg['geetest']['enabled']) && $cfg['geetest']['captcha_id'] !== '')
    || (!empty($cfg['fallback']['altcha_enabled']) && altcha_available())
    || (!empty($cfg['fallback']['gocaptcha_enabled']) && gocaptcha_available())
    || !empty($cfg['fallback']['pow_enabled']);
$id = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';
$from = isset($_GET['from']) ? max(1, (int)$_GET['from']) : 1;
if ($gateEnabled && empty($_SESSION['gate_verified'])) {
    $target = 'person.php?id=' . rawurlencode($id) . '&from=' . $from;
    header('Location: index.php?next=' . rawurlencode($target), true, 302);
    exit;
}

$member = null;
$groupName = '';
if (preg_match('/^[A-Za-z0-9_-]{1,40}$/', $id)) {
    $thanks = get_thanks();
    foreach ($thanks['members'] as $candidate) {
        if ($candidate['id'] === $id && !empty($candidate['active'])) {
            $member = $candidate;
            break;
        }
    }
    if ($member) {
        foreach ($thanks['groups'] as $group) {
            if ($group['id'] === $member['group']) { $groupName = $group['name']; break; }
        }
    }
}
if (!$member) http_response_code(404);
$display = $cfg['display'];
$profileFields = $member ? array_merge(member_profile_fields($member), $member['custom_fields']) : [];
$backHref = 'index.php' . ($from > 1 ? '?page=' . $from : '');
$pageTitle = $member ? $member['name'] . ' - ' . $cfg['site']['title'] : '成员不存在 - ' . $cfg['site']['title'];
?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="<?= h($cfg['site']['theme']) ?>">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($pageTitle) ?></title>
<!--[if lt IE 9]><script>(function(){var t='main header footer section aside nav article'.split(' ');for(var i=0;i<t.length;i++)document.createElement(t[i]);})();</script><![endif]-->
<link rel="stylesheet" href="assets/app.css?v=10">
<link rel="stylesheet" href="assets/front-theme.css?v=10">
<!--[if lt IE 9]><link rel="stylesheet" href="assets/legacy-ie.css?v=10"><![endif]-->
<style>
:root{--accent:<?= h($cfg['site']['accent']) ?>;--bg-light:<?= h($cfg['site']['bg_light']) ?>;--bg-dark:<?= h($cfg['site']['bg_dark']) ?>}
html.theme-light body{background:<?= h($cfg['site']['bg_light']) ?>;color:#292c28}
html.theme-dark body{background:<?= h($cfg['site']['bg_dark']) ?>;color:#ece9e1}
.card-avatar,.profile-avatar{background:<?= h($cfg['site']['accent']) ?>}
.profile-home,.detail-back{color:<?= h($cfg['site']['accent']) ?>}
</style>
</head>
<body class="detail-body">
<?php if (!empty($cfg['site']['toggle'])): ?>
<button id="themeToggle" class="theme-toggle" type="button" aria-label="切换主题"><span class="icon-sun">深色</span><span class="icon-moon">浅色</span></button>
<?php endif; ?>
<main class="page detail-page">
  <nav class="detail-nav" aria-label="详情导航">
    <a class="detail-back" href="<?= h($backHref) ?>">&larr; 返回鸣谢名单<?= $from > 1 ? '（第 ' . $from . ' 页）' : '' ?></a>
    <span class="detail-section-name">MEMBER PROFILE</span>
  </nav>
<?php if (!$member): ?>
  <section class="profile-empty">
    <p class="profile-kicker">404 / NOT FOUND</p>
    <h1>没有找到这位成员</h1>
    <p>成员可能已被删除、停用，或者链接不完整。</p>
    <a class="profile-home" href="index.php">返回名单首页</a>
  </section>
<?php else: ?>
  <article class="profile">
    <header class="profile-header<?= !empty($display['detail_show_avatar']) ? ' with-avatar' : '' ?>">
      <?php if (!empty($display['detail_show_avatar'])): ?>
      <div class="profile-avatar">
        <?php $avatarUrl = safe_external_url($member['avatar'], false); ?>
        <?php if ($avatarUrl): ?><img src="<?= h($avatarUrl) ?>" alt="<?= h($member['name']) ?>" referrerpolicy="no-referrer">
        <?php else: ?><span><?= h(text_slice($member['name'], 0, 1)) ?></span><?php endif; ?>
      </div>
      <?php endif; ?>
      <div class="profile-heading">
        <p class="profile-kicker">ACKNOWLEDGEMENT / PROFILE</p>
        <h1><?= h($member['name']) ?></h1>
        <?php if ((!empty($display['detail_show_group']) && $groupName) || (!empty($display['detail_show_age']) && $member['age'] !== '')): ?>
        <div class="profile-meta">
          <?php if (!empty($display['detail_show_group']) && $groupName): ?><span><b>分组</b><?= h($groupName) ?></span><?php endif; ?>
          <?php if (!empty($display['detail_show_age']) && $member['age'] !== ''): ?><span><b>年龄</b><?= h($member['age']) ?></span><?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </header>

    <?php if (!empty($display['detail_show_message']) && $member['message'] !== ''): ?>
    <section class="profile-section profile-message">
      <h2>鸣谢留言</h2>
      <p><?= nl2br(h($member['message'])) ?></p>
    </section>
    <?php endif; ?>

    <?php if (!empty($display['detail_show_bio']) && $member['bio'] !== ''): ?>
    <section class="profile-section">
      <h2>人物简介</h2>
      <div class="profile-bio"><?= nl2br(h($member['bio'])) ?></div>
    </section>
    <?php endif; ?>

    <?php if (!empty($display['detail_show_custom']) && !empty($profileFields)): ?>
    <section class="profile-section">
      <h2>资料档案</h2>
      <div class="profile-custom">
      <?php foreach ($profileFields as $custom): ?>
        <?php if (!is_array($custom) || (!isset($custom['label']) && !isset($custom['value']))) continue; ?>
        <div class="profile-custom-row"><span><?= h($custom['label'] ?? '资料') ?></span><div><?= nl2br(h($custom['value'] ?? '')) ?></div></div>
      <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if (!empty($display['detail_show_contact'])):
        $telHref = contact_tel_href($member['phone']);
        $mailHref = contact_email_href($member['email']);
        $smsHref = contact_sms_href($member['sms']);
        if ($telHref !== '' || $mailHref !== '' || $smsHref !== ''): ?>
    <section class="profile-section profile-contact-section">
      <h2>联系方式</h2>
      <div class="profile-contact">
        <?php if ($telHref !== ''): ?><a class="contact-btn contact-tel" href="<?= h($telHref) ?>"><span class="contact-ico" aria-hidden="true">&#9990;</span><span class="contact-txt">拨打电话</span><small><?= h($member['phone']) ?></small></a><?php endif; ?>
        <?php if ($mailHref !== ''): ?><a class="contact-btn contact-mail" href="<?= h($mailHref) ?>"><span class="contact-ico" aria-hidden="true">&#9993;</span><span class="contact-txt">发送邮件</span><small><?= h($member['email']) ?></small></a><?php endif; ?>
        <?php if ($smsHref !== ''): ?><a class="contact-btn contact-sms" href="<?= h($smsHref) ?>"><span class="contact-ico" aria-hidden="true">&#9998;</span><span class="contact-txt">发送短信</span><small><?= h($member['sms']) ?></small></a><?php endif; ?>
      </div>
    </section>
    <?php endif; endif; ?>

    <?php $homeUrl = safe_external_url($member['link']); ?>
    <?php if (!empty($display['detail_show_link']) && $homeUrl): ?>
    <div class="profile-actions"><a class="profile-home" href="<?= h($homeUrl) ?>" target="_blank" rel="noopener noreferrer">访问 TA 的主页 &nearr;</a></div>
    <?php endif; ?>
  </article>
<?php endif; ?>
  <footer class="footer"><?= h($cfg['site']['footer']) ?></footer>
</main>
<script src="assets/compat.js?v=10"></script>
<script src="assets/detail.js?v=10"></script>
</body>
</html>
