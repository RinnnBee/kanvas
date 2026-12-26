<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/orders.php';

// Bahasa: ?lang=id menyimpan pilihan di cookie, lalu kembali ke alamat yang sama.
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'id'], true)) {
    setcookie('kk_lang', $_GET['lang'], ['expires' => time() + 31536000, 'path' => BASE . '/', 'samesite' => 'Lax']);
    $rest = $_GET;
    unset($rest['lang']);
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . ($rest ? '?' . http_build_query($rest) : ''));
    exit;
}
define('LANG', in_array($_COOKIE['kk_lang'] ?? '', ['en', 'id'], true) ? $_COOKIE['kk_lang'] : 'en');

function t(string $key): string
{
    static $dict;
    $dict ??= require __DIR__ . '/lang.php';
    return $dict[$key][LANG === 'id' ? 1 : 0] ?? $key;
}
function tr(array $row, string $field): string { return (string) $row[$field . '_' . LANG]; }

function products(string $where = 'active = 1', array $p = []): array
{
    return q("SELECT * FROM products WHERE $where ORDER BY sort, id", $p)->fetchAll();
}

/** Isi keranjang. Harga dan stok selalu dibaca ulang dari database. */
function cart(): array
{
    $want = $_SESSION['cart'] ?? [];
    $items = [];
    $sub = 0;
    $n = 0;
    if ($want) {
        $in = implode(',', array_fill(0, count($want), '?'));
        foreach (products("active = 1 AND id IN ($in)", array_keys($want)) as $r) {
            $qty = min((int) $want[$r['id']], (int) $r['stock']);
            if ($qty < 1) continue;
            $items[] = ['id' => (int) $r['id'], 'title' => tr($r, 'title'), 'artist' => $r['artist'], 'size' => $r['size'], 'image' => url($r['image']),
                'url' => url('product.php?slug=' . urlencode($r['slug'])), 'price' => (int) $r['price'], 'qty' => $qty, 'max' => (int) $r['stock'],
                'line' => rupiah($r['price'] * $qty)];
            $sub += $r['price'] * $qty;
            $n += $qty;
        }
    }
    $_SESSION['cart'] = array_column($items, 'qty', 'id');
    $ship = $items ? (int) setting('shipping_fee', '0') : 0;
    return ['items' => $items, 'count' => $n, 'subtotal' => $sub, 'shipping' => $ship, 'total' => $sub + $ship,
        'subtotal_text' => rupiah($sub), 'shipping_text' => rupiah($ship), 'total_text' => rupiah($sub + $ship)];
}

/** Pesanan hanya bisa dibuka dari sesi yang membuatnya, atau setelah nomor dan emailnya cocok di halaman lacak. */
function remember_order(string $code): void { $_SESSION['orders'] = array_slice(array_unique([$code, ...($_SESSION['orders'] ?? [])]), 0, 20); }
function my_order(): array
{
    $code = is_string($_GET['o'] ?? null) ? $_GET['o'] : '';
    if (!in_array($code, $_SESSION['orders'] ?? [], true)) redirect('track.php');
    return q('SELECT * FROM orders WHERE code = ?', [$code])->fetch() ?: redirect('track.php');
}
