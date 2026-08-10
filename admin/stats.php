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

// 今日 24 小时分布
$hours = array_fill(0, 24, 0);
foreach ($pdo->query("SELECT substr(created_at, 12, 2) h, COUNT(*) c FROM visits WHERE date='$today' GROUP BY h")->fetchAll() as $r) {
    $hours[(int)$r['h']] = (int)$r['c'];
}
$maxHour = max(1, max($hours));

// 今日来源 Top(去本站)
$refAgg = [];
foreach ($pdo->query("SELECT referer FROM visits WHERE referer != '' AND date='$today'")->fetchAll() as $r) {
    if (str_contains($r['referer'], 'xn--9swa.com')) continue;
    $host = parse_url($r['referer'], PHP_URL_HOST) ?: $r['referer'];
    $refAgg[$host] = ($refAgg[$host] ?? 0) + 1;
}
arsort($refAgg);
$refTop = array_slice($refAgg, 0, 8, true);

// 今日页面 Top
$pageTop = $pdo->query("SELECT page, COUNT(*) c FROM visits WHERE date='$today' GROUP BY page ORDER BY c DESC LIMIT 8")->fetchAll();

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
    <div class="card-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>今日 24 小时分布</div>
    <div class="bar-chart" style="height:110px;gap:2px">
        <?php for ($h = 0; $h < 24; $h++): ?>
        <div class="bar-col" title="<?= $h ?>时:<?= $hours[$h] ?> PV" style="gap:3px">
            <div class="bar" style="height:<?= max(3, round($hours[$h] / $maxHour * 100)) ?>%"></div>
            <?php if ($h % 3 === 0): ?><span class="bar-date"><?= $h ?></span><?php endif; ?>
        </div>
        <?php endfor; ?>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:22px" class="dash-cols">
    <div class="card" style="margin:0">
        <div class="card-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="M15 3h6v6"/><path d="M10 14 21 3"/></svg>今日来源 Top</div>
        <?php if (!$refTop): ?>
        <div class="empty"><div>今日暂无站外来源</div></div>
        <?php else: ?>
        <ul class="log-list">
            <?php foreach ($refTop as $host => $c): ?>
            <li>
                <span class="log-detail"><?= e($host) ?></span>
                <span class="tag"><?= $c ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
    <div class="card" style="margin:0">
        <div class="card-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 15l4-6 4 3 5-8"/></svg>今日页面 Top</div>
        <?php if (!$pageTop): ?>
        <div class="empty"><div>暂无访问数据</div></div>
        <?php else: ?>
        <ul class="log-list">
            <?php foreach ($pageTop as $p): ?>
            <li>
                <span class="log-detail"><?= e($p['page'] ?: '/') ?></span>
                <span class="tag"><?= $p['c'] ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
</div>
<style>
@media (max-width: 900px) { .dash-cols { grid-template-columns: 1fr !important; } }
</style>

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
