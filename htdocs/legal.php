<?php
require __DIR__ . '/inc/shop.php';
require __DIR__ . '/inc/parts.php';
top(t('legal'), 'legal');
?>
<div class="page"><h1 class="t1"><?= e(t('legal_h')) ?></h1><div class="prose"><?php foreach (['l1', 'l2', 'l3', 'l4', 'l5'] as $k): ?><h2 class="serif"><?= e(t($k)) ?></h2><p><?= e(t($k . 't')) ?></p><?php endforeach ?></div></div>
<?php bottom();
