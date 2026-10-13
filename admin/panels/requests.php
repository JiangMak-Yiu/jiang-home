<?php
/** 面板:友链申请审核 */
$pending = $pdo->query("SELECT * FROM friend_requests WHERE status='pending' ORDER BY id DESC")->fetchAll();
$done    = $pdo->query("SELECT * FROM friend_requests WHERE status!='pending' ORDER BY id DESC LIMIT 50")->fetchAll();
?>

<form method="post" id="req-bulk-form" class="bulkbar" hidden>
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="scope" value="requests">
    <input type="hidden" name="action" value="bulk">
    <span class="bulkbar-count">已选 <b id="req-sel-count">0</b> 项</span>
    <button class="btn btn-sm btn-primary" type="submit" name="op" value="approve">批量通过</button>
    <button class="btn btn-sm" type="submit" name="op" value="reject">批量拒绝</button>
    <button class="btn btn-sm btn-danger" type="submit" name="op" value="delete"
            onclick="return confirm('确定删除选中的申请记录?')">批量删除</button>
    <button class="btn btn-sm btn-ghost" type="button" onclick="Req.clearSel()">取消选择</button>
</form>

<div class="card">
    <div class="card-head">
        <div class="card-title"><?= admin_icon('requests') ?>待审核 <span class="muted small">(<?= count($pending) ?>)</span></div>
        <input type="search" class="mini-search" id="req-search" placeholder="搜索申请…" autocomplete="off">
    </div>

    <?php if (!$pending): ?>
    <div class="empty"><div>暂无待审核的申请</div></div>
    <?php else: ?>
    <div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th class="col-check"><input type="checkbox" onchange="Req.checkAll(this)"></th>
                <th>站点</th><th>链接</th><th>提交时间</th><th class="col-ops">操作</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($pending as $r): ?>
            <tr data-search="<?= e(mb_strtolower($r['name'] . ' ' . $r['url'] . ' ' . $r['description'])) ?>">
                <td class="col-check">
                    <input type="checkbox" form="req-bulk-form" name="ids[]" value="<?= (int)$r['id'] ?>" onchange="Req.onCheck()">
                </td>
                <td>
                    <div class="cell-name">
                        <?php if ($r['icon']): ?>
                        <img class="mini-icon" src="<?= e($r['icon']) ?>" alt="" onerror="this.style.display='none'">
                        <?php endif; ?>
                        <span><?= e($r['name']) ?></span>
                    </div>
                    <?php if ($r['description']): ?><div class="muted small"><?= e($r['description']) ?></div><?php endif; ?>
                </td>
                <td class="url-cell"><a href="<?= e($r['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($r['url']) ?></a></td>
                <td class="small muted"><?= e($r['created_at']) ?></td>
                <td class="col-ops">
                    <form method="post" class="inline">
                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                        <input type="hidden" name="scope" value="requests">
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button class="btn btn-sm btn-primary" type="submit">通过</button>
                    </form>
                    <form method="post" class="inline">
                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                        <input type="hidden" name="scope" value="requests">
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button class="btn btn-sm" type="submit">拒绝</button>
                    </form>
                    <form method="post" class="inline" onsubmit="return confirm('确定删除这条申请?')">
                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                        <input type="hidden" name="scope" value="requests">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button class="btn btn-sm btn-danger" type="submit">删除</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-head">
        <div class="card-title"><?= admin_icon('logs') ?>已处理 <span class="muted small">(<?= count($done) ?>)</span></div>
        <?php if ($done): ?>
        <form method="post" class="inline" onsubmit="return confirm('确定清空全部已处理记录?')">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="scope" value="requests">
            <input type="hidden" name="action" value="clear_done">
            <button class="btn btn-sm" type="submit">清空已处理</button>
        </form>
        <?php endif; ?>
    </div>
    <?php if (!$done): ?>
    <div class="empty"><div>暂无记录</div></div>
    <?php else: ?>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>站点</th><th>链接</th><th>状态</th><th>时间</th><th class="col-ops">操作</th></tr></thead>
        <tbody>
        <?php foreach ($done as $r): ?>
            <tr>
                <td><?= e($r['name']) ?></td>
                <td class="url-cell"><a href="<?= e($r['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($r['url']) ?></a></td>
                <td>
                    <?php if ($r['status'] === 'approved'): ?>
                    <span class="tag tag-green">已通过</span>
                    <?php else: ?>
                    <span class="tag tag-red">已拒绝</span>
                    <?php endif; ?>
                </td>
                <td class="small muted"><?= e($r['created_at']) ?></td>
                <td class="col-ops">
                    <form method="post" class="inline" onsubmit="return confirm('确定删除这条记录?')">
                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                        <input type="hidden" name="scope" value="requests">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button class="btn btn-sm btn-danger" type="submit">删除</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>
