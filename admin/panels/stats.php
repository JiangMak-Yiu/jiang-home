<?php
/** 面板:访问统计 */
$today     = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));

$todayPv = (int)$pdo->query("SELECT COUNT(*) FROM visits WHERE date='$today'")->fetchColumn();
$todayUv = (int)$pdo->query("SELECT COUNT(DISTINCT ip) FROM visits WHERE date='$today' AND ip!=''")->fetchColumn();
$yestPv  = (int)$pdo->query("SELECT COUNT(*) FROM visits WHERE date='$yesterday'")->fetchColumn();
$totalPv = (int)$pdo->query('SELECT COUNT(*) FROM visits')->fetchColumn();
$totalUv = (int)$pdo->query("SELECT COUNT(DISTINCT ip) FROM visits WHERE ip!=''")->fetchColumn();

// 同比昨日
$delta = $yestPv > 0 ? round(($todayPv - $yestPv) / $yestPv * 100, 1) : null;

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

$hours = array_fill(0, 24, 0);
foreach ($pdo->query("SELECT substr(created_at, 12, 2) h, COUNT(*) c FROM visits WHERE date='$today' GROUP BY h")->fetchAll() as $r) {
    $hours[(int)$r['h']] = (int)$r['c'];
}
$maxHour = max(1, max($hours));

$refAgg = [];
foreach ($pdo->query("SELECT referer FROM visits WHERE referer != '' AND date='$today'")->fetchAll() as $r) {
    if (str_contains($r['referer'], 'xn--9swa.com')) continue;
    $host = parse_url($r['referer'], PHP_URL_HOST) ?: $r['referer'];
    $refAgg[$host] = ($refAgg[$host] ?? 0) + 1;
}
arsort($refAgg);
$refTop = array_slice($refAgg, 0, 8, true);

$pageTop = $pdo->query("SELECT page, COUNT(*) c FROM visits WHERE date='$today' GROUP BY page ORDER BY c DESC LIMIT 8")->fetchAll();
$recent  = $pdo->query('SELECT * FROM visits ORDER BY id DESC LIMIT 20')->fetchAll();
?>

<div class="kpi-grid">
    <div class="kpi">
        <div class="kpi-ico kpi-ico-blue"><?= admin_icon('stats') ?></div>
        <div class="kpi-body">
            <div class="kpi-num"><?= $todayPv ?></div>
            <div class="kpi-label">今日访问 PV
                <?php if ($delta !== null): ?>
                <span class="delta <?= $delta >= 0 ? 'up' : 'down' ?>"><?= $delta >= 0 ? '↑' : '↓' ?><?= abs($delta) ?>%</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="kpi">
        <div class="kpi-ico kpi-ico-green"><?= admin_icon('health') ?></div>
        <div class="kpi-body"><div class="kpi-num"><?= $todayUv ?></div><div class="kpi-label">今日访客 UV</div></div>
    </div>
    <div class="kpi">
        <div class="kpi-ico kpi-ico-violet"><?= admin_icon('stats') ?></div>
        <div class="kpi-body"><div class="kpi-num"><?= $yestPv ?></div><div class="kpi-label">昨日访问 PV</div></div>
    </div>
    <div class="kpi">
        <div class="kpi-ico kpi-ico-amber"><?= admin_icon('system') ?></div>
        <div class="kpi-body"><div class="kpi-num"><?= $totalPv ?></div><div class="kpi-label">累计访问 PV</div></div>
    </div>
    <div class="kpi">
        <div class="kpi-ico kpi-ico-red"><?= admin_icon('requests') ?></div>
        <div class="kpi-body"><div class="kpi-num"><?= $totalUv ?></div><div class="kpi-label">累计访客 UV</div></div>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <div class="card-title"><?= admin_icon('stats') ?>最近 7 天趋势</div>
        <span class="card-meta">峰值 <?= $maxPv ?> PV</span>
    </div>
    <div class="bar-chart">
        <?php foreach ($days as $d): ?>
        <div class="bar-col" title="<?= $d['label'] ?>:<?= $d['pv'] ?> PV / <?= $d['uv'] ?> UV">
            <span class="bar-val"><?= $d['pv'] ?></span>
            <div class="bar" style="height:<?= max(4, round($d['pv'] / $maxPv * 100)) ?>%"></div>
            <span class="bar-date"><?= $d['label'] ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <div class="card-title"><?= admin_icon('stats') ?>今日 24 小时分布</div>
        <span class="card-meta">峰值 <?= $maxHour ?> PV</span>
    </div>
    <div class="bar-chart bar-chart-tight">
        <?php for ($h = 0; $h < 24; $h++): ?>
        <div class="bar-col" title="<?= $h ?> 时:<?= $hours[$h] ?> PV">
            <div class="bar" style="height:<?= max(3, round($hours[$h] / $maxHour * 100)) ?>%"></div>
            <?php if ($h % 3 === 0): ?><span class="bar-date"><?= $h ?></span><?php endif; ?>
        </div>
        <?php endfor; ?>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><div class="card-title"><?= admin_icon('export') ?>今日来源 Top</div></div>
        <?php if (!$refTop): ?>
        <div class="empty"><div>今日暂无站外来源</div></div>
        <?php else: ?>
        <ul class="log-list">
            <?php foreach ($refTop as $host => $c): ?>
            <li><span class="log-detail"><?= e($host) ?></span><span class="tag"><?= $c ?></span></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
    <div class="card">
        <div class="card-head"><div class="card-title"><?= admin_icon('nav') ?>今日页面 Top</div></div>
        <?php if (!$pageTop): ?>
        <div class="empty"><div>暂无访问数据</div></div>
        <?php else: ?>
        <ul class="log-list">
            <?php foreach ($pageTop as $p): ?>
            <li><span class="log-detail"><?= e($p['page'] ?: '/') ?></span><span class="tag"><?= $p['c'] ?></span></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-head"><div class="card-title"><?= admin_icon('logs') ?>最近访问</div></div>
    <?php if (!$recent): ?>
    <div class="empty"><div>还没有访问数据,访问一次前台首页就有了</div></div>
    <?php else: ?>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>时间</th><th>IP</th><th>页面</th><th>来源</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $v): ?>
        <tr>
            <td class="small muted"><?= e($v['created_at']) ?></td>
            <td class="small muted"><?= e($v['ip']) ?></td>
            <td class="url-cell small"><a href="<?= e($v['page']) ?>" target="_blank" rel="noopener noreferrer"><?= e($v['page']) ?></a></td>
            <td class="url-cell small muted"><?= e(mb_substr($v['referer'] ?: '-', 0, 60)) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>
