<?php
declare(strict_types=1);
// Aturan pesanan yang dipakai bersama oleh toko dan panel admin.
// Pembayaran di proyek ini hanya simulasi: tidak ada uang yang berpindah.

const PAY = ['qris', 'va', 'wallet'];
const RETUR_DAYS = 7;
const RETUR_WHY = ['rusak', 'beda', 'batal'];
const STAGE = ['new' => 0, 'paid' => 1, 'shipped' => 2, 'done' => 3];

/** Nomor contoh, sengaja diawali 0000 supaya tidak mungkin sama dengan rekening asli. */
function sample_va(): string { return '0000' . str_pad((string) random_int(0, 999999999999), 12, '0', STR_PAD_LEFT); }

/**
 * Pindahkan pesanan ke status lain, berikut stok, tanggal, dan nomor resinya.
 * $from membatasi status asal (misalnya hanya pesanan 'new' yang boleh dibayar).
 * Pesanan yang sudah selesai terkunci: setelah itu hanya retur dari pembeli yang bisa mengubahnya.
 * Mengembalikan false kalau tidak ada yang berubah; melempar RangeException kalau stok tidak cukup.
 */
function set_status(int $id, string $to, array $from = [], string $resi = ''): bool
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $o = q('SELECT status, resi FROM orders WHERE id = ? FOR UPDATE', [$id])->fetch();
        if (!$o || $o['status'] === $to || $o['status'] === 'done' || ($from && !in_array($o['status'], $from, true))) { $pdo->rollBack(); return false; }
        // Batal mengembalikan stok; mengaktifkan lagi mengambil stok kembali.
        $items = q('SELECT product_id, qty FROM order_items WHERE order_id = ? AND product_id IS NOT NULL', [$id])->fetchAll();
        if ($to === 'cancelled') {
            foreach ($items as $i) q('UPDATE products SET stock = stock + ? WHERE id = ?', [$i['qty'], $i['product_id']]);
            q("UPDATE orders SET status = 'cancelled' WHERE id = ?", [$id]);
        } else {
            if ($o['status'] === 'cancelled') foreach ($items as $i) if (q('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?', [$i['qty'], $i['product_id'], $i['qty']])->rowCount() !== 1) throw new RangeException('stock');
            $n = STAGE[$to];
            $resi = $n >= 2 ? ($resi ?: $o['resi'] ?: 'SIM' . date('ymd') . strtoupper(bin2hex(random_bytes(3)))) : '';
            $at = [];
            foreach (['paid_at' => 1, 'shipped_at' => 2, 'done_at' => 3] as $c => $k) $at[] = "$c = " . ($n >= $k ? "COALESCE($c, NOW())" : 'NULL');
            q('UPDATE orders SET status = ?, resi = ?, ' . implode(', ', $at) . ' WHERE id = ?', [$to, $resi, $id]);
        }
        $pdo->commit();
        return true;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/** Retur hanya untuk pesanan selesai, satu kali, paling lama RETUR_DAYS hari setelah diterima. */
function retur_until(array $o): int { return strtotime((string) $o['done_at']) + RETUR_DAYS * 86400; }
function can_retur(array $o): bool { return $o['status'] === 'done' && $o['retur'] === '' && $o['done_at'] && time() < retur_until($o); }
function ask_retur(array $o, string $why, string $note): bool
{
    return can_retur($o) && q("UPDATE orders SET retur = 'asked', retur_reason = ?, retur_note = ?, retur_at = NOW() WHERE id = ? AND status = 'done' AND retur = ''", [$why, $note, $o['id']])->rowCount() === 1;
}
/** Keputusan admin. Urutannya: asked, lalu approved atau rejected, lalu approved menjadi refunded. */
function answer_retur(int $id, string $to, string $reply = '', bool $restock = false): bool
{
    if ($to === 'approved' || $to === 'rejected') return q("UPDATE orders SET retur = ?, retur_reply = ?, retur_ok_at = NOW() WHERE id = ? AND retur = 'asked'", [$to, $reply, $id])->rowCount() === 1;
    if ($to !== 'refunded') return false;
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $ok = q("UPDATE orders SET retur = 'refunded', retur_end_at = NOW() WHERE id = ? AND retur = 'approved'", [$id])->rowCount() === 1;
        if ($ok && $restock) foreach (q('SELECT product_id, qty FROM order_items WHERE order_id = ? AND product_id IS NOT NULL', [$id])->fetchAll() as $i) q('UPDATE products SET stock = stock + ? WHERE id = ?', [$i['qty'], $i['product_id']]);
        $pdo->commit();
        return $ok;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}
