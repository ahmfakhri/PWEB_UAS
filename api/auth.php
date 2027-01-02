<?php
declare(strict_types=1);

/**
 * Endpoint autentikasi aplikasi mobile:
 * - GET  ?action=me       : cek sesi token & ambil profil pengguna aktif
 * - POST ?action=login    : masuk akun Masyarakat / Pengepul (Admin ditolak 403)
 * - POST ?action=register : daftar akun baru Masyarakat / Pengepul
 */
require_once __DIR__ . '/bootstrap.php';
/** @var mysqli $conn */

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = strtolower(trim((string) ($_GET['action'] ?? '')));

// Validasi sesi token yang tersimpan di perangkat mobile
if ($action === 'me' && $method === 'GET') {
    $user = require_mobile_auth($conn);
    json_response(200, true, 'Profil pengguna berhasil dimuat.', ['user' => $user]);
}

// Proses login: mendukung password plaintext (data dummy SQL) maupun hash bcrypt (akun hasil register)
if ($action === 'login' && $method === 'POST') {
    $input    = get_request_data();
    $email    = trim((string) ($input['email'] ?? ''));
    $password = (string) ($input['password'] ?? '');

    if ($email === '' || $password === '') {
        json_response(400, false, 'Email dan password wajib diisi.');
    }

    $stmt = mysqli_prepare($conn, 'SELECT * FROM users WHERE email = ? LIMIT 1');
    if (!$stmt) {
        json_response(500, false, 'Terjadi kesalahan pada server database.');
    }
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $res  = mysqli_stmt_get_result($stmt);
    $user = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);

    if (!$user || ($password !== $user['password'] && !password_verify($password, (string) $user['password']))) {
        json_response(401, false, 'Email atau password tidak sesuai.');
    }

// Blokir akun admin karena admin hanya mengelola lewat Web Panel
    if ($user['role'] === 'admin') {
        json_response(
            403,
            false,
            'Aplikasi mobile hanya diperuntukkan bagi Masyarakat dan Pengepul. Silakan gunakan Web Panel untuk Admin.'
        );
    }

    if (!in_array($user['role'], ['customer', 'collector'], true)) {
        json_response(403, false, 'Peran akun tidak diizinkan masuk ke aplikasi mobile.');
    }

    if ((int) $user['is_active'] !== 1) {
        json_response(403, false, 'Akun Anda sedang ditangguhkan oleh Administrator.');
    }

    $formattedUser = format_user_row($user);
    $token = generate_auth_token($user);

    json_response(200, true, 'Berhasil masuk ke aplikasi Mulungin.', [
        'token' => $token,
        'user'  => $formattedUser,
    ]);
}

// Proses pendaftaran akun baru (hanya boleh role customer atau collector)
if ($action === 'register' && $method === 'POST') {
    $input    = get_request_data();
    $name     = trim((string) ($input['name'] ?? ''));
    $email    = strtolower(trim((string) ($input['email'] ?? '')));
    $phone    = trim((string) ($input['phone'] ?? ''));
    $address  = trim((string) ($input['address'] ?? ''));
    $password = (string) ($input['password'] ?? '');
    $role     = strtolower(trim((string) ($input['role'] ?? 'customer')));

    if (!in_array($role, ['customer', 'collector'], true)) {
        json_response(400, false, 'Peran harus berupa Masyarakat (customer) atau Pengepul (collector).');
    }
    if ($name === '') {
        json_response(400, false, 'Nama lengkap wajib diisi.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_response(400, false, 'Format email tidak valid.');
    }
    if (strlen($password) < 6) {
        json_response(400, false, 'Password minimal terdiri dari 6 karakter.');
    }
    if ($phone === '') {
        $phone = '-';
    }

    // Cek apakah email sudah pernah terdaftar di tabel users
    $check = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ? LIMIT 1');
    if (!$check) {
        json_response(500, false, 'Gagal memeriksa email.');
    }
    mysqli_stmt_bind_param($check, 's', $email);
    mysqli_stmt_execute($check);
    mysqli_stmt_store_result($check);
    $exists = mysqli_stmt_num_rows($check) > 0;
    mysqli_stmt_close($check);

    if ($exists) {
        json_response(409, false, 'Email sudah terdaftar. Silakan gunakan email lain atau login.');
    }

    // Simpan password dalam bentuk hash bcrypt yang aman
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO users (name, email, phone, address, password, role, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)'
    );
    if (!$stmt) {
        json_response(500, false, 'Gagal menyiapkan pendaftaran pengguna.');
    }
    mysqli_stmt_bind_param($stmt, 'ssssss', $name, $email, $phone, $address, $hashedPassword, $role);
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        json_response(500, false, 'Gagal menyimpan akun baru.');
    }
    $newId = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    $userStmt = mysqli_prepare($conn, 'SELECT id, name, email, phone, address, role, is_active, created_at FROM users WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($userStmt, 'i', $newId);
    mysqli_stmt_execute($userStmt);
    $userRes = mysqli_stmt_get_result($userStmt);
    $newUser = $userRes ? mysqli_fetch_assoc($userRes) : null;
    mysqli_stmt_close($userStmt);

    if (!$newUser) {
        json_response(500, false, 'Akun dibuat tetapi gagal dimuat.');
    }

    $token = generate_auth_token($newUser);
    json_response(201, true, 'Pendaftaran berhasil! Selamat datang di Mulungin.', [
        'token' => $token,
        'user'  => format_user_row($newUser),
    ]);
}

json_response(404, false, 'Endpoint autentikasi tidak ditemukan. Gunakan action=login, action=register, atau action=me.');
