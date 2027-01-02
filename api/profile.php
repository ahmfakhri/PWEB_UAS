<?php
declare(strict_types=1);

/**
 * Endpoint profil pengguna (GET/POST/PUT /api/profile.php):
 * - GET      : mengambil data profil terbaru beserta statistik sesuai role
 * - POST/PUT : memperbarui nama, telepon, alamat, dan opsional password
 */
require_once __DIR__ . '/bootstrap.php';
/** @var mysqli $conn */

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$user   = require_mobile_auth($conn);
$userId = (int) $user['id'];

if ($method === 'GET') {
    if ($user['role'] === 'customer') {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT
                COUNT(*) AS total_bookings,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_bookings,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN actual_weight ELSE 0 END), 0) AS total_weight_kg,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN final_price ELSE 0 END), 0) AS total_earnings_rp
             FROM bookings
             WHERE user_id = ?"
        );
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : [];
        mysqli_stmt_close($stmt);

        $stats = [
            'total_bookings'     => (int) ($row['total_bookings'] ?? 0),
            'completed_bookings' => (int) ($row['completed_bookings'] ?? 0),
            'total_weight_kg'    => round((float) ($row['total_weight_kg'] ?? 0), 2),
            'total_earnings_rp'  => (int) ($row['total_earnings_rp'] ?? 0),
        ];
    } else {
        $bStmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total_batches FROM batches WHERE collector_id = ?');
        mysqli_stmt_bind_param($bStmt, 'i', $userId);
        mysqli_stmt_execute($bStmt);
        $bRes = mysqli_stmt_get_result($bStmt);
        $bRow = $bRes ? mysqli_fetch_assoc($bRes) : [];
        mysqli_stmt_close($bStmt);

        $pStmt = mysqli_prepare(
            $conn,
            "SELECT
                COUNT(*) AS completed_pickups,
                COALESCE(SUM(b.actual_weight), 0) AS total_collected_kg,
                COALESCE(SUM(b.final_price), 0) AS total_payout_rp
             FROM bookings b
             INNER JOIN batches bt ON b.batch_id = bt.id
             WHERE bt.collector_id = ? AND b.status = 'completed'"
        );
        mysqli_stmt_bind_param($pStmt, 'i', $userId);
        mysqli_stmt_execute($pStmt);
        $pRes = mysqli_stmt_get_result($pStmt);
        $pRow = $pRes ? mysqli_fetch_assoc($pRes) : [];
        mysqli_stmt_close($pStmt);

        $stats = [
            'total_batches'      => (int) ($bRow['total_batches'] ?? 0),
            'completed_pickups'  => (int) ($pRow['completed_pickups'] ?? 0),
            'total_collected_kg' => round((float) ($pRow['total_collected_kg'] ?? 0), 2),
            'total_payout_rp'    => (int) ($pRow['total_payout_rp'] ?? 0),
        ];
    }

    json_response(200, true, 'Data profil berhasil dimuat.', [
        'user'  => $user,
        'stats' => $stats,
    ]);
}

if ($method === 'POST' || $method === 'PUT') {
    $input           = get_request_data();
    $name            = trim((string) ($input['name'] ?? $user['name']));
    $phone           = trim((string) ($input['phone'] ?? $user['phone']));
    $address         = trim((string) ($input['address'] ?? $user['address']));
    $currentPassword = (string) ($input['current_password'] ?? '');
    $newPassword     = (string) ($input['new_password'] ?? '');

    if ($name === '') {
        json_response(400, false, 'Nama lengkap tidak boleh kosong.');
    }
    if ($phone === '') {
        $phone = '-';
    }

    // Jika password baru diisi, wajib cocokkan password saat ini terlebih dahulu
    if ($newPassword !== '') {
        if (strlen($newPassword) < 6) {
            json_response(400, false, 'Password baru minimal 6 karakter.');
        }

        $pwStmt = mysqli_prepare($conn, 'SELECT password FROM users WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($pwStmt, 'i', $userId);
        mysqli_stmt_execute($pwStmt);
        $pwRes = mysqli_stmt_get_result($pwStmt);
        $pwRow = $pwRes ? mysqli_fetch_assoc($pwRes) : null;
        mysqli_stmt_close($pwStmt);

        $storedPw = (string) ($pwRow['password'] ?? '');
        if ($currentPassword === '' || ($currentPassword !== $storedPw && !password_verify($currentPassword, $storedPw))) {
            json_response(400, false, 'Password saat ini tidak sesuai.');
        }

        $hashedNew = password_hash($newPassword, PASSWORD_DEFAULT);
        $upd = mysqli_prepare($conn, 'UPDATE users SET name = ?, phone = ?, address = ?, password = ? WHERE id = ?');
        mysqli_stmt_bind_param($upd, 'ssssi', $name, $phone, $address, $hashedNew, $userId);
    } else {
        $upd = mysqli_prepare($conn, 'UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?');
        mysqli_stmt_bind_param($upd, 'sssi', $name, $phone, $address, $userId);
    }

    if (!$upd || !mysqli_stmt_execute($upd)) {
        if ($upd) {
            mysqli_stmt_close($upd);
        }
        json_response(500, false, 'Gagal memperbarui profil pengguna.');
    }
    mysqli_stmt_close($upd);

    $refetch = mysqli_prepare($conn, 'SELECT id, name, email, phone, address, role, is_active, created_at FROM users WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($refetch, 'i', $userId);
    mysqli_stmt_execute($refetch);
    $res = mysqli_stmt_get_result($refetch);
    $updatedRow = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($refetch);

    json_response(200, true, 'Profil berhasil diperbarui.', [
        'user' => $updatedRow ? format_user_row($updatedRow) : $user,
    ]);
}

json_response(405, false, 'Metode HTTP tidak didukung.');
