<?php
/**
 * 后台登录页
 */
session_start();
require_once __DIR__ . '/includes/auth.php';

// 已登录则直接进仪表盘
if (!empty($_SESSION['uid'])) {
    redirect('/admin/?tab=dashboard');
}

$error = '';
if (isset($_GET['timeout'])) {
    $error = '登录已超时,请重新登录';
}
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$maxFails = 5;      // 连续失败 5 次
$lockMinutes = 15;  // 锁定 15 分钟

// 检查是否被锁定
if ($ip) {
    $stmt = db()->prepare('SELECT fails, locked_until FROM login_attempts WHERE ip=?');
    $stmt->execute([$ip]);
    $attempt = $stmt->fetch();
    if ($attempt && $attempt['locked_until'] !== '') {
        $until = strtotime($attempt['locked_until']);
        if ($until > time()) {
            $mins = ceil(($until - time()) / 60);
            $error = "失败次数过多,已锁定,请 {$mins} 分钟后再试";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        // 登录成功:清空失败记录
        if ($ip) {
            db()->prepare('DELETE FROM login_attempts WHERE ip=?')->execute([$ip]);
        }
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['last_active'] = time();
        log_action('登录', $user['username']);
        redirect('/admin/?tab=dashboard');
    }

    // 记录失败
    if ($ip) {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT fails FROM login_attempts WHERE ip=?');
        $stmt->execute([$ip]);
        $fails = (int)($stmt->fetchColumn() ?: 0) + 1;
        $locked = $fails >= $maxFails ? date('Y-m-d H:i:s', time() + $lockMinutes * 60) : '';
        $pdo->prepare('INSERT INTO login_attempts (ip, fails, locked_until) VALUES (?,?,?)
            ON CONFLICT(ip) DO UPDATE SET fails=excluded.fails, locked_until=excluded.locked_until')
            ->execute([$ip, $fails, $locked]);
        $error = $fails >= $maxFails
            ? "连续失败 {$maxFails} 次,已锁定 {$lockMinutes} 分钟"
            : "用户名或密码错误(还可尝试 " . ($maxFails - $fails) . " 次)";
    } else {
        $error = '用户名或密码错误';
    }
}

// 登录页左栏的站点读数(真实数据,取不到就显示 0,不影响登录)
$navCount = $linkCount = $weekPv = 0;
try {
    $navCount  = (int)db()->query("SELECT COUNT(*) FROM nav_links")->fetchColumn();
    $linkCount = (int)db()->query("SELECT COUNT(*) FROM links")->fetchColumn();
    $weekPv    = (int)db()->query("SELECT COUNT(*) FROM visits WHERE date >= date('now','-6 days')")->fetchColumn();
} catch (Throwable $e) {
    // 统计失败不影响登录
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>登录 · 江江.com 后台</title>
<link rel="stylesheet" href="https://cdn.staticfile.org/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="/assets/admin.css?v=4">
<link rel="stylesheet" href="/assets/admin-login.css?v=2">
</head>
<body class="login-body">
<div class="lg-shell">

    <aside class="lg-brand">
        <div class="lg-brand-top">
            <span class="lg-dot" aria-hidden="true"></span>
            <span>JIANGJIANG · ADMIN</span>
        </div>

        <div class="lg-brand-main">
            <span class="lg-rule" aria-hidden="true"></span>
            <h1 class="lg-wordmark">江江<em>.com</em></h1>
            <p class="lg-brand-sub">站点控制台</p>
            <p class="lg-brand-desc">导航条目、友链、访客数据与站点设置，都在这一处维护。</p>
        </div>

        <dl class="lg-readout">
            <div>
                <dt>导航条目</dt>
                <dd><?= (int)$navCount ?></dd>
            </div>
            <div>
                <dt>友链</dt>
                <dd><?= (int)$linkCount ?></dd>
            </div>
            <div>
                <dt>近 7 天访问</dt>
                <dd><?= number_format($weekPv) ?></dd>
            </div>
        </dl>
    </aside>

    <main class="lg-panel">
        <div class="lg-card">
            <p class="lg-eyebrow">SIGN IN</p>
            <h2 class="lg-title">登录后台</h2>
            <p class="lg-hint">仅限站长本人使用</p>

            <?php if ($error): ?><div class="flash flash-error" role="alert"><span class="flash-ico" aria-hidden="true">!</span><span><?= e($error) ?></span></div><?php endif; ?>

            <form method="post" class="lg-form">
                <label class="lg-field">
                    <span>用户名</span>
                    <div class="lg-input">
                        <i class="fas fa-user" aria-hidden="true"></i>
                        <input type="text" name="username" required autofocus autocomplete="username" spellcheck="false">
                    </div>
                </label>

                <label class="lg-field">
                    <span>密码</span>
                    <div class="lg-input">
                        <i class="fas fa-lock" aria-hidden="true"></i>
                        <input id="lg-pass" type="password" name="password" required autocomplete="current-password">
                        <button type="button" class="lg-eye" id="lg-eye" aria-label="显示密码" aria-pressed="false">
                            <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </label>

                <button class="lg-submit" type="submit">
                    登录 <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </button>
            </form>

            <p class="lg-back"><a href="/">← 返回前台</a></p>
        </div>
    </main>

</div>
<script>
(function () {
    var btn = document.getElementById('lg-eye');
    var pass = document.getElementById('lg-pass');
    if (!btn || !pass) return;
    btn.addEventListener('click', function () {
        var show = pass.type === 'password';
        pass.type = show ? 'text' : 'password';
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        btn.setAttribute('aria-label', show ? '隐藏密码' : '显示密码');
        btn.querySelector('i').className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
        pass.focus();
    });
})();
</script>
</body>
</html>
