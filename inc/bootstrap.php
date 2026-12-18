<?php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
date_default_timezone_set('Asia/Shanghai');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

define('DATA_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data');
define('CONFIG_FILE', DATA_DIR . DIRECTORY_SEPARATOR . 'config.hxxx');
define('THANKS_FILE', DATA_DIR . DIRECTORY_SEPARATOR . 'thanks.hxxx');

function default_config() {
    return [
        'site' => [
            'title' => '鸣谢名单',
            'kicker' => 'ACKNOWLEDGEMENT',
            'subtitle' => '衷心感谢以下伙伴的支持与贡献',
            'footer' => '© ' . date('Y') . ' 鸣谢页面 · 每一份帮助都值得被认真记住',
            'theme' => 'system',
            'toggle' => true,
            'show_count' => true,
            'accent' => '#9a6a3f',
            'bg_light' => '#f4f1eb',
            'bg_dark' => '#151817'
        ],
        'geetest' => [
            'enabled' => false,
            'captcha_id' => '',
            'captcha_key' => ''
        ],
        'fallback' => [
            'altcha_enabled' => true,
            'altcha_secret' => '',
            'gocaptcha_enabled' => true,
            'pow_enabled' => true,
            'pow_difficulty' => 4
        ],
        'display' => [
            'mode' => 'flow',
            'animation' => 'fade',
            'flow_direction' => 'up',
            'flow_speed' => 40,
            'spotlight_interval' => 3,
            'card_size' => 'medium',
            'per_page' => 12,
            'admin_per_page' => 10,
            'bio_mode' => 'detail',
            'bio_limit' => 120,
            'bio_more_text' => '展开简介',
            'show_avatar' => true,
            'show_group' => true,
            'show_age' => true,
            'show_role' => true,
            'show_tags' => true,
            'show_contact' => true,
            'show_link' => true,
            'show_index' => true,
            'detail_show_avatar' => true,
            'detail_show_group' => true,
            'detail_show_age' => true,
            'detail_show_message' => true,
            'detail_show_bio' => true,
            'detail_show_custom' => true,
            'detail_show_contact' => true,
            'detail_show_link' => true
        ],
        'admin' => [
            'password_hash' => password_hash('admin123', PASSWORD_DEFAULT)
        ]
    ];
}

function default_thanks() {
    return [
        'groups' => [
            ['id' => 'g1', 'name' => '特别感谢'],
            ['id' => 'g2', 'name' => '贡献者']
        ],
        'members' => [
            [
                'id' => 'm1', 'group' => 'g1', 'name' => '张三', 'age' => '28',
                'role' => '社区主理人', 'organization' => '开源互助社区', 'location' => '广东',
                'event_date' => '2026-11', 'tags' => '内容策划,社区运营,长期支持', 'admin_note' => '演示成员，可在后台修改全部资料。',
                'phone' => '13800000000', 'email' => 'zhangsan@example.com', 'sms' => '13800000000',
                'avatar' => '', 'link' => 'https://example.com', 'detail_url' => '',
                'message' => '感谢一路以来的支持与鼓励',
                'bio' => '张三长期参与项目策划与社区建设，从最初的内容整理到后来的功能讨论，都给出了细致而真诚的建议。这份简介用于演示长文本：当字数超过后台设定的阈值时，名单卡片只显示摘要，访客可以点击“展开简介”进入独立详情页，阅读完整经历、自定义资料和主页链接，也欢迎继续交流。',
                'custom_fields' => [
                    ['label' => '所在地', 'value' => '广东'],
                    ['label' => '贡献方向', 'value' => '内容策划与社区运营']
                ],
                'active' => true
            ],
            [
                'id' => 'm2', 'group' => 'g1', 'name' => '李四', 'age' => '',
                'role' => '体验顾问', 'organization' => '', 'location' => '', 'event_date' => '', 'tags' => '产品体验,建议反馈', 'admin_note' => '',
                'phone' => '', 'email' => '', 'sms' => '',
                'avatar' => '', 'link' => '', 'detail_url' => '',
                'message' => '提供了大量宝贵建议', 'bio' => '关注产品体验，持续提供改进建议。',
                'custom_fields' => [], 'active' => true
            ],
            [
                'id' => 'm3', 'group' => 'g2', 'name' => '王五', 'age' => '31',
                'role' => '测试志愿者', 'organization' => '兼容性小组', 'location' => '广西', 'event_date' => '2026-11', 'tags' => '移动端,触屏测试', 'admin_note' => '',
                'phone' => '', 'email' => '', 'sms' => '',
                'avatar' => '', 'link' => '', 'detail_url' => '',
                'message' => '参与测试与反馈', 'bio' => '参与多轮功能测试，反馈了多个移动端细节问题。',
                'custom_fields' => [['label' => '擅长领域', 'value' => '兼容性与触屏测试']], 'active' => true
            ],
            [
                'id' => 'm4', 'group' => 'g2', 'name' => '赵六', 'age' => '',
                'role' => '文档协作者', 'organization' => '', 'location' => '', 'event_date' => '', 'tags' => '', 'admin_note' => '',
                'phone' => '', 'email' => '', 'sms' => '',
                'avatar' => '', 'link' => '', 'detail_url' => '',
                'message' => '帮助完善文档', 'bio' => '', 'custom_fields' => [], 'active' => true
            ]
        ]
    ];
}

function ensure_data_dir() {
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0755, true);
    }
    $ht = DATA_DIR . DIRECTORY_SEPARATOR . '.htaccess';
    if (!file_exists($ht)) {
        file_put_contents($ht, "Require all denied\nDeny from all\n");
    }
    if (!file_exists(CONFIG_FILE)) {
        save_data(CONFIG_FILE, default_config());
    }
    if (!file_exists(THANKS_FILE)) {
        save_data(THANKS_FILE, default_thanks());
    }
}

function save_data($path, $data) {
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $payload = "<?php exit;?>\n" . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    $fp = fopen($path, 'c+');
    if (!$fp) {
        return false;
    }
    flock($fp, LOCK_EX);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, $payload);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return true;
}

function load_data($path, $default) {
    if (!file_exists($path)) {
        return $default;
    }
    $raw = file_get_contents($path);
    if ($raw === false || $raw === '') {
        return $default;
    }
    if (strncmp($raw, '<?php', 5) === 0) {
        $pos = strpos($raw, "\n");
        $raw = $pos === false ? '' : substr($raw, $pos + 1);
    }
    $data = json_decode(trim($raw), true);
    return is_array($data) ? $data : $default;
}

function get_config() {
    ensure_data_dir();
    $cfg = load_data(CONFIG_FILE, default_config());
    $cfg = array_replace_recursive(default_config(), $cfg);

    // ALTCHA challenges are signed with this server-side key. Existing
    // installations receive one automatically on their first request.
    if (empty($cfg['fallback']['altcha_secret']) || !is_string($cfg['fallback']['altcha_secret'])) {
        $secret = bin2hex(random_bytes(32));
        $cfg['fallback']['altcha_secret'] = $secret;
        $stored = load_data(CONFIG_FILE, []);
        if (!is_array($stored)) {
            $stored = [];
        }
        if (!isset($stored['fallback']) || !is_array($stored['fallback'])) {
            $stored['fallback'] = [];
        }
        $stored['fallback']['altcha_secret'] = $secret;
        save_data(CONFIG_FILE, $stored);
    }

    return $cfg;
}

function altcha_available() {
    return PHP_VERSION_ID >= 70400 && is_file(__DIR__ . '/../lib/altcha/autoload.php');
}

function gocaptcha_available() {
    return PHP_VERSION_ID >= 70400
        && extension_loaded('gd')
        && is_file(__DIR__ . '/../lib/gocaptcha/autoload.php')
        && is_dir(__DIR__ . '/../lib/gocaptcha/resources/tiles');
}

function get_thanks() {
    ensure_data_dir();
    $t = load_data(THANKS_FILE, default_thanks());
    if (empty($t['groups']) || !is_array($t['groups'])) {
        $t['groups'] = default_thanks()['groups'];
    }
    if (!isset($t['members']) || !is_array($t['members'])) {
        $t['members'] = [];
    }
    foreach ($t['members'] as $i => $m) {
        if (!is_array($m) || empty($m['id']) || !is_string($m['id']) || !isset($m['name']) || !is_string($m['name'])) {
            unset($t['members'][$i]);
            continue;
        }
        if (!array_key_exists('active', $m)) {
            $t['members'][$i]['active'] = true;
        }
        foreach (['group', 'avatar', 'link', 'message', 'age', 'bio', 'detail_url', 'role', 'organization', 'location', 'event_date', 'tags', 'admin_note', 'phone', 'email', 'sms'] as $field) {
            if (!isset($m[$field]) || !is_string($m[$field])) {
                $t['members'][$i][$field] = '';
            }
        }
        $cleanFields = [];
        if (isset($m['custom_fields']) && is_array($m['custom_fields'])) {
            foreach ($m['custom_fields'] as $custom) {
                if (!is_array($custom)) continue;
                $label = isset($custom['label']) && is_scalar($custom['label']) ? (string)$custom['label'] : '';
                $value = isset($custom['value']) && is_scalar($custom['value']) ? (string)$custom['value'] : '';
                if ($label === '' && $value === '') continue;
                $cleanFields[] = ['label' => $label !== '' ? $label : '资料', 'value' => $value];
            }
        }
        $t['members'][$i]['custom_fields'] = $cleanFields;
    }
    $t['members'] = array_values($t['members']);
    return $t;
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function check_csrf() {
    $token = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(419);
        json_out(['ok' => false, 'msg' => '会话已过期，请刷新页面重试']);
    }
}

function json_out($arr) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function text_length($s) {
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

function text_slice($s, $start, $length) {
    return function_exists('mb_substr') ? mb_substr($s, $start, $length, 'UTF-8') : substr($s, $start, $length);
}

function member_tags($value) {
    $parts = preg_split('/[,，、\r\n]+/u', (string)$value);
    $tags = [];
    if (!is_array($parts)) return $tags;
    foreach ($parts as $part) {
        $tag = trim($part);
        if ($tag === '' || in_array($tag, $tags, true)) continue;
        $tags[] = $tag;
    }
    return $tags;
}

function member_profile_fields($member) {
    $fields = [];
    $map = [
        'role' => '身份 / 职务',
        'organization' => '组织 / 团队',
        'location' => '所在地',
        'event_date' => '鸣谢日期',
        'tags' => '标签'
    ];
    foreach ($map as $key => $label) {
        $value = isset($member[$key]) ? trim((string)$member[$key]) : '';
        if ($value !== '') $fields[] = ['label' => $label, 'value' => $value];
    }
    return $fields;
}

function safe_external_url($url, $allowMailto = true) {
    $url = trim((string)$url);
    if (preg_match('/^https?:\/\//i', $url)) return $url;
    if ($allowMailto && preg_match('/^mailto:/i', $url)) return $url;
    return '';
}

function safe_detail_url($url) {
    $url = trim((string)$url);
    if ($url === '' || strpos($url, '\\') !== false || preg_match('/[\x00-\x1F\x7F<>"\']/', $url)) return '';
    if (preg_match('/^https?:\/\//i', $url)) return $url;
    if (strpos($url, '//') === 0 || preg_match('/^[A-Za-z][A-Za-z0-9+.-]*:/', $url)) return '';
    if ($url[0] === '/') return $url;
    return preg_match('/^(?:\.\/|\.\.\/)?[\w\x80-\xff][^\s]*$/u', $url) ? $url : '';
}

function contact_digits($value) {
    $value = trim((string)$value);
    $value = preg_replace('/[^0-9+\-() ,;#*]/u', '', $value);
    return trim((string)$value);
}

function contact_tel_href($value) {
    $digits = contact_digits($value);
    return $digits !== '' ? 'tel:' . $digits : '';
}

function contact_sms_href($value) {
    $digits = contact_digits($value);
    return $digits !== '' ? 'sms:' . $digits : '';
}

function contact_email_href($value) {
    $value = trim((string)$value);
    if ($value === '' || preg_match('/[\s\x00-\x1F\x7F<>"\']/', $value)) return '';
    return 'mailto:' . $value;
}

function pagination_items($current, $pages) {
    if ($pages <= 7) return range(1, $pages);
    $wanted = [1, $pages, $current - 1, $current, $current + 1];
    sort($wanted);
    $items = [];
    $last = 0;
    foreach ($wanted as $p) {
        if ($p < 1 || $p > $pages || $p === $last) continue;
        if ($last && $p - $last > 1) $items[] = '…';
        $items[] = $p;
        $last = $p;
    }
    return $items;
}

function new_id($prefix) {
    return $prefix . substr(bin2hex(random_bytes(8)), 0, 10);
}

function http_post_json($url, $payload) {
    $json = json_encode($payload);
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json']
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ['code' => $code, 'body' => $res];
    }
    $ctx = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n",
        'content' => $json,
        'timeout' => 10
    ]]);
    $res = @file_get_contents($url, false, $ctx);
    $code = isset($http_response_header[0]) ? (int)explode(' ', $http_response_header[0])[1] : 0;
    return ['code' => $code, 'body' => $res];
}

ensure_data_dir();
