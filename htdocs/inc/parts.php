<?php
function mark(): string
{
    // Monogram asli Kanvas & Kala: dua huruf K saling membelakangi pada satu kuas.
    return '<svg class="mark" viewBox="0 0 48 64" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="4.5" d="M24 17v30"/><path stroke-width="5" d="M8 12v32M40 12v32M10 28 22 12M10 28l12 16M38 28 26 12M38 28 26 44"/><path fill="currentColor" stroke="none" d="M24 1c4 5 5 9 5 12a5 5 0 0 1-10 0c0-3 1-7 5-12ZM21 47h6l-1.500 15a1.500 1.500 0 0 1-3 0z"/></svg>';
}
function lines(string $s): string
{
    return implode('', array_map(fn($l) => '<span class="ln"><span>' . e($l) . '</span></span>', preg_split('/\R/', $s)));
}
function framed(array $p, string $cls = '', bool $lazy = true): string
{
    return '<span class="frame ' . $cls . '"><img src="' . e(url($p['image'])) . '" alt="' . e(tr($p, 'title') . ', ' . $p['artist']) . '" draggable="false"' . ($lazy ? ' loading="lazy"' : '') . '></span>';
}
function foot_line(): string
{
    return '<footer class="foot"><p><span class="dim">' . date('Y') . '©' . e(setting('shop_name')) . '</span> <a href="' . url('legal.php') . '">' . e(t('legal')) . '</a> <span class="dim">•</span> <a href="' . url('track.php') . '">' . e(t('track')) . '</a></p><p>' . e(setting('address')) . '</p><p><a href="mailto:' . e(setting('email')) . '">' . e(setting('email')) . '</a> <span class="dim">•</span> <a href="tel:' . e(preg_replace('/[^+\d]/', '', setting('phone'))) . '">' . e(setting('phone')) . '</a></p></footer>';
}
function top(string $title, string $page, bool $stage = false): void
{
    $name = setting('shop_name');
    $other = LANG === 'en' ? 'id' : 'en';
    $q = $_GET; $q['lang'] = $other;
    $first = !isset($_COOKIE['kk_lang']);
    $js = ['base' => url(), 'csrf' => csrf(), 'popup' => setting('newsletter_popup') === '1' && $page === 'home',
        't' => array_combine($k = ['cart_empty', 'remove', 'less', 'more', 'added', 'err_net'], array_map('t', $k))];
    ?><!doctype html>
<html lang="<?= LANG ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | <?= e($name) ?></title>
<meta name="description" content="<?= e(t('story_text')) ?>">
<meta name="theme-color" content="#000000">
<link rel="icon" href="<?= asset('assets/img/icon.svg') ?>" type="image/svg+xml">
<link rel="preload" href="<?= url('assets/fonts/league-gothic.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('assets/css/site.css') ?>">
<script>document.documentElement.classList.add('js')</script>
<link rel="expect" href="#siap" blocking="render">
</head>
<body class="p-<?= e($page) ?><?= $stage ? ' is-stage' : '' ?>">
<a class="skip" href="#main"><?= e(t('skip')) ?></a>
<i class="cursor" aria-hidden="true"></i>

<header class="rail">
  <a class="logo" href="<?= url() ?>" aria-label="<?= e($name) ?>"><?= mark() ?></a>
  <button class="burger" type="button" data-menu aria-expanded="false" aria-controls="menu" aria-label="<?= e(t('menu_open')) ?>" data-close="<?= e(t('menu_close')) ?>"><i></i><i></i><i></i></button>
  <a class="lang" href="?<?= e(http_build_query($q)) ?>" lang="<?= $other ?>" aria-label="<?= e(t('switch_lang')) ?>" title="<?= e(t('switch_lang')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2c3.2 2.9 4.5 6.3 4.5 10S15.2 19.1 12 22c-3.2-2.9-4.5-6.3-4.5-10S8.8 4.9 12 2z"/></svg></a>
</header>
<button class="bag" type="button" data-cart aria-label="<?= e(t('bag')) ?>"><svg viewBox="0 0 16 20" fill="none" stroke="currentColor" stroke-width="1.300" aria-hidden="true"><path d="M1 6h14v13H1zM5 8V4a3 3 0 0 1 6 0v4"/></svg>(<span data-count><?= cart()['count'] ?></span>)</button>

<nav class="menu" id="menu" aria-label="Menu" inert>
  <ol>
    <?php foreach ([['shop', 'nav_shop'], ['about', 'nav_about'], ['contact', 'nav_contact']] as $i => [$f, $k]): ?>
    <li><small>0<?= $i + 1 ?></small><a href="<?= url($f . '.php') ?>"<?= $page === $f ? ' aria-current="page"' : '' ?>><?= e(t($k)) ?></a></li>
    <?php endforeach ?>
  </ol>
  <div class="menu-foot"><p><span class="dim"><?= date('Y') ?>©<?= e($name) ?></span> <a href="<?= url('legal.php') ?>"><?= e(t('legal')) ?></a> <span class="dim">•</span> <a href="<?= url('track.php') ?>"><?= e(t('track')) ?></a></p>
  <p class="tag"><?= e(t('tag1')) ?><br><?= e(t('tag2')) ?></p>
  <p><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></p></div>
</nav>

<div class="veil" data-veil></div>
<aside class="drawer" id="cart" role="dialog" aria-modal="true" aria-labelledby="cart-h" inert>
  <h2 id="cart-h"><?= e(t('bag')) ?></h2>
  <button class="x" type="button" data-shut aria-label="<?= e(t('close')) ?>"></button>
  <div class="cart-items" data-items></div>
  <dl><div><dt><?= e(t('shipping')) ?>:</dt><dd data-ship></dd></div><div class="big"><dt><?= e(t('total')) ?>:</dt><dd data-total aria-live="polite"></dd></div></dl>
  <a class="solid" data-checkout href="<?= url('checkout.php') ?>"><?= e(t('checkout')) ?></a>
  <a class="solid" href="<?= url('shop.php') ?>"><?= e(t('continue')) ?></a>
</aside>
<aside class="drawer" id="delivery" role="dialog" aria-modal="true" aria-labelledby="del-h" inert>
  <h2 id="del-h"><?= e(t('delivery')) ?></h2>
  <button class="x" type="button" data-shut aria-label="<?= e(t('close')) ?>"></button>
  <div class="prose"><?php foreach (['l2', 'l3', 'l1'] as $k): ?><h3><?= e(t($k)) ?></h3><p><?= e(t($k . 't')) ?></p><?php endforeach ?></div>
</aside>

<?php if ($first): ?>
<div class="gate" role="dialog" aria-modal="true" aria-labelledby="gate-h">
  <div>
    <p class="huge" id="gate-h">WELCOME</p>
    <h2>CHOOSE YOUR LANGUAGE <span class="dim">/</span> PILIH BAHASA</h2>
    <div class="pair"><button class="btn" type="button" data-gate="en" lang="en">English</button><button class="btn" type="button" data-gate="id" lang="id">Indonesia</button></div>
    <p class="fine">Step into the gallery. You can switch language any time with the globe button.</p>
    <p class="wordmark"><?= mark() ?><span><?= e($name) ?></span></p>
  </div>
</div>
<?php endif ?>
<?php if ($js['popup']): ?>
<div class="gate news" id="news" role="dialog" aria-modal="true" aria-labelledby="news-h" hidden>
  <form data-form="newsletter" novalidate>
    <button class="x" type="button" data-news-close aria-label="<?= e(t('close')) ?>"></button>
    <p class="huge" id="news-h"><?= e(t('news_title')) ?></p>
    <h2><?= e(t('news_top')) ?></h2><h3><?= e(t('news_sub')) ?></h3>
    <label class="line"><span><?= e(t('email')) ?>*</span><input type="email" name="email" autocomplete="email" required></label>
    <label class="check"><input type="checkbox" name="accept" value="1"><i></i><span><?= e(t('news_accept')) ?> <a href="<?= url('legal.php') ?>"><?= e(t('terms')) ?></a></span></label>
    <button class="btn wide"><?= e(t('subscribe')) ?></button>
    <p class="form-msg" role="status"></p>
    <button class="under" type="button" data-news-close><?= e(t('back_home')) ?></button>
  </form>
</div>
<?php endif ?>
<p class="toast" role="status" aria-live="polite"></p>
<script>window.KK = <?= json_encode($js, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<main id="main" tabindex="-1">
<?php
}
function bottom(): void
{
    echo '</main><div class="progress" aria-hidden="true"><i></i></div><script src="' . asset('assets/js/site.js') . '"></script><i id="siap" hidden></i></body></html>';
}
