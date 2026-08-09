<?php
/**
 * 令牌余额查询接口
 * 访问 https://江江.com/balance.php 直接显示剩余金额
 */
header('Content-Type: text/plain; charset=utf-8');

$url = 'https://baka.xn--9swa.com:40000/api/usage/token/';
$token = 'sk-njJIZAr2sMSbiyc9llVdr0TWRjV0LjCvfhqYmRsluOVaVLkB';

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 12,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token],
]);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($code !== 200 || !$resp) {
    http_response_code(502);
    echo "查询失败(上游 " . $code . "),请稍后再试";
    exit;
}

$d = json_decode($resp, true);
if (!$d || ($d['code'] !== true && $d['code'] !== 0)) {
    http_response_code(502);
    echo "查询失败: " . substr($resp, 0, 120);
    exit;
}

$q = $d['data'];
$ratio = 500000; // new-api 额度比例: 1 美元 = 500000

$avail = $q['total_available'] / $ratio;
$used  = $q['total_used'] / $ratio;
$granted = $q['total_granted'] / $ratio;
$expires = $q['expires_at'] ?? 0;

echo "令牌: " . ($q['name'] ?? '未知') . "\n";
echo "剩余金额: $" . number_format($avail, 2) . "\n";
echo "已用金额: $" . number_format($used, 2) . "\n";
echo "总额度: $" . number_format($granted, 2) . "\n";
if ($expires > 0) {
    echo "到期时间: " . date('Y-m-d H:i:s', $expires) . "\n";
} else {
    echo "到期时间: 永不过期\n";
}
