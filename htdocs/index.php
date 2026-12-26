<?php
require __DIR__ . '/inc/shop.php';
require __DIR__ . '/inc/parts.php';
$feat = array_slice(products('active = 1 AND featured = 1'), 0, 3);
top(t('home_title'), 'home', true);
?>
<div class="track">
  <section class="s-hero">
    <img class="bg" src="<?= asset('assets/img/fortune-teller.jpg') ?>" alt="The Fortune-Teller, Georges de La Tour" fetchpriority="high" draggable="false">
    <div class="hero-copy">
      <h1 class="t1"><?= lines(setting('hero_' . LANG)) ?></h1>
      <a class="btn" href="<?= url('shop.php') ?>"><?= e(t('shop_art')) ?></a>
    </div>
    <p class="tag"><?= e(t('tag1')) ?><br><?= e(t('tag2')) ?></p>
    <p class="script"><?= e(t('script')) ?></p>
    <p class="hint"><?= e(t('scroll_hint')) ?></p>
  </section>
  <section class="s-text">
    <h2 class="serif reveal"><?= nl2br(e(t('story_title'))) ?></h2>
    <p class="reveal"><?= e(t('story_text')) ?></p>
    <a class="btn reveal" href="<?= url('shop.php') ?>"><?= e(t('shop_all')) ?></a>
  </section>
  <section class="s-image"><img class="bg" src="<?= asset('assets/img/musicians.jpg') ?>" alt="The Musicians, Caravaggio" loading="lazy" draggable="false" data-par></section>
  <section class="s-wines">
    <div class="duo">
    <p class="behind" aria-hidden="true" style="--n:<?= mb_strlen(t('big_word')) ?>"><?= e(t('big_word')) ?></p>
    <?php foreach ($feat as $p): $href = url('product.php?slug=' . urlencode($p['slug'])); ?>
    <article class="reveal">
      <a class="pic" href="<?= $href ?>" tabindex="-1"><?= framed($p) ?></a>
      <h3><?= e(tr($p, 'title')) ?></h3>
      <p><?= rupiah($p['price']) ?></p>
      <a class="btn sm" href="<?= $href ?>" aria-label="<?= e(t('shop_now') . ': ' . tr($p, 'title')) ?>"><?= e(t('shop_now')) ?></a>
    </article>
    <?php endforeach ?>
    </div>
    <div class="wall">
      <h2 class="t2"><?= e(t('wall_t1')) ?></h2>
      <p class="mix"><span class="script"><?= e(t('wall_t2a')) ?></span> <span class="t2"><?= e(t('wall_t2b')) ?></span></p>
      <p class="cap"><?= e(t('wall_text')) ?></p>
      <a class="btn" href="<?= url('shop.php') ?>"><?= e(t('shop_all')) ?></a>
    </div>
  </section>
  <section class="s-room">
    <img class="bg" src="<?= asset('assets/img/horse-fair.jpg') ?>" alt="" loading="lazy" draggable="false" data-par>
    <figure><img src="<?= asset('assets/img/socrates.jpg') ?>" alt="The Death of Socrates, Jacques Louis David" loading="lazy" draggable="false"><figcaption class="script"><?= e(t('room_title')) ?></figcaption></figure>
  </section>
  <section class="s-last">
    <h2 class="t1 reveal"><?= lines(t('cta1') . "\n" . t('cta2')) ?></h2>
    <a class="btn reveal" href="<?= url('shop.php') ?>"><?= e(t('shop_now')) ?></a>
    <span class="last-pic"><img src="<?= asset('assets/img/dance-class.jpg') ?>" alt="" loading="lazy" draggable="false"></span>
    <?= foot_line() ?>
  </section>
</div>
<?php bottom();
