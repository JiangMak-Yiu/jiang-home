<?php
/**
 * 数据导出(CSV / JSON)
 */
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/header.php';

$pdo = db();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['type'], $_POST['format']) && csrf_check()) {
    $type   = $_POST['type'];
    $format = $_POST['format'] === 'json' ? 'json' : 'csv';
    $tables = ['links' => '友链', 'nav' => '导航', 'requests' => '友链申请'];
    if (isset($tables[$type])) {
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
            $body = "\xEF\xBB\xBF" . $body; // BOM,Excel 打开不乱码
        }

        header('Content-Type: ' . ($format === 'json' ? 'application/json' : 'text/csv') . '; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        header('Content-Length: ' . strlen($body));
        echo $body;
        log_action('导出数据', $tables[$type] . ' → ' . $fname . '(' . count($rows) . '条)');
        exit;
    }
    $msg = '参数错误';
}

$counts = [
    'links'    => (int)$pdo->query('SELECT COUNT(*) FROM links')->fetchColumn(),
    'nav'      => (int)$pdo->query('SELECT COUNT(*) FROM nav_links')->fetchColumn(),
    'requests' => (int)$pdo->query('SELECT COUNT(*) FROM friend_requests')->fetchColumn(),
];

admin_header('export');
flash_show();
if ($msg) echo '<div class="flash flash-error">' . e($msg) . '</div>';
?>
<h1 class="page-title">数据导出</h1>
<p class="page-sub">一键导出为 CSV(Excel 可直接打开)或 JSON,便于备份与迁移</p>

<div class="stats">
    <div class="stat-card"><div class="stat-num"><?= $counts['links'] ?></div><div class="stat-label">友链数据</div></div>
    <div class="stat-card"><div class="stat-num"><?= $counts['nav'] ?></div><div class="stat-label">导航数据</div></div>
    <div class="stat-card"><div class="stat-num"><?= $counts['requests'] ?></div><div class="stat-label">申请记录</div></div>
</div>

<div class="card">
    <div class="card-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>选择导出</div>
    <table class="table">
        <thead><tr><th>数据类型</th><th>记录数</th><th>导出操作</th></tr></thead>
        <tbody>
        <?php foreach (['links' => '友链数据', 'nav' => '导航数据', 'requests' => '友链申请'] as $t => $label): ?>
        <tr>
            <td data-label="类型"><?= $label ?></td>
            <td data-label="记录数"><?= $counts[$t] ?> 条</td>
            <td data-label="操作">
                <form method="post" class="inline" style="display:inline-flex;gap:8px">
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                    <input type="hidden" name="type" value="<?= $t ?>">
                    <input type="hidden" name="format" value="csv">
                    <button class="btn btn-sm" type="submit">CSV 下载</button>
                </form>
                <form method="post" class="inline" style="display:inline-flex;gap:8px">
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                    <input type="hidden" name="type" value="<?= $t ?>">
                    <input type="hidden" name="format" value="json">
                    <button class="btn btn-sm" type="submit">JSON 下载</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php admin_footer(); ?>
