<?php
/** 面板:导航管理(搜索 / 分组筛选 / 批量 / 排序) */
$featured = $pdo->query("SELECT * FROM nav_links WHERE type='featured' ORDER BY sort ASC, id ASC")->fetchAll();
$groupsRaw = $pdo->query("SELECT * FROM nav_links WHERE type='group' ORDER BY group_name ASC, sort ASC, id ASC")->fetchAll();
$grouped = [];
foreach ($groupsRaw as $g) {
    $grouped[$g['group_name']][] = $g;
}
$totalNav = count($featured) + count($groupsRaw);
?>

<div class="toolbar">
    <label class="search">
        <?= admin_icon('links') ?>
        <input type="search" id="nav-search" placeholder="搜索名称 / 链接 / 描述 / 分组…" autocomplete="off">
    </label>
    <div class="toolbar-spacer"></div>
    <span class="toolbar-meta">共 <b><?= $totalNav ?></b> 条 · <b><?= count($grouped) ?></b> 个分组</span>
    <button class="btn btn-primary" type="button" onclick="Nav.open(null)">+ 添加站点</button>
</div>

<div class="split">
    <!-- 分组筛选 -->
    <aside class="filter-rail">
        <div class="rail-head">分组</div>
        <a class="rail-item active" data-filter="all" href="javascript:;">全部 <span><?= $totalNav ?></span></a>
        <a class="rail-item" data-filter="featured" href="javascript:;">热门站点 <span><?= count($featured) ?></span></a>
        <?php foreach ($grouped as $gname => $items): ?>
        <a class="rail-item" data-filter="<?= e($gname) ?>" href="javascript:;"><?= e($gname) ?> <span><?= count($items) ?></span></a>
        <?php endforeach; ?>
        <div class="rail-foot">
            <button class="btn btn-sm btn-block" type="button" onclick="Nav.open(null,'group','')">+ 新建分组</button>
        </div>
    </aside>

    <div class="split-main">
        <!-- 批量操作条 -->
        <form method="post" id="nav-bulk-form" class="bulkbar" hidden>
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="scope" value="nav">
            <span class="bulkbar-count">已选 <b id="nav-sel-count">0</b> 项</span>
            <select name="target_group" class="bulkbar-select">
                <option value="">移动到分组…</option>
                <?php foreach (array_keys($grouped) as $gname): ?>
                <option value="<?= e($gname) ?>"><?= e($gname) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-sm" type="submit" name="action" value="bulk_move">移动</button>
            <button class="btn btn-sm btn-danger" type="submit" name="action" value="bulk_delete"
                    onclick="return confirm('确定删除选中的站点?此操作不可恢复')">删除</button>
            <button class="btn btn-sm btn-ghost" type="button" onclick="Nav.clearSel()">取消选择</button>
            <div class="bulkbar-ids"></div>
        </form>

        <section class="nav-section" data-section="featured">
            <h2 class="section-title">热门站点 <span class="muted small">(<?= count($featured) ?>)</span></h2>
            <?php if (!$featured): ?>
            <div class="empty"><div>暂无站点,点右上角添加</div></div>
            <?php else: ?>
            <div class="nav-cards">
                <?php foreach ($featured as $i => $l): $isFirst = $i === 0; $isLast = $i === count($featured) - 1; ?>
                <?php require __DIR__ . '/../includes/nav_card.php'; ?>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>

        <?php foreach ($grouped as $gname => $items): ?>
        <section class="nav-section" data-section="<?= e($gname) ?>">
            <h2 class="section-title"><?= e($gname) ?> <span class="muted small">(<?= count($items) ?>)</span></h2>
            <div class="nav-cards">
                <?php foreach ($items as $i => $l): $isFirst = $i === 0; $isLast = $i === count($items) - 1; ?>
                <?php require __DIR__ . '/../includes/nav_card.php'; ?>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endforeach; ?>

        <div class="empty" id="nav-no-result" hidden>
            <div>没有匹配的站点</div>
        </div>
    </div>
</div>

<!-- 弹窗:新增 / 编辑 -->
<div class="modal-mask" id="nav-modal" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="nav-modal-title">
        <div class="modal-head">
            <h3 id="nav-modal-title">添加站点</h3>
            <button class="modal-close" type="button" onclick="Nav.close()" aria-label="关闭">×</button>
        </div>
        <form method="post" class="form">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="scope" value="nav">
            <input type="hidden" name="action" id="nm-action" value="add">
            <input type="hidden" name="id" id="nm-id" value="">
            <label class="field">
                <span>站点名称</span>
                <input type="text" name="name" id="nm-name" required maxlength="60" placeholder="如 PanSou 搜索">
            </label>
            <label class="field">
                <span>链接 URL</span>
                <input type="url" name="url" id="nm-url" required maxlength="300" placeholder="https://pan.江江.com">
            </label>
            <label class="field">
                <span>图标(FontAwesome 类名,可留空)</span>
                <input type="text" name="icon" id="nm-icon" maxlength="60" placeholder="如 fa-hdd、fa-brands fa-telegram">
                <span class="hint">前台用 FontAwesome 6,常见:<code>fa-cloud</code> <code>fa-book</code> <code>fa-server</code> <code>fa-robot</code></span>
            </label>
            <label class="field">
                <span>描述(可留空)</span>
                <input type="text" name="description" id="nm-desc" maxlength="120" placeholder="一句话介绍">
            </label>
            <label class="field">
                <span>位置</span>
                <select name="type" id="nm-type" onchange="Nav.onTypeChange()">
                    <option value="featured">热门站点(首页推荐区)</option>
                    <option value="group">分组(站点索引)</option>
                </select>
            </label>
            <label class="field" id="nm-group-field">
                <span>所属分组</span>
                <input type="text" name="group_name" id="nm-group" list="nav-groups-list" maxlength="30" placeholder="选择已有分组或直接输入新名称">
                <datalist id="nav-groups-list">
                    <?php foreach (array_keys($grouped) as $gname): ?>
                    <option value="<?= e($gname) ?>">
                    <?php endforeach; ?>
                </datalist>
                <span class="hint">可直接输入新分组名,保存后自动创建</span>
            </label>
            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" onclick="Nav.close()">取消</button>
                <button class="btn btn-primary" type="submit" id="nm-submit">添加</button>
            </div>
        </form>
    </div>
</div>
