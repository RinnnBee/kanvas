<?php
require __DIR__ . '/inc/shop.php';
require __DIR__ . '/inc/parts.php';
top(t('nav_about'), 'about', true);
?>
<div class="track">
  <section class="s-hero s-land">
    <img class="bg" src="<?= asset('assets/img/andes.jpg') ?>" alt="Heart of the Andes, Frederic Edwin Church" fetchpriority="high" draggable="false">
    <div class="hero-copy mid"><h1 class="t1"><?= lines(t('about_h')) ?></h1></div>
  </section>
  <section class="s-text"><h2 class="serif reveal"><?= nl2br(e(t('about_1t'))) ?></h2><p class="reveal"><?= e(t('about_1')) ?></p></section>
  <section class="s-image"><img class="bg" src="<?= asset('assets/img/socrates.jpg') ?>" alt="The Death of Socrates, Jacques Louis David" loading="lazy" draggable="false" data-par></section>
  <section class="s-how">
    <h2 class="t2"><?= e(t('about_2h')) ?></h2>
    <ol><?php foreach ([1, 2, 3] as $i): ?><li class="reveal"><h3 class="serif"><?= e(t("about_s$i")) ?></h3><p><?= e(t("about_s{$i}t")) ?></p></li><?php endforeach ?></ol>
  </section>
  <section class="s-last">
    <h2 class="t1 reveal"><?= lines(t('cta1') . "\n" . t('cta2')) ?></h2>
    <a class="btn reveal" href="<?= url('shop.php') ?>"><?= e(t('shop_now')) ?></a>
    <span class="last-pic"><img src="<?= asset('assets/img/water-pitcher.jpg') ?>" alt="" loading="lazy" draggable="false"></span>
    <?= foot_line() ?>
  </section>
</div>
<?php bottom();
