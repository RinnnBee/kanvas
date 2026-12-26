<?php
require __DIR__ . '/inc/shop.php';
require __DIR__ . '/inc/parts.php';
$fields = ['name' => 120, 'email' => 160, 'phone' => 30, 'address' => 400, 'city' => 100, 'postal' => 12, 'note' => 500];
$val = array_map(fn($m) => '', $fields);
$err = [];
$fail = '';
$cart = cart();
$way = in_array($_POST['pay'] ?? '', PAY, true) ? $_POST['pay'] : 'qris';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cart['items']) {
    foreach ($fields as $f => $m) $val[$f] = post($f, $m);
    foreach (['name', 'phone', 'address', 'city', 'postal'] as $f) if ($val[$f] === '') $err[$f] = t('err_required');
    if (!filter_var($val['email'], FILTER_VALIDATE_EMAIL)) $err['email'] = t('err_email');
    if (!isset($err['phone']) && !preg_match('/^\+?[\d\s().-]{8,20}$/', $val['phone'])) $err['phone'] = t('err_phone');
    if (!csrf_ok()) $fail = t('err_session');
    elseif (post('seen') !== (string) $cart['total']) $fail = t('err_stock');
    if (!$err && !$fail) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            foreach ($cart['items'] as $it) {
                $s = q('UPDATE products SET stock = stock - ? WHERE id = ? AND active = 1 AND stock >= ?', [$it['qty'], $it['id'], $it['qty']]);
                if ($s->rowCount() !== 1) throw new RangeException('stock');
            }
            $code = 'KK-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            q('INSERT INTO orders (code,name,email,phone,address,city,postal,note,subtotal,shipping,total,lang,pay_method,pay_code) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$code, ...array_values($val), $cart['subtotal'], $cart['shipping'], $cart['total'], LANG, $way, sample_va()]);
            $oid = $pdo->lastInsertId();
            foreach ($cart['items'] as $it) q('INSERT INTO order_items (order_id,product_id,title,price,qty) VALUES (?,?,?,?,?)', [$oid, $it['id'], $it['title'], $it['price'], $it['qty']]);
            $pdo->commit();
            $_SESSION['cart'] = [];
            remember_order($code);
            redirect('pay.php?o=' . $code);
        } catch (RangeException) {
            $pdo->rollBack();
            $fail = t('err_stock');
            $cart = cart();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            error_log('Order: ' . $ex->getMessage());
            $fail = t('err_net');
        }
    }
}
function field(string $f, string $type, string $auto, array $val, array $err, string $cls = ''): void
{
    $bad = isset($err[$f]) ? ' aria-invalid="true" aria-describedby="e-' . $f . '"' : '';
    echo '<label class="line ' . $cls . '"><span>' . e(t($f)) . '</span><input type="' . $type . '" name="' . $f . '" autocomplete="' . $auto . '" value="' . e($val[$f]) . '"' . $bad . '>' . (isset($err[$f]) ? '<em id="e-' . $f . '">' . e($err[$f]) . '</em>' : '') . '</label>';
}
top(t('checkout'), 'checkout');
?>
<div class="page">
  <h1 class="t1"><?= e(t('co_title')) ?></h1>
  <?php if (!$cart['items']): ?>
  <p class="serif"><?= e(t('cart_empty')) ?></p><a class="btn" href="<?= url('shop.php') ?>"><?= e(t('shop_all')) ?></a>
  <?php else: ?>
  <form class="co" method="post" novalidate>
    <?= csrf_field() ?><input type="hidden" name="seen" value="<?= $cart['total'] ?>">
    <div class="co-form">
      <h2 class="serif"><?= e(t('co_who')) ?></h2>
      <?php if ($fail): ?><p class="alert" role="alert"><?= e($fail) ?></p><?php endif ?>
      <?php field('name', 'text', 'name', $val, $err, 'full'); field('email', 'email', 'email', $val, $err); field('phone', 'tel', 'tel', $val, $err);
      field('address', 'text', 'street-address', $val, $err, 'full'); field('city', 'text', 'address-level2', $val, $err); field('postal', 'text', 'postal-code', $val, $err); field('note', 'text', 'off', $val, $err, 'full'); ?>
      <fieldset class="ways full"><legend class="serif"><?= e(t('pay_how')) ?></legend>
        <?php foreach (PAY as $p): ?><label><input type="radio" name="pay" value="<?= $p ?>"<?= $p === $way ? ' checked' : '' ?>><i></i><span><b><?= e(t('pay_' . $p)) ?></b><small><?= e(t('pay_' . $p . '_s')) ?></small></span></label><?php endforeach ?>
      </fieldset>
    </div>
    <aside class="co-sum">
      <h2 class="serif"><?= e(t('your_order')) ?></h2>
      <ul><?php foreach ($cart['items'] as $it): ?><li><img src="<?= e($it['image']) ?>" alt=""><span><?= e($it['title']) ?><small><?= $it['qty'] ?> × <?= rupiah($it['price']) ?></small></span><b><?= e($it['line']) ?></b></li><?php endforeach ?></ul>
      <dl><div><dt><?= e(t('subtotal')) ?></dt><dd><?= $cart['subtotal_text'] ?></dd></div><div><dt><?= e(t('shipping')) ?></dt><dd><?= $cart['shipping_text'] ?></dd></div><div class="big"><dt><?= e(t('total')) ?></dt><dd><?= $cart['total_text'] ?></dd></div></dl>
      <button class="btn wide"><?= e(t('place')) ?></button>
      <p class="fine"><?= e(t('pay_note')) ?></p>
    </aside>
  </form>
  <?php endif ?>
</div>
<?php bottom();
