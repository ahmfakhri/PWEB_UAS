<?php
declare(strict_types=1);

/**
 * Endpoint pengelolaan batch & rute penjemputan (khusus role Pengepul):
 * - GET  ?id=X / ?code=...       : detail batch beserta daftar titik terurut Nearest-Neighbor
 * - GET  ?status=active|completed: daftar batch milik pengepul + jumlah antrean pending
 * - POST ?action=auto_batch      : mengelompokkan pesanan pending terdekat menjadi batch baru
 * - POST ?action=start_route     : mengubah status batch dari 'open' menjadi 'on_progress'
 * - POST ?action=complete_batch  : menutup batch menjadi 'completed' setelah semua titik selesai
 */
require_once __DIR__ . '/bootstrap.php';
/** @var mysqli $conn */

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = strtolower(trim((string) ($_GET['action'] ?? '')));
$user   = require_mobile_auth($conn, ['collector']);
$userId = (int) $user['id'];

/**
 * Mengambil detail satu batch milik pengepul, mengurutkan titik dengan Nearest-Neighbor,
 * dan menghitung ringkasan jarak rute, progres selesai, berat, serta total pembayaran.
 */
function fetch_batch_detail(mysqli $conn, int $batchId, int $collectorId): ?array
{
    $stmt = mysqli_prepare(
        $conn,
        "SELECT bt.*, u.name AS collector_name, u.phone AS collector_phone
         FROM batches bt
         LEFT JOIN users u ON bt.collector_id = u.id
         WHERE bt.id = ? AND bt.collector_id = ?
         LIMIT 1"
    );
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 'ii', $batchId, $collectorId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $batch = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);

    if (!$batch) {
        return null;
    }

    $stopsStmt = mysqli_prepare(
        $conn,
        "SELECT b.*,
                u.name AS customer_name, u.phone AS customer_phone, u.email AS customer_email,
                c.name AS category_name, c.price_per_kg, c.unit AS category_unit
         FROM bookings b
         LEFT JOIN users u ON b.user_id = u.id
         LEFT JOIN waste_categories c ON b.category_id = c.id
         WHERE b.batch_id = ?
         ORDER BY b.id ASC"
    );
    mysqli_stmt_bind_param($stopsStmt, 'i', $batchId);
    mysqli_stmt_execute($stopsStmt);
    $stopsRes = mysqli_stmt_get_result($stopsStmt);
    $rawStops = [];
    while ($stopsRes && ($s = mysqli_fetch_assoc($stopsRes))) {
        $rawStops[] = $s;
    }
    mysqli_stmt_close($stopsStmt);

    $orderedRawStops = order_stops_nearest_neighbor($rawStops);
    $stops = [];
    $totalRouteKm = 0.0;
    $completedStops = 0;
    $remainingStops = 0;
    $totalEstimatedWeight = 0.0;
    $totalActualWeight = 0.0;
    $totalFinalPrice = 0;

    foreach ($orderedRawStops as $stopRow) {
        $formatted = format_booking_row($stopRow);
        $stops[] = $formatted;
        $totalRouteKm += (float) ($formatted['distance_from_prev_km'] ?? 0);
        $totalEstimatedWeight += (float) $formatted['estimated_weight'];
        if ($formatted['status'] === 'completed') {
            $completedStops++;
            $totalActualWeight += (float) ($formatted['actual_weight'] ?? 0);
            $totalFinalPrice += (int) ($formatted['final_price'] ?? 0);
        } elseif ($formatted['status'] === 'assigned') {
            $remainingStops++;
        }
    }

    $status = (string) $batch['status'];
    return [
        'id'                     => (int) $batch['id'],
        'batch_code'             => (string) $batch['batch_code'],
        'name'                   => (string) $batch['name'],
        'collector_id'           => $batch['collector_id'] !== null ? (int) $batch['collector_id'] : null,
        'collector_name'         => (string) ($batch['collector_name'] ?? '-'),
        'collector_phone'        => (string) ($batch['collector_phone'] ?? '-'),
        'pickup_date'            => (string) $batch['pickup_date'],
        'status'                 => $status,
        'status_label'           => api_batch_status_label($status),
        'created_at'             => (string) ($batch['created_at'] ?? ''),
        'total_stops'            => count($stops),
        'completed_stops'        => $completedStops,
        'remaining_stops'        => $remainingStops,
        'total_route_km'         => round($totalRouteKm, 2),
        'total_estimated_weight' => round($totalEstimatedWeight, 2),
        'total_actual_weight'    => round($totalActualWeight, 2),
        'total_final_price'      => $totalFinalPrice,
        'stops'                  => $stops,
    ];
}

/**
 * Membentuk nama rute otomatis dari potongan alamat titik pertama yang ramah dibaca.
 */
function build_auto_batch_name(string $firstAddress, int $stopCount): string
{
    $shortArea = trim($firstAddress);
    if ($shortArea === '') {
        return "Rute Otomatis ({$stopCount} Titik)";
    }

    // Ambil label area ringkas sebelum tanda "(" atau ","
    $parts = preg_split('/[,\(]/', $shortArea);
    $clean = trim((string) ($parts[0] ?? $shortArea));
    if (strlen($clean) > 36) {
        $clean = substr($clean, 0, 36) . '...';
    }
    return "Rute Otomatis - {$clean} ({$stopCount} Titik)";
}

if ($method === 'GET') {
    $idParam   = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    $codeParam = trim((string) ($_GET['code'] ?? ''));

    if ($idParam > 0) {
        $detail = fetch_batch_detail($conn, $idParam, $userId);
        if (!$detail) {
            json_response(404, false, 'Batch penjemputan tidak ditemukan.');
        }
        json_response(200, true, 'Detail batch berhasil dimuat.', ['batch' => $detail]);
    }

    if ($codeParam !== '') {
        $find = mysqli_prepare($conn, 'SELECT id FROM batches WHERE batch_code = ? AND collector_id = ? LIMIT 1');
        mysqli_stmt_bind_param($find, 'si', $codeParam, $userId);
        mysqli_stmt_execute($find);
        $findRes = mysqli_stmt_get_result($find);
        $findRow = $findRes ? mysqli_fetch_assoc($findRes) : null;
        mysqli_stmt_close($find);

        if (!$findRow) {
            json_response(404, false, 'Batch penjemputan dengan kode tersebut tidak ditemukan.');
        }
        $detail = fetch_batch_detail($conn, (int) $findRow['id'], $userId);
        json_response(200, true, 'Detail batch berhasil dimuat.', ['batch' => $detail]);
    }

    $statusFilter = strtolower(trim((string) ($_GET['status'] ?? '')));
    $whereStatus = '';
    if ($statusFilter === 'active') {
        $whereStatus = " AND bt.status IN ('open', 'on_progress')";
    } elseif ($statusFilter === 'completed') {
        $whereStatus = " AND bt.status = 'completed'";
    }

    $sql = "SELECT bt.*,
                   (SELECT COUNT(*) FROM bookings b WHERE b.batch_id = bt.id) AS total_stops,
                   (SELECT COUNT(*) FROM bookings b WHERE b.batch_id = bt.id AND b.status = 'completed') AS completed_stops,
                   (SELECT COUNT(*) FROM bookings b WHERE b.batch_id = bt.id AND b.status = 'assigned') AS remaining_stops,
                   (SELECT COALESCE(SUM(b.estimated_weight), 0) FROM bookings b WHERE b.batch_id = bt.id) AS total_estimated_weight,
                   (SELECT COALESCE(SUM(b.actual_weight), 0) FROM bookings b WHERE b.batch_id = bt.id AND b.status = 'completed') AS total_actual_weight,
                   (SELECT COALESCE(SUM(b.final_price), 0) FROM bookings b WHERE b.batch_id = bt.id AND b.status = 'completed') AS total_final_price
            FROM batches bt
            WHERE bt.collector_id = ? {$whereStatus}
            ORDER BY FIELD(bt.status, 'on_progress', 'open', 'completed'), bt.id DESC";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $batches = [];
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $status = (string) $row['status'];
        $batches[] = [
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
    mysqli_stmt_close($stmt);

    $poolRes = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM bookings WHERE status = 'pending' AND batch_id IS NULL");
    $poolRow = $poolRes ? mysqli_fetch_assoc($poolRes) : ['cnt' => 0];

    json_response(200, true, 'Daftar batch pengepul berhasil dimuat.', [
        'batches'            => $batches,
        'pending_pool_count' => (int) ($poolRow['cnt'] ?? 0),
    ]);
}

if ($method === 'POST') {
    $input = get_request_data();

    // ===== Auto-Batching: kelompokkan pesanan pending terdekat secara otomatis =====
    if ($action === 'auto_batch') {
        $maxStops = isset($input['max_stops']) ? (int) $input['max_stops'] : 5;
        $maxStops = max(1, min(15, $maxStops));

        $radiusKm = isset($input['radius_km']) && $input['radius_km'] !== ''
            ? (float) $input['radius_km']
            : 3.0;

        $collectorLat = (isset($input['collector_lat']) && is_numeric($input['collector_lat']))
            ? (float) $input['collector_lat']
            : null;
        $collectorLng = (isset($input['collector_lng']) && is_numeric($input['collector_lng']))
            ? (float) $input['collector_lng']
            : null;

        $customName = trim((string) ($input['name'] ?? ''));

        mysqli_begin_transaction($conn);

        // Kunci baris pending dengan FOR UPDATE agar tidak terambil dua pengepul bersamaan
        $pendingRes = mysqli_query(
            $conn,
            "SELECT b.*, c.price_per_kg
             FROM bookings b
             LEFT JOIN waste_categories c ON b.category_id = c.id
             WHERE b.status = 'pending' AND b.batch_id IS NULL
             ORDER BY b.created_at ASC, b.id ASC
             FOR UPDATE"
        );

        $pending = [];
        while ($pendingRes && ($row = mysqli_fetch_assoc($pendingRes))) {
            $pending[] = $row;
        }

        if (count($pending) === 0) {
            mysqli_rollback($conn);
            json_response(400, false, 'Belum ada pesanan berstatus Menunggu (pending) di sistem untuk dibuatkan batch.');
        }

        // Tentukan titik awal (seed): terdekat dengan posisi pengepul jika dikirim, atau pesanan terlama
        $seedIdx = 0;
        $seedIdx = 0;
        if ($collectorLat !== null && $collectorLng !== null) {
            $bestSeedDist = PHP_FLOAT_MAX;
            foreach ($pending as $i => $item) {
                $d = haversine_km(
                    $collectorLat,
                    $collectorLng,
                    (float) $item['latitude'],
                    (float) $item['longitude']
                );
                if ($d < $bestSeedDist) {
                    $bestSeedDist = $d;
                    $seedIdx = $i;
                }
            }
        }
        $seed = $pending[$seedIdx];

        // Saring kandidat pesanan dalam radius_km dari titik awal (radius <= 0 artinya semua area)
        $candidates = [];
        if ($radiusKm > 0) {
            foreach ($pending as $item) {
                if ((int) $item['id'] === (int) $seed['id']) {
                    $candidates[] = $item;
                    continue;
                }
                $d = haversine_km(
                    (float) $seed['latitude'],
                    (float) $seed['longitude'],
                    (float) $item['latitude'],
                    (float) $item['longitude']
                );
                if ($d <= $radiusKm) {
                    $candidates[] = $item;
                }
            }
        } else {
            $candidates = $pending;
        }

        // Urutkan kandidat dengan Nearest-Neighbor lalu ambil maksimal $maxStops titik
        if ($collectorLat !== null && $collectorLng !== null) {
            $orderedCandidates = order_stops_nearest_neighbor($candidates, $collectorLat, $collectorLng);
        } else {
            // Put seed first so ordering starts from the selected seed stop
            $reordered = [$seed];
            foreach ($candidates as $c) {
                if ((int) $c['id'] !== (int) $seed['id']) {
                    $reordered[] = $c;
                }
            }
            $orderedCandidates = order_stops_nearest_neighbor($reordered);
        }

        $selected = array_slice($orderedCandidates, 0, $maxStops);
        $stopCount = count($selected);

        // Buat kode batch unik berurutan harian: BATCH-YYYYMMDD-NNN
        $datePrefix = 'BATCH-' . date('Ymd') . '-';
        $countStmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS cnt FROM batches WHERE batch_code LIKE ?');
        $likePattern = $datePrefix . '%';
        mysqli_stmt_bind_param($countStmt, 's', $likePattern);
        mysqli_stmt_execute($countStmt);
        $countRes = mysqli_stmt_get_result($countStmt);
        $countRow = $countRes ? mysqli_fetch_assoc($countRes) : ['cnt' => 0];
        mysqli_stmt_close($countStmt);

        $seq = ((int) ($countRow['cnt'] ?? 0)) + 1;
        $batchCode = '';
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $candidateCode = $datePrefix . str_pad((string) ($seq + $attempt), 3, '0', STR_PAD_LEFT);
            $chk = mysqli_prepare($conn, 'SELECT id FROM batches WHERE batch_code = ? LIMIT 1');
            mysqli_stmt_bind_param($chk, 's', $candidateCode);
            mysqli_stmt_execute($chk);
            mysqli_stmt_store_result($chk);
            $exists = mysqli_stmt_num_rows($chk) > 0;
            mysqli_stmt_close($chk);
            if (!$exists) {
                $batchCode = $candidateCode;
                break;
            }
        }
        if ($batchCode === '') {
            $batchCode = $datePrefix . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        }

        $batchName = $customName !== ''
            ? $customName
            : build_auto_batch_name((string) ($selected[0]['address'] ?? ''), $stopCount);

        $insBatch = mysqli_prepare(
            $conn,
            "INSERT INTO batches (batch_code, name, collector_id, pickup_date, status)
             VALUES (?, ?, ?, CURDATE(), 'open')"
        );
        mysqli_stmt_bind_param($insBatch, 'ssi', $batchCode, $batchName, $userId);
        if (!$insBatch || !mysqli_stmt_execute($insBatch)) {
            if ($insBatch) {
                mysqli_stmt_close($insBatch);
            }
            mysqli_rollback($conn);
            json_response(500, false, 'Gagal membuat batch otomatis baru.');
        }
        $newBatchId = (int) mysqli_insert_id($conn);
        mysqli_stmt_close($insBatch);

        $updBooking = mysqli_prepare($conn, "UPDATE bookings SET batch_id = ?, status = 'assigned' WHERE id = ?");
        foreach ($selected as $stop) {
            $bId = (int) $stop['id'];
            mysqli_stmt_bind_param($updBooking, 'ii', $newBatchId, $bId);
            if (!mysqli_stmt_execute($updBooking)) {
                mysqli_stmt_close($updBooking);
                mysqli_rollback($conn);
                json_response(500, false, 'Gagal memasukkan pesanan ke dalam batch otomatis.');
            }
        }
        mysqli_stmt_close($updBooking);

        mysqli_commit($conn);

        $detail = fetch_batch_detail($conn, $newBatchId, $userId);
        json_response(
            201,
            true,
            "Batch otomatis {$batchCode} berhasil dibuat dengan {$stopCount} titik penjemputan!",
            ['batch' => $detail]
        );
    }

    // ===== Mulai Rute: ubah status batch menjadi 'on_progress' =====
    if ($action === 'start_route') {
        $batchId = (int) ($input['batch_id'] ?? 0);
        if ($batchId <= 0) {
            json_response(400, false, 'ID batch tidak valid.');
        }

        $chk = mysqli_prepare($conn, 'SELECT id, status FROM batches WHERE id = ? AND collector_id = ? LIMIT 1');
        mysqli_stmt_bind_param($chk, 'ii', $batchId, $userId);
        mysqli_stmt_execute($chk);
        $res = mysqli_stmt_get_result($chk);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($chk);

        if (!$row) {
            json_response(404, false, 'Batch tidak ditemukan.');
        }
        if ($row['status'] === 'completed') {
            json_response(400, false, 'Batch ini sudah selesai.');
        }

        $upd = mysqli_prepare($conn, "UPDATE batches SET status = 'on_progress' WHERE id = ? AND collector_id = ?");
        mysqli_stmt_bind_param($upd, 'ii', $batchId, $userId);
        if (!mysqli_stmt_execute($upd)) {
            mysqli_stmt_close($upd);
            json_response(500, false, 'Gagal memulai rute batch.');
        }
        mysqli_stmt_close($upd);

        $detail = fetch_batch_detail($conn, $batchId, $userId);
        json_response(200, true, 'Rute penjemputan telah dimulai! Selamat bertugas.', ['batch' => $detail]);
    }

    // ===== Selesaikan Batch: hanya diizinkan jika semua titik 'assigned' sudah selesai =====
    if ($action === 'complete_batch') {
        $batchId = (int) ($input['batch_id'] ?? 0);
        if ($batchId <= 0) {
            json_response(400, false, 'ID batch tidak valid.');
        }

        $chk = mysqli_prepare($conn, 'SELECT id, status FROM batches WHERE id = ? AND collector_id = ? LIMIT 1');
        mysqli_stmt_bind_param($chk, 'ii', $batchId, $userId);
        mysqli_stmt_execute($chk);
        $res = mysqli_stmt_get_result($chk);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($chk);

        if (!$row) {
            json_response(404, false, 'Batch tidak ditemukan.');
        }
        if ($row['status'] === 'completed') {
            $detail = fetch_batch_detail($conn, $batchId, $userId);
            json_response(200, true, 'Batch sudah berstatus selesai.', ['batch' => $detail]);
        }

        $remStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS remaining FROM bookings WHERE batch_id = ? AND status = 'assigned'");
        mysqli_stmt_bind_param($remStmt, 'i', $batchId);
        mysqli_stmt_execute($remStmt);
        $remRes = mysqli_stmt_get_result($remStmt);
        $remRow = $remRes ? mysqli_fetch_assoc($remRes) : ['remaining' => 0];
        mysqli_stmt_close($remStmt);

        $remaining = (int) ($remRow['remaining'] ?? 0);
        if ($remaining > 0) {
            json_response(400, false, "Masih ada {$remaining} titik penjemputan yang belum diselesaikan.");
        }

        $upd = mysqli_prepare($conn, "UPDATE batches SET status = 'completed' WHERE id = ? AND collector_id = ?");
        mysqli_stmt_bind_param($upd, 'ii', $batchId, $userId);
        if (!mysqli_stmt_execute($upd)) {
            mysqli_stmt_close($upd);
            json_response(500, false, 'Gagal menyelesaikan batch.');
        }
        mysqli_stmt_close($upd);

        $detail = fetch_batch_detail($conn, $batchId, $userId);
        json_response(200, true, 'Seluruh rute batch berhasil diselesaikan!', ['batch' => $detail]);
    }

    json_response(400, false, 'Aksi batch tidak dikenali.');
}

json_response(405, false, 'Metode HTTP tidak didukung.');
