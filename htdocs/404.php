<?php
require_once __DIR__ . '/inc/shop.php';
require_once __DIR__ . '/inc/parts.php';
http_response_code(404);
top('404', 'nf');
?>
<div class="page center"><h1 class="t1">404</h1><p class="serif"><?= e(t('nf')) ?></p><p class="fine"><?= e(t('nf_t')) ?></p><a class="btn" href="<?= url('shop.php') ?>"><?= e(t('shop_all')) ?></a></div>
<?php bottom();
