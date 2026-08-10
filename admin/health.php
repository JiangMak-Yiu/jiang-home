<?php
/**
 * 站点巡检:一键检测全部导航站可用性(并发)
 */
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/header.php';

$pdo = db();
$navLinks = $pdo->query("SELECT id, name, url FROM nav_links ORDER BY type, group_name, sort")->fetchAll();

$results = [];
if ($navLinks && function_exists('curl_multi_init')) {
    // 中文域名 → punycode(PHP DNS 不认中文,如 img.江江.com → img.xn--9swa.com)
    $toAscii = function (string $url): string {
        if (!preg_match('/[^\x00-\x7F]/', $url)) return $url;
        $parts = parse_url($url);
        if ($parts && isset($parts['host']) && function_exists('idn_to_ascii')) {
            $asciiHost = idn_to_ascii($parts['host'], IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if ($asciiHost) {
                return str_replace($parts['host'], $asciiHost, $url);
            }
        }
        return $url;
    };

    // 并发发起全部请求
    $mh = curl_multi_init();
    $handles = [];
    foreach ($navLinks as $i => $link) {
        $ch = curl_init($toAscii($link['url']));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 4,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/125 Safari/537.36',
            CURLOPT_NOBODY => false,
        ]);
        curl_multi_add_handle($mh, $ch);
        $handles[$i] = $ch;
    }
    do {
        curl_multi_exec($mh, $running);
        if ($running) curl_multi_select($mh, 0.3);
    } while ($running > 0);

    foreach ($navLinks as $i => $link) {
        $ch = $handles[$i] ?? null;
        if (!$ch) continue;
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        $finalUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        if ($code >= 200 && $code < 400) {
            $status = 'ok';
        } elseif ($code > 0) {
            $status = 'warn';
        } else {
            $status = 'down';
        }
        $results[$i] = [
            'id' => $link['id'],
            'name' => $link['name'],
            'url' => $link['url'],
            'status' => $status,
            'code' => $code ?: null,
            'err' => $err ?: '',
            'finalUrl' => $finalUrl,
        ];
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);
    log_action('站点巡检', count($results) . ' 个导航站,异常 ' . count(array_filter($results, fn($r) => $r['status'] !== 'ok')) . ' 个');
} else {
    // 无 curl_multi 时退化:仅展示导航列表,不检测
    foreach ($navLinks as $i => $link) {
        $results[$i] = ['id' => $link['id'], 'name' => $link['name'], 'url' => $link['url'], 'status' => 'skip'];
    }
}

$okCount = count(array_filter($results, fn($r) => $r['status'] === 'ok'));
$warnCount = count(array_filter($results, fn($r) => $r['status'] === 'warn'));
$downCount = count(array_filter($results, fn($r) => $r['status'] === 'down'));
$skipCount = count(array_filter($results, fn($r) => $r['status'] === 'skip'));

admin_header('health');
flash_show();
?>
<h1 class="page-title">站点巡检</h1>
<p class="page-sub">一键检测导航里全部 <?= count($navLinks) ?> 个站点的可用性(并发检测,约 5-8 秒)</p>

<div class="stats">
    <div class="stat-card"><div class="stat-num"><?= $okCount ?></div><div class="stat-label">正常站点</div></div>
    <div class="stat-card"><div class="stat-num" style="-webkit-text-fill-color:var(--amber)"><?= $warnCount ?></div><div class="stat-label">响应异常(4xx/5xx)</div></div>
    <div class="stat-card"><div class="stat-num" style="-webkit-text-fill-color:var(--red)"><?= $downCount ?></div><div class="stat-label">无法访问</div></div>
</div>

<div class="card" style="margin-bottom:16px">
    <a class="btn btn-primary" href="/admin/health.php?r=<?= mt_rand(1000, 9999) ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-9-9"/><path d="M21 3v6h-6"/></svg>
        重新检测
    </a>
    <span class="muted small" style="margin-left:10px">检测时间:<?= date('Y-m-d H:i:s') ?></span>
</div>

<?php if ($downCount > 0): ?>
<div class="card" style="border-color:rgba(240,97,109,.35)">
    <div class="card-title" style="color:var(--red)">无法访问(<?= $downCount ?>)</div>
    <table class="table">
        <thead><tr><th>站点</th><th>URL</th><th>原因</th></tr></thead>
        <tbody>
        <?php foreach ($results as $r): if ($r['status'] !== 'down') continue; ?>
        <tr>
            <td data-label="站点"><b><?= e($r['name']) ?></b></td>
            <td data-label="URL" class="url-cell"><a href="<?= e($r['url']) ?>" target="_blank"><?= e($r['url']) ?></a></td>
            <td data-label="原因" class="small"><?= e($r['err'] ?: 'HTTP ' . $r['code']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php if ($warnCount > 0): ?>
<div class="card" style="border-color:rgba(245,180,84,.35)">
    <div class="card-title" style="color:var(--amber)">有响应但状态异常(<?= $warnCount ?>)</div>
    <table class="table">
        <thead><tr><th>站点</th><th>URL</th><th>状态码</th></tr></thead>
        <tbody>
        <?php foreach ($results as $r): if ($r['status'] !== 'warn') continue; ?>
        <tr>
            <td data-label="站点"><b><?= e($r['name']) ?></b></td>
            <td data-label="URL" class="url-cell"><a href="<?= e($r['url']) ?>" target="_blank"><?= e($r['url']) ?></a></td>
            <td data-label="状态码"><span class="tag tag-amber"><?= (int)$r['code'] ?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-title">全部站点(<?= $okCount ?> 正常)</div>
    <table class="table">
        <thead><tr><th>状态</th><th>站点</th><th>URL</th><th>最终地址</th></tr></thead>
        <tbody>
        <?php foreach ($results as $r): ?>
        <tr>
            <td data-label="状态" style="width:60px">
                <?php if ($r['status'] === 'ok'): ?><span class="tag tag-green">正常</span>
                <?php elseif ($r['status'] === 'warn'): ?><span class="tag tag-amber"><?= (int)$r['code'] ?></span>
                <?php elseif ($r['status'] === 'down'): ?><span class="tag tag-red">离线</span>
                <?php else: ?><span class="tag">跳过</span><?php endif; ?>
            </td>
            <td data-label="站点"><b><?= e($r['name']) ?></b></td>
            <td data-label="URL" class="url-cell"><a href="<?= e($r['url']) ?>" target="_blank"><?= e($r['url']) ?></a></td>
            <td data-label="最终地址" class="url-cell small muted"><?= e($r['finalUrl'] ?? '-') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php admin_footer(); ?>
