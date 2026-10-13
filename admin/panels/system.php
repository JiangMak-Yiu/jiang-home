<?php
/** 面板:系统信息 */
$diskFree  = @disk_free_space('/') ?: 0;
$diskTotal = @disk_total_space('/') ?: 0;
$diskUsed  = $diskTotal - $diskFree;
$diskPct   = $diskTotal > 0 ? round($diskUsed / $diskTotal * 100, 1) : 0;

/** 字节格式化 */
function fmt_size(float $bytes): string
{
    if ($bytes >= 1073741824) return round($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576)    return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024)       return round($bytes / 1024, 1) . ' KB';
    return round($bytes) . ' B';
}

$dbSize = filesize(DB_PATH) ?: 0;

$tables = [];
foreach ($pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll() as $t) {
    $name = $t['name'];
    $tables[$name] = (int)$pdo->query("SELECT COUNT(*) FROM \"$name\"")->fetchColumn();
}

$exts = ['pdo_sqlite', 'sqlite3', 'mbstring', 'gd', 'curl', 'openssl', 'zip', 'fileinfo', 'intl'];
$extLoaded = [];
foreach ($exts as $e) { $extLoaded[$e] = extension_loaded($e); }
$missing = array_keys(array_filter($extLoaded, fn($ok) => !$ok));
?>

<?php if ($missing): ?>
<div class="notice notice-warn">
    <span class="notice-ico">!</span>
    <div>以下 PHP 扩展未加载:<b><?= e(implode('、', $missing)) ?></b>。
        <?php if (in_array('intl', $missing, true)): ?>缺少 <code>intl</code> 会导致站点巡检无法解析中文域名。<?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><div class="card-title"><?= admin_icon('system') ?>服务器环境</div></div>
        <div class="kv-list">
            <div class="kv"><span class="k">PHP 版本</span><span class="v"><?= e(PHP_VERSION) ?></span></div>
            <div class="kv"><span class="k">运行方式</span><span class="v"><?= e(PHP_SAPI) ?></span></div>
            <div class="kv"><span class="k">服务器软件</span><span class="v"><?= e($_SERVER['SERVER_SOFTWARE'] ?? '-') ?></span></div>
            <div class="kv"><span class="k">操作系统</span><span class="v"><?= e(php_uname('s') . ' ' . php_uname('r')) ?></span></div>
            <div class="kv"><span class="k">时区</span><span class="v"><?= e(date_default_timezone_get()) ?></span></div>
            <div class="kv"><span class="k">服务器时间</span><span class="v"><?= e(date('Y-m-d H:i:s')) ?></span></div>
            <div class="kv"><span class="k">上传限制</span><span class="v"><?= e(ini_get('upload_max_filesize')) ?></span></div>
            <div class="kv"><span class="k">内存限制</span><span class="v"><?= e(ini_get('memory_limit')) ?></span></div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div class="card-title"><?= admin_icon('stats') ?>资源使用</div></div>
        <div class="kv-list">
            <div class="kv"><span class="k">数据库大小</span><span class="v"><?= fmt_size($dbSize) ?></span></div>
            <div class="kv"><span class="k">站点路径</span><span class="v mono"><?= e(dirname(__DIR__, 2)) ?></span></div>
            <div class="kv"><span class="k">PHP 内存峰值</span><span class="v"><?= fmt_size(memory_get_peak_usage()) ?></span></div>
        </div>
        <div class="disk-usage">
            <div class="kv" style="border:0;padding-bottom:6px">
                <span class="k">磁盘已用</span>
                <span class="v"><?= fmt_size($diskUsed) ?> / <?= fmt_size($diskTotal) ?></span>
            </div>
            <div class="progress"><i style="width:<?= min(100, $diskPct) ?>%"></i></div>
            <div class="small muted" style="margin-top:6px">占用 <?= $diskPct ?>%</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head"><div class="card-title"><?= admin_icon('nav') ?>数据表</div></div>
    <div class="kpi-grid">
        <?php foreach ($tables as $name => $cnt): ?>
        <div class="kpi kpi-sm">
            <div class="kpi-body"><div class="kpi-num"><?= $cnt ?></div><div class="kpi-label mono"><?= e($name) ?></div></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <div class="card-head"><div class="card-title"><?= admin_icon('system') ?>PHP 扩展</div></div>
    <div class="ext-grid">
        <?php foreach ($extLoaded as $name => $ok): ?>
        <div class="ext-item <?= $ok ? 'ok' : 'bad' ?>">
            <span class="ext-dot"></span>
            <span class="mono"><?= e($name) ?></span>
            <span class="ext-state"><?= $ok ? '已加载' : '未加载' ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>
