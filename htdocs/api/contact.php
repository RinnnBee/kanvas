<?php
require __DIR__ . '/../inc/shop.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'POST only'], 405);
if (!csrf_ok()) json_out(['error' => t('err_session')], 403);
$name = post('name', 120); $email = post('email', 160); $msg = post('message', 4000);
$err = [];
if ($name === '') $err['name'] = t('err_required');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err['email'] = t('err_email');
if ($msg === '') $err['message'] = t('err_required');
if ($err) json_out(['errors' => $err], 422);
q('INSERT INTO messages (name, email, message) VALUES (?,?,?)', [$name, $email, $msg]);
json_out(['ok' => t('msg_ok')]);
