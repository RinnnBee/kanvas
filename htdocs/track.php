<?php
require __DIR__ . '/inc/shop.php';
require __DIR__ . '/inc/parts.php';
$code = $email = $fail = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(post('code', 24));
    $email = post('email', 160);
    if (!csrf_ok()) $fail = t('err_session');
    elseif ($got = q('SELECT code FROM orders WHERE code = ? AND LOWER(email) = ?', [$code, mb_strtolower($email)])->fetchColumn()) { remember_order($got); redirect('order.php?o=' . $got); }
    else $fail = t('track_no');
}
$mine = [];
if ($c = $_SESSION['orders'] ?? []) $mine = q('SELECT code, status, retur, total FROM orders WHERE code IN (' . implode(',', array_fill(0, count($c), '?')) . ') ORDER BY id DESC', array_values($c))->fetchAll();
top(t('track'), 'track');
?>
<div class="page">
  <h1 class="t1"><?= e(t('track_h')) ?></h1>
  <p class="serif"><?= e(t('track_t')) ?></p>
  <form class="find" method="post"><?= csrf_field() ?>
    <?php if ($fail): ?><p class="alert" role="alert"><?= e($fail) ?></p><?php endif ?>
    <label class="line"><span><?= e(t('order_no')) ?></span><input name="code" value="<?= e($code) ?>" placeholder="KK-000000-XXXXXX" autocomplete="off" maxlength="24" required></label>
    <label class="line"><span><?= e(t('email')) ?></span><input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" maxlength="160" required></label>
    <button class="btn"><?= e(t('track_go')) ?></button>
  </form>
  <?php if ($mine): ?><section class="mine"><h2 class="serif"><?= e(t('track_mine')) ?></h2><ul><?php foreach ($mine as $m): ?><li><a href="<?= url('order.php?o=' . $m['code']) ?>"><b><?= e($m['code']) ?></b><span><?= e(t($m['retur'] ? 'rt_' . $m['retur'] : ($m['status'] === 'new' ? 'st_unpaid' : 'st_' . $m['status']))) ?></span><span><?= rupiah($m['total']) ?></span></a></li><?php endforeach ?></ul></section><?php endif ?>
</div>
<?php bottom();
