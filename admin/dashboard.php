<?php
/**
 * 仪表盘 v2
 */
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/header.php';

$pdo = db();
$linkCount = (int)$pdo->query('SELECT COUNT(*) FROM links')->fetchColumn();
$catCount  = (int)$pdo->query('SELECT COUNT(DISTINCT category) FROM links')->fetchColumn();
$notice    = setting('site_notice', '');
$reqCount  = (int)$pdo->query("SELECT COUNT(*) FROM friend_requests WHERE status='pending'")->fetchColumn();
$navCount  = (int)$pdo->query('SELECT COUNT(*) FROM nav_links')->fetchColumn();

$today = date('Y-m-d');
$todayPv = (int)$pdo->query("SELECT COUNT(*) FROM visits WHERE date='$today'")->fetchColumn();
$todayUv = (int)$pdo->query("SELECT COUNT(DISTINCT ip) FROM visits WHERE date='$today' AND ip!=''")->fetchColumn();
$totalPv = (int)$pdo->query('SELECT COUNT(*) FROM visits')->fetchColumn();

// 7 天趋势
$days = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $days[$d] = ['label' => date('m-d', strtotime("-$i day")), 'pv' => 0];
}
foreach ($pdo->query("SELECT date, COUNT(*) pv FROM visits WHERE date >= date('now','-6 days') GROUP BY date")->fetchAll() as $r) {
    if (isset($days[$r['date']])) $days[$r['date']]['pv'] = (int)$r['pv'];
}
$maxPv = max(1, max(array_column($days, 'pv')));

$recentReqs = $pdo->query("SELECT * FROM friend_requests WHERE status='pending' ORDER BY id DESC LIMIT 5")->fetchAll();
$recentLogs = $pdo->query('SELECT * FROM admin_logs ORDER BY id DESC LIMIT 6')->fetchAll();

admin_header('dashboard');
flash_show();
?>
<h1 class="page-title">仪表盘</h1>
<p class="page-sub">欢迎回来,<?= e($_SESSION['username']) ?> · <?= e(date('Y-m-d H:i')) ?></p>

<div class="stats">
    <div class="stat-card"><div class="stat-num"><?= $todayPv ?></div><div class="stat-label">今日访问(PV)</div></div>
    <div class="stat-card"><div class="stat-num"><?= $todayUv ?></div><div class="stat-label">今日访客(UV)</div></div>
    <div class="stat-card"><div class="stat-num"><?= $totalPv ?></div><div class="stat-label">累计访问(PV)</div></div>
    <div class="stat-card"><div class="stat-num"><?= $linkCount ?></div><div class="stat-label">友链总数</div></div>
    <div class="stat-card"><div class="stat-num"><?= $navCount ?></div><div class="stat-label">导航条目</div></div>
    <div class="stat-card"><div class="stat-num"><?= $reqCount ?></div><div class="stat-label">待审申请</div></div>
</div>

<div class="card">
    <div class="card-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 15l4-6 4 3 5-8"/></svg>近 7 天访问趋势</div>
    <div class="bar-chart">
        <?php foreach ($days as $d): ?>
        <div class="bar-col" title="<?= $d['label'] ?>:<?= $d['pv'] ?> PV">
            <span class="bar-val"><?= $d['pv'] ?></span>
            <div class="bar" style="height:<?= max(4, round($d['pv'] / $maxPv * 100)) ?>%"></div>
            <span class="bar-date"><?= $d['label'] ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:22px" class="dash-cols">
    <div class="card" style="margin:0">
        <div class="card-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>待审核申请</div>
        <?php if (!$recentReqs): ?>
        <div class="empty"><div>没有待审核的申请 🎉</div></div>
        <?php else: ?>
        <ul class="log-list">
            <?php foreach ($recentReqs as $r): ?>
            <li>
                <span class="log-action"><span class="tag tag-amber"><?= e($r['name']) ?></span></span>
                <span class="log-detail"><?= e(mb_substr($r['description'] ?: $r['url'], 0, 40)) ?></span>
                <span class="log-time"><?= e(substr($r['created_at'], 5, 11)) ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <p class="small" style="margin-top:10px"><a href="/admin/requests.php">全部申请 →</a></p>
        <?php endif; ?>
    </div>
    <div class="card" style="margin:0">
        <div class="card-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8M16 17H8M10 9H8"/></svg>最近操作</div>
        <?php if (!$recentLogs): ?>
        <div class="empty"><div>暂无操作记录</div></div>
        <?php else: ?>
        <ul class="log-list">
            <?php foreach ($recentLogs as $l): ?>
            <li>
                <span class="log-time"><?= e(substr($l['created_at'], 5, 11)) ?></span>
                <span class="log-action"><span class="tag"><?= e($l['action']) ?></span></span>
                <span class="log-detail"><?= e($l['username']) ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <p class="small" style="margin-top:10px"><a href="/admin/logs.php">全部日志 →</a></p>
        <?php endif; ?>
    </div>
</div>

<div class="quick">
    <h2>快捷操作</h2>
    <div class="quick-actions">
        <a class="btn" href="/admin/links.php">管理友链</a>
        <a class="btn" href="/admin/nav.php">管理导航</a>
        <a class="btn" href="/admin/requests.php">审核申请</a>
        <a class="btn" href="/admin/stats.php">访问统计</a>
        <a class="btn" href="/admin/settings.php">站点设置</a>
        <a class="btn" href="/" target="_blank">查看前台 ↗</a>
    </div>
</div>
<style>
@media (max-width: 900px) { .dash-cols { grid-template-columns: 1fr !important; } }
</style>
<?php admin_footer(); ?>
