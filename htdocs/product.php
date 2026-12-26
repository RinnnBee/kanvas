<?php
require __DIR__ . '/inc/shop.php';
require __DIR__ . '/inc/parts.php';
$slug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
$p = products('active = 1 AND slug = ?', [$slug])[0] ?? null;
if (!$p) { require __DIR__ . '/404.php'; exit; }
$all = products();
$at = array_search($p['id'], array_column($all, 'id'));
$next = $all[($at + 1) % count($all)];
top(tr($p, 'title') . ', ' . $p['artist'], 'product', true);
?>
<div class="track">
  <section class="s-piece"><?= framed($p, 'stand', false) ?></section>
  <section class="s-buy">
    <h1 class="t2"><?= e($p['headline']) ?></h1>
    <h2 class="sub"><?= e(tr($p, 'title')) ?> <?= e($p['size']) ?></h2>
    <p class="cost"><?= rupiah($p['price']) ?></p>
    <p class="desc"><?= e(tr($p, 'desc')) ?></p>
    <p class="spec2"><?= e($p['artist']) ?> | <?= e($p['year']) ?> | <?= e(tr($p, 'medium')) ?></p>
    <?php if ($p['stock']): ?>
    <form data-add novalidate>
      <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
      <div class="qty"><button type="button" data-step="-1" aria-label="<?= e(t('less')) ?>">−</button><input name="qty" inputmode="numeric" value="1" data-max="<?= (int) $p['stock'] ?>" aria-label="<?= e(t('qty')) ?>"><button type="button" data-step="1" aria-label="<?= e(t('more')) ?>">+</button></div>
      <button class="btn wide"><?= e(t('add')) ?></button>
    </form>
    <?php else: ?><p class="btn wide off"><?= e(t('sold_out')) ?></p><?php endif ?>
    <button class="under" type="button" data-drawer="delivery"><?= e(t('delivery')) ?></button>
  </section>
  <section class="s-detail"><img src="<?= e(url($p['image'])) ?>" alt="" loading="lazy" draggable="false" data-par><p class="script"><?= e($p['artist']) ?></p></section>
  <section class="s-next">
    <p class="tag"><?= e(t('next_up')) ?></p>
    <p class="behind" aria-hidden="true" data-fit><?= e($next['headline']) ?></p>
    <a class="tilt" href="<?= url('product.php?slug=' . urlencode($next['slug'])) ?>" aria-label="<?= e(t('view_art') . ': ' . tr($next, 'title')) ?>"><?= framed($next) ?></a>
    <?= foot_line() ?>
  </section>
</div>
<?php bottom();
