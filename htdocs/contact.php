<?php
require __DIR__ . '/inc/shop.php';
require __DIR__ . '/inc/parts.php';
top(t('nav_contact'), 'contact');
?>
<form class="talk" data-form="contact" novalidate>
  <h1 class="t1"><?= e(t('c_hello')) ?></h1>
  <label><span class="t1"><?= e(t('c_name')) ?></span><input name="name" autocomplete="name" placeholder="<?= e(t('name')) ?>" aria-label="<?= e(t('name')) ?>" maxlength="120"></label>
  <label><span class="t1"><?= e(t('c_email')) ?></span><input type="email" name="email" autocomplete="email" placeholder="<?= e(t('email')) ?>" aria-label="<?= e(t('email')) ?>" maxlength="160"></label>
  <label><span class="t1"><?= e(t('c_msg')) ?></span><textarea name="message" rows="1" placeholder="<?= e(t('message')) ?>" aria-label="<?= e(t('message')) ?>" maxlength="4000"></textarea></label>
  <div class="talk-end"><p class="form-msg" role="status"></p><button class="btn"><?= e(t('send')) ?></button></div>
</form>
<?= foot_line() ?>
<?php bottom();
