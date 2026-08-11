<?php
/**
 * 导航管理 v2:分组导航 + 卡片 + 弹窗编辑 + 上下移动排序
 */
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/header.php';

$pdo = db();

/** 同组统一重排 sort=1..n(移动/置顶后调用) */
function reorder_group(PDO $pdo, string $type, string $groupName): void
{
    $stmt = $pdo->prepare("SELECT id FROM nav_links WHERE type=? AND group_name=? ORDER BY sort ASC, id ASC");
    $stmt->execute([$type, $groupName]);
    $i = 1;
    $upd = $pdo->prepare('UPDATE nav_links SET sort=? WHERE id=?');
    foreach ($stmt->fetchAll() as $it) {
        $upd->execute([$i++, (int)$it['id']]);
    }
}

/** 同组邻居列表 */
function group_items(PDO $pdo, string $type, string $groupName): array
{
    $stmt = $pdo->prepare("SELECT id, name, sort FROM nav_links WHERE type=? AND group_name=? ORDER BY sort ASC, id ASC");
    $stmt->execute([$type, $groupName]);
    return $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $type = $_POST['type'] === 'featured' ? 'featured' : 'group';
        $groupName = $type === 'featured' ? '' : trim($_POST['group_name'] ?? '默认');
        if ($type === 'group' && $groupName === '') $groupName = '默认';
        $stmt = $pdo->prepare('INSERT INTO nav_links (name, url, icon, description, type, group_name, sort) VALUES (?,?,?,?,?,?,999999)');
        $stmt->execute([
            trim($_POST['name'] ?? ''), trim($_POST['url'] ?? ''), trim($_POST['icon'] ?? ''),
            trim($_POST['description'] ?? ''), $type, $groupName,
        ]);
        reorder_group($pdo, $type, $groupName);  // 999999 占位,重排后自动排末尾
        log_action('新增导航', trim($_POST['name'] ?? '') . ' [' . ($type === 'featured' ? '常用入口' : $groupName) . ']');
        flash_set('ok', '已添加「' . trim($_POST['name'] ?? '') . '」');
    } elseif ($action === 'update' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $type = $_POST['type'] === 'featured' ? 'featured' : 'group';
        $groupName = $type === 'featured' ? '' : trim($_POST['group_name'] ?? '默认');
        if ($type === 'group' && $groupName === '') $groupName = '默认';
        $stmt = $pdo->prepare('UPDATE nav_links SET name=?, url=?, icon=?, description=?, type=?, group_name=? WHERE id=?');
        $stmt->execute([
            trim($_POST['name'] ?? ''), trim($_POST['url'] ?? ''), trim($_POST['icon'] ?? ''),
            trim($_POST['description'] ?? ''), $type, $groupName, $id,
        ]);
        reorder_group($pdo, $type, $groupName);
        log_action('修改导航', trim($_POST['name'] ?? '') . ' #' . $id);
        flash_set('ok', '已保存修改');
    } elseif ($action === 'delete' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $row = $pdo->prepare('SELECT * FROM nav_links WHERE id=?');
        $row->execute([$id]);
        $it = $row->fetch();
        if ($it) {
            $pdo->prepare('DELETE FROM nav_links WHERE id=?')->execute([$id]);
            reorder_group($pdo, $it['type'], $it['group_name']);
            log_action('删除导航', ($it['name'] ?? '') . ' #' . $id);
            flash_set('ok', '已删除');
        }
    } elseif ($action === 'move' && isset($_POST['id'], $_POST['dir'])) {
        // 上下移动:同组内与相邻项交换
        $id = (int)$_POST['id'];
        $dir = $_POST['dir'] === 'up' ? -1 : 1;
        $row = $pdo->prepare('SELECT * FROM nav_links WHERE id=?');
        $row->execute([$id]);
        $it = $row->fetch();
        if ($it) {
            $items = group_items($pdo, $it['type'], $it['group_name']);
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
                reorder_group($pdo, $it['type'], $it['group_name']);
                log_action('调整导航排序', $it['name'] . ' ' . ($dir < 0 ? '上移' : '下移'));
            }
        }
    } elseif ($action === 'top' && isset($_POST['id'])) {
        // 置顶:移到同组第一个
        $id = (int)$_POST['id'];
        $row = $pdo->prepare('SELECT * FROM nav_links WHERE id=?');
        $row->execute([$id]);
        $it = $row->fetch();
        if ($it) {
            $items = group_items($pdo, $it['type'], $it['group_name']);
            if ($items && (int)$items[0]['id'] !== $id) {
                // 把当前项 sort 设为 0(最小),其余后移
                $pdo->prepare('UPDATE nav_links SET sort=-1 WHERE id=?')->execute([$id]);
                reorder_group($pdo, $it['type'], $it['group_name']);
                log_action('调整导航排序', $it['name'] . ' 置顶');
            }
        }
    }
    redirect('/admin/nav.php');
}

// 数据
$featured = $pdo->query("SELECT * FROM nav_links WHERE type='featured' ORDER BY sort ASC, id ASC")->fetchAll();
$groupsRaw = $pdo->query("SELECT * FROM nav_links WHERE type='group' ORDER BY group_name ASC, sort ASC, id ASC")->fetchAll();
$grouped = [];
foreach ($groupsRaw as $g) {
    $grouped[$g['group_name']][] = $g;
}

admin_header('nav');
flash_show();
?>
<h1 class="page-title">导航管理</h1>
<p class="page-sub">共 <?= count($featured) + count($groupsRaw) ?> 个站点 · <?= count($grouped) ?> 个分组 · 支持搜索 / 上下移动排序</p>

<div class="nav-manage">
    <!-- 左侧分组导航 -->
    <aside class="nav-groups">
        <div class="nav-groups-head">分组</div>
        <a class="nav-group-item active" data-filter="all" href="javascript:;">全部 <span><?= count($featured) + count($groupsRaw) ?></span></a>
        <a class="nav-group-item" data-filter="featured" href="javascript:;">常用入口 <span><?= count($featured) ?></span></a>
        <?php foreach ($grouped as $gname => $items): ?>
        <a class="nav-group-item" data-filter="<?= e($gname) ?>" href="javascript:;"><?= e($gname) ?> <span><?= count($items) ?></span></a>
        <?php endforeach; ?>
        <div class="nav-groups-new">
            <button class="btn btn-sm" type="button" onclick="openModal(null, 'group', '')">+ 新建分组</button>
        </div>
    </aside>

    <!-- 右侧内容 -->
    <div class="nav-main">
        <!-- 工具条 -->
        <div class="nav-toolbar">
            <div class="nav-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                <input id="nav-search-input" type="text" placeholder="搜索站点名称 / 链接 / 描述...">
            </div>
            <button class="btn btn-primary" type="button" onclick="openModal(null)">+ 添加站点</button>
        </div>

        <!-- 常用入口 -->
        <section class="nav-section" data-section="featured">
            <h2 class="nav-section-title">常用入口 <span class="muted small">(<?= count($featured) ?>)</span></h2>
            <?php if (!$featured): ?>
            <div class="empty"><div>暂无站点,点右上角添加</div></div>
            <?php else: ?>
            <div class="nav-cards">
                <?php foreach ($featured as $i => $l): $isFirst = $i === 0; $isLast = $i === count($featured) - 1; ?>
                <?php include __DIR__ . '/includes/nav_card.php'; ?>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>

        <!-- 各分组 -->
        <?php foreach ($grouped as $gname => $items): ?>
        <section class="nav-section" data-section="<?= e($gname) ?>">
            <h2 class="nav-section-title"><?= e($gname) ?> <span class="muted small">(<?= count($items) ?>)</span></h2>
            <div class="nav-cards">
                <?php foreach ($items as $i => $l): $isFirst = $i === 0; $isLast = $i === count($items) - 1; ?>
                <?php include __DIR__ . '/includes/nav_card.php'; ?>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endforeach; ?>

        <div class="empty" id="no-result" style="display:none"><div>没有匹配的站点</div></div>
    </div>
</div>

<!-- 弹窗:新增/编辑 -->
<div class="modal-mask" id="nav-modal" style="display:none">
    <div class="modal">
        <div class="modal-head">
            <h3 id="modal-title">添加站点</h3>
            <button class="modal-close" type="button" onclick="closeModal()">×</button>
        </div>
        <form method="post" class="form">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" id="m-action" value="add">
            <input type="hidden" name="id" id="m-id" value="">
            <label class="field">
                <span>站点名称</span>
                <input type="text" name="name" id="m-name" required maxlength="60" placeholder="如 PanSou 搜索">
            </label>
            <label class="field">
                <span>链接 URL</span>
                <input type="url" name="url" id="m-url" required maxlength="300" placeholder="https://pan.江江.com">
            </label>
            <label class="field">
                <span>图标(FontAwesome 类名,可留空)</span>
                <input type="text" name="icon" id="m-icon" maxlength="60" placeholder="如 fa-hdd、fa-brands fa-telegram">
            </label>
            <label class="field">
                <span>描述(可留空)</span>
                <input type="text" name="description" id="m-desc" maxlength="120" placeholder="一句话介绍">
            </label>
            <label class="field">
                <span>位置</span>
                <select name="type" id="m-type" onchange="onTypeChange()">
                    <option value="featured">常用入口(首页推荐区)</option>
                    <option value="group">分组(站点索引)</option>
                </select>
            </label>
            <label class="field" id="m-group-field">
                <span>所属分组</span>
                <select name="group_name" id="m-group" required>
                    <?php foreach ($grouped as $gname => $items): ?>
                    <option value="<?= e($gname) ?>"><?= e($gname) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="hint">如无合适分组,点左侧「+ 新建分组」先建分组</span>
            </label>
            <div class="modal-foot">
                <button class="btn" type="button" onclick="closeModal()">取消</button>
                <button class="btn btn-primary" type="submit" id="m-submit">添加</button>
            </div>
        </form>
    </div>
</div>

<style>
/* ===== 导航管理 v2 布局 ===== */
.nav-manage { display: flex; gap: 22px; align-items: flex-start; }
.nav-groups {
    width: 180px; flex-shrink: 0;
    background: linear-gradient(180deg, rgba(19,40,61,.92), rgba(16,33,58,.92));
    border: 1px solid var(--border); border-radius: var(--radius);
    padding: 12px; position: sticky; top: 24px;
    display: flex; flex-direction: column; gap: 2px;
}
.nav-groups-head {
    font-size: 11px; color: var(--muted); text-transform: uppercase;
    letter-spacing: .08em; padding: 4px 10px 8px;
}
.nav-group-item {
    display: flex; justify-content: space-between; align-items: center;
    color: var(--muted); text-decoration: none; padding: 8px 10px;
    border-radius: 8px; font-size: 13px; transition: all .15s ease;
}
.nav-group-item span {
    background: var(--panel-2); border-radius: 999px;
    padding: 1px 8px; font-size: 11px; font-family: var(--font-num);
}
.nav-group-item:hover { background: var(--panel-2); color: var(--text); text-decoration: none; }
.nav-group-item.active { background: var(--accent-soft); color: var(--accent-2); font-weight: 600; }
.nav-group-item.active span { background: var(--accent); color: #fff; }
.nav-groups-new { border-top: 1px solid var(--border); margin-top: 8px; padding-top: 10px; text-align: center; }
.nav-main { flex: 1; min-width: 0; }

.nav-toolbar { display: flex; gap: 12px; margin-bottom: 20px; align-items: center; }
.nav-search {
    flex: 1; display: flex; align-items: center; gap: 8px;
    background: var(--panel-2); border: 1px solid var(--border);
    border-radius: 10px; padding: 0 12px; height: 40px;
}
.nav-search svg { width: 15px; height: 15px; color: var(--muted); flex-shrink: 0; }
.nav-search input {
    background: none; border: none; outline: none; color: var(--text);
    font-size: 14px; width: 100%; font-family: inherit;
}
.nav-search input::placeholder { color: var(--muted); }
.nav-search:focus-within { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(91,141,239,.12); }

.nav-section { margin-bottom: 26px; }
.nav-section-title {
    font-size: 15px; font-weight: 600; color: var(--accent-2);
    margin-bottom: 12px; padding-bottom: 8px;
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center; gap: 8px;
}
.nav-section-title::before {
    content: ""; width: 3px; height: 14px; border-radius: 2px;
    background: linear-gradient(180deg, var(--accent-2), var(--accent));
}
.nav-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 12px; }

/* 站点卡片 */
.site-card {
    background: linear-gradient(180deg, rgba(19,40,61,.92), rgba(16,33,58,.92));
    border: 1px solid var(--border); border-radius: 12px;
    padding: 14px; display: flex; gap: 12px; align-items: flex-start;
    transition: transform .15s ease, border-color .15s ease;
}
.site-card:hover { transform: translateY(-2px); border-color: var(--border-strong); }
.site-ico {
    width: 42px; height: 42px; border-radius: 10px; flex-shrink: 0;
    background: linear-gradient(135deg, var(--accent), var(--accent-2));
    color: #fff; font-weight: 700; font-size: 18px;
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 2px 8px rgba(91,141,239,.3);
}
.site-body { flex: 1; min-width: 0; }
.site-name { font-weight: 600; font-size: 14px; display: flex; align-items: center; gap: 6px; }
.site-url {
    color: var(--muted); font-size: 12px; margin: 3px 0 5px;
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
}
.site-url a { color: var(--muted); }
.site-desc { font-size: 12px; color: var(--muted); opacity: .85; min-height: 16px; }
.site-ops { display: flex; gap: 4px; flex-shrink: 0; flex-wrap: wrap; justify-content: flex-end; }
.site-ops .btn { padding: 3px 8px; font-size: 12px; }
.site-ops form { display: inline; }

/* 弹窗 */
.modal-mask {
    position: fixed; inset: 0; z-index: 100;
    background: rgba(3, 10, 20, .65); backdrop-filter: blur(3px);
    display: flex; align-items: center; justify-content: center;
    padding: 20px;
}
.modal {
    width: 100%; max-width: 480px; max-height: 90vh; overflow-y: auto;
    background: linear-gradient(180deg, var(--panel), #10213A);
    border: 1px solid var(--border-strong); border-radius: 16px;
    padding: 22px 24px;
    box-shadow: 0 16px 60px rgba(3, 10, 20, .6);
}
.modal-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
.modal-head h3 { font-size: 17px; }
.modal-close {
    background: var(--panel-2); border: 1px solid var(--border); color: var(--muted);
    width: 28px; height: 28px; border-radius: 8px; cursor: pointer; font-size: 16px; line-height: 1;
}
.modal-close:hover { color: var(--text); border-color: var(--accent); }
.modal-foot { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; }

@media (max-width: 900px) {
    .nav-manage { flex-direction: column; }
    .nav-groups { width: 100%; position: static; flex-direction: row; flex-wrap: wrap; gap: 4px; }
    .nav-groups-head { width: 100%; }
    .nav-group-item span { display: none; }
    .nav-groups-new { border-top: none; margin-top: 0; padding-top: 0; }
    .nav-toolbar { flex-direction: column; align-items: stretch; }
}
</style>

<script>
let currentFilter = 'all';

function filterNav(filter, el) {
    currentFilter = filter;
    document.querySelectorAll('.nav-group-item').forEach(a => a.classList.toggle('active', a.dataset.filter === filter));
    applySearch();
}

function applySearch() {
    const kw = document.getElementById('nav-search-input').value.trim().toLowerCase();
    let visible = 0;
    document.querySelectorAll('.nav-section').forEach(sec => {
        const secFilter = sec.dataset.section;
        const matchSection = currentFilter === 'all' || currentFilter === secFilter;
        let secHas = false;
        sec.querySelectorAll('.site-card').forEach(card => {
            const text = (card.dataset.name + ' ' + card.dataset.url + ' ' + card.dataset.desc).toLowerCase();
            const match = !kw || text.includes(kw);
            card.style.display = (matchSection && match) ? '' : 'none';
            if (matchSection && match) { visible++; secHas = true; }
        });
        sec.style.display = secHas ? '' : 'none';
    });
    document.getElementById('no-result').style.display = visible ? 'none' : 'block';
}

/* 弹窗 */
function openModalFrom(btn) {
    openModal({
        id: btn.dataset.id, name: btn.dataset.name, url: btn.dataset.url,
        icon: btn.dataset.icon, desc: btn.dataset.desc,
        type: btn.dataset.type, group: btn.dataset.group
    });
}

function openModal(edit, presetType, presetGroup) {
    const form = document.querySelector('#nav-modal form');
    form.reset();
    document.getElementById('m-action').value = edit ? 'update' : 'add';
    document.getElementById('m-id').value = edit ? edit.id : '';
    document.getElementById('m-name').value = edit ? edit.name : '';
    document.getElementById('m-url').value = edit ? edit.url : '';
    document.getElementById('m-icon').value = edit ? (edit.icon || '') : '';
    document.getElementById('m-desc').value = edit ? (edit.desc || '') : '';
    document.getElementById('m-type').value = edit ? edit.type : (presetType || 'featured');
    if (edit && edit.group) document.getElementById('m-group').value = edit.group;
    if (presetGroup) document.getElementById('m-group').value = presetGroup;
    document.getElementById('modal-title').textContent = edit ? '编辑站点' : '添加站点';
    document.getElementById('m-submit').textContent = edit ? '保存修改' : '添加';
    onTypeChange();
    document.getElementById('nav-modal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('nav-modal').style.display = 'none';
}

function onTypeChange() {
    const t = document.getElementById('m-type').value;
    document.getElementById('m-group-field').style.display = t === 'group' ? '' : 'none';
    document.getElementById('m-group').required = t === 'group';
}

document.getElementById('nav-search-input').addEventListener('input', applySearch);
document.querySelectorAll('.nav-group-item').forEach(a => {
    a.addEventListener('click', () => filterNav(a.dataset.filter, a));
});
document.getElementById('nav-modal').addEventListener('click', e => {
    if (e.target === document.getElementById('nav-modal')) closeModal();
});
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
</script>
<?php admin_footer(); ?>
