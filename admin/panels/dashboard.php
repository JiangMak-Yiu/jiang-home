<?php
/** 面板:仪表盘 */
$linkCount = (int)$pdo->query('SELECT COUNT(*) FROM links')->fetchColumn();
$reqCount  = (int)$pdo->query("SELECT COUNT(*) FROM friend_requests WHERE status='pending'")->fetchColumn();
$navCount  = (int)$pdo->query('SELECT COUNT(*) FROM nav_links')->fetchColumn();
$navNoIcon = (int)$pdo->query("SELECT COUNT(*) FROM nav_links WHERE trim(icon)=''")->fetchColumn();

$today   = date('Y-m-d');
$todayPv = (int)$pdo->query("SELECT COUNT(*) FROM visits WHERE date='$today'")->fetchColumn();
$todayUv = (int)$pdo->query("SELECT COUNT(DISTINCT ip) FROM visits WHERE date='$today' AND ip!=''")->fetchColumn();
$totalPv = (int)$pdo->query('SELECT COUNT(*) FROM visits')->fetchColumn();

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
?>

<div class="kpi-grid">
    <div class="kpi">
        <div class="kpi-ico kpi-ico-blue"><?= admin_icon('stats') ?></div>
        <div class="kpi-body"><div class="kpi-num"><?= $todayPv ?></div><div class="kpi-label">今日访问 PV</div></div>
    </div>
    <div class="kpi">
        <div class="kpi-ico kpi-ico-green"><?= admin_icon('health') ?></div>
        <div class="kpi-body"><div class="kpi-num"><?= $todayUv ?></div><div class="kpi-label">今日访客 UV</div></div>
    </div>
    <div class="kpi">
        <div class="kpi-ico kpi-ico-violet"><?= admin_icon('nav') ?></div>
        <div class="kpi-body"><div class="kpi-num"><?= $navCount ?></div><div class="kpi-label">导航条目</div></div>
    </div>
    <div class="kpi">
        <div class="kpi-ico kpi-ico-amber"><?= admin_icon('links') ?></div>
        <div class="kpi-body"><div class="kpi-num"><?= $linkCount ?></div><div class="kpi-label">友链总数</div></div>
    </div>
    <div class="kpi">
        <div class="kpi-ico kpi-ico-red"><?= admin_icon('requests') ?></div>
        <div class="kpi-body"><div class="kpi-num"><?= $reqCount ?></div><div class="kpi-label">待审申请</div></div>
    </div>
    <div class="kpi">
        <div class="kpi-ico kpi-ico-blue"><?= admin_icon('system') ?></div>
        <div class="kpi-body"><div class="kpi-num"><?= $totalPv ?></div><div class="kpi-label">累计访问 PV</div></div>
    </div>
</div>

<?php if ($navNoIcon > 0): ?>
<div class="notice notice-warn">
    <span class="notice-ico">!</span>
    <div>有 <b><?= $navNoIcon ?></b> 个导航条目没有设置图标,前台会显示为空白方块。
        <a href="/admin/?tab=nav">去补图标 →</a></div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-head">
        <div class="card-title"><?= admin_icon('stats') ?>近 7 天访问趋势</div>
        <span class="card-meta">峰值 <?= $maxPv ?> PV</span>
    </div>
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

<div class="grid-2">
    <div class="card">
        <div class="card-head">
            <div class="card-title"><?= admin_icon('requests') ?>待审核申请</div>
            <?php if ($recentReqs): ?><a class="card-link" href="/admin/?tab=requests">全部 →</a><?php endif; ?>
        </div>
        <?php if (!$recentReqs): ?>
        <div class="empty"><div>没有待审核的申请</div></div>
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
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head">
            <div class="card-title"><?= admin_icon('logs') ?>最近操作</div>
            <?php if ($recentLogs): ?><a class="card-link" href="/admin/?tab=logs">全部 →</a><?php endif; ?>
        </div>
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
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-head"><div class="card-title"><?= admin_icon('flower') ?>快捷操作</div></div>
    <div class="quick-actions">
        <a class="btn" href="/admin/?tab=nav">管理导航</a>
        <a class="btn" href="/admin/?tab=links">管理友链</a>
        <a class="btn" href="/admin/?tab=requests">审核申请<?= $reqCount ? " ({$reqCount})" : '' ?></a>
        <a class="btn" href="/admin/?tab=health">站点巡检</a>
        <a class="btn" href="/admin/?tab=settings">站点设置</a>
        <a class="btn" href="/admin/?tab=backup">立即备份</a>
    </div>
</div>
