<?php
require __DIR__ . '/inc/shop.php';
require __DIR__ . '/inc/parts.php';
$o = my_order();
$here = 'order.php?o=' . $o['code'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (csrf_ok()) {
        if (post('do') === 'cancel') set_status((int) $o['id'], 'cancelled', ['new']);
        if (post('do') === 'received') set_status((int) $o['id'], 'done', ['shipped']);
    }
    redirect($here);
}
$fresh = ($_SESSION['just_paid'] ?? '') === $o['code'];
unset($_SESSION['just_paid']);
$items = q('SELECT i.*, p.image FROM order_items i LEFT JOIN products p ON p.id = i.product_id WHERE order_id = ?', [$o['id']])->fetchAll();
$s = $o['status'];
$off = $s === 'cancelled';
$r = $o['retur'];
$back = [['rt_asked', $o['retur_at']], [$r === 'rejected' ? 'rt_rejected' : 'rt_approved', $o['retur_ok_at']], ['rt_refunded', $o['retur_end_at']]];
if ($r === 'rejected') array_pop($back);
$steps = [['st_new', $o['created_at']], ['st_paid', $o['paid_at']], ['st_shipped', $o['shipped_at']], ['st_done', $o['done_at']]];
top(t('order_title'), 'order');
?>
<div class="page ord">
  <h1 class="t1"><?= e(t($fresh ? 'thanks' : 'order_title')) ?></h1>
  <p class="serif"><?= e(t($r ? 'say_rt_' . $r : 'say_' . $s)) ?></p>
  <p class="code"><?= e($o['code']) ?></p>
  <?php if (!$off): ?><ol class="path"><?php foreach ($steps as $i => [$k, $at]): ?><li<?= $at ? ' class="ok"' : '' ?><?= $i === STAGE[$s] ? ' aria-current="step"' : '' ?>><b><?= e(t($k)) ?></b><small><?= $at ? date('d/m/Y H:i', strtotime($at)) : e(t('st_wait')) ?></small></li><?php endforeach ?></ol><?php endif ?>
  <?php if ($r): ?><section class="back" aria-labelledby="rt-h"><h2 class="serif" id="rt-h"><?= e(t('rt_title')) ?></h2>
    <ol class="path"><?php foreach ($back as [$k, $at]): ?><li<?= $at ? ' class="ok"' : '' ?>><b><?= e(t($k)) ?></b><small><?= $at ? date('d/m/Y H:i', strtotime($at)) : e(t('st_wait')) ?></small></li><?php endforeach ?></ol>
    <p><span class="dim"><?= e(t('rt_why')) ?>:</span> <?= e(t('rt_' . $o['retur_reason'])) ?>. <?= e($o['retur_note']) ?></p>
    <?php if ($o['retur_reply'] !== ''): ?><p><span class="dim"><?= e(t('rt_reply')) ?>:</span> <?= e($o['retur_reply']) ?></p><?php endif ?>
    <?php if ($r === 'refunded'): ?><p><span class="dim"><?= e(t('rt_money')) ?>:</span> <?= rupiah($o['total']) ?>, <?= e(t('pay_' . $o['pay_method'])) ?> (<?= e(t('sim_s')) ?>)</p><?php endif ?>
  </section><?php endif ?>
  <div class="acts">
    <?php if ($s === 'new'): ?><a class="btn" href="<?= url('pay.php?o=' . $o['code']) ?>"><?= e(t('pay_now')) ?></a><form method="post"><?= csrf_field() ?><button class="under" name="do" value="cancel"><?= e(t('order_cancel')) ?></button></form>
    <?php elseif ($s === 'shipped'): ?><form method="post"><?= csrf_field() ?><button class="btn" name="do" value="received"><?= e(t('order_got')) ?></button></form>
    <?php else: ?><a class="btn" href="<?= url('shop.php') ?>"><?= e(t('continue')) ?></a><?php if (can_retur($o)): ?><a class="under" href="<?= url('retur.php?o=' . $o['code']) ?>"><?= e(t('rt_ask')) ?></a><span class="dim"><?= e(t('rt_until')) ?> <?= date('d/m/Y', retur_until($o)) ?></span><?php endif ?><?php endif ?>
  </div>
  <div class="co">
    <section class="co-sum"><h2 class="serif"><?= e(t('your_order')) ?></h2>
      <ul><?php foreach ($items as $i): ?><li><?php if ($i['image']): ?><img src="<?= e(url($i['image'])) ?>" alt=""><?php else: ?><i></i><?php endif ?><span><?= e($i['title']) ?><small><?= $i['qty'] ?> × <?= rupiah($i['price']) ?></small></span><b><?= rupiah($i['qty'] * $i['price']) ?></b></li><?php endforeach ?></ul>
      <dl><div><dt><?= e(t('subtotal')) ?></dt><dd><?= rupiah($o['subtotal']) ?></dd></div><div><dt><?= e(t('shipping')) ?></dt><dd><?= rupiah($o['shipping']) ?></dd></div><div class="big"><dt><?= e(t('total')) ?></dt><dd><?= rupiah($o['total']) ?></dd></div></dl>
    </section>
    <section class="facts"><h2 class="serif"><?= e(t('delivery_to')) ?></h2>
      <dl><dt><?= e(t('name')) ?></dt><dd><?= e($o['name']) ?></dd><dt><?= e(t('address')) ?></dt><dd><?= e($o['address']) ?><br><?= e($o['city']) ?> <?= e($o['postal']) ?></dd>
      <dt><?= e(t('pay_how')) ?></dt><dd><?= e(t('pay_' . $o['pay_method'])) ?> (<?= e(t('sim_s')) ?>)</dd>
      <?php if ($o['resi']): ?><dt><?= e(t('resi')) ?></dt><dd><?= e($o['resi']) ?></dd><?php endif ?></dl>
      <p class="fine"><?= e(t('order_keep')) ?> <a class="u" href="<?= url('track.php') ?>"><?= e(t('track')) ?></a></p>
    </section>
  </div>
</div>
<?php bottom();
