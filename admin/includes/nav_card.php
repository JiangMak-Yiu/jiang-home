<?php
/**
 * 导航站点卡片(被 nav.php 循环 include)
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
?>
<div class="site-card" data-name="<?= e($nName) ?>" data-url="<?= e($nUrl) ?>" data-desc="<?= e($nDesc) ?>">
    <div class="site-ico"><?= e($nInitial) ?></div>
    <div class="site-body">
        <div class="site-name">
            <?= e($nName) ?>
            <?php if ($nIcon !== ''): ?><span class="small muted">[<?= e($nIcon) ?>]</span><?php endif; ?>
        </div>
        <div class="site-url"><a href="<?= e($nUrl) ?>" target="_blank"><?= e($nUrl) ?></a></div>
        <div class="site-desc"><?= e($nDesc ?: '无描述') ?></div>
        <div class="site-ops" style="margin-top:8px">
            <form method="post" class="inline"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="move"><input type="hidden" name="id" value="<?= $nId ?>"><input type="hidden" name="dir" value="up">
                <button class="btn btn-sm" type="submit" title="上移" <?= $isFirst ? 'disabled' : '' ?>>↑</button></form>
            <form method="post" class="inline"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="move"><input type="hidden" name="id" value="<?= $nId ?>"><input type="hidden" name="dir" value="down">
                <button class="btn btn-sm" type="submit" title="下移" <?= $isLast ? 'disabled' : '' ?>>↓</button></form>
            <form method="post" class="inline"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="top"><input type="hidden" name="id" value="<?= $nId ?>">
                <button class="btn btn-sm" type="submit" title="置顶" <?= $isFirst ? 'disabled' : '' ?>>置顶</button></form>
            <button class="btn btn-sm" type="button"
                data-id="<?= $nId ?>"
                data-name="<?= e($nName) ?>"
                data-url="<?= e($nUrl) ?>"
                data-icon="<?= e($nIcon) ?>"
                data-desc="<?= e($nDesc) ?>"
                data-type="<?= e($nType) ?>"
                data-group="<?= e($nGroup) ?>"
                onclick="openModalFrom(this)">编辑</button>
            <form method="post" class="inline" onsubmit="return confirm('确定删除「<?= e($nName) ?>」?')"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $nId ?>">
                <button class="btn btn-sm btn-danger" type="submit">删除</button></form>
        </div>
    </div>
</div>
