<?php
/** 面板:站点巡检(并发检测导航站可用性) */
$navLinks = $pdo->query('SELECT id, name, url FROM nav_links ORDER BY type, group_name, sort')->fetchAll();

$results = [];
if ($navLinks && function_exists('curl_multi_init')) {
    // 中文域名 → punycode
    $toAscii = function (string $url): string {
        if (!preg_match('/[^\x00-\x7F]/', $url)) return $url;
        $parts = parse_url($url);
        if ($parts && isset($parts['host']) && function_exists('idn_to_ascii')) {
            $asciiHost = idn_to_ascii($parts['host'], IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if ($asciiHost) return str_replace($parts['host'], $asciiHost, $url);
        }
        return $url;
    };

    $mh = curl_multi_init();
    $handles = [];
    foreach ($navLinks as $i => $link) {
        $ch = curl_init($toAscii($link['url']));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 4,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/125 Safari/537.36',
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
        if ($code >= 200 && $code < 400)     $status = 'ok';
        elseif ($code > 0)                    $status = 'warn';
        else                                  $status = 'down';
        $results[$i] = [
            'id' => $link['id'], 'name' => $link['name'], 'url' => $link['url'],
            'status' => $status, 'code' => $code ?: null, 'err' => $err ?: '', 'finalUrl' => $finalUrl,
        ];
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);
    log_action('站点巡检', count($results) . ' 个导航站,异常 ' . count(array_filter($results, fn($r) => $r['status'] !== 'ok')) . ' 个');
} else {
    foreach ($navLinks as $i => $link) {
        $results[$i] = ['id' => $link['id'], 'name' => $link['name'], 'url' => $link['url'], 'status' => 'skip'];
    }
}

$okCount   = count(array_filter($results, fn($r) => $r['status'] === 'ok'));
$warnCount = count(array_filter($results, fn($r) => $r['status'] === 'warn'));
$downCount = count(array_filter($results, fn($r) => $r['status'] === 'down'));
$badCount  = $warnCount + $downCount;
$checkedAt = date('Y-m-d H:i:s');
?>

<div class="kpi-grid kpi-grid-3">
    <div class="kpi">
        <div class="kpi-ico kpi-ico-green"><?= admin_icon('health') ?></div>
        <div class="kpi-body"><div class="kpi-num"><?= $okCount ?></div><div class="kpi-label">正常站点</div></div>
    </div>
    <div class="kpi">
        <div class="kpi-ico kpi-ico-amber"><?= admin_icon('health') ?></div>
        <div class="kpi-body"><div class="kpi-num"><?= $warnCount ?></div><div class="kpi-label">响应异常 (4xx/5xx)</div></div>
    </div>
    <div class="kpi">
        <div class="kpi-ico kpi-ico-red"><?= admin_icon('health') ?></div>
        <div class="kpi-body"><div class="kpi-num"><?= $downCount ?></div><div class="kpi-label">无法访问</div></div>
    </div>
</div>

<div class="toolbar">
    <a class="btn btn-primary" href="/admin/?tab=health&r=<?= mt_rand(1000, 9999) ?>">
        <?= admin_icon('health') ?>重新检测
    </a>
    <span class="toolbar-meta">检测 <?= count($navLinks) ?> 个站点 · <?= e($checkedAt) ?></span>
    <div class="toolbar-spacer"></div>
    <?php if ($badCount > 0): ?>
    <label class="switch">
        <input type="checkbox" id="only-bad" onchange="Health.toggleBad(this)">
        <span>只看异常 (<?= $badCount ?>)</span>
    </label>
    <?php endif; ?>
</div>

<?php if ($badCount === 0 && $okCount > 0): ?>
<div class="notice notice-ok">
    <span class="notice-ico">✓</span>
    <div>全部 <?= $okCount ?> 个站点响应正常。</div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-head">
        <div class="card-title"><?= admin_icon('nav') ?>全部站点</div>
        <input type="search" class="mini-search" id="health-search" placeholder="搜索站点…" autocomplete="off">
    </div>
    <div class="table-wrap">
    <table class="table" id="health-table">
        <thead><tr><th class="col-status">状态</th><th>站点</th><th>URL</th><th>最终地址</th><th>原因</th></tr></thead>
        <tbody>
        <?php foreach ($results as $r): ?>
        <tr data-bad="<?= $r['status'] !== 'ok' ? '1' : '0' ?>"
            data-search="<?= e(mb_strtolower($r['name'] . ' ' . $r['url'])) ?>">
            <td class="col-status">
                <?php if ($r['status'] === 'ok'): ?><span class="tag tag-green">正常</span>
                <?php elseif ($r['status'] === 'warn'): ?><span class="tag tag-amber"><?= (int)$r['code'] ?></span>
                <?php elseif ($r['status'] === 'down'): ?><span class="tag tag-red">离线</span>
                <?php else: ?><span class="tag">跳过</span><?php endif; ?>
            </td>
            <td><b><?= e($r['name']) ?></b></td>
            <td class="url-cell"><a href="<?= e($r['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($r['url']) ?></a></td>
            <td class="url-cell small muted"><?= e($r['finalUrl'] ?? '-') ?></td>
            <td class="small muted"><?= e($r['err'] ?? '') !== '' ? e($r['err']) : ($r['status'] === 'warn' ? 'HTTP ' . (int)$r['code'] : '-') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <div class="empty" id="health-no-result" hidden><div>没有匹配的站点</div></div>
</div>
