<?php
/**
 * 访问统计
 */
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/header.php';

$pdo = db();
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));

$todayPv  = (int)$pdo->query("SELECT COUNT(*) FROM visits WHERE date='$today'")->fetchColumn();
$todayUv  = (int)$pdo->query("SELECT COUNT(DISTINCT ip) FROM visits WHERE date='$today' AND ip!=''")->fetchColumn();
$yestPv   = (int)$pdo->query("SELECT COUNT(*) FROM visits WHERE date='$yesterday'")->fetchColumn();
$totalPv  = (int)$pdo->query('SELECT COUNT(*) FROM visits')->fetchColumn();
$totalUv  = (int)$pdo->query("SELECT COUNT(DISTINCT ip) FROM visits WHERE ip!=''")->fetchColumn();

// 最近 7 天趋势
$days = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $days[$d] = ['label' => date('m-d', strtotime("-$i day")), 'pv' => 0, 'uv' => 0];
}
foreach ($pdo->query("SELECT date, COUNT(*) pv, COUNT(DISTINCT ip) uv FROM visits WHERE date >= date('now','-6 days') GROUP BY date")->fetchAll() as $r) {
    if (isset($days[$r['date']])) {
        $days[$r['date']]['pv'] = (int)$r['pv'];
        $days[$r['date']]['uv'] = (int)$r['uv'];
    }
}
$maxPv = max(1, max(array_column($days, 'pv')));

// 最近访问
$recent = $pdo->query("SELECT * FROM visits ORDER BY id DESC LIMIT 20")->fetchAll();

admin_header('stats');
flash_show();
?>
<h1 class="page-title">访问统计</h1>
<p class="page-sub">前台首页埋点统计,数据保留 90 天</p>

<div class="stats">
    <div class="stat-card"><div class="stat-num"><?= $todayPv ?></div><div class="stat-label">今日访问(PV)</div></div>
    <div class="stat-card"><div class="stat-num"><?= $todayUv ?></div><div class="stat-label">今日访客(UV)</div></div>
    <div class="stat-card"><div class="stat-num"><?= $yestPv ?></div><div class="stat-label">昨日访问(PV)</div></div>
    <div class="stat-card"><div class="stat-num"><?= $totalPv ?></div><div class="stat-label">累计访问(PV)</div></div>
    <div class="stat-card"><div class="stat-num"><?= $totalUv ?></div><div class="stat-label">累计访客(UV)</div></div>
</div>

<div class="card">
    <div class="card-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 15l4-6 4 3 5-8"/></svg>最近 7 天趋势(PV)</div>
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

<div class="card">
    <div class="card-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>最近访问</div>
    <?php if (!$recent): ?>
    <div class="empty">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
        <div>还没有访问数据,访问一次前台首页就有了</div>
    </div>
    <?php else: ?>
    <table class="table">
        <thead><tr><th>时间</th><th>IP</th><th>页面</th><th>来源</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $v): ?>
        <tr>
            <td class="small muted" data-label="时间"><?= e($v['created_at']) ?></td>
            <td class="small muted" data-label="IP"><?= e($v['ip']) ?></td>
            <td class="url-cell small" data-label="页面"><a href="<?= e($v['page']) ?>" target="_blank"><?= e($v['page']) ?></a></td>
            <td class="url-cell small muted" data-label="来源"><?= e(mb_substr($v['referer'] ?: '-', 0, 60)) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php admin_footer(); ?>
