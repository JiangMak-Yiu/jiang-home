<?php
/** 面板:友链管理 */
$links = $pdo->query('SELECT * FROM links ORDER BY sort ASC, id ASC')->fetchAll();
$cats = [];
foreach ($links as $l) { $cats[$l['category']] = ($cats[$l['category']] ?? 0) + 1; }
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM links WHERE id=?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}
$v = $edit ?: [];
$fv = fn(string $k, string $d = '') => e($v[$k] ?? $d);
?>

<div class="toolbar">
    <label class="search">
        <?= admin_icon('links') ?>
        <input type="search" id="links-search" placeholder="搜索名称 / 链接 / 分类…" autocomplete="off">
    </label>
    <div class="toolbar-spacer"></div>
    <span class="toolbar-meta">共 <b><?= count($links) ?></b> 条</span>
    <button class="btn btn-primary" type="button" onclick="Links.toggleForm()">
        <?= $edit ? '收起表单' : '+ 添加友链' ?>
    </button>
</div>

<div class="card form-card" id="link-form-card" <?= $edit ? '' : 'hidden' ?>>
    <div class="card-head">
        <div class="card-title"><?= admin_icon('links') ?><?= $edit ? '编辑友链' : '添加友链' ?></div>
        <?php if ($edit): ?><a class="card-link" href="/admin/?tab=links">取消编辑</a><?php endif; ?>
    </div>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="scope" value="links">
        <input type="hidden" name="action" value="<?= $edit ? 'update' : 'add' ?>">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>

        <div class="form-grid">
            <label class="field">
                <span>名称 *</span>
                <input type="text" name="name" value="<?= $fv('name') ?>" required maxlength="60">
            </label>
            <label class="field">
                <span>链接 URL *</span>
                <input type="url" name="url" value="<?= $fv('url') ?>" required maxlength="300" placeholder="https://example.com">
            </label>
            <label class="field">
                <span>图标 URL(头像)</span>
                <input type="url" name="icon" value="<?= $fv('icon') ?>" maxlength="300" placeholder="可留空">
            </label>
            <label class="field">
                <span>封面图 URL(推荐网站 / 项目显示)</span>
                <input type="url" name="cover" value="<?= $fv('cover') ?>" maxlength="300" placeholder="可留空">
            </label>
            <label class="field">
                <span>简介</span>
                <input type="text" name="description" value="<?= $fv('description') ?>" maxlength="120">
            </label>
            <label class="field">
                <span>分类</span>
                <input type="text" name="category" value="<?= $fv('category', '默认') ?>" maxlength="30" list="cat-list" placeholder="输入新分类或选择已有">
                <datalist id="cat-list">
                    <?php foreach (array_keys($cats) as $c): ?>
                    <option value="<?= e($c) ?>">
                    <?php endforeach; ?>
                </datalist>
            </label>
            <label class="field">
                <span>排序(越小越靠前)</span>
                <input type="number" name="sort" value="<?= $fv('sort', '0') ?>" min="0" max="9999">
            </label>
        </div>
        <div class="form-foot">
            <button class="btn btn-primary" type="submit"><?= $edit ? '保存修改' : '添加' ?></button>
            <?php if ($edit): ?><a class="btn btn-ghost" href="/admin/?tab=links">取消</a><?php endif; ?>
        </div>
    </form>
</div>

<form method="post" id="links-bulk-form" class="bulkbar" hidden>
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="scope" value="links">
    <span class="bulkbar-count">已选 <b id="links-sel-count">0</b> 项</span>
    <button class="btn btn-sm btn-danger" type="submit" name="action" value="bulk_delete"
            onclick="return confirm('确定删除选中的友链?此操作不可恢复')">批量删除</button>
    <button class="btn btn-sm btn-ghost" type="button" onclick="Links.clearSel()">取消选择</button>
</form>

<div class="card">
    <div class="card-head">
        <div class="card-title">友链列表 <span class="muted small">(<?= count($links) ?>)</span></div>
        <div class="chips">
            <button class="chip active" type="button" data-cat="all">全部 <?= count($links) ?></button>
            <?php foreach ($cats as $c => $n): ?>
            <button class="chip" type="button" data-cat="<?= e($c) ?>"><?= e($c) ?> <?= $n ?></button>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (!$links): ?>
    <div class="empty"><div>暂无友链,先添加一个吧</div></div>
    <?php else: ?>
    <div class="table-wrap">
    <table class="table" id="links-table">
        <thead>
            <tr>
                <th class="col-check"><input type="checkbox" onchange="Links.checkAll(this)"></th>
                <th>名称</th><th>分类</th><th>链接</th><th class="col-sort">排序</th><th class="col-ops">操作</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($links as $l): ?>
            <tr data-cat="<?= e($l['category']) ?>"
                data-search="<?= e(mb_strtolower($l['name'] . ' ' . $l['url'] . ' ' . $l['category'] . ' ' . $l['description'])) ?>">
                <td class="col-check">
                    <input type="checkbox" form="links-bulk-form" name="ids[]" value="<?= (int)$l['id'] ?>" onchange="Links.onCheck()">
                </td>
                <td>
                    <div class="cell-name">
                        <?php if ($l['icon']): ?>
                        <img class="mini-icon" src="<?= e($l['icon']) ?>" alt="" onerror="this.style.display='none'">
                        <?php endif; ?>
                        <span><?= e($l['name']) ?></span>
                    </div>
                    <?php if ($l['description']): ?><div class="muted small"><?= e($l['description']) ?></div><?php endif; ?>
                </td>
                <td><span class="tag"><?= e($l['category']) ?></span></td>
                <td class="url-cell"><a href="<?= e($l['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($l['url']) ?></a></td>
                <td class="col-sort"><?= (int)$l['sort'] ?></td>
                <td class="col-ops">
                    <a class="btn btn-sm" href="/admin/?tab=links&edit=<?= (int)$l['id'] ?>">编辑</a>
                    <form method="post" class="inline" onsubmit="return confirm('确定删除「<?= e($l['name']) ?>」?')">
                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                        <input type="hidden" name="scope" value="links">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
                        <button class="btn btn-sm btn-danger" type="submit">删除</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <div class="empty" id="links-no-result" hidden><div>没有匹配的友链</div></div>
    <?php endif; ?>
</div>
