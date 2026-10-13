<?php
/**
 * 导航站点卡片(被 panels/nav.php 循环 require)
 * 需要变量:$l(记录)、$isFirst、$isLast
 */
$nName = $l['name'] ?? '';
$nUrl = $l['url'] ?? '';
$nIcon = $l['icon'] ?? '';
$nDesc = $l['description'] ?? '';
$nId = (int)$l['id'];
$nType = $l['type'] ?? 'group';
$nGroup = $l['group_name'] ?? '';
$nInitial = mb_substr($nName, 0, 1);
// 图标类名可能含 "fab fa-telegram" 这类前缀,卡片上只显示主类
$nIconShort = trim(preg_replace('/^(fa[bsrl]|fas|far|fab)\s+/i', '', $nIcon));
?>
<div class="nav-card"
     data-name="<?= e($nName) ?>"
     data-url="<?= e($nUrl) ?>"
     data-desc="<?= e($nDesc) ?>"
     data-group="<?= e($nGroup) ?>"
     data-icon="<?= e($nIcon) ?>">
    <label class="nav-card-check" title="选择">
        <input type="checkbox" form="nav-bulk-form" name="ids[]" value="<?= $nId ?>" onchange="Nav.onCheck()">
        <span class="nav-check-box"></span>
    </label>

    <div class="nav-card-main">
        <div class="nav-card-ico <?= $nIcon === '' ? 'is-empty' : '' ?>">
            <?= e($nInitial) ?>
        </div>
        <div class="nav-card-body">
            <div class="nav-card-name">
                <?= e($nName) ?>
                <?php if ($nIcon === ''): ?>
                <span class="tag tag-red tag-xs" title="未设置图标">无图标</span>
                <?php else: ?>
                <span class="tag tag-xs" title="<?= e($nIcon) ?>"><?= e($nIconShort) ?></span>
                <?php endif; ?>
            </div>
            <a class="nav-card-url" href="<?= e($nUrl) ?>" target="_blank" rel="noopener noreferrer"><?= e($nUrl) ?></a>
            <div class="nav-card-desc"><?= e($nDesc ?: '无描述') ?></div>
        </div>
    </div>

    <div class="nav-card-ops">
        <form method="post" class="inline">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="scope" value="nav">
            <input type="hidden" name="action" value="move">
            <input type="hidden" name="id" value="<?= $nId ?>">
            <input type="hidden" name="dir" value="up">
            <button class="icon-btn" type="submit" title="上移" <?= $isFirst ? 'disabled' : '' ?>>↑</button>
        </form>
        <form method="post" class="inline">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="scope" value="nav">
            <input type="hidden" name="action" value="move">
            <input type="hidden" name="id" value="<?= $nId ?>">
            <input type="hidden" name="dir" value="down">
            <button class="icon-btn" type="submit" title="下移" <?= $isLast ? 'disabled' : '' ?>>↓</button>
        </form>
        <form method="post" class="inline">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="scope" value="nav">
            <input type="hidden" name="action" value="top">
            <input type="hidden" name="id" value="<?= $nId ?>">
            <button class="icon-btn" type="submit" title="置顶" <?= $isFirst ? 'disabled' : '' ?>>⇧</button>
        </form>
        <button class="icon-btn" type="button" title="编辑"
                data-id="<?= $nId ?>"
                data-name="<?= e($nName) ?>"
                data-url="<?= e($nUrl) ?>"
                data-icon="<?= e($nIcon) ?>"
                data-desc="<?= e($nDesc) ?>"
                data-type="<?= e($nType) ?>"
                data-group="<?= e($nGroup) ?>"
                onclick="Nav.open(this)">✎</button>
        <form method="post" class="inline" onsubmit="return confirm('确定删除「<?= e($nName) ?>」?')">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="scope" value="nav">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= $nId ?>">
            <button class="icon-btn icon-btn-danger" type="submit" title="删除">✕</button>
        </form>
    </div>
</div>
