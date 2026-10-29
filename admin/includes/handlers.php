<?php
/**
 * 后台全部 POST / GET 动作处理(单页 Tab 架构)
 *
 * 所有写操作集中在这里,由 admin/index.php 在渲染前统一调用。
 * 每个 handler 处理完后 redirect 回对应 tab,避免刷新重复提交。
 */

require_once __DIR__ . '/../../includes/functions.php';

/** 允许的 tab 白名单 */
const ADMIN_TABS = [
    'dashboard' => '仪表盘',
    'nav'       => '导航管理',
    'links'     => '友链管理',
    'requests'  => '友链申请',
    'health'    => '站点巡检',
    'stats'     => '访问统计',
    'logs'      => '操作日志',
    'settings'  => '站点设置',
    'export'    => '数据导出',
    'backup'    => '数据备份',
    'system'    => '系统信息',
    'password'  => '修改密码',
];

/** 当前 tab(校验白名单) */
function current_tab(): string
{
    $t = $_GET['tab'] ?? 'dashboard';
    return isset(ADMIN_TABS[$t]) ? $t : 'dashboard';
}

/** 跳回某个 tab */
function tab_redirect(string $tab, array $extra = []): void
{
    $q = array_merge(['tab' => $tab], $extra);
    redirect('/admin/?' . http_build_query($q));
}

/* ============================================================
 * 导航管理:nav_*
 * ============================================================ */

/** 同组统一重排 sort=1..n */
function nav_reorder_group(PDO $pdo, string $type, string $groupName): void
{
    $stmt = $pdo->prepare('SELECT id FROM nav_links WHERE type=? AND group_name=? ORDER BY sort ASC, id ASC');
    $stmt->execute([$type, $groupName]);
    $i = 1;
    $upd = $pdo->prepare('UPDATE nav_links SET sort=? WHERE id=?');
    foreach ($stmt->fetchAll() as $it) {
        $upd->execute([$i++, (int)$it['id']]);
    }
}

/** 同组邻居列表 */
function nav_group_items(PDO $pdo, string $type, string $groupName): array
{
    $stmt = $pdo->prepare('SELECT id, name, sort FROM nav_links WHERE type=? AND group_name=? ORDER BY sort ASC, id ASC');
    $stmt->execute([$type, $groupName]);
    return $stmt->fetchAll();
}

function handle_nav(PDO $pdo): void
{
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $type = ($_POST['type'] ?? '') === 'featured' ? 'featured' : 'group';
        $groupName = $type === 'featured' ? '' : trim($_POST['group_name'] ?? '默认');
        if ($type === 'group' && $groupName === '') $groupName = '默认';
        $stmt = $pdo->prepare('INSERT INTO nav_links (name, url, icon, description, type, group_name, sort) VALUES (?,?,?,?,?,?,999999)');
        $stmt->execute([
            trim($_POST['name'] ?? ''), trim($_POST['url'] ?? ''), trim($_POST['icon'] ?? ''),
            trim($_POST['description'] ?? ''), $type, $groupName,
        ]);
        nav_reorder_group($pdo, $type, $groupName);
        log_action('新增导航', trim($_POST['name'] ?? '') . ' [' . ($type === 'featured' ? '热门站点' : $groupName) . ']');
        flash_set('ok', '已添加「' . trim($_POST['name'] ?? '') . '」');
    } elseif ($action === 'update' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $type = ($_POST['type'] ?? '') === 'featured' ? 'featured' : 'group';
        $groupName = $type === 'featured' ? '' : trim($_POST['group_name'] ?? '默认');
        if ($type === 'group' && $groupName === '') $groupName = '默认';
        $stmt = $pdo->prepare('UPDATE nav_links SET name=?, url=?, icon=?, description=?, type=?, group_name=? WHERE id=?');
        $stmt->execute([
            trim($_POST['name'] ?? ''), trim($_POST['url'] ?? ''), trim($_POST['icon'] ?? ''),
            trim($_POST['description'] ?? ''), $type, $groupName, $id,
        ]);
        nav_reorder_group($pdo, $type, $groupName);
        log_action('修改导航', trim($_POST['name'] ?? '') . ' #' . $id);
        flash_set('ok', '已保存修改');
    } elseif ($action === 'delete' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $row = $pdo->prepare('SELECT * FROM nav_links WHERE id=?');
        $row->execute([$id]);
        $it = $row->fetch();
        if ($it) {
            $pdo->prepare('DELETE FROM nav_links WHERE id=?')->execute([$id]);
            nav_reorder_group($pdo, $it['type'], $it['group_name']);
            log_action('删除导航', ($it['name'] ?? '') . ' #' . $id);
            flash_set('ok', '已删除');
        }
    } elseif ($action === 'move' && isset($_POST['id'], $_POST['dir'])) {
        $id = (int)$_POST['id'];
        $dir = $_POST['dir'] === 'up' ? -1 : 1;
        $row = $pdo->prepare('SELECT * FROM nav_links WHERE id=?');
        $row->execute([$id]);
        $it = $row->fetch();
        if ($it) {
            $items = nav_group_items($pdo, $it['type'], $it['group_name']);
            $pos = null;
            foreach ($items as $i => $x) {
                if ((int)$x['id'] === $id) { $pos = $i; break; }
            }
            $target = $pos + $dir;
            if ($pos !== null && $target >= 0 && $target < count($items)) {
                $swap = (int)$items[$target]['id'];
                $tmp = (int)$items[$pos]['sort'];
                $pdo->prepare('UPDATE nav_links SET sort=? WHERE id=?')->execute([(int)$items[$target]['sort'], $id]);
                $pdo->prepare('UPDATE nav_links SET sort=? WHERE id=?')->execute([$tmp, $swap]);
                nav_reorder_group($pdo, $it['type'], $it['group_name']);
                log_action('调整导航排序', $it['name'] . ' ' . ($dir < 0 ? '上移' : '下移'));
            }
        }
    } elseif ($action === 'top' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $row = $pdo->prepare('SELECT * FROM nav_links WHERE id=?');
        $row->execute([$id]);
        $it = $row->fetch();
        if ($it) {
            $items = nav_group_items($pdo, $it['type'], $it['group_name']);
            if ($items && (int)$items[0]['id'] !== $id) {
                $pdo->prepare('UPDATE nav_links SET sort=-1 WHERE id=?')->execute([$id]);
                nav_reorder_group($pdo, $it['type'], $it['group_name']);
                log_action('调整导航排序', $it['name'] . ' 置顶');
            }
        }
    } elseif ($action === 'bulk_delete' && !empty($_POST['ids']) && is_array($_POST['ids'])) {
        $ids = array_values(array_filter(array_map('intval', $_POST['ids'])));
        if ($ids) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            // 先取出受影响的组,删除后统一重排
            $sel = $pdo->prepare("SELECT DISTINCT type, group_name FROM nav_links WHERE id IN ($in)");
            $sel->execute($ids);
            $affected = $sel->fetchAll();
            $pdo->prepare("DELETE FROM nav_links WHERE id IN ($in)")->execute($ids);
            foreach ($affected as $a) {
                nav_reorder_group($pdo, $a['type'], $a['group_name']);
            }
            log_action('批量删除导航', count($ids) . ' 条');
            flash_set('ok', '已删除 ' . count($ids) . ' 条');
        }
    } elseif ($action === 'bulk_move' && !empty($_POST['ids']) && is_array($_POST['ids']) && isset($_POST['target_group'])) {
        $ids = array_values(array_filter(array_map('intval', $_POST['ids'])));
        $target = trim((string)$_POST['target_group']);
        if ($ids && $target !== '') {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $sel = $pdo->prepare("SELECT DISTINCT type, group_name FROM nav_links WHERE id IN ($in)");
            $sel->execute($ids);
            $affected = $sel->fetchAll();
            $upd = $pdo->prepare("UPDATE nav_links SET type='group', group_name=?, sort=999999 WHERE id IN ($in)");
            $upd->execute(array_merge([$target], $ids));
            foreach ($affected as $a) {
                nav_reorder_group($pdo, $a['type'], $a['group_name']);
            }
            nav_reorder_group($pdo, 'group', $target);
            log_action('批量移动导航', count($ids) . ' 条 → ' . $target);
            flash_set('ok', '已移动 ' . count($ids) . ' 条到「' . $target . '」');
        }
    }
    tab_redirect('nav');
}

/* ============================================================
 * 友链管理:links_*
 * ============================================================ */

function handle_links(PDO $pdo): void
{
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $stmt = $pdo->prepare('INSERT INTO links (name, url, icon, cover, description, category, sort) VALUES (?,?,?,?,?,?,?)');
        $stmt->execute([
            trim($_POST['name'] ?? ''), trim($_POST['url'] ?? ''), trim($_POST['icon'] ?? ''),
            trim($_POST['cover'] ?? ''), trim($_POST['description'] ?? ''),
            trim($_POST['category'] ?: '默认'), (int)($_POST['sort'] ?? 0),
        ]);
        flash_set('ok', '友链已添加');
        log_action('新增友链', trim($_POST['name'] ?? ''));
    } elseif ($action === 'update' && isset($_POST['id'])) {
        $stmt = $pdo->prepare('UPDATE links SET name=?, url=?, icon=?, cover=?, description=?, category=?, sort=? WHERE id=?');
        $stmt->execute([
            trim($_POST['name'] ?? ''), trim($_POST['url'] ?? ''), trim($_POST['icon'] ?? ''),
            trim($_POST['cover'] ?? ''), trim($_POST['description'] ?? ''),
            trim($_POST['category'] ?: '默认'), (int)($_POST['sort'] ?? 0), (int)$_POST['id'],
        ]);
        flash_set('ok', '友链已更新');
        log_action('修改友链', trim($_POST['name'] ?? '') . ' #' . (int)$_POST['id']);
    } elseif ($action === 'delete' && isset($_POST['id'])) {
        $pdo->prepare('DELETE FROM links WHERE id=?')->execute([(int)$_POST['id']]);
        log_action('删除友链', '#' . (int)$_POST['id']);
        flash_set('ok', '友链已删除');
    } elseif ($action === 'bulk_delete' && !empty($_POST['ids']) && is_array($_POST['ids'])) {
        $ids = array_values(array_filter(array_map('intval', $_POST['ids'])));
        if ($ids) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $pdo->prepare("DELETE FROM links WHERE id IN ($in)")->execute($ids);
            log_action('批量删除友链', count($ids) . ' 条');
            flash_set('ok', '已删除 ' . count($ids) . ' 条');
        }
    }
    tab_redirect('links');
}

/* ============================================================
 * 友链申请:req_*
 * ============================================================ */

function handle_requests(PDO $pdo): void
{
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'approve' && $id) {
        $stmt = $pdo->prepare('SELECT * FROM friend_requests WHERE id=?');
        $stmt->execute([$id]);
        $r = $stmt->fetch();
        if ($r) {
            $stmt = $pdo->prepare('INSERT INTO links (name, url, icon, cover, description, category, sort) VALUES (?,?,?,?,?,?,?)');
            $stmt->execute([$r['name'], $r['url'], $r['icon'], '', $r['description'], '推荐网站', 99]);
            $pdo->prepare('UPDATE friend_requests SET status=? WHERE id=?')->execute(['approved', $id]);
            flash_set('ok', "已通过「{$r['name']}」并加入友链");
            log_action('通过申请', $r['name'] . ' → ' . $r['url']);
        }
    } elseif ($action === 'reject' && $id) {
        $pdo->prepare('UPDATE friend_requests SET status=? WHERE id=?')->execute(['rejected', $id]);
        log_action('拒绝申请', '#' . $id);
        flash_set('ok', '已拒绝该申请');
    } elseif ($action === 'delete' && $id) {
        $pdo->prepare('DELETE FROM friend_requests WHERE id=?')->execute([$id]);
        log_action('删除申请', '#' . $id);
        flash_set('ok', '已删除记录');
    } elseif ($action === 'bulk' && !empty($_POST['ids']) && is_array($_POST['ids'])) {
        $ids = array_values(array_filter(array_map('intval', $_POST['ids'])));
        $op = $_POST['op'] ?? '';
        if ($ids) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            if ($op === 'approve') {
                // 批量通过:逐条插入友链
                $sel = $pdo->prepare("SELECT * FROM friend_requests WHERE id IN ($in) AND status='pending'");
                $sel->execute($ids);
                $ins = $pdo->prepare('INSERT INTO links (name, url, icon, cover, description, category, sort) VALUES (?,?,?,?,?,?,?)');
                $upd = $pdo->prepare("UPDATE friend_requests SET status='approved' WHERE id=?");
                $n = 0;
                foreach ($sel->fetchAll() as $r) {
                    $ins->execute([$r['name'], $r['url'], $r['icon'], '', $r['description'], '推荐网站', 99]);
                    $upd->execute([(int)$r['id']]);
                    $n++;
                }
                log_action('批量通过申请', $n . ' 条');
                flash_set('ok', '已通过 ' . $n . ' 条并加入友链');
            } elseif ($op === 'reject') {
                $pdo->prepare("UPDATE friend_requests SET status='rejected' WHERE id IN ($in)")->execute($ids);
                log_action('批量拒绝申请', count($ids) . ' 条');
                flash_set('ok', '已拒绝 ' . count($ids) . ' 条');
            } elseif ($op === 'delete') {
                $pdo->prepare("DELETE FROM friend_requests WHERE id IN ($in)")->execute($ids);
                log_action('批量删除申请', count($ids) . ' 条');
                flash_set('ok', '已删除 ' . count($ids) . ' 条');
            }
        }
    } elseif ($action === 'clear_done') {
        $n = $pdo->exec("DELETE FROM friend_requests WHERE status!='pending'");
        log_action('清空已处理申请', $n . ' 条');
        flash_set('ok', '已清空 ' . (int)$n . ' 条已处理记录');
    }
    tab_redirect('requests');
}

/* ============================================================
 * 站点设置 / 密码 / 备份
 * ============================================================ */

function handle_settings(PDO $pdo): void
{
    $fields = ['site_title', 'site_desc', 'site_notice', 'site_icp', 'site_footer',
               'site_hero_name', 'site_hero_desc', 'site_qq_url', 'site_tg_url',
               'site_avatar', 'site_roles', 'site_typing', 'custom_css'];
    foreach ($fields as $f) {
        set_setting($f, trim($_POST[$f] ?? ''));
    }
    log_action('保存设置', '站点设置已更新');
    flash_set('ok', '设置已保存');
    tab_redirect('settings');
}

function handle_password(PDO $pdo): void
{
    $old = $_POST['old_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE id=?');
    $stmt->execute([(int)$_SESSION['uid']]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($old, $user['password_hash'])) {
        flash_set('error', '当前密码不正确');
    } elseif (strlen($new) < 8) {
        flash_set('error', '新密码至少 8 位');
    } elseif ($new !== $confirm) {
        flash_set('error', '两次输入的新密码不一致');
    } else {
        $upd = $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?');
        $upd->execute([password_hash($new, PASSWORD_DEFAULT), (int)$_SESSION['uid']]);
        log_action('修改密码', '密码已更新');
        flash_set('ok', '密码修改成功');
    }
    tab_redirect('password');
}

/** 备份目录 */
function admin_backup_dir(): string
{
    $dir = dirname(DB_PATH) . '/backup';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    return $dir;
}

function handle_backup(PDO $pdo, string $action): void
{
    $backupDir = admin_backup_dir();

    if ($action === 'backup') {
        $name = 'site-backup-' . date('Ymd-His') . '.db';
        try {
            db()->exec("VACUUM INTO '" . str_replace("'", "''", $backupDir . '/' . $name) . "'");
            log_action('备份', $name);
            flash_set('ok', "备份成功: {$name}");
        } catch (Exception $e) {
            if (@copy(DB_PATH, $backupDir . '/' . $name)) {
                log_action('备份', $name . '(文件复制)');
                flash_set('ok', "备份成功(文件复制): {$name}");
            } else {
                flash_set('error', '备份失败: ' . $e->getMessage());
            }
        }
        tab_redirect('backup');
    }

    if ($action === 'delete' && isset($_GET['file'])) {
        $file = basename((string)$_GET['file']);
        $path = $backupDir . '/' . $file;
        if (preg_match('/^site-backup-[\d-]+\.db$/', $file) && file_exists($path)) {
            unlink($path);
            log_action('删除备份', $file);
            flash_set('ok', "已删除备份: {$file}");
        }
        tab_redirect('backup');
    }
}

/** 备份下载(输出文件流,必须在任何 HTML 之前调用) */
function try_backup_download(): void
{
    if (($_GET['action'] ?? '') !== 'download' || !isset($_GET['file'])) return;
    $file = basename((string)$_GET['file']);
    $path = admin_backup_dir() . '/' . $file;
    if (preg_match('/^site-backup-[\d-]+\.db$/', $file) && file_exists($path)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }
    tab_redirect('backup');
}

/* ============================================================
 * 数据导出:CSV / JSON(输出流)
 * ============================================================ */

function try_export(PDO $pdo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['export_type'], $_POST['export_format'])) return;
    csrf_check();

    $type = $_POST['export_type'];
    $format = $_POST['export_format'] === 'json' ? 'json' : 'csv';
    // 表名白名单,防注入
    $map = ['links' => '友链', 'nav_links' => '导航', 'friend_requests' => '友链申请'];
    if (!isset($map[$type])) {
        flash_set('error', '参数错误');
        tab_redirect('export');
    }

    $rows = $pdo->query("SELECT * FROM $type ORDER BY id")->fetchAll();
    $fname = $type . '_' . date('Ymd_His') . '.' . $format;

    if ($format === 'json') {
        $body = json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } else {
        $out = fopen('php://temp', 'r+');
        if ($rows) {
            fputcsv($out, array_keys($rows[0]));
            foreach ($rows as $r) {
                fputcsv($out, array_values($r));
            }
        }
        rewind($out);
        $body = stream_get_contents($out);
        fclose($out);
        $body = "\xEF\xBB\xBF" . $body; // BOM,Excel 不乱码
    }

    log_action('导出数据', $map[$type] . ' → ' . $fname . '(' . count($rows) . '条)');

    header('Content-Type: ' . ($format === 'json' ? 'application/json' : 'text/csv') . '; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    header('Content-Length: ' . strlen($body));
    echo $body;
    exit;
}
