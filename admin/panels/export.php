<?php
/** 面板:数据导出 */
$counts = [
    'links'           => (int)$pdo->query('SELECT COUNT(*) FROM links')->fetchColumn(),
    'nav_links'       => (int)$pdo->query('SELECT COUNT(*) FROM nav_links')->fetchColumn(),
    'friend_requests' => (int)$pdo->query('SELECT COUNT(*) FROM friend_requests')->fetchColumn(),
];
$labels = ['links' => '友链数据', 'nav_links' => '导航数据', 'friend_requests' => '友链申请'];
?>

<div class="kpi-grid kpi-grid-3">
    <?php foreach ($counts as $t => $n): ?>
    <div class="kpi">
        <div class="kpi-ico kpi-ico-blue"><?= admin_icon('export') ?></div>
        <div class="kpi-body"><div class="kpi-num"><?= $n ?></div><div class="kpi-label"><?= e($labels[$t]) ?></div></div>
    </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-head">
        <div class="card-title"><?= admin_icon('export') ?>选择导出</div>
        <span class="card-meta">CSV 带 BOM,Excel 打开不乱码</span>
    </div>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>数据类型</th><th>记录数</th><th class="col-ops">导出</th></tr></thead>
        <tbody>
        <?php foreach ($counts as $t => $n): ?>
        <tr>
            <td><?= e($labels[$t]) ?></td>
            <td><?= $n ?> 条</td>
            <td class="col-ops">
                <form method="post" class="inline">
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                    <input type="hidden" name="export_type" value="<?= e($t) ?>">
                    <input type="hidden" name="export_format" value="csv">
                    <button class="btn btn-sm" type="submit">CSV 下载</button>
                </form>
                <form method="post" class="inline">
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                    <input type="hidden" name="export_type" value="<?= e($t) ?>">
                    <input type="hidden" name="export_format" value="json">
                    <button class="btn btn-sm" type="submit">JSON 下载</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
