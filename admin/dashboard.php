<?php
/**
 * 旧地址转发 → ${t} Tab(${f}.php 已合并进单页后台)
 */
$q = $_GET;
unset($q['tab']);
$q['tab'] = 'dashboard';
header('Location: /admin/?' . http_build_query($q), true, 302);
exit;
