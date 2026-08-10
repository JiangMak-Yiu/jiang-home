<?php
/**
 * 公共函数
 */

require_once __DIR__ . '/db.php';

/** 读取站点设置(带缓存) */
function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db()->query('SELECT key, value FROM settings') as $row) {
            $cache[$row['key']] = $row['value'];
        }
    }
    return $cache[$key] ?? $default;
}

/** 设置站点设置 */
function set_setting(string $key, string $value): void
{
    $stmt = db()->prepare('INSERT INTO settings (key, value) VALUES (?, ?)
        ON CONFLICT(key) DO UPDATE SET value = excluded.value');
    $stmt->execute([$key, $value]);
}

/** HTML 转义 */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** 获取或生成 CSRF token */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** 校验 CSRF token */
function csrf_check(): void
{
    $t = $_POST['csrf'] ?? '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
        http_response_code(403);
        exit('CSRF 校验失败,请返回重试');
    }
}

/** 重定向 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** 后台基础 URL */
function admin_url(): string
{
    return '/admin/';
}

/** 前台相对路径(处理站点可能部署在子目录的情况,这里固定根目录) */
function base_url(): string
{
    return '';
}

/** 获取客户端 IP */
function client_ip(): string
{
    foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_CF_CONNECTING_IP', 'REMOTE_ADDR'] as $k) {
        $v = $_SERVER[$k] ?? '';
        if ($v !== '') {
            $first = explode(',', $v)[0];
            return trim($first);
        }
    }
    return '';
}

/** 记录后台操作日志 */
function log_action(string $action, string $detail = ''): void
{
    try {
        $pdo = db();
        $stmt = $pdo->prepare('INSERT INTO admin_logs (created_at, username, action, detail, ip) VALUES (?,?,?,?,?)');
        $stmt->execute([
            date('Y-m-d H:i:s'),
            $_SESSION['username'] ?? 'system',
            $action,
            mb_substr($detail, 0, 500),
            client_ip(),
        ]);
    } catch (Throwable $e) {
        // 日志失败不影响主流程
    }
}

/** 前台访问埋点(PV/UV),在首页调用 */
function record_visit(): void
{
    try {
        if (PHP_SAPI === 'cli') return;
        // 排除后台与常见爬虫
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (strpos($uri, '/admin') === 0) return;
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        if (preg_match('/(bot|crawl|spider|slurp|bingpreview|googlebot|curl|python-requests)/i', $ua)) return;
        $pdo = db();
        $stmt = $pdo->prepare('INSERT INTO visits (date, created_at, ip, page, ua, referer) VALUES (?,?,?,?,?,?)');
        $stmt->execute([
            date('Y-m-d'),
            date('Y-m-d H:i:s'),
            client_ip(),
            mb_substr($uri, 0, 200),
            mb_substr($ua, 0, 300),
            mb_substr($_SERVER['HTTP_REFERER'] ?? '', 0, 300),
        ]);
        // 定期清理 90 天前的数据
        if (mt_rand(1, 200) === 1) {
            $pdo->exec("DELETE FROM visits WHERE date < date('now', '-90 days')");
        }
    } catch (Throwable $e) {
        // 埋点失败不影响页面
    }
}
