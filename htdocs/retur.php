<?php
require __DIR__ . '/inc/shop.php';
require __DIR__ . '/inc/parts.php';
$o = my_order();
$back = 'order.php?o=' . $o['code'];
if (!can_retur($o)) redirect($back);
$why = in_array($_POST['why'] ?? '', RETUR_WHY, true) ? $_POST['why'] : 'rusak';
$note = post('note', 500);
$fail = $bad = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $fail = t('err_session');
    elseif ($note === '') $bad = t('err_required');
    else { ask_retur($o, $why, $note); redirect($back); }
}
top(t('rt_title'), 'retur');
?>
<div class="page">
  <h1 class="t1"><?= e(t('rt_title')) ?></h1>
  <p class="serif"><?= e(t('rt_lead')) ?></p>
  <form class="find rt" method="post" novalidate><?= csrf_field() ?>
    <p class="up"><?= e(t('order_no')) ?> <b><?= e($o['code']) ?></b></p>
    <?php if ($fail): ?><p class="alert" role="alert"><?= e($fail) ?></p><?php endif ?>
    <fieldset class="ways"><legend class="up"><?= e(t('rt_why')) ?></legend>
      <?php foreach (RETUR_WHY as $k): ?><label><input type="radio" name="why" value="<?= $k ?>"<?= $k === $why ? ' checked' : '' ?>><i></i><span><b><?= e(t('rt_' . $k)) ?></b><small><?= e(t('rt_' . $k . '_s')) ?></small></span></label><?php endforeach ?>
    </fieldset>
    <label class="line"><span><?= e(t('rt_note')) ?></span><input name="note" value="<?= e($note) ?>" maxlength="500" autocomplete="off"<?= $bad ? ' aria-invalid="true" aria-describedby="e-note"' : '' ?>><?php if ($bad): ?><em id="e-note"><?= e($bad) ?></em><?php endif ?></label>
    <p class="fine"><?= e(t('rt_info')) ?></p>
    <div class="acts"><button class="btn"><?= e(t('rt_send')) ?></button><a class="under" href="<?= url($back) ?>"><?= e(t('rt_back')) ?></a></div>
  </form>
</div>
<?php bottom();
