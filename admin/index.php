<?php
require dirname(__DIR__) . '/inc/bootstrap.php';

if (empty($_SESSION['admin_login'])):
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>后台登录 - 鸣谢系统</title>
<!--[if lt IE 9]><script>(function(){var t='main header footer section aside nav article'.split(' ');for(var i=0;i<t.length;i++)document.createElement(t[i]);})();</script><![endif]-->
<link rel="stylesheet" href="../assets/admin.css?v=10">
<link rel="stylesheet" href="../assets/admin-theme.css?v=10">
<!--[if lt IE 9]><link rel="stylesheet" href="../assets/legacy-ie.css?v=10"><![endif]-->
</head>
<body class="login-body">
<div class="login-box">
  <div class="gate-kicker">ADMINISTRATION</div>
  <div class="login-logo">鸣</div>
  <h2>鸣谢系统后台</h2>
  <p class="login-tip">默认密码 admin123，登录后请立即修改</p>
  <form id="loginForm">
    <input type="hidden" name="action" value="login">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="password" name="password" class="input" placeholder="请输入管理密码" autocomplete="current-password" autofocus>
    <button type="submit" class="btn btn-primary btn-block" id="loginBtn">登 录</button>
    <p class="form-msg" id="loginMsg"></p>
  </form>
  <a class="back-link" href="../index.php">&larr; 返回前台</a>
</div>
<script src="../assets/compat.js?v=10"></script>
<script src="../assets/admin.js?v=10"></script>
</body>
</html>
<?php
exit;
endif;

$cfg = get_config();
$thanks = get_thanks();
$activeCount = 0;
foreach ($thanks['members'] as $member) { if (!empty($member['active'])) { $activeCount++; } }
$recentMembers = array_slice(array_reverse($thanks['members']), 0, 5);
$gateLabel = (!empty($cfg['geetest']['enabled']) && $cfg['geetest']['captcha_id'] !== '') ? '极验 + 三级降级' : (!empty($cfg['fallback']['altcha_enabled']) ? 'ALTCHA · 离线' : (!empty($cfg['fallback']['gocaptcha_enabled']) ? 'GoCaptcha · 离线' : (!empty($cfg['fallback']['pow_enabled']) ? 'PoW · 计算验证' : '未启用')));
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>管理后台 - 鸣谢系统</title>
<!--[if lt IE 9]><script>(function(){var t='main header footer section aside nav article'.split(' ');for(var i=0;i<t.length;i++)document.createElement(t[i]);})();</script><![endif]-->
<link rel="stylesheet" href="../assets/vendor/tabler.min.css?v=1.4.0">
<link rel="stylesheet" href="../assets/admin.css?v=10">
<link rel="stylesheet" href="../assets/admin-theme.css?v=10">
<!--[if lt IE 9]><link rel="stylesheet" href="../assets/legacy-ie.css?v=10"><![endif]-->
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand"><span class="brand-mark">鸣</span><span class="brand-copy">鸣谢管理<small>ACKNOWLEDGEMENT</small></span></div>
    <div class="nav-caption">工作台</div>
    <nav class="nav">
      <a class="nav-item active" data-tab="dashboard"><span class="nav-no">01</span>管理概览</a>
      <a class="nav-item" data-tab="site"><span class="nav-no">02</span>站点设置</a>
      <a class="nav-item" data-tab="geetest"><span class="nav-no">03</span>行为验证</a>
      <a class="nav-item" data-tab="display"><span class="nav-no">04</span>展示效果</a>
      <a class="nav-item" data-tab="members"><span class="nav-no">05</span>名单管理</a>
      <a class="nav-item" data-tab="security"><span class="nav-no">06</span>安全与备份</a>
    </nav>
    <div class="sidebar-foot">
      <a href="../index.php" target="_blank" class="nav-item">查看前台</a>
      <a class="nav-item" id="logoutBtn">退出登录</a>
    </div>
  </aside>
  <div class="main">
    <div class="admin-topbar"><span>内容管理 / <b id="currentSection">管理概览</b></span><a href="../index.php" target="_blank" class="top-preview">打开前台 &nearr;</a></div>
    <section class="tab active" id="tab-dashboard">
      <div class="page-heading"><div><p class="page-kicker">OVERVIEW</p><h2 class="page-title">管理概览</h2><p class="page-desc">名单、展示与访问验证，一切都在这里。</p></div><button class="btn btn-primary" id="quickAddBtn" type="button">添加成员</button></div>
      <div class="stat-grid">
        <div class="stat-card"><span class="stat-label">名单总数</span><strong><?= count($thanks['members']) ?></strong><span class="stat-foot">所有已记录成员</span></div>
        <div class="stat-card"><span class="stat-label">正在展示</span><strong><?= $activeCount ?></strong><span class="stat-foot">前台可见成员</span></div>
        <div class="stat-card"><span class="stat-label">名单分组</span><strong><?= count($thanks['groups']) ?></strong><span class="stat-foot">独立分组</span></div>
        <div class="stat-card"><span class="stat-label">进站验证</span><strong class="stat-text"><?= h($gateLabel) ?></strong><span class="stat-foot">支持离线自动降级</span></div>
      </div>
      <div class="dashboard-grid">
        <div class="card-box">
          <div class="box-heading"><h3 class="box-title">最近添加</h3><a class="text-link" data-goto="members">管理全部</a></div>
          <div class="recent-list">
          <?php if (empty($recentMembers)): ?><p class="hint">还没有成员，点击“添加成员”开始。</p><?php endif; ?>
          <?php foreach ($recentMembers as $rm): ?>
            <div class="recent-row"><span class="recent-avatar"><?= h(function_exists('mb_substr') ? mb_substr($rm['name'], 0, 1, 'UTF-8') : substr($rm['name'], 0, 3)) ?></span><div class="recent-info"><b><?= h($rm['name']) ?></b><span><?= h($rm['message']) ?></span></div><span class="status <?= !empty($rm['active']) ? 'status-on' : 'status-off' ?>"><?= !empty($rm['active']) ? '展示中' : '已停用' ?></span></div>
          <?php endforeach; ?>
          </div>
        </div>
        <div class="card-box quick-panel">
          <h3 class="box-title">快捷操作</h3>
          <a class="quick-link" data-goto="site"><span>编辑站点文案与配色</span><b>&rarr;</b></a>
          <a class="quick-link" data-goto="display"><span>调整名单展示方式</span><b>&rarr;</b></a>
          <a class="quick-link" href="actions.php?action=export"><span>下载完整数据备份</span><b>&darr;</b></a>
          <a class="quick-link" href="../index.php" target="_blank"><span>在新窗口查看前台</span><b>&nearr;</b></a>
        </div>
      </div>
      <div class="card-box preview-card">
        <div class="box-heading"><div><h3 class="box-title">前台预览</h3><p class="hint">预览使用当前已保存的配置；若启用门禁，会先显示验证页。</p></div><button class="btn btn-small" id="refreshPreview" type="button">刷新预览</button></div>
        <iframe class="preview-frame" id="previewFrame" src="../index.php" title="前台实时预览"></iframe>
      </div>
    </section>

    <section class="tab" id="tab-site">
      <h2 class="page-title">站点设置</h2>
      <div class="card-box">
        <form class="settings-form" data-act="save_site">
          <label class="field"><span>站点标题</span><input class="input" name="title" value="<?= h($cfg['site']['title']) ?>"></label>
          <label class="field"><span>眉题 / 英文小标题</span><input class="input" name="kicker" value="<?= h($cfg['site']['kicker']) ?>" placeholder="ACKNOWLEDGEMENT"></label>
          <label class="field"><span>副标题</span><input class="input" name="subtitle" value="<?= h($cfg['site']['subtitle']) ?>"></label>
          <label class="field"><span>页脚文字</span><input class="input" name="footer" value="<?= h($cfg['site']['footer']) ?>"></label>
          <label class="field"><span>默认主题</span>
            <select class="input" name="theme">
              <option value="system" <?= $cfg['site']['theme']==='system'?'selected':'' ?>>跟随浏览器</option>
              <option value="light" <?= $cfg['site']['theme']==='light'?'selected':'' ?>>亮色模式</option>
              <option value="dark" <?= $cfg['site']['theme']==='dark'?'selected':'' ?>>深色模式</option>
            </select>
          </label>
          <label class="field switch-field"><span>显示主题切换按钮</span>
            <input type="checkbox" class="switch" name="toggle" <?= !empty($cfg['site']['toggle'])?'checked':'' ?>></label>
          <label class="field switch-field"><span>在首页显示鸣谢人数</span>
            <input type="checkbox" class="switch" name="show_count" <?= !empty($cfg['site']['show_count'])?'checked':'' ?>></label>
          <label class="field"><span>主题强调色</span><input type="color" class="input color-input" name="accent" value="<?= h($cfg['site']['accent']) ?>"></label>
          <label class="field"><span>亮色背景</span><input type="color" class="input color-input" name="bg_light" value="<?= h($cfg['site']['bg_light']) ?>"></label>
          <label class="field"><span>深色背景</span><input type="color" class="input color-input" name="bg_dark" value="<?= h($cfg['site']['bg_dark']) ?>"></label>
          <div class="form-foot"><button type="submit" class="btn btn-primary">保存设置</button><span class="save-msg"></span></div>
        </form>
      </div>
    </section>

    <section class="tab" id="tab-geetest">
      <h2 class="page-title">极验行为验证（第四代）</h2>
      <div class="card-box">
        <form class="settings-form" data-act="save_geetest">
          <label class="field switch-field"><span>开启进站验证</span>
            <input type="checkbox" class="switch" name="enabled" <?= !empty($cfg['geetest']['enabled'])?'checked':'' ?>></label>
          <label class="field"><span>Captcha ID</span><input class="input" name="captcha_id" placeholder="极验后台获取的验证 ID" value="<?= h($cfg['geetest']['captcha_id']) ?>"></label>
          <label class="field"><span>Captcha Key</span><input class="input" name="captcha_key" placeholder="极验后台获取的验证 Key（用于服务端校验）" value="<?= h($cfg['geetest']['captcha_key']) ?>"></label>
          <p class="hint">在极验官网申请 v4 验证后，将 ID 与 Key 填入此处。关闭开关或留空时前台直接展示。</p>
          <div class="form-foot"><button type="submit" class="btn btn-primary">保存设置</button><span class="save-msg"></span></div>
        </form>
      </div>
      <div class="card-box">
        <h3 class="box-title">离线降级验证（无网络 / 极验加载失败时自动启用）</h3>
        <form class="settings-form" data-act="save_fallback">
          <label class="field switch-field"><span>ALTCHA 开源人机验证（首选离线）</span>
            <input type="checkbox" class="switch" name="altcha_enabled" <?= !empty($cfg['fallback']['altcha_enabled'])?'checked':'' ?>></label>
          <label class="field switch-field"><span>GoCaptcha 开源滑动验证（ALTCHA 不可用时）</span>
            <input type="checkbox" class="switch" name="gocaptcha_enabled" <?= !empty($cfg['fallback']['gocaptcha_enabled'])?'checked':'' ?>></label>
          <label class="field switch-field"><span>工作量证明 PoW（最终兜底）</span>
            <input type="checkbox" class="switch" name="pow_enabled" <?= !empty($cfg['fallback']['pow_enabled'])?'checked':'' ?>></label>
          <label class="field"><span>PoW 难度（前置 0 的个数，可留空，默认 4，0 为最简）</span>
            <input type="number" class="input" name="pow_difficulty" value="<?= (int)$cfg['fallback']['pow_difficulty'] ?>"></label>
          <p class="hint">完整降级顺序：极验在线验证 → ALTCHA（MIT、本地计算）→ GoCaptcha（Apache-2.0 / MIT 前端，本地滑动）→ PoW 计算验证。GoCaptcha 需要 PHP GD 扩展；缺少 GD 时自动跳过并使用 PoW。</p>
          <div class="form-foot"><button type="submit" class="btn btn-primary">保存设置</button><span class="save-msg"></span></div>
        </form>
      </div>
    </section>

    <section class="tab" id="tab-display">
      <h2 class="page-title">展示效果</h2>
      <div class="card-box">
        <form class="settings-form" data-act="save_display">
          <label class="field"><span>展示模式</span>
            <select class="input" name="mode">
              <option value="flow" <?= $cfg['display']['mode']==='flow'?'selected':'' ?>>流动展示（持续滚动）</option>
              <option value="spotlight" <?= $cfg['display']['mode']==='spotlight'?'selected':'' ?>>逐个凸显（轮播聚焦）</option>
              <option value="grid" <?= $cfg['display']['mode']==='grid'?'selected':'' ?>>直接显示（网格排列）</option>
            </select>
          </label>
          <label class="field"><span>入场动画</span>
            <select class="input" name="animation">
              <option value="fade" <?= $cfg['display']['animation']==='fade'?'selected':'' ?>>慢慢淡入</option>
              <option value="zoom" <?= $cfg['display']['animation']==='zoom'?'selected':'' ?>>缩放弹入</option>
              <option value="slide" <?= $cfg['display']['animation']==='slide'?'selected':'' ?>>向上滑入</option>
              <option value="flip" <?= $cfg['display']['animation']==='flip'?'selected':'' ?>>翻转进入</option>
              <option value="blur" <?= $cfg['display']['animation']==='blur'?'selected':'' ?>>模糊渐显</option>
            </select>
          </label>
          <label class="field"><span>流动方向</span>
            <select class="input" name="flow_direction">
              <option value="up" <?= $cfg['display']['flow_direction']==='up'?'selected':'' ?>>向上流动</option>
              <option value="down" <?= $cfg['display']['flow_direction']==='down'?'selected':'' ?>>向下流动</option>
            </select>
          </label>
          <label class="field"><span>流动一轮时长（秒，可留空，默认 40）</span><input type="number" class="input" name="flow_speed" value="<?= (int)$cfg['display']['flow_speed'] ?>"></label>
          <label class="field"><span>凸显切换间隔（秒，可留空，默认 3）</span><input type="number" class="input" name="spotlight_interval" value="<?= (int)$cfg['display']['spotlight_interval'] ?>"></label>
          <label class="field"><span>卡片尺寸</span>
            <select class="input" name="card_size">
              <option value="small" <?= $cfg['display']['card_size']==='small'?'selected':'' ?>>紧凑</option>
              <option value="medium" <?= $cfg['display']['card_size']==='medium'?'selected':'' ?>>标准</option>
              <option value="large" <?= $cfg['display']['card_size']==='large'?'selected':'' ?>>宽大</option>
            </select>
          </label>
          <h3 class="form-subtitle">分页与简介</h3>
          <label class="field"><span>前台每页人数（0 或留空为不分页，无上限）</span><input type="number" class="input" name="per_page" value="<?= (int)$cfg['display']['per_page'] ?>"></label>
          <label class="field"><span>后台名单每页人数（0 或留空为不分页，无上限）</span><input type="number" class="input" name="admin_per_page" value="<?= (int)$cfg['display']['admin_per_page'] ?>"></label>
          <label class="field"><span>长简介展开方式</span>
            <select class="input" name="bio_mode">
              <option value="detail" <?= $cfg['display']['bio_mode']==='detail'?'selected':'' ?>>进入内置详情页 person.php</option>
              <option value="custom" <?= $cfg['display']['bio_mode']==='custom'?'selected':'' ?>>打开成员资料中的自定义详情链接</option>
              <option value="full" <?= $cfg['display']['bio_mode']==='full'?'selected':'' ?>>不跳转，在名单卡片中全部显示</option>
            </select>
          </label>
          <label class="field"><span>简介摘要字数（0 或留空为不截断，无上限）</span><input type="number" class="input" name="bio_limit" value="<?= (int)$cfg['display']['bio_limit'] ?>"></label>
          <label class="field"><span>摘要末尾入口文字（可留空，留空时仅显示箭头）</span><input class="input" name="bio_more_text" value="<?= h($cfg['display']['bio_more_text']) ?>" placeholder="展开简介 / 更多 / 查看简介"></label>
          <p class="hint">自定义跳转模式下，请在每位成员的“自定义详情链接”中填写目标地址；留空时自动使用内置 person.php，避免出现无效按钮。</p>
          <h3 class="form-subtitle">名单卡片字段</h3>
          <label class="field switch-field"><span>显示头像</span><input type="checkbox" class="switch" name="show_avatar" <?= !empty($cfg['display']['show_avatar'])?'checked':'' ?>></label>
          <label class="field switch-field"><span>显示分组标签</span><input type="checkbox" class="switch" name="show_group" <?= !empty($cfg['display']['show_group'])?'checked':'' ?>></label>
          <label class="field switch-field"><span>显示年龄</span><input type="checkbox" class="switch" name="show_age" <?= !empty($cfg['display']['show_age'])?'checked':'' ?>></label>
          <label class="field switch-field"><span>显示身份 / 职务</span><input type="checkbox" class="switch" name="show_role" <?= !empty($cfg['display']['show_role'])?'checked':'' ?>></label>
          <label class="field switch-field"><span>显示成员标签</span><input type="checkbox" class="switch" name="show_tags" <?= !empty($cfg['display']['show_tags'])?'checked':'' ?>></label>
          <label class="field switch-field"><span>显示联系方式按钮（电话 / 邮箱 / 短信）</span><input type="checkbox" class="switch" name="show_contact" <?= !empty($cfg['display']['show_contact'])?'checked':'' ?>></label>
          <label class="field switch-field"><span>显示访问链接</span><input type="checkbox" class="switch" name="show_link" <?= !empty($cfg['display']['show_link'])?'checked':'' ?>></label>
          <label class="field switch-field"><span>显示名录序号</span><input type="checkbox" class="switch" name="show_index" <?= !empty($cfg['display']['show_index'])?'checked':'' ?>></label>
          <h3 class="form-subtitle">独立详情页字段</h3>
          <label class="field switch-field"><span>详情页显示头像</span><input type="checkbox" class="switch" name="detail_show_avatar" <?= !empty($cfg['display']['detail_show_avatar'])?'checked':'' ?>></label>
          <label class="field switch-field"><span>详情页显示分组</span><input type="checkbox" class="switch" name="detail_show_group" <?= !empty($cfg['display']['detail_show_group'])?'checked':'' ?>></label>
          <label class="field switch-field"><span>详情页显示年龄</span><input type="checkbox" class="switch" name="detail_show_age" <?= !empty($cfg['display']['detail_show_age'])?'checked':'' ?>></label>
          <label class="field switch-field"><span>详情页显示鸣谢留言</span><input type="checkbox" class="switch" name="detail_show_message" <?= !empty($cfg['display']['detail_show_message'])?'checked':'' ?>></label>
          <label class="field switch-field"><span>详情页显示完整简介</span><input type="checkbox" class="switch" name="detail_show_bio" <?= !empty($cfg['display']['detail_show_bio'])?'checked':'' ?>></label>
          <label class="field switch-field"><span>详情页显示扩展资料与自定义资料</span><input type="checkbox" class="switch" name="detail_show_custom" <?= !empty($cfg['display']['detail_show_custom'])?'checked':'' ?>></label>
          <label class="field switch-field"><span>详情页显示联系方式（电话 / 邮箱 / 短信）</span><input type="checkbox" class="switch" name="detail_show_contact" <?= !empty($cfg['display']['detail_show_contact'])?'checked':'' ?>></label>
          <label class="field switch-field"><span>详情页显示主页链接</span><input type="checkbox" class="switch" name="detail_show_link" <?= !empty($cfg['display']['detail_show_link'])?'checked':'' ?>></label>
          <div class="form-foot"><button type="submit" class="btn btn-primary">保存设置</button><span class="save-msg"></span></div>
        </form>
      </div>
    </section>

    <section class="tab" id="tab-members">
      <div class="page-heading"><div><p class="page-kicker">DIRECTORY</p><h2 class="page-title">名单管理</h2><p class="page-desc">搜索、排序或暂时停用成员，无需删除原始记录。</p></div></div>
      <div class="card-box">
        <div class="group-bar">
          <div id="groupList" class="group-chips"></div>
          <div class="group-add">
            <input class="input" id="newGroupName" placeholder="新分组名称（可留空）">
            <button type="button" class="btn" id="addGroupBtn">添加分组</button>
          </div>
        </div>
        <div class="toolbar member-toolbar">
          <div><button type="button" class="btn btn-primary" id="addMemberBtn">+ 添加成员</button>
          <button type="button" class="btn btn-danger-ghost" id="deleteGroupBtn">删除当前分组</button></div>
          <label class="search-box"><span>搜索</span><input class="input" id="memberSearch" placeholder="姓名、留言或链接" autocomplete="off"></label>
        </div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>顺序</th><th>姓名</th><th>分组</th><th>状态</th><th>留言</th><th>操作</th></tr></thead>
            <tbody id="memberRows"></tbody>
          </table>
        </div>
        <div class="member-pagination">
          <span id="memberPageInfo" class="page-info"></span>
          <div id="memberPageButtons" class="page-buttons"></div>
        </div>
      </div>
    </section>

    <section class="tab" id="tab-security">
      <h2 class="page-title">安全与备份</h2>
      <div class="card-box">
        <h3 class="box-title">修改管理密码</h3>
        <form class="settings-form" data-act="change_password">
          <label class="field"><span>原密码</span><input type="password" class="input" name="old_password" autocomplete="current-password"></label>
          <label class="field"><span>新密码（可留空，无长度限制；留空将取消密码保护）</span><input type="password" class="input" name="new_password" autocomplete="new-password"></label>
          <div class="form-foot"><button type="submit" class="btn btn-primary">修改密码</button><span class="save-msg"></span></div>
        </form>
      </div>
      <div class="card-box">
        <h3 class="box-title">数据备份与恢复</h3>
        <p class="hint">数据以 .hxxx 文件保存在站点 data 目录，建议定期导出备份。导入会覆盖当前全部数据。</p>
        <div class="toolbar">
          <a class="btn" href="actions.php?action=export" id="exportBtn">导出备份</a>
          <form id="importForm" class="inline-form">
            <input type="hidden" name="action" value="import">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="file" name="file" id="importFile" accept=".json,application/json">
            <button type="submit" class="btn btn-danger-ghost">导入并覆盖</button>
          </form>
        </div>
      </div>
    </section>
  </div>
</div>

<div class="modal" id="memberModal">
  <div class="modal-box">
    <h3 class="box-title" id="modalTitle">添加成员</h3>
    <form id="memberForm">
      <input type="hidden" name="action" value="member_save">
      <input type="hidden" name="id" value="">
      <input type="hidden" name="active_present" value="1">
      <h4 class="form-section-label">基本资料</h4>
      <div class="member-form-grid">
        <label class="field"><span>姓名（可留空）</span><input class="input" name="name" placeholder="留空时前台显示为匿名"></label>
        <label class="field"><span>所属分组</span><select class="input" name="group"></select></label>
        <label class="field"><span>年龄（可留空）</span><input class="input" name="age" placeholder="例如：28 岁 / 2002 年生"></label>
        <label class="field"><span>身份 / 职务</span><input class="input" name="role" placeholder="例如：社区主理人"></label>
        <label class="field"><span>组织 / 团队</span><input class="input" name="organization" placeholder="例如：开源互助社区"></label>
        <label class="field"><span>所在地</span><input class="input" name="location" placeholder="例如：广东"></label>
        <label class="field"><span>鸣谢日期</span><input class="input" name="event_date" placeholder="例如：2026-11 或 2026 年春"></label>
        <label class="field"><span>成员标签</span><input class="input" name="tags" placeholder="用逗号分隔，如：设计,前端,测试"></label>
      </div>
      <h4 class="form-section-label">联系方式（可留空，填写后前台显示对应按钮）</h4>
      <div class="member-form-grid">
        <label class="field"><span>电话（拨打）</span><input class="input" name="phone" placeholder="例如：13800000000"></label>
        <label class="field"><span>邮箱（发送邮件）</span><input class="input" name="email" placeholder="例如：name@example.com"></label>
        <label class="field"><span>短信号码（发送短信）</span><input class="input" name="sms" placeholder="例如：13800000000"></label>
      </div>
      <h4 class="form-section-label">公开内容与链接</h4>
      <label class="field"><span>头像图片 URL</span><input class="input" name="avatar" placeholder="https://..."></label>
      <label class="field"><span>主页链接</span><input class="input" name="link" placeholder="https://..."></label>
      <label class="field"><span>自定义详情链接（用于“自定义跳转”模式）</span><input class="input" name="detail_url" placeholder="person.php?id=m1 或 https://example.com/profile"></label>
      <label class="field"><span>留言 / 简短描述</span><textarea class="input" name="message" rows="3"></textarea></label>
      <label class="field"><span>完整人物简介（支持换行，无字数限制）</span><textarea class="input" name="bio" rows="7" placeholder="输入完整生平、贡献经历或人物介绍；超过摘要字数后，末尾会显示展开入口。"></textarea></label>
      <h4 class="form-section-label">内部管理</h4>
      <label class="field"><span>后台备注（仅管理员可见，不会输出到前台）</span><textarea class="input" name="admin_note" rows="3" placeholder="记录资料来源、维护说明或待核对事项"></textarea></label>
      <div class="custom-fields-head"><span>自定义公开资料字段</span><button type="button" class="btn btn-small" id="addCustomField">+ 添加字段</button></div>
      <p class="hint">可添加“所在地 / 广东”“贡献方向 / 技术支持”等，数量不限；详情页可按总开关统一显示或隐藏。</p>
      <div id="customFields" class="custom-fields"></div>
      <label class="field switch-field"><span>在前台展示此成员</span><input type="checkbox" class="switch" name="active" checked></label>
      <div class="form-foot">
        <button type="button" class="btn" id="modalCancel">取消</button>
        <button type="submit" class="btn btn-primary">保存</button>
      </div>
      <p class="form-msg" id="memberMsg"></p>
    </form>
  </div>
</div>

<div id="toast" class="toast"></div>
<script>window.__ADMIN__ = <?= json_encode(['config'=>$cfg,'thanks'=>$thanks,'csrf'=>csrf_token()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="../assets/compat.js?v=10"></script>
<script src="../assets/admin.js?v=10"></script>
</body>
</html>
