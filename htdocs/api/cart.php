<?php
require __DIR__ . '/../inc/shop.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) json_out(['error' => t('err_session')], 403);
    $id = (int) ($_POST['id'] ?? 0);
    $qty = max(0, min(99, (int) ($_POST['qty'] ?? 1)));
    $stock = q('SELECT stock FROM products WHERE id = ? AND active = 1', [$id])->fetchColumn();
    if ($stock === false) json_out(['error' => t('nf_t')], 404);
    $have = (int) ($_SESSION['cart'][$id] ?? 0);
    $new = min((int) $stock, ($_POST['action'] ?? '') === 'add' ? $have + $qty : $qty);
    if ($new > 0) $_SESSION['cart'][$id] = $new;
    else unset($_SESSION['cart'][$id]);
}
json_out(cart());
