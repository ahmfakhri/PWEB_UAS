<?php
declare(strict_types=1);

/**
 * Bootstrap REST API Mobile Mulungin.
 * Mengatur format respons JSON, header CORS, koneksi MySQL (db_mulungin),
 * autentikasi token HMAC-SHA256, serta utilitas geospasial (Haversine & Nearest-Neighbor).
 */

// Matikan output error HTML agar setiap kegagalan tetap mengembalikan JSON bersih
ini_set('display_errors', '0');
error_reporting(E_ALL);
mysqli_report(MYSQLI_REPORT_OFF);

// Izinkan akses lintas origin (CORS) agar Flutter Web, Emulator, dan HP fisik bisa memanggil API
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Auth-Token, Accept');
header('Content-Type: application/json; charset=utf-8');

// Balas permintaan preflight OPTIONS dari browser tanpa mengeksekusi endpoint
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Kunci penanda tangan token & masa berlaku token (7 hari)
define('MULUNGIN_API_SECRET', getenv('MULUNGIN_API_SECRET') ?: 'mulungin-mobile-jwt-secret-key-2026-change-in-prod');
define('MULUNGIN_TOKEN_TTL_SECONDS', 60 * 60 * 24 * 7);

/**
 * Mengirim respons JSON terstandar { success, message, data? } lalu menghentikan skrip.
 */
function json_response(int $statusCode, bool $success, string $message, $data = null): void
{
    http_response_code($statusCode);
    $payload = [
        'success' => $success,
        'message' => $message,
    ];
    if ($data !== null) {
        $payload['data'] = $data;
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Membaca payload request dari body JSON (application/json) atau form-data ($_POST).
 */
function get_request_data(): array
{
    $raw = file_get_contents('php://input');
    $json = [];
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $json = $decoded;
        }
    }
    if (!empty($_POST) && is_array($_POST)) {
        return array_merge($_POST, $json);
    }
    return $json;
}

/**
 * Membuka koneksi ke database MySQL db_mulungin dengan timeout singkat (3 detik)
 * agar server tidak menggantung saat layanan MySQL Laragon belum aktif.
 */
function connect_database(): mysqli
{
    $user = 'root';
    $pass = '';
    $db   = 'db_mulungin';
    $port = 3306;

    // Coba 127.0.0.1 terlebih dahulu untuk menghindari jeda resolusi host localhost di Windows
    $hosts = ['127.0.0.1', 'localhost'];
    foreach ($hosts as $host) {
        $conn = mysqli_init();
        if ($conn === false) {
            continue;
        }
        mysqli_options($conn, MYSQLI_OPT_CONNECT_TIMEOUT, 3);
        if (@mysqli_real_connect($conn, $host, $user, $pass, $db, $port)) {
            mysqli_set_charset($conn, 'utf8mb4');
            return $conn;
        }
        mysqli_close($conn);
    }

    json_response(
        503,
        false,
        'Database MySQL (db_mulungin) belum aktif. Pastikan MySQL di Laragon sudah dijalankan.'
    );
    exit;
}

// Pemetaan label bahasa Indonesia untuk status booking, status batch, dan peran akun
function api_booking_status_label(string $status): string
{
    $map = [
        'pending'   => 'Menunggu',
        'assigned'  => 'Ditugaskan',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];
    return $map[$status] ?? $status;
}

function api_batch_status_label(string $status): string
{
    $map = [
        'open'        => 'Terbuka',
        'on_progress' => 'Berjalan',
        'completed'   => 'Selesai',
    ];
    return $map[$status] ?? $status;
}

function api_role_label(string $role): string
{
    $map = [
        'admin'     => 'Administrator',
        'customer'  => 'Masyarakat',
        'collector' => 'Pengepul',
    ];
    return $map[$role] ?? $role;
}

/**
 * Menormalkan tipe data baris pengguna dari MySQL sekaligus menyembunyikan kolom password.
 */
function format_user_row(array $row): array
{
    $role = (string) ($row['role'] ?? 'customer');
    return [
        'id'         => (int) $row['id'],
        'name'       => (string) $row['name'],
        'email'      => (string) $row['email'],
        'phone'      => (string) ($row['phone'] ?? '-'),
        'address'    => (string) ($row['address'] ?? ''),
        'role'       => $role,
        'role_label' => api_role_label($role),
        'is_active'  => (int) ($row['is_active'] ?? 0) === 1,
        'created_at' => (string) ($row['created_at'] ?? ''),
    ];
}

/**
 * Menormalkan tipe data baris pemesanan (angka menjadi int/float, bukan string)
 * dan menghitung estimasi harga otomatis dari berat estimasi × tarif per kg.
 */
function format_booking_row(array $row): array
{
    $pricePerKg      = isset($row['price_per_kg']) ? (int) $row['price_per_kg'] : 0;
    $estimatedWeight = isset($row['estimated_weight']) ? (float) $row['estimated_weight'] : 0.0;
    $actualWeight    = ($row['actual_weight'] !== null && $row['actual_weight'] !== '')
        ? (float) $row['actual_weight']
        : null;
    $finalPrice      = ($row['final_price'] !== null && $row['final_price'] !== '')
        ? (int) $row['final_price']
        : null;
    $status          = (string) ($row['status'] ?? 'pending');

    $formatted = [
        'id'               => (int) $row['id'],
        'booking_code'     => (string) $row['booking_code'],
        'user_id'          => $row['user_id'] !== null ? (int) $row['user_id'] : null,
        'category_id'      => $row['category_id'] !== null ? (int) $row['category_id'] : null,
        'batch_id'         => $row['batch_id'] !== null ? (int) $row['batch_id'] : null,
        'estimated_weight' => round($estimatedWeight, 2),
        'actual_weight'    => $actualWeight !== null ? round($actualWeight, 2) : null,
        'price_per_kg'     => $pricePerKg,
        'estimated_price'  => (int) round($estimatedWeight * $pricePerKg),
        'final_price'      => $finalPrice,
        'address'          => (string) ($row['address'] ?? ''),
        'latitude'         => (float) ($row['latitude'] ?? 0),
        'longitude'        => (float) ($row['longitude'] ?? 0),
        'notes'            => (string) ($row['notes'] ?? ''),
        'status'           => $status,
        'status_label'     => api_booking_status_label($status),
        'created_at'       => (string) ($row['created_at'] ?? ''),
    ];

    if (array_key_exists('customer_name', $row)) {
        $formatted['customer_name'] = (string) ($row['customer_name'] ?? '-');
    }
    if (array_key_exists('customer_phone', $row)) {
        $formatted['customer_phone'] = (string) ($row['customer_phone'] ?? '-');
    }
    if (array_key_exists('customer_email', $row)) {
        $formatted['customer_email'] = (string) ($row['customer_email'] ?? '-');
    }
    if (array_key_exists('category_name', $row)) {
        $formatted['category_name'] = (string) ($row['category_name'] ?? '-');
    }
    if (array_key_exists('category_unit', $row)) {
        $formatted['category_unit'] = (string) ($row['category_unit'] ?? 'kg');
    }
    if (array_key_exists('batch_code', $row)) {
        $formatted['batch_code'] = $row['batch_code'] !== null ? (string) $row['batch_code'] : null;
    }
    if (array_key_exists('batch_name', $row)) {
        $formatted['batch_name'] = $row['batch_name'] !== null ? (string) $row['batch_name'] : null;
    }
    if (array_key_exists('batch_status', $row)) {
        $formatted['batch_status'] = $row['batch_status'] !== null ? (string) $row['batch_status'] : null;
        $formatted['batch_status_label'] = $row['batch_status'] !== null
            ? api_batch_status_label((string) $row['batch_status'])
            : null;
    }
    if (array_key_exists('pickup_date', $row)) {
        $formatted['pickup_date'] = $row['pickup_date'] !== null ? (string) $row['pickup_date'] : null;
    }
    if (array_key_exists('collector_name', $row)) {
        $formatted['collector_name'] = $row['collector_name'] !== null ? (string) $row['collector_name'] : null;
    }
    if (array_key_exists('collector_phone', $row)) {
        $formatted['collector_phone'] = $row['collector_phone'] !== null ? (string) $row['collector_phone'] : null;
    }
    if (array_key_exists('stop_number', $row)) {
        $formatted['stop_number'] = (int) $row['stop_number'];
    }
    if (array_key_exists('distance_from_prev_km', $row)) {
        $formatted['distance_from_prev_km'] = round((float) $row['distance_from_prev_km'], 2);
    }

    return $formatted;
}

// ===== Utilitas Token Stateless (HMAC-SHA256, tanpa tabel sesi tambahan di DB) =====

function base64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode(string $data): string
{
    $pad = strlen($data) % 4;
    if ($pad > 0) {
        $data .= str_repeat('=', 4 - $pad);
    }
    $decoded = base64_decode(strtr($data, '-_', '+/'), true);
    return $decoded === false ? '' : $decoded;
}

/**
 * Membuat token login berisi ID user, role, email, waktu dibuat, dan masa berlaku.
 */
function generate_auth_token(array $user): string
{
    $now = time();
    $payload = [
        'sub'   => (int) $user['id'],
        'role'  => (string) $user['role'],
        'email' => (string) $user['email'],
        'iat'   => $now,
        'exp'   => $now + MULUNGIN_TOKEN_TTL_SECONDS,
    ];
    $encoded = base64url_encode((string) json_encode($payload, JSON_UNESCAPED_SLASHES));
    $sig = hash_hmac('sha256', $encoded, MULUNGIN_API_SECRET, true);
    return $encoded . '.' . base64url_encode($sig);
}

/**
 * Memverifikasi tanda tangan HMAC dan masa berlaku token.
 * Mengembalikan payload array jika valid, atau null jika rusak/kedaluwarsa.
 */
function verify_auth_token(string $token): ?array
{
    $parts = explode('.', trim($token));
    if (count($parts) !== 2) {
        return null;
    }
    [$encoded, $sigB64] = $parts;
    $expectedSig = base64url_encode(hash_hmac('sha256', $encoded, MULUNGIN_API_SECRET, true));
    if (!hash_equals($expectedSig, $sigB64)) {
        return null;
    }
    $payloadJson = base64url_decode($encoded);
    $payload = json_decode($payloadJson, true);
    if (!is_array($payload)) {
        return null;
    }
    if (!isset($payload['sub'], $payload['exp']) || (int) $payload['exp'] < time()) {
        return null;
    }
    return $payload;
}

/**
 * Mengambil token dari header Authorization: Bearer <token> atau fallback X-Auth-Token
 * (beberapa konfigurasi Apache menghapus header Authorization secara default).
 */
function extract_auth_token(): ?string
{
    $authHeader = '';
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        $authHeader = (string) $_SERVER['HTTP_AUTHORIZATION'];
    } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $authHeader = (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    } elseif (function_exists('getallheaders')) {
        $headers = getallheaders();
        if (is_array($headers)) {
            foreach ($headers as $k => $v) {
                $lk = strtolower((string) $k);
                if ($lk === 'authorization') {
                    $authHeader = (string) $v;
                    break;
                }
                if ($lk === 'x-auth-token' && trim((string) $v) !== '') {
                    return trim((string) $v);
                }
            }
        }
    }

    if ($authHeader !== '' && preg_match('/^Bearer\s+(.+)$/i', trim($authHeader), $m)) {
        return trim($m[1]);
    }

    if (!empty($_SERVER['HTTP_X_AUTH_TOKEN'])) {
        return trim((string) $_SERVER['HTTP_X_AUTH_TOKEN']);
    }

    return null;
}

/**
 * Middleware autentikasi untuk endpoint mobile.
 * Memverifikasi token, memastikan akun masih aktif di database,
 * dan menolak akses role 'admin' atau role yang tidak diizinkan.
 */
function require_mobile_auth(mysqli $conn, array $allowedRoles = ['customer', 'collector']): array
{
    $token = extract_auth_token();
    if ($token === null || $token === '') {
        json_response(401, false, 'Sesi tidak ditemukan. Silakan login terlebih dahulu.');
    }

    $payload = verify_auth_token($token);
    if ($payload === null) {
        json_response(401, false, 'Token tidak valid atau telah kedaluwarsa. Silakan login ulang.');
    }

    $userId = (int) $payload['sub'];
    $stmt = mysqli_prepare($conn, 'SELECT id, name, email, phone, address, role, is_active, created_at FROM users WHERE id = ? LIMIT 1');
    if (!$stmt) {
        json_response(500, false, 'Gagal memverifikasi pengguna.');
    }
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $user = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);

    if (!$user) {
        json_response(401, false, 'Akun pengguna tidak ditemukan.');
    }

    if ($user['role'] === 'admin') {
        json_response(
            403,
            false,
            'Aplikasi mobile hanya diperuntukkan bagi Masyarakat dan Pengepul. Silakan gunakan Web Panel untuk Admin.'
        );
    }

    if (!in_array($user['role'], $allowedRoles, true)) {
        json_response(403, false, 'Akses ditolak untuk peran ' . api_role_label((string) $user['role']) . '.');
    }

    if ((int) $user['is_active'] !== 1) {
        json_response(403, false, 'Akun Anda sedang ditangguhkan oleh Administrator.');
    }

    return format_user_row($user);
}

/**
 * Menghitung jarak permukaan bumi (kilometer) antara dua koordinat GPS
 * menggunakan rumus Haversine.
 */
function haversine_km(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $earthRadius = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) * sin($dLat / 2)
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
        * sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));
    return $earthRadius * $c;
}

/**
 * Deterministic greedy Nearest-Neighbor ordering using Haversine distance.
 * If startLat/startLng are null, starts from $stops[0].
 */
/**
 * Mengurutkan titik penjemputan secara greedy Nearest-Neighbor berdasarkan jarak Haversine.
 * Jika titik awal (startLat/startLng) kosong, urutan dimulai dari elemen pertama ($stops[0]).
 */
function order_stops_nearest_neighbor(array $stops, ?float $startLat = null, ?float $startLng = null): array
{
    $count = count($stops);
    if ($count === 0) {
        return [];
    }

    $remaining = array_values($stops);
    $ordered   = [];

    if ($startLat !== null && $startLng !== null) {
        $currLat = $startLat;
        $currLng = $startLng;
    } else {
        $first = array_shift($remaining);
        $first['stop_number'] = 1;
        $first['distance_from_prev_km'] = 0.0;
        $ordered[] = $first;
        $currLat = (float) ($first['latitude'] ?? 0);
        $currLng = (float) ($first['longitude'] ?? 0);
    }

    while (count($remaining) > 0) {
        $bestIdx  = 0;
        $bestDist = PHP_FLOAT_MAX;

        foreach ($remaining as $idx => $candidate) {
            $dist = haversine_km(
                $currLat,
                $currLng,
                (float) ($candidate['latitude'] ?? 0),
                (float) ($candidate['longitude'] ?? 0)
            );
            if ($dist < $bestDist) {
                $bestDist = $dist;
                $bestIdx  = $idx;
            }
        }

        $next = $remaining[$bestIdx];
        array_splice($remaining, $bestIdx, 1);

        $next['stop_number'] = count($ordered) + 1;
        $next['distance_from_prev_km'] = round($bestDist === PHP_FLOAT_MAX ? 0.0 : $bestDist, 2);
        $ordered[] = $next;

        $currLat = (float) ($next['latitude'] ?? 0);
        $currLng = (float) ($next['longitude'] ?? 0);
    }

    return $ordered;
}

$conn = connect_database();
