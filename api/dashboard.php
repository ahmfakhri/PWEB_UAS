<?php
declare(strict_types=1);

/**
 * Endpoint ringkasan beranda (GET /api/dashboard.php).
 * Respons dibedakan berdasarkan role pengguna yang sedang login:
 * - customer  : total pendapatan, total berat, jumlah pesanan per status, 5 pesanan terbaru, katalog
 * - collector : antrean pending sistem, jumlah batch aktif/selesai, total berat terjemput, daftar batch aktif
 */
require_once __DIR__ . '/bootstrap.php';
/** @var mysqli $conn */

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(405, false, 'Metode HTTP tidak didukung.');
}

$user   = require_mobile_auth($conn);
$userId = (int) $user['id'];

// Dashboard khusus role Masyarakat (customer)
if ($user['role'] === 'customer') {
    $statStmt = mysqli_prepare(
        $conn,
        "SELECT
            COUNT(*) AS total_bookings,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_bookings,
            SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) AS assigned_bookings,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_bookings,
            COALESCE(SUM(CASE WHEN status = 'completed' THEN actual_weight ELSE 0 END), 0) AS total_weight_kg,
            COALESCE(SUM(CASE WHEN status = 'completed' THEN final_price ELSE 0 END), 0) AS total_earnings_rp
         FROM bookings
         WHERE user_id = ?"
    );
    mysqli_stmt_bind_param($statStmt, 'i', $userId);
    mysqli_stmt_execute($statStmt);
    $statRes = mysqli_stmt_get_result($statStmt);
    $statRow = $statRes ? mysqli_fetch_assoc($statRes) : [];
    mysqli_stmt_close($statStmt);

    $recentStmt = mysqli_prepare(
        $conn,
        "SELECT b.*,
                c.name AS category_name, c.price_per_kg, c.unit AS category_unit,
                bt.batch_code, bt.name AS batch_name, bt.status AS batch_status, bt.pickup_date,
                col.name AS collector_name, col.phone AS collector_phone
         FROM bookings b
         LEFT JOIN waste_categories c ON b.category_id = c.id
         LEFT JOIN batches bt ON b.batch_id = bt.id
         LEFT JOIN users col ON bt.collector_id = col.id
         WHERE b.user_id = ?
         ORDER BY b.id DESC
         LIMIT 5"
    );
    mysqli_stmt_bind_param($recentStmt, 'i', $userId);
    mysqli_stmt_execute($recentStmt);
    $recentRes = mysqli_stmt_get_result($recentStmt);
    $recentBookings = [];
    while ($recentRes && ($row = mysqli_fetch_assoc($recentRes))) {
        $recentBookings[] = format_booking_row($row);
    }
    mysqli_stmt_close($recentStmt);

    $catRes = mysqli_query($conn, 'SELECT id, name, price_per_kg, unit, description, created_at FROM waste_categories ORDER BY id ASC');
    $categories = [];
    while ($catRes && ($row = mysqli_fetch_assoc($catRes))) {
        $categories[] = [
            'id'           => (int) $row['id'],
            'name'         => (string) $row['name'],
            'price_per_kg' => (int) $row['price_per_kg'],
            'unit'         => (string) ($row['unit'] ?? 'kg'),
            'description'  => (string) ($row['description'] ?? ''),
            'created_at'   => (string) ($row['created_at'] ?? ''),
        ];
    }

    json_response(200, true, 'Dashboard masyarakat berhasil dimuat.', [
        'role' => 'customer',
        'stats' => [
            'total_bookings'     => (int) ($statRow['total_bookings'] ?? 0),
            'pending_bookings'   => (int) ($statRow['pending_bookings'] ?? 0),
            'assigned_bookings'  => (int) ($statRow['assigned_bookings'] ?? 0),
            'completed_bookings' => (int) ($statRow['completed_bookings'] ?? 0),
            'total_weight_kg'    => round((float) ($statRow['total_weight_kg'] ?? 0), 2),
            'total_earnings_rp'  => (int) ($statRow['total_earnings_rp'] ?? 0),
        ],
        'recent_bookings' => $recentBookings,
        'categories'      => $categories,
    ]);
}

// Dashboard khusus role Pengepul (collector)
$poolRes = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS pending_count, COALESCE(SUM(estimated_weight), 0) AS pending_weight
     FROM bookings
     WHERE status = 'pending' AND batch_id IS NULL"
);
$poolRow = $poolRes ? mysqli_fetch_assoc($poolRes) : [];

$batchCountStmt = mysqli_prepare(
    $conn,
    "SELECT
        SUM(CASE WHEN status IN ('open', 'on_progress') THEN 1 ELSE 0 END) AS active_batches_count,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_batches_count
     FROM batches
     WHERE collector_id = ?"
);
mysqli_stmt_bind_param($batchCountStmt, 'i', $userId);
mysqli_stmt_execute($batchCountStmt);
$bcRes = mysqli_stmt_get_result($batchCountStmt);
$bcRow = $bcRes ? mysqli_fetch_assoc($bcRes) : [];
mysqli_stmt_close($batchCountStmt);

$pickupStatStmt = mysqli_prepare(
    $conn,
    "SELECT
        COUNT(*) AS completed_pickups_count,
        COALESCE(SUM(b.actual_weight), 0) AS total_collected_weight_kg,
        COALESCE(SUM(b.final_price), 0) AS total_payout_rp
     FROM bookings b
     INNER JOIN batches bt ON b.batch_id = bt.id
     WHERE bt.collector_id = ? AND b.status = 'completed'"
);
mysqli_stmt_bind_param($pickupStatStmt, 'i', $userId);
mysqli_stmt_execute($pickupStatStmt);
$psRes = mysqli_stmt_get_result($pickupStatStmt);
$psRow = $psRes ? mysqli_fetch_assoc($psRes) : [];
mysqli_stmt_close($pickupStatStmt);

$activeStmt = mysqli_prepare(
    $conn,
    "SELECT bt.*,
            (SELECT COUNT(*) FROM bookings b WHERE b.batch_id = bt.id) AS total_stops,
            (SELECT COUNT(*) FROM bookings b WHERE b.batch_id = bt.id AND b.status = 'completed') AS completed_stops,
            (SELECT COUNT(*) FROM bookings b WHERE b.batch_id = bt.id AND b.status = 'assigned') AS remaining_stops,
            (SELECT COALESCE(SUM(b.estimated_weight), 0) FROM bookings b WHERE b.batch_id = bt.id) AS total_estimated_weight,
            (SELECT COALESCE(SUM(b.actual_weight), 0) FROM bookings b WHERE b.batch_id = bt.id AND b.status = 'completed') AS total_actual_weight,
            (SELECT COALESCE(SUM(b.final_price), 0) FROM bookings b WHERE b.batch_id = bt.id AND b.status = 'completed') AS total_final_price
     FROM batches bt
     WHERE bt.collector_id = ? AND bt.status IN ('open', 'on_progress')
     ORDER BY FIELD(bt.status, 'on_progress', 'open'), bt.id DESC"
);
mysqli_stmt_bind_param($activeStmt, 'i', $userId);
mysqli_stmt_execute($activeStmt);
$actRes = mysqli_stmt_get_result($activeStmt);
$activeBatches = [];
while ($actRes && ($row = mysqli_fetch_assoc($actRes))) {
    $status = (string) $row['status'];
    $activeBatches[] = [
        'id'                     => (int) $row['id'],
        'batch_code'             => (string) $row['batch_code'],
        'name'                   => (string) $row['name'],
        'collector_id'           => $row['collector_id'] !== null ? (int) $row['collector_id'] : null,
        'collector_name'         => $user['name'],
        'pickup_date'            => (string) $row['pickup_date'],
        'status'                 => $status,
        'status_label'           => api_batch_status_label($status),
        'created_at'             => (string) ($row['created_at'] ?? ''),
        'total_stops'            => (int) ($row['total_stops'] ?? 0),
        'completed_stops'        => (int) ($row['completed_stops'] ?? 0),
        'remaining_stops'        => (int) ($row['remaining_stops'] ?? 0),
        'total_estimated_weight' => round((float) ($row['total_estimated_weight'] ?? 0), 2),
        'total_actual_weight'    => round((float) ($row['total_actual_weight'] ?? 0), 2),
        'total_final_price'      => (int) ($row['total_final_price'] ?? 0),
    ];
}
mysqli_stmt_close($activeStmt);

json_response(200, true, 'Dashboard pengepul berhasil dimuat.', [
    'role' => 'collector',
    'stats' => [
        'pending_pool_count'        => (int) ($poolRow['pending_count'] ?? 0),
        'pending_pool_weight_kg'    => round((float) ($poolRow['pending_weight'] ?? 0), 2),
        'active_batches_count'      => (int) ($bcRow['active_batches_count'] ?? 0),
        'completed_batches_count'   => (int) ($bcRow['completed_batches_count'] ?? 0),
        'completed_pickups_count'   => (int) ($psRow['completed_pickups_count'] ?? 0),
        'total_collected_weight_kg' => round((float) ($psRow['total_collected_weight_kg'] ?? 0), 2),
        'total_payout_rp'           => (int) ($psRow['total_payout_rp'] ?? 0),
    ],
    'active_batches' => $activeBatches,
]);
