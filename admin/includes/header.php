<?php
/**
 * 后台公共布局 v3 -- 单页 Tab 架构
 *
 * 顶部为站点品牌 + 工具区,左侧为竖排 Tab,右侧为面板内容。
 */

/** 全部 tab 定义:id => [名称, 图标 key, 分组] */
function admin_tabs(): array
{
    return [
        'dashboard' => ['仪表盘',   'dashboard', '概览'],
        'stats'     => ['访问统计', 'stats',     '概览'],
        'health'    => ['站点巡检', 'health',    '概览'],

        'nav'       => ['导航管理', 'nav',       '内容'],
        'links'     => ['友链管理', 'links',     '内容'],
        'requests'  => ['友链申请', 'requests',  '内容'],

        'settings'  => ['站点设置', 'settings',  '系统'],
        'logs'      => ['操作日志', 'logs',      '系统'],
        'export'    => ['数据导出', 'export',    '系统'],
        'backup'    => ['数据备份', 'backup',    '系统'],
        'system'    => ['系统信息', 'system',    '系统'],
        'password'  => ['修改密码', 'password',  '系统'],
    ];
}

/** FontAwesome 6 图标别名(Section 3.C:使用图标库,不手绘 SVG 路径) */
function admin_icon(string $key): string
{
    static $ico = [
        'dashboard' => 'fa-gauge-high',
        'health'    => 'fa-heart-pulse',
        'stats'     => 'fa-chart-line',
        'nav'       => 'fa-compass',
        'links'     => 'fa-link',
        'requests'  => 'fa-inbox',
        'logs'      => 'fa-clock-rotate-left',
        'export'    => 'fa-file-export',
        'system'    => 'fa-server',
        'settings'  => 'fa-sliders',
        'backup'    => 'fa-database',
        'password'  => 'fa-key',
        'flower'    => 'fa-arrow-up-right-from-square',
        'logout'    => 'fa-right-from-bracket',
    ];
    $cls = $ico[$key] ?? $ico['dashboard'];
    return '<i class="fa-solid ' . $cls . '" aria-hidden="true"></i>';
}

function admin_header(string $active = 'dashboard', string $sub = '', int $pendCount = 0): void
{
    $site = setting('site_title', '江江的小站');
    $tabs = admin_tabs();
    // 按分组聚合
    $grouped = [];
    foreach ($tabs as $id => [$name, $ico, $group]) {
        $grouped[$group][$id] = $name;
    }
    ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($tabs[$active][0] ?? '后台') ?> - 江江.com 后台</title>
<link rel="stylesheet" href="https://cdn.staticfile.org/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="/assets/admin.css?v=4">
</head>
<body>
<div class="admin-wrap">
    <aside class="sidebar">
        <div class="brand">
            <span class="brand-dot"></span>
            <span class="brand-text"><?= e($site) ?> <small>后台</small></span>
        </div>

        <nav class="tabs" role="tablist" aria-label="后台功能">
            <?php foreach ($grouped as $group => $items): ?>
            <div class="tab-group-label"><?= e($group) ?></div>
            <?php foreach ($items as $id => $name): ?>
            <a class="tab-item <?= $active === $id ? 'active' : '' ?>"
               href="/admin/?tab=<?= e($id) ?>"
               role="tab"
               aria-selected="<?= $active === $id ? 'true' : 'false' ?>"
               data-tab="<?= e($id) ?>">
                <?= admin_icon($tabs[$id][1]) ?>
                <span class="tab-name"><?= e($name) ?></span>
                <?php if ($id === 'requests' && $pendCount > 0): ?>
                <span class="tab-badge"><?= $pendCount ?></span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-foot">
            <a class="tab-item" href="/" target="_blank" rel="noopener">
                <?= admin_icon('flower') ?><span class="tab-name">查看前台</span>
            </a>
            <a class="tab-item" href="/admin/logout.php">
                <?= admin_icon('logout') ?>
                <span class="tab-name">退出登录</span>
            </a>
        </div>
    </aside>

    <main class="content">
        <header class="page-head">
            <div class="page-head-text">
                <h1 class="page-title"><?= e($tabs[$active][0] ?? '') ?></h1>
                <?php if ($sub !== ''): ?><p class="page-sub"><?= e($sub) ?></p><?php endif; ?>
            </div>
            <div class="page-head-side">
                <div class="who">
                    <span class="who-avatar"><?= e(mb_substr((string)($_SESSION['username'] ?? 'A'), 0, 1)) ?></span>
                    <span class="who-name"><?= e($_SESSION['username'] ?? '') ?></span>
                </div>
            </div>
        </header>
    <?php
}

function admin_footer(): void
{
    ?>
    </main>
</div>
<script src="/assets/admin.js?v=3"></script>
</body>
</html>
    <?php
}

/** 闪现消息(一次性提示) */
function flash_set(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function flash_show(): void
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        $cls = $f['type'] === 'error' ? 'flash-error' : 'flash-ok';
        $ico = $f['type'] === 'error' ? '!' : '✓';
        echo '<div class="flash ' . $cls . '"><span class="flash-ico">' . $ico . '</span>' . e($f['msg']) . '</div>';
        unset($_SESSION['flash']);
    }
}
