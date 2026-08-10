<?php
/**
 * 系统信息
 */
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/header.php';

$pdo = db();

// 磁盘
$diskFree  = disk_free_space('/');
$diskTotal = disk_total_space('/');
$diskUsed  = $diskTotal - $diskFree;
$diskPct   = $diskTotal > 0 ? round($diskUsed / $diskTotal * 100, 1) : 0;

// DB 大小
$dbSize = filesize(DB_PATH) ?: 0;
function fmt_size(float $bytes): string
{
    if ($bytes >= 1073741824) return round($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 1) . ' KB';
    return round($bytes) . ' B';
}

// 各表行数
$tables = [];
foreach ($pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll() as $t) {
    $name = $t['name'];
    $tables[$name] = (int)$pdo->query("SELECT COUNT(*) FROM \"$name\"")->fetchColumn();
}

// 关键扩展
$exts = ['pdo_sqlite', 'sqlite3', 'mbstring', 'gd', 'curl', 'openssl', 'zip', 'fileinfo'];
$extLoaded = [];
foreach ($exts as $e) {
    $extLoaded[$e] = extension_loaded($e);
}

admin_header('system');
flash_show();
?>
<h1 class="page-title">系统信息</h1>
<p class="page-sub">服务器环境与站点数据概览</p>

<div class="sys-grid">
    <div class="card" style="margin:0">
        <div class="card-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><path d="M6 6h.01M6 18h.01"/></svg>服务器环境</div>
        <div class="sys-item"><span class="k">PHP 版本</span><span class="v"><?= e(PHP_VERSION) ?></span></div>
        <div class="sys-item"><span class="k">运行方式</span><span class="v"><?= e(PHP_SAPI) ?></span></div>
        <div class="sys-item"><span class="k">服务器软件</span><span class="v"><?= e($_SERVER['SERVER_SOFTWARE'] ?? '-') ?></span></div>
        <div class="sys-item"><span class="k">系统</span><span class="v"><?= e(php_uname('s') . ' ' . php_uname('r')) ?></span></div>
        <div class="sys-item"><span class="k">时区</span><span class="v"><?= e(date_default_timezone_get()) ?></span></div>
        <div class="sys-item"><span class="k">服务器时间</span><span class="v"><?= e(date('Y-m-d H:i:s')) ?></span></div>
        <div class="sys-item"><span class="k">上传限制</span><span class="v"><?= e(ini_get('upload_max_filesize')) ?></span></div>
        <div class="sys-item"><span class="k">内存限制</span><span class="v"><?= e(ini_get('memory_limit')) ?></span></div>
    </div>

    <div class="card" style="margin:0">
        <div class="card-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>资源使用</div>
        <div class="sys-item"><span class="k">磁盘已用</span><span class="v"><?= fmt_size($diskUsed) ?> / <?= fmt_size($diskTotal) ?></span></div>
        <div style="padding:4px 14px 12px">
            <div class="progress"><i style="width:<?= min(100, $diskPct) ?>%"></i></div>
            <div class="small muted" style="margin-top:5px">占用 <?= $diskPct ?>%</div>
        </div>
        <div class="sys-item"><span class="k">数据库大小</span><span class="v"><?= fmt_size($dbSize) ?></span></div>
        <div class="sys-item"><span class="k">站点路径</span><span class="v"><?= e(__DIR__ . '/..') ?></span></div>
        <div class="sys-item"><span class="k">PHP 内存峰值</span><span class="v"><?= fmt_size(memory_get_peak_usage()) ?></span></div>
    </div>
</div>

<div class="card" style="margin-top:22px">
    <div class="card-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>数据表</div>
    <div class="stats" style="margin:0">
        <?php foreach ($tables as $name => $cnt): ?>
        <div class="stat-card"><div class="stat-num"><?= $cnt ?></div><div class="stat-label"><?= e($name) ?></div></div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <div class="card-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><path d="M7 7h.01"/></svg>PHP 扩展</div>
    <table class="table">
        <thead><tr><th>扩展</th><th>状态</th></tr></thead>
        <tbody>
        <?php foreach ($extLoaded as $name => $ok): ?>
        <tr>
            <td data-label="扩展"><?= e($name) ?></td>
            <td data-label="状态"><?= $ok ? '<span class="tag tag-green">已加载</span>' : '<span class="tag tag-red">未加载</span>' ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php admin_footer(); ?>
