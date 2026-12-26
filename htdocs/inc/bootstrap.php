<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');
mb_internal_encoding('UTF-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name(defined('KK_ADMIN') ? 'kk_admin' : 'kk_shop');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'cookie_secure' => $https, 'use_strict_mode' => true]);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

/** Alamat dasar proyek, mis. "/kanvas-kala", supaya jalan di folder htdocs mana pun. */
define('BASE', (function (): string {
    $root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    $file = str_replace('\\', '/', (string) realpath($_SERVER['SCRIPT_FILENAME']));
    $inside = substr($file, strlen($root));
    return rtrim(substr($_SERVER['SCRIPT_NAME'], 0, -strlen($inside)), '/');
})());

function db(): PDO
{
    static $pdo;
    if ($pdo) return $pdo;
    $c = require __DIR__ . '/config.php';
    try {
        $pdo = new PDO("mysql:host={$c['db_host']};port={$c['db_port']};dbname={$c['db_name']};charset=utf8mb4", $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+07:00'");
    } catch (PDOException $e) {
        error_log('DB: ' . $e->getMessage());
        http_response_code(503);
        exit('<!doctype html><meta charset="utf-8"><title>Database</title><body style="background:#000;color:#fff;font:16px/1.6 sans-serif;padding:12vh 8vw"><h1>Database belum tersambung</h1><p>Di XAMPP: nyalakan MySQL, lalu impor <code>database/kanvas_kala.sql</code> lewat phpMyAdmin.</p><p>Di hosting: periksa nama server, nama database, pengguna, dan kata sandi di <code>inc/config.php</code>.</p>');
    }
    return $pdo;
}

function q(string $sql, array $p = []): PDOStatement
{
    $s = db()->prepare($sql);
    $s->execute($p);
    return $s;
}

function e(mixed $v): string { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return BASE . '/' . ltrim($path, '/'); }
function asset(string $path): string { $f = __DIR__ . '/../' . $path; return url($path) . (is_file($f) ? '?v=' . filemtime($f) : ''); }
function rupiah(int|string $n): string { return 'Rp ' . number_format((int) $n, 0, ',', '.'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function post(string $k, int $max = 200): string { $v = $_POST[$k] ?? ''; return is_string($v) ? mb_substr(trim($v), 0, $max) : ''; }

function setting(string $k, string $default = ''): string
{
    static $all;
    $all ??= q('SELECT k, v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    return $all[$k] ?? $default;
}

function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(24)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function csrf_ok(): bool
{
    $t = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    return is_string($t) && hash_equals(csrf(), $t);
}
function json_out(array $d, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode($d, JSON_UNESCAPED_UNICODE));
}
