<?php
require __DIR__ . '/inc/shop.php';
require __DIR__ . '/inc/parts.php';
$all = products();
top(t('nav_shop'), 'shop');
$n = count($all);
?>
<h1 class="corner tag"><?= e(t('our_products')) ?></h1>
<?php if (!$all): ?><p class="serif empty"><?= e(t('nf')) ?></p><?php else: ?>
<div class="slider" data-slider aria-roledescription="carousel" aria-label="<?= e(t('our_products')) ?>">
  <?php foreach ($all as $i => $p): $title = tr($p, 'title'); [$w1, $w2] = array_pad(explode(' ', $title, 2), 2, ''); ?>
  <article class="slide<?= $i ? '' : ' on' ?>" aria-label="<?= $i + 1 ?> / <?= $n ?>"<?= $i ? ' inert' : '' ?>>
    <p class="behind" aria-hidden="true" data-fit><?= e($p['headline']) ?></p>
    <a class="tilt" href="<?= url('product.php?slug=' . urlencode($p['slug'])) ?>" tabindex="-1"><?= framed($p, '', $i > 1) ?></a>
    <div class="slide-copy">
      <h2><span class="script"><?= e($w1) ?></span> <?= e($w2) ?></h2>
      <a class="btn" href="<?= url('product.php?slug=' . urlencode($p['slug'])) ?>" aria-label="<?= e(t('view_art') . ': ' . $title) ?>"><?= e(t('view_art')) ?></a>
    </div>
    <p class="spec tag"><?= e($p['size']) ?> <?= e(tr($p, 'medium')) ?></p>
    <p class="price"><?= $p['stock'] ? rupiah($p['price']) : e(t('sold_out')) ?></p>
  </article>
  <?php endforeach ?>
  <?php foreach (['prev', 'next'] as $d): ?>
  <button class="arrow <?= $d ?>" type="button" data-<?= $d ?> aria-label="<?= e(t($d)) ?>"><svg viewBox="0 0 60 104" fill="currentColor" aria-hidden="true"><path d="M58 0C44 26 22 44 0 52c22 8 44 26 58 52l-6 0C40 80 22 64 6 53v-2C22 40 40 24 52 0z"/></svg></button>
  <?php endforeach ?>
  <div class="count"><span data-now>01</span><i><b></b></i><span><?= sprintf('%02d', $n) ?></span></div>
</div>
<?php endif;
bottom();
