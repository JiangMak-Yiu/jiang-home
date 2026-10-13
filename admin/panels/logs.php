<?php
/** 面板:操作日志 */
$p = max(1, (int)($_GET['p'] ?? 1));
$per = 30;
$total = (int)$pdo->query('SELECT COUNT(*) FROM admin_logs')->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$p = min($p, $pages);
$offset = ($p - 1) * $per;
$stmt = $pdo->prepare('SELECT * FROM admin_logs ORDER BY id DESC LIMIT ' . $per . ' OFFSET ' . $offset);
$stmt->execute();
$logs = $stmt->fetchAll();

$badgeMap = [
    '登录' => 'tag-green', '登出' => 'tag',
    '新增友链' => 'tag', '修改友链' => 'tag', '删除友链' => 'tag-red',
    '新增导航' => 'tag', '修改导航' => 'tag', '删除导航' => 'tag-red',
    '批量删除导航' => 'tag-red', '批量移动导航' => 'tag-amber',
    '批量删除友链' => 'tag-red',
    '通过申请' => 'tag-green', '拒绝申请' => 'tag-red', '删除申请' => 'tag-red',
    '批量通过申请' => 'tag-green', '批量拒绝申请' => 'tag-red', '批量删除申请' => 'tag-red',
    '清空已处理申请' => 'tag-red',
    '保存设置' => 'tag', '修改密码' => 'tag-amber',
    '备份' => 'tag-amber', '恢复' => 'tag-amber', '删除备份' => 'tag-red', '导出数据' => 'tag',
    '站点巡检' => 'tag',
];
?>

<div class="toolbar">
    <label class="search">
        <?= admin_icon('logs') ?>
        <input type="search" id="logs-search" placeholder="搜索操作 / 用户 / 详情 / IP…" autocomplete="off">
    </label>
    <div class="toolbar-spacer"></div>
    <span class="toolbar-meta">共 <b><?= $total ?></b> 条</span>
</div>

<div class="card">
    <?php if (!$total): ?>
    <div class="empty"><div>暂无操作记录</div></div>
    <?php else: ?>
    <ul class="log-list" id="logs-list">
        <?php foreach ($logs as $l): $cls = $badgeMap[$l['action']] ?? 'tag'; ?>
        <li data-search="<?= e(mb_strtolower($l['action'] . ' ' . $l['username'] . ' ' . $l['detail'] . ' ' . $l['ip'])) ?>">
            <span class="log-time"><?= e($l['created_at']) ?></span>
            <span class="log-action"><span class="tag <?= $cls ?>"><?= e($l['action']) ?></span></span>
            <span class="log-detail"><?= e($l['username'] . ($l['detail'] !== '' ? ' · ' . $l['detail'] : '')) ?></span>
            <span class="log-ip"><?= e($l['ip']) ?></span>
        </li>
        <?php endforeach; ?>
    </ul>
    <div class="empty" id="logs-no-result" hidden><div>没有匹配的记录</div></div>

    <?php if ($pages > 1): ?>
    <div class="pager">
        <?php if ($p > 1): ?>
        <a class="btn btn-sm" href="/admin/?tab=logs&p=<?= $p - 1 ?>">← 上一页</a>
        <?php else: ?><span class="btn btn-sm" disabled>← 上一页</span><?php endif; ?>
        <span class="pager-cur">第 <?= $p ?> / <?= $pages ?> 页</span>
        <?php if ($p < $pages): ?>
        <a class="btn btn-sm" href="/admin/?tab=logs&p=<?= $p + 1 ?>">下一页 →</a>
        <?php else: ?><span class="btn btn-sm" disabled>下一页 →</span><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>
