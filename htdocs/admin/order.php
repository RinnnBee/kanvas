<?php
require __DIR__ . '/_inc.php';
need_login();
$id = (int) ($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash('Sesi berakhir. Coba ulangi.', false); redirect("admin/order.php?id=$id"); }
    $to = post('retur');
    if (isset(RETUR[$to])) {
        $ok = answer_retur($id, $to, post('reply', 500), isset($_POST['restock']));
        flash($ok ? RETUR[$to] . '.' : 'Retur ini sudah diproses.', $ok);
        redirect("admin/order.php?id=$id");
    }
    $to = post('status');
    try {
        if (isset(STATUS[$to]) && set_status($id, $to, [], post('resi', 40))) flash('Status diubah menjadi ' . mb_strtolower(STATUS[$to]) . '.');
        elseif (q('SELECT status FROM orders WHERE id = ?', [$id])->fetchColumn() === 'done') flash('Pesanan ini sudah selesai dan tidak bisa diubah lagi.', false);
    } catch (RangeException) { flash('Stok tidak cukup untuk mengaktifkan lagi pesanan ini.', false); }
    redirect("admin/order.php?id=$id");
}
$o = q('SELECT * FROM orders WHERE id = ?', [$id])->fetch();
if (!$o) { flash('Pesanan tidak ditemukan.', false); redirect('admin/orders.php'); }
$items = q('SELECT i.*, p.image FROM order_items i LEFT JOIN products p ON p.id = i.product_id WHERE order_id = ?', [$id])->fetchAll();
admin_top($o['code'], 'orders', '<a class="ghost glass" href="orders.php">Semua pesanan</a>', 'Dipesan ' . tgl($o['created_at']));
?>
<?php ob_start() ?><section class="panel glass"><h2>Pembayaran dan pengiriman</h2><dl class="info<?= $o['retur'] ? ' duo' : '' ?>"><div><dt>Cara bayar</dt><dd><?= PAY_NAME[$o['pay_method']] ?? '-' ?> (simulasi)</dd></div><?php if ($o['pay_method'] === 'va' && $o['pay_code']): ?><div><dt>Nomor virtual account</dt><dd><?= e(implode(' ', str_split($o['pay_code'], 4))) ?></dd></div><?php endif ?><div><dt>Dibayar</dt><dd><?= $o['paid_at'] ? tgl($o['paid_at']) : 'Belum' ?></dd></div><div><dt>Dikirim</dt><dd><?= $o['shipped_at'] ? tgl($o['shipped_at']) . '<br>Resi ' . e($o['resi']) : 'Belum' ?></dd></div><div><dt>Diterima pembeli</dt><dd><?= $o['done_at'] ? tgl($o['done_at']) : 'Belum' ?></dd></div></dl></section>
<?php $pay = ob_get_clean() ?>
<div class="two wide-left deal fill">
<div><section class="panel glass"><h2>Isi pesanan</h2><ul class="rows"><?php foreach ($items as $i): ?><li><div><?php if ($i['image']): ?><img src="<?= e(url($i['image'])) ?>" alt=""><?php endif ?><span><b><?= e($i['title']) ?></b><small><?= $i['qty'] ?> × <?= rupiah($i['price']) ?></small></span><span class="end"><?= rupiah($i['qty'] * $i['price']) ?></span></div></li><?php endforeach ?></ul>
<dl class="sum"><div><dt>Subtotal</dt><dd><?= rupiah($o['subtotal']) ?></dd></div><div><dt>Pengiriman</dt><dd><?= rupiah($o['shipping']) ?></dd></div><div class="big"><dt>Total</dt><dd><?= rupiah($o['total']) ?></dd></div></dl></section>
<section class="panel glass"><h2>Pemesan</h2><dl class="info duo"><div><dt>Nama</dt><dd><?= e($o['name']) ?></dd></div><div><dt>Email</dt><dd><a class="link" href="mailto:<?= e($o['email']) ?>"><?= e($o['email']) ?></a></dd></div><div><dt>Telepon</dt><dd><a class="link" href="tel:<?= e(preg_replace('/[^+\d]/', '', $o['phone'])) ?>"><?= e($o['phone']) ?></a></dd></div><div><dt>Alamat</dt><dd><?= e($o['address']) ?><br><?= e($o['city']) ?> <?= e($o['postal']) ?></dd></div><?php if ($o['note']): ?><div><dt>Catatan</dt><dd><?= e($o['note']) ?></dd></div><?php endif ?></dl></section><?php if ($o['retur']) echo $pay ?></div>
<div><section class="panel glass"><h2>Status</h2><p><?= pill($o['status']) ?></p>
<?php if ($o['status'] === 'done'): ?><p class="lock">Pesanan selesai dan terkunci. <?= $o['retur'] ? 'Pembeli mengajukan retur, lihat di bawah.' : (can_retur($o) ? 'Pembeli masih bisa mengajukan retur sampai ' . date('d/m/Y', retur_until($o)) . '.' : 'Batas waktu retur sudah lewat.') ?></p>
<?php else: ?><?php if ($o['status'] === 'paid'): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="status" value="shipped"><label class="f"><span>Nomor resi, kosongkan untuk nomor contoh</span><input name="resi" maxlength="40" autocomplete="off"></label><button class="cta">Kirim pesanan</button></form><?php endif ?>
<?php $edit = '<form method="post" class="inline">' . csrf_field() . '<label class="f"><span>Ubah menjadi. Status Selesai tidak bisa diubah lagi.</span><select name="status">'; foreach (STATUS as $k => $l) $edit .= '<option value="' . $k . '"' . ($k === $o['status'] ? ' selected' : '') . '>' . $l . '</option>'; $edit .= '</select></label><button class="' . ($o['status'] === 'paid' ? 'ghost' : 'cta') . '">Simpan status</button></form>';
echo $o['status'] === 'paid' ? '<details><summary>Ubah status lain</summary>' . $edit . '</details>' : $edit; ?><?php endif ?></section>
<?php if ($r = $o['retur']): ?><section class="panel glass"><h2>Retur</h2><p><?= pill($o['status'], $r) ?></p>
<dl class="info inline"><dt>Alasan</dt><dd><?= RETUR_NAME[$o['retur_reason']] ?? '-' ?></dd><dt>Penjelasan pembeli</dt><dd><?= e($o['retur_note']) ?></dd><dt>Diajukan</dt><dd><?= tgl($o['retur_at']) ?></dd><?php if ($o['retur_ok_at']): ?><dt><?= $r === 'rejected' ? 'Ditolak' : 'Disetujui' ?></dt><dd><?= tgl($o['retur_ok_at']) ?></dd><?php endif ?><?php if ($o['retur_reply'] !== ''): ?><dt>Balasan toko</dt><dd><?= e($o['retur_reply']) ?></dd><?php endif ?><?php if ($o['retur_end_at']): ?><dt>Dana dikembalikan (simulasi)</dt><dd><?= rupiah($o['total']) ?>, <?= tgl($o['retur_end_at']) ?></dd><?php endif ?></dl>
<?php if ($r === 'asked'): ?><form method="post"><?= csrf_field() ?><label class="f"><span>Balasan untuk pembeli (opsional)</span><textarea name="reply" rows="2" maxlength="500"></textarea></label><div class="split"><button class="cta" name="retur" value="approved">Setujui retur</button><button class="danger" name="retur" value="rejected">Tolak</button></div></form>
<?php elseif ($r === 'approved'): ?><form method="post"><?= csrf_field() ?><label class="tog"><span>Masukkan lagi ke stok<small>Matikan kalau karyanya rusak</small></span><input type="checkbox" name="restock" value="1"<?= $o['retur_reason'] === 'rusak' ? '' : ' checked' ?>><i></i></label><button class="cta" name="retur" value="refunded">Karya diterima, kembalikan dana</button></form><?php endif ?></section><?php endif ?>
<?php if (!$r) echo $pay ?>
</div>
</div>
<?php admin_bottom();
