<?php
/** 面板:修改密码 */
?>

<div class="card form-card form-narrow">
    <div class="card-head"><div class="card-title"><?= admin_icon('password') ?>修改登录密码</div></div>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="change_password">
        <label class="field">
            <span>当前密码</span>
            <input type="password" name="old_password" required autocomplete="current-password">
        </label>
        <label class="field">
            <span>新密码(至少 8 位)</span>
            <input type="password" name="new_password" required minlength="8" autocomplete="new-password">
        </label>
        <label class="field">
            <span>确认新密码</span>
            <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password">
        </label>
        <div class="form-foot">
            <button class="btn btn-primary" type="submit">修改密码</button>
        </div>
    </form>
</div>

<div class="notice notice-info">
    <span class="notice-ico">i</span>
    <div>登录账号:<b><?= e($_SESSION['username'] ?? '') ?></b>。连续 5 次密码错误会锁定该 IP 15 分钟;后台会话 30 分钟无操作自动登出。</div>
</div>
