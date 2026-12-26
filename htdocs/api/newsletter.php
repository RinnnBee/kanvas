<?php
require __DIR__ . '/../inc/shop.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'POST only'], 405);
if (!csrf_ok()) json_out(['error' => t('err_session')], 403);
$email = post('email', 160);
$err = [];
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err['email'] = t('err_email');
if (post('accept') !== '1') $err['accept'] = t('err_terms');
if ($err) json_out(['errors' => $err], 422);
q('INSERT IGNORE INTO subscribers (email) VALUES (?)', [mb_strtolower($email)]);
json_out(['ok' => t('news_ok')]);
