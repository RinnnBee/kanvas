<?php
declare(strict_types=1);
define('KK_ADMIN', true);
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/orders.php';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

const STATUS = ['new' => 'Belum dibayar', 'paid' => 'Dibayar', 'shipped' => 'Dikirim', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan'];

const PAY_NAME = ['qris' => 'QRIS', 'va' => 'Virtual account', 'wallet' => 'E-wallet'];

const RETUR = ['asked' => 'Retur diajukan', 'approved' => 'Retur disetujui', 'rejected' => 'Retur ditolak', 'refunded' => 'Dana dikembalikan'];
const RETUR_NAME = ['rusak' => 'Rusak', 'beda' => 'Tidak sesuai pesanan', 'batal' => 'Berubah pikiran'];

function me(): ?array
{
    static $me = false;
    if ($me === false) $me = isset($_SESSION['admin']) ? (q('SELECT id, name, email FROM admins WHERE id = ?', [$_SESSION['admin']])->fetch() ?: null) : null;
    return $me;
}
function need_login(): void { if (!me()) redirect('admin/login.php'); }
function need_csrf(): void { if (!csrf_ok()) { flash('Sesi berakhir. Coba ulangi.', false); redirect('admin/' . basename($_SERVER['SCRIPT_NAME'])); } }
function flash(string $m, bool $ok = true): void { $_SESSION['flash'] = [$m, $ok]; }
function tgl(string $d): string { return date('d/m/Y H:i', strtotime($d)); }
function pill(string $s, string $retur = ''): string { return '<span class="pill ' . e($retur ?: $s) . '">' . e(RETUR[$retur] ?? STATUS[$s]) . '</span>'; }
function icon(string $n): string
{
    $p = ['home' => 'M3 11 12 4l9 7v9h-6v-6H9v6H3z', 'art' => 'M4 4h16v16H4zM4 16l5-5 4 4 3-3 4 4M15.500 8.500h.01', 'orders' => 'M5 8h14l-1 12H6zM9 8V6a3 3 0 0 1 6 0v2', 'mail' => 'M3 6h18v12H3zM3 7l9 7 9-7', 'gear' => 'M4 7h10M18 7h2M4 17h2M10 17h10M16 4.500v5M8 14.500v5', 'out' => 'M10 4H4v16h6M15 8l4 4-4 4M19 12H9', 'eye' => 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zM12 9a3 3 0 1 1 0 6 3 3 0 0 1 0-6z'][$n];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.700" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $p . '"/></svg>';
}
function head(string $title, string $extra = ''): void
{
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><meta name="theme-color" content="#0a0908"><title>' . e($title) . ' | Admin ' . e(setting('shop_name')) . '</title><link rel="icon" href="' . asset('assets/img/icon.svg') . '"><link rel="stylesheet" href="' . asset('assets/css/admin.css') . '"></head><body class="' . $extra . '"><div class="wallpaper" aria-hidden="true"></div>';
}
function show_flash(): void
{
    if (!empty($_SESSION['flash'])) { [$m, $ok] = $_SESSION['flash']; unset($_SESSION['flash']); echo '<p class="flash ' . ($ok ? 'ok' : 'bad') . '" role="' . ($ok ? 'status' : 'alert') . '">' . e($m) . '</p>'; }
}
/** Keadaan kosong: ikon, judul, penjelasan, dan tautan bila ada langkah berikutnya. */
function blank(string $i, string $t, string $m, string $act = ''): string { return '<div class="blank">' . icon($i) . '<b>' . $t . '</b><p>' . $m . '</p>' . $act . '</div>'; }
/** Gambar di sisi kartu masuk dan buat akun. */
function auth_art(): string { return '<div class="auth-art"><img src="' . asset('assets/img/fortune-teller.jpg') . '" alt=""></div>'; }
function admin_top(string $title, string $page, string $action = '', string $sub = ''): void
{
    need_login();
    $new = (int) q("SELECT COUNT(*) FROM orders WHERE status = 'paid' OR retur IN ('asked','approved')")->fetchColumn();
    $unread = (int) q('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
    head($title);
    $nav = [['index', 'home', 'Ringkasan', 0], ['orders', 'orders', 'Pesanan', $new], ['products', 'art', 'Karya', 0], ['messages', 'mail', 'Pesan', $unread], ['settings', 'gear', 'Pengaturan', 0]];
    echo '<div class="shell"><aside class="side glass"><a class="brand" href="index.php">' . e(setting('shop_name')) . '<small>Panel admin</small></a><nav aria-label="Admin">';
    foreach ($nav as [$f, $i, $l, $n]) echo '<a href="' . $f . '.php"' . ($page === $f ? ' aria-current="page"' : '') . '>' . icon($i) . '<span>' . $l . '</span>' . ($n ? '<b>' . $n . '</b>' : '') . '</a>';
    echo '</nav><div class="side-end"><p class="who"><b>' . e(me()['name']) . '</b><small>' . e(me()['email']) . '</small></p><a href="' . url() . '" target="_blank" rel="noopener">' . icon('eye') . '<span>Lihat toko</span></a><form method="post" action="logout.php">' . csrf_field() . '<button>' . icon('out') . '<span>Keluar</span></button></form></div></aside><main><header class="bar"><div><h1>' . e($title) . '</h1>' . ($sub ? '<p>' . e($sub) . '</p>' : '') . '</div>' . $action . '</header>';
    show_flash();
}
function admin_bottom(): void { echo '</main></div><script src="' . asset('assets/js/admin.js') . '"></script></body></html>'; }
