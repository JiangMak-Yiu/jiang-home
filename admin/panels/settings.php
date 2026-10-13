<?php
/** 面板:站点设置 */
$fields = ['site_title', 'site_desc', 'site_notice', 'site_icp', 'site_footer',
           'site_hero_name', 'site_hero_desc', 'site_qq_url', 'site_tg_url',
           'site_avatar', 'site_roles', 'site_typing', 'custom_css'];
$vals = [];
foreach ($fields as $f) { $vals[$f] = setting($f); }
?>

<form method="post">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="save_settings">

    <div class="card">
        <div class="card-head"><div class="card-title"><?= admin_icon('settings') ?>基础信息</div></div>
        <div class="form-grid">
            <label class="field">
                <span>站点标题(浏览器标签页标题)</span>
                <input type="text" name="site_title" value="<?= e($vals['site_title']) ?>" maxlength="60">
            </label>
            <label class="field">
                <span>站点简介(SEO 描述)</span>
                <input type="text" name="site_desc" value="<?= e($vals['site_desc']) ?>" maxlength="200">
            </label>
            <label class="field">
                <span>页脚版权文字</span>
                <input type="text" name="site_footer" value="<?= e($vals['site_footer']) ?>" maxlength="120">
            </label>
            <label class="field">
                <span>ICP 备案号(留空不显示)</span>
                <input type="text" name="site_icp" value="<?= e($vals['site_icp']) ?>" maxlength="60">
            </label>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div class="card-title"><?= admin_icon('flower') ?>首页 Hero 区</div></div>
        <div class="form-grid">
            <label class="field">
                <span>主页大标题</span>
                <input type="text" name="site_hero_name" value="<?= e($vals['site_hero_name']) ?>" maxlength="60">
            </label>
            <label class="field">
                <span>主页副标题</span>
                <input type="text" name="site_hero_desc" value="<?= e($vals['site_hero_desc']) ?>" maxlength="120">
            </label>
            <label class="field">
                <span>头像 URL</span>
                <input type="text" name="site_avatar" value="<?= e($vals['site_avatar']) ?>" maxlength="300" placeholder="./favicon.ico">
            </label>
            <label class="field">
                <span>角色标签</span>
                <input type="text" name="site_roles" value="<?= e($vals['site_roles']) ?>" maxlength="300">
                <span class="hint">格式 <code>图标:文字</code>,英文逗号分隔,如 <code>fa-child:小学生,fa-seedling:小白</code></span>
            </label>
            <label class="field field-full">
                <span>打字机文字</span>
                <input type="text" name="site_typing" value="<?= e($vals['site_typing']) ?>" maxlength="200">
                <span class="hint">英文逗号分隔,如 <code>编程,公益,创新,分享</code></span>
            </label>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div class="card-title"><?= admin_icon('logs') ?>公告与联系方式</div></div>
        <div class="form-grid">
            <label class="field field-full">
                <span>公告(留空则不显示)</span>
                <textarea name="site_notice" rows="3" maxlength="500"><?= e($vals['site_notice']) ?></textarea>
                <span class="hint">支持 HTML,如 <code>&lt;a href="https://…"&gt;链接&lt;/a&gt;</code>。会同时显示在进站弹窗与首页公告条。</span>
            </label>
            <label class="field">
                <span>QQ 群链接(留空不显示)</span>
                <input type="url" name="site_qq_url" value="<?= e($vals['site_qq_url']) ?>" maxlength="300" placeholder="https://qm.qq.com/q/…">
            </label>
            <label class="field">
                <span>Telegram 链接(留空不显示)</span>
                <input type="url" name="site_tg_url" value="<?= e($vals['site_tg_url']) ?>" maxlength="300" placeholder="https://t.me/…">
            </label>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div class="card-title"><?= admin_icon('export') ?>自定义 CSS</div></div>
        <label class="field field-full">
            <span>注入到前台页面的样式</span>
            <textarea name="custom_css" rows="8" maxlength="4000" spellcheck="false"
                      placeholder="/* 例如: .hero-title h1 { color: #7fb3ff; } */"><?= e($vals['custom_css']) ?></textarea>
            <span class="hint">内容会直接写入 <code>&lt;style&gt;</code> 标签,不要包含 <code>&lt;style&gt;</code> 标签本身。</span>
        </label>
    </div>

    <div class="sticky-save">
        <button class="btn btn-primary" type="submit">保存全部设置</button>
        <span class="muted small">修改后立即生效于前台</span>
    </div>
</form>
