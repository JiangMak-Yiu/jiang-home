<?php
/**
 * 江江.com 后台 -- 单页 Tab 架构
 *
 * 所有功能在同一页面内以 Tab 切换,不再每个功能一个页面。
 * 旧地址(/admin/nav.php 等)保留为薄转发,见各文件。
 */
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/handlers.php';

$pdo = db();

/* ---------- 输出流动作(必须在任何 HTML 之前) ---------- */
try_backup_download();
try_export($pdo);

/* ---------- 写操作统一分发 ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $scope  = $_POST['scope'] ?? '';

    if ($scope === 'nav' && in_array($action, ['add', 'update', 'delete', 'move', 'top', 'bulk_delete', 'bulk_move'], true)) {
        handle_nav($pdo);
    } elseif ($scope === 'links' && in_array($action, ['add', 'update', 'delete', 'bulk_delete'], true)) {
        handle_links($pdo);
    } elseif ($scope === 'requests' && in_array($action, ['approve', 'reject', 'delete', 'bulk', 'clear_done'], true)) {
        handle_requests($pdo);
    } elseif ($action === 'save_settings') {
        handle_settings($pdo);
    } elseif ($action === 'change_password') {
        handle_password($pdo);
    }
}

/* ---------- GET 动作:备份 ---------- */
if (($_GET['tab'] ?? '') === 'backup' && in_array($_GET['action'] ?? '', ['backup', 'delete'], true)) {
    handle_backup($pdo, $_GET['action']);
}

$tab = current_tab();
$tabSubs = [
    'dashboard' => '欢迎回来,' . ($_SESSION['username'] ?? '') . ' · ' . date('Y-m-d H:i'),
    'nav'       => '分组导航 · 支持搜索 / 排序 / 批量操作',
    'links'     => '友链增删改 · 支持搜索与批量删除',
    'requests'  => '前台「申请友链」提交的申请,通过后自动加入友链(默认分类:推荐网站)',
    'health'    => '一键并发检测导航里全部站点的可用性',
    'stats'     => '前台首页埋点统计,数据保留 90 天',
    'logs'      => '后台登录与关键操作记录',
    'settings'  => '站点标题 / Hero 文案 / 公告 / 页脚等',
    'export'    => '导出为 CSV(Excel 可直接打开)或 JSON,便于备份与迁移',
    'backup'    => '备份包含全部站点数据(导航链接、友链、申请记录、设置)',
    'system'    => '服务器环境与站点数据概览',
    'password'  => '建议使用 12 位以上、包含大小写与符号的密码',
];

// 待审申请数量(侧栏红点)
$pendCount = (int)$pdo->query("SELECT COUNT(*) FROM friend_requests WHERE status='pending'")->fetchColumn();

admin_header($tab, $tabSubs[$tab] ?? '', $pendCount);
flash_show();

require __DIR__ . '/panels/' . $tab . '.php';

admin_footer();
