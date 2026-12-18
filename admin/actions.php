<?php
require dirname(__DIR__) . '/inc/bootstrap.php';

function require_admin() {
    if (empty($_SESSION['admin_login'])) {
        json_out(['ok' => false, 'msg' => '请先登录后台']);
    }
}

function value_str($v, $max = 0) {
    if (!is_scalar($v)) return '';
    return trim((string)$v);
}

function post_str($k, $max = 0) {
    return value_str($_POST[$k] ?? '', $max);
}

function action_out($arr) {
    if (!empty($_POST['legacy'])) {
        header('Content-Type: text/html; charset=utf-8');
        echo '<pre>' . h(json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '</pre>';
        exit;
    }
    json_out($arr);
}

$action = $_POST['action'] ?? ($_GET['action'] ?? '');

function valid_color($c) {
    return preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $c) ? $c : null;
}

switch ($action) {
    case 'login':
        check_csrf();
        $cfg = get_config();
        $pwd = (string)($_POST['password'] ?? '');
        if (password_verify($pwd, $cfg['admin']['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_login'] = true;
            json_out(['ok' => true]);
        }
        json_out(['ok' => false, 'msg' => '密码错误，请重试']);

    case 'logout':
        check_csrf();
        $_SESSION = [];
        session_destroy();
        json_out(['ok' => true]);

    case 'save_site':
        require_admin();
        check_csrf();
        $cfg = get_config();
        $theme = in_array($_POST['theme'] ?? '', ['system', 'light', 'dark'], true) ? $_POST['theme'] : 'system';
        $accent = valid_color(post_str('accent', 20));
        $bgLight = valid_color(post_str('bg_light', 20));
        $bgDark = valid_color(post_str('bg_dark', 20));
        $cfg['site'] = [
            'title' => post_str('title', 60),
            'kicker' => post_str('kicker', 50),
            'subtitle' => post_str('subtitle', 160),
            'footer' => post_str('footer', 200),
            'theme' => $theme,
            'toggle' => !empty($_POST['toggle']),
            'show_count' => !empty($_POST['show_count']),
            'accent' => $accent ?: $cfg['site']['accent'],
            'bg_light' => $bgLight ?: $cfg['site']['bg_light'],
            'bg_dark' => $bgDark ?: $cfg['site']['bg_dark']
        ];
        save_data(CONFIG_FILE, $cfg);
        json_out(['ok' => true, 'msg' => '站点设置已保存']);

    case 'save_geetest':
        require_admin();
        check_csrf();
        $cfg = get_config();
        $cfg['geetest'] = [
            'enabled' => !empty($_POST['enabled']),
            'captcha_id' => post_str('captcha_id', 60),
            'captcha_key' => post_str('captcha_key', 120)
        ];
        save_data(CONFIG_FILE, $cfg);
        json_out(['ok' => true, 'msg' => '验证设置已保存']);

    case 'save_fallback':
        require_admin();
        check_csrf();
        $cfg = get_config();
        $rawDiff = $_POST['pow_difficulty'] ?? '';
        $diff = ($rawDiff === '' || $rawDiff === null) ? 4 : (int)$rawDiff;
        if ($diff < 0) $diff = 0;
        $cfg['fallback'] = [
            'altcha_enabled' => !empty($_POST['altcha_enabled']),
            'altcha_secret' => (string)$cfg['fallback']['altcha_secret'],
            'gocaptcha_enabled' => !empty($_POST['gocaptcha_enabled']),
            'pow_enabled' => !empty($_POST['pow_enabled']),
            'pow_difficulty' => $diff
        ];
        save_data(CONFIG_FILE, $cfg);
        json_out(['ok' => true, 'msg' => '离线验证设置已保存']);

    case 'save_display':
        require_admin();
        check_csrf();
        $cfg = get_config();
        $mode = in_array($_POST['mode'] ?? '', ['flow', 'spotlight', 'grid'], true) ? $_POST['mode'] : 'flow';
        $anim = in_array($_POST['animation'] ?? '', ['fade', 'zoom', 'slide', 'flip', 'blur'], true) ? $_POST['animation'] : 'fade';
        $dir = in_array($_POST['flow_direction'] ?? '', ['up', 'down'], true) ? $_POST['flow_direction'] : 'up';
        $size = in_array($_POST['card_size'] ?? '', ['small', 'medium', 'large'], true) ? $_POST['card_size'] : 'medium';
        $flowSpeed = (int)($_POST['flow_speed'] ?? 0);
        $spot = (int)($_POST['spotlight_interval'] ?? 0);
        $perPage = (int)($_POST['per_page'] ?? 0);
        $adminPerPage = (int)($_POST['admin_per_page'] ?? 0);
        $bioLimit = (int)($_POST['bio_limit'] ?? 0);
        $bioMode = in_array($_POST['bio_mode'] ?? '', ['detail', 'custom', 'full'], true) ? $_POST['bio_mode'] : 'detail';
        $bioMoreText = post_str('bio_more_text', 12);
        $cfg['display'] = [
            'mode' => $mode,
            'animation' => $anim,
            'flow_direction' => $dir,
            'flow_speed' => $flowSpeed,
            'spotlight_interval' => $spot,
            'card_size' => $size,
            'per_page' => $perPage,
            'admin_per_page' => $adminPerPage,
            'bio_mode' => $bioMode,
            'bio_limit' => $bioLimit,
            'bio_more_text' => $bioMoreText,
            'show_avatar' => !empty($_POST['show_avatar']),
            'show_group' => !empty($_POST['show_group']),
            'show_age' => !empty($_POST['show_age']),
            'show_role' => !empty($_POST['show_role']),
            'show_tags' => !empty($_POST['show_tags']),
            'show_contact' => !empty($_POST['show_contact']),
            'show_link' => !empty($_POST['show_link']),
            'show_index' => !empty($_POST['show_index']),
            'detail_show_avatar' => !empty($_POST['detail_show_avatar']),
            'detail_show_group' => !empty($_POST['detail_show_group']),
            'detail_show_age' => !empty($_POST['detail_show_age']),
            'detail_show_message' => !empty($_POST['detail_show_message']),
            'detail_show_bio' => !empty($_POST['detail_show_bio']),
            'detail_show_custom' => !empty($_POST['detail_show_custom']),
            'detail_show_contact' => !empty($_POST['detail_show_contact']),
            'detail_show_link' => !empty($_POST['detail_show_link'])
        ];
        save_data(CONFIG_FILE, $cfg);
        json_out(['ok' => true, 'msg' => '展示设置已保存']);

    case 'change_password':
        require_admin();
        check_csrf();
        $cfg = get_config();
        $old = (string)($_POST['old_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        if (!password_verify($old, $cfg['admin']['password_hash'])) {
            json_out(['ok' => false, 'msg' => '原密码不正确']);
        }
        $cfg['admin']['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
        save_data(CONFIG_FILE, $cfg);
        json_out(['ok' => true, 'msg' => '密码修改成功']);

    case 'group_add':
        require_admin();
        check_csrf();
        $t = get_thanks();
        $name = post_str('name', 30);
        $g = ['id' => new_id('g'), 'name' => $name];
        $t['groups'][] = $g;
        save_data(THANKS_FILE, $t);
        json_out(['ok' => true, 'data' => $g]);

    case 'group_delete':
        require_admin();
        check_csrf();
        $t = get_thanks();
        $gid = post_str('id', 30);
        if (count($t['groups']) <= 1) json_out(['ok' => false, 'msg' => '至少保留一个分组']);
        $t['groups'] = array_values(array_filter($t['groups'], function ($g) use ($gid) { return $g['id'] !== $gid; }));
        $t['members'] = array_values(array_filter($t['members'], function ($m) use ($gid) { return $m['group'] !== $gid; }));
        save_data(THANKS_FILE, $t);
        json_out(['ok' => true, 'msg' => '分组及其成员已删除']);

    case 'member_save':
        require_admin();
        check_csrf();
        $t = get_thanks();
        $mid = post_str('id', 30);
        $name = post_str('name', 40);
        $group = post_str('group', 30);
        $validGroup = false;
        foreach ($t['groups'] as $g) { if ($g['id'] === $group) { $validGroup = true; break; } }
        if (!$validGroup) $group = $t['groups'][0]['id'];
        $active = true;
        if (!empty($_POST['active_present'])) {
            $active = !empty($_POST['active']);
        } elseif ($mid) {
            foreach ($t['members'] as $oldMember) {
                if ($oldMember['id'] === $mid) { $active = !empty($oldMember['active']); break; }
            }
        }
        $detailInput = post_str('detail_url', 500);
        $detailUrl = safe_detail_url($detailInput);
        $customFields = [];
        $labels = isset($_POST['custom_label']) && is_array($_POST['custom_label']) ? $_POST['custom_label'] : [];
        $values = isset($_POST['custom_value']) && is_array($_POST['custom_value']) ? $_POST['custom_value'] : [];
        $fieldCount = max(count($labels), count($values));
        for ($fi = 0; $fi < $fieldCount; $fi++) {
            $label = value_str($labels[$fi] ?? '', 30);
            $value = value_str($values[$fi] ?? '', 500);
            if ($label === '' && $value === '') continue;
            if ($label === '') $label = '资料';
            $customFields[] = ['label' => $label, 'value' => $value];
        }
        $item = [
            'id' => $mid ?: new_id('m'),
            'group' => $group,
            'name' => $name,
            'age' => post_str('age', 30),
            'role' => post_str('role', 80),
            'organization' => post_str('organization', 120),
            'location' => post_str('location', 120),
            'event_date' => post_str('event_date', 40),
            'tags' => post_str('tags', 200),
            'admin_note' => post_str('admin_note', 1000),
            'phone' => post_str('phone', 60),
            'email' => post_str('email', 200),
            'sms' => post_str('sms', 60),
            'avatar' => post_str('avatar', 300),
            'link' => post_str('link', 300),
            'detail_url' => $detailUrl,
            'message' => post_str('message', 300),
            'bio' => post_str('bio', 5000),
            'custom_fields' => $customFields,
            'active' => $active
        ];
        $found = false;
        foreach ($t['members'] as $i => $m) {
            if ($m['id'] === $item['id']) { $t['members'][$i] = $item; $found = true; break; }
        }
        if (!$found) $t['members'][] = $item;
        save_data(THANKS_FILE, $t);
        json_out(['ok' => true, 'msg' => $found ? '成员已更新' : '成员已添加', 'data' => $item]);

    case 'member_toggle':
        require_admin();
        check_csrf();
        $t = get_thanks();
        $mid = post_str('id', 30);
        $active = !empty($_POST['active']);
        $found = false;
        foreach ($t['members'] as $i => $m) {
            if ($m['id'] === $mid) {
                $t['members'][$i]['active'] = $active;
                $found = true;
                break;
            }
        }
        if (!$found) json_out(['ok' => false, 'msg' => '成员不存在']);
        save_data(THANKS_FILE, $t);
        json_out(['ok' => true, 'msg' => $active ? '成员已启用' : '成员已停用']);

    case 'member_delete':
        require_admin();
        check_csrf();
        $t = get_thanks();
        $mid = post_str('id', 30);
        $before = count($t['members']);
        $t['members'] = array_values(array_filter($t['members'], function ($m) use ($mid) { return $m['id'] !== $mid; }));
        if (count($t['members']) === $before) json_out(['ok' => false, 'msg' => '成员不存在']);
        save_data(THANKS_FILE, $t);
        json_out(['ok' => true, 'msg' => '成员已删除']);

    case 'member_move':
        require_admin();
        check_csrf();
        $t = get_thanks();
        $mid = post_str('id', 30);
        $dir = ($_POST['dir'] ?? '') === 'down' ? 1 : -1;
        $pos = -1;
        foreach ($t['members'] as $i => $m) { if ($m['id'] === $mid) { $pos = $i; break; } }
        $target = $pos + $dir;
        if ($pos < 0 || $target < 0 || $target >= count($t['members'])) json_out(['ok' => false, 'msg' => '无法移动']);
        $tmp = $t['members'][$target];
        $t['members'][$target] = $t['members'][$pos];
        $t['members'][$pos] = $tmp;
        save_data(THANKS_FILE, $t);
        json_out(['ok' => true]);

    case 'export':
        require_admin();
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="thanks-backup-' . date('Ymd-His') . '.json"');
        echo json_encode(['config' => get_config(), 'thanks' => get_thanks()], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;

    case 'import':
        require_admin();
        check_csrf();
        if (empty($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
            action_out(['ok' => false, 'msg' => '请选择要导入的备份文件']);
        }
        $raw = file_get_contents($_FILES['file']['tmp_name']);
        $bak = json_decode($raw, true);
        if (!is_array($bak) || empty($bak['config']) || empty($bak['thanks']['groups']) || !isset($bak['thanks']['members'])) {
            action_out(['ok' => false, 'msg' => '备份文件格式不正确']);
        }
        save_data(CONFIG_FILE, $bak['config']);
        save_data(THANKS_FILE, $bak['thanks']);
        action_out(['ok' => true, 'msg' => '导入成功，页面即将刷新']);

    default:
        http_response_code(400);
        json_out(['ok' => false, 'msg' => '未知操作']);
}
