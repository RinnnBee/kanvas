<?php
// Halaman bayar SIMULASI untuk tugas akhir. Tidak terhubung ke bank atau dompet digital mana pun.
require __DIR__ . '/inc/shop.php';
require __DIR__ . '/inc/parts.php';
$o = my_order();
$here = 'pay.php?o=' . $o['code'];
$done = 'order.php?o=' . $o['code'];
if ($o['status'] !== 'new') redirect($done);
$fail = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = post('do');
    if (!csrf_ok()) $fail = t('err_session');
    elseif (in_array($do, PAY, true)) { q("UPDATE orders SET pay_method = ? WHERE id = ? AND status = 'new'", [$do, $o['id']]); redirect($here); }
    elseif ($do === 'pay') { if (set_status((int) $o['id'], 'paid', ['new'])) $_SESSION['just_paid'] = $o['code']; redirect($done); }
}
$m = $o['pay_method'];
top(t('pay_title'), 'pay');
?>
<div class="page pay">
  <div class="pay-l">
    <h1 class="t1"><?= e(t('pay_title')) ?></h1>
    <p class="up"><?= e(t('order_no')) ?> <b><?= e($o['code']) ?></b></p>
    <p class="up dim"><?= e(t('pay_total')) ?></p>
    <p class="code"><?= rupiah($o['total']) ?></p>
    <p class="fine"><?= e(t('pay_note')) ?></p>
    <a class="under" href="<?= url($done) ?>"><?= e(t('order_view')) ?></a>
  </div>
  <section class="ticket" aria-labelledby="way-h">
    <p class="sim"><?= e(t('sim')) ?></p>
    <form class="tabs" method="post" aria-label="<?= e(t('pay_how')) ?>"><?= csrf_field() ?><?php foreach (PAY as $p): ?><button name="do" value="<?= $p ?>"<?= $p === $m ? ' aria-current="true"' : '' ?>><?= e(t('pay_' . $p)) ?></button><?php endforeach ?></form>
    <?php if ($fail): ?><p class="alert" role="alert"><?= e($fail) ?></p><?php endif ?>
    <div class="way">
      <h2 class="serif" id="way-h"><?= e(t('pay_' . $m . '_h')) ?></h2>
      <?php if ($m === 'qris'): ?><img class="qr" src="<?= asset('assets/img/qr-simulasi.svg') ?>" alt="<?= e(t('qr_alt')) ?>">
      <?php elseif ($m === 'va'): ?><p class="num"><?= e(implode(' ', str_split($o['pay_code'] ?: str_repeat('0', 16), 4))) ?></p>
      <?php else: ?><p class="num"><?= e($o['phone']) ?></p><?php endif ?>
      <p><?= e(t('pay_' . $m . '_t')) ?></p>
    </div>
    <form method="post" data-pay data-wait="<?= e(t('pay_wait')) ?>"><?= csrf_field() ?><input type="hidden" name="do" value="pay"><button class="solid"><?= e(t('pay_done')) ?></button></form>
  </section>
</div>
<?php bottom();
