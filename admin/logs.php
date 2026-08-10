<?php
/**
 * 操作日志
 */
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/header.php';

$pdo = db();
$page = max(1, (int)($_GET['p'] ?? 1));
$per  = 30;
$total = (int)$pdo->query('SELECT COUNT(*) FROM admin_logs')->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$offset = ($page - 1) * $per;
$logs = $pdo->prepare("SELECT * FROM admin_logs ORDER BY id DESC LIMIT $per OFFSET $offset");
$logs->execute();

$badgeMap = [
    '登录'      => 'tag-green',
    '登出'      => 'tag',
    '新增友链'  => 'tag',
    '修改友链'  => 'tag',
    '删除友链'  => 'tag-red',
    '新增导航'  => 'tag',
    '修改导航'  => 'tag',
    '删除导航'  => 'tag-red',
    '通过申请'  => 'tag-green',
    '拒绝申请'  => 'tag-red',
    '保存设置'  => 'tag',
    '备份'      => 'tag-amber',
    '恢复'      => 'tag-amber',
    '导出数据'  => 'tag',
];

admin_header('logs');
flash_show();
?>
<h1 class="page-title">操作日志</h1>
<p class="page-sub">后台登录与关键操作记录,共 <?= $total ?> 条</p>

<div class="card">
    <?php if (!$total): ?>
    <div class="empty">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8M16 17H8M10 9H8"/></svg>
        <div>暂无操作记录</div>
    </div>
    <?php else: ?>
    <ul class="log-list">
        <?php foreach ($logs as $l): $cls = $badgeMap[$l['action']] ?? 'tag'; ?>
        <li>
            <span class="log-time"><?= e($l['created_at']) ?></span>
            <span class="log-action"><span class="tag <?= $cls ?>"><?= e($l['action']) ?></span></span>
            <span class="log-detail"><?= e($l['username'] . ($l['detail'] !== '' ? ' · ' . $l['detail'] : '')) ?></span>
            <span class="log-ip"><?= e($l['ip']) ?></span>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($pages > 1): ?>
    <div class="pager">
        <?php if ($page > 1): ?><a href="?p=<?= $page - 1 ?>">上一页</a><?php endif; ?>
        <span class="cur"><?= $page ?> / <?= $pages ?></span>
        <?php if ($page < $pages): ?><a href="?p=<?= $page + 1 ?>">下一页</a><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>
<?php admin_footer(); ?>
