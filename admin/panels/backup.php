<?php
/** 面板:数据备份 */
$backupDir = admin_backup_dir();
$backups = [];
foreach (glob($backupDir . '/site-backup-*.db') ?: [] as $f) {
    $backups[] = [
        'name' => basename($f),
        'size' => round(filesize($f) / 1024, 1),
        'time' => date('Y-m-d H:i:s', filemtime($f)),
    ];
}
$backups = array_reverse($backups);  // 新的在前
$dbSize = round((filesize(DB_PATH) ?: 0) / 1024, 1);
?>

<div class="toolbar">
    <a class="btn btn-primary" href="/admin/?tab=backup&action=backup">
        <?= admin_icon('backup') ?>立即备份
    </a>
    <span class="toolbar-meta">当前数据库 <b><?= $dbSize ?> KB</b> · 已有 <b><?= count($backups) ?></b> 个备份</span>
</div>

<div class="notice notice-info">
    <span class="notice-ico">i</span>
    <div>备份保存在 <code>data/backup/</code>,包含全部站点数据(导航、友链、申请、设置)。<b>下载后请妥善保存</b>,数据库内含管理密码哈希。</div>
</div>

<div class="card">
    <div class="card-head"><div class="card-title"><?= admin_icon('backup') ?>备份文件 <span class="muted small">(<?= count($backups) ?>)</span></div></div>
    <?php if (!$backups): ?>
    <div class="empty"><div>还没有备份,点上面的按钮生成一个吧</div></div>
    <?php else: ?>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>文件名</th><th>大小</th><th>时间</th><th class="col-ops">操作</th></tr></thead>
        <tbody>
        <?php foreach ($backups as $b): ?>
        <tr>
            <td class="mono"><?= e($b['name']) ?></td>
            <td><?= $b['size'] ?> KB</td>
            <td class="small muted"><?= e($b['time']) ?></td>
            <td class="col-ops">
                <a class="btn btn-sm" href="/admin/?tab=backup&action=download&file=<?= urlencode($b['name']) ?>">下载</a>
                <a class="btn btn-sm btn-danger" href="/admin/?tab=backup&action=delete&file=<?= urlencode($b['name']) ?>"
                   onclick="return confirm('确定删除 <?= e($b['name']) ?>?')">删除</a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-head"><div class="card-title"><?= admin_icon('system') ?>恢复方法</div></div>
    <ol class="steps">
        <li>下载需要恢复的备份文件</li>
        <li>用备份文件覆盖 <code>data/site.db</code>(建议先把当前库改名保留)</li>
        <li>刷新页面即可,无需修改任何配置</li>
    </ol>
</div>
