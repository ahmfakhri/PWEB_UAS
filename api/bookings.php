<?php
declare(strict_types=1);

/**
 * Endpoint pengelolaan pesanan penjemputan (bookings):
 * - GET  ?id=X               : detail satu pesanan (sesuai hak akses pemilik / pengepul)
 * - GET  ?status=...         : riwayat pesanan milik masyarakat
 * - GET  ?pool=pending       : antrean pesanan pending yang belum masuk batch (untuk pengepul)
 * - POST ?action=create      : masyarakat membuat pesanan penjemputan baru
 * - POST ?action=cancel      : masyarakat membatalkan pesanan berstatus pending
 * - POST ?action=complete_pickup : pengepul menginput berat aktual & menyelesaikan 1 titik jemputan
 */
require_once __DIR__ . '/bootstrap.php';
/** @var mysqli $conn */

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = strtolower(trim((string) ($_GET['action'] ?? '')));
$user   = require_mobile_auth($conn);
$userId = (int) $user['id'];

/**
 * Mengambil satu baris pesanan lengkap dengan relasi pelanggan, kategori, batch, dan pengepul.
 */
function fetch_single_booking(mysqli $conn, int $bookingId): ?array
{
    $stmt = mysqli_prepare(
        $conn,
        "SELECT b.*,
                u.name AS customer_name, u.phone AS customer_phone, u.email AS customer_email,
                c.name AS category_name, c.price_per_kg, c.unit AS category_unit,
                bt.batch_code, bt.name AS batch_name, bt.status AS batch_status, bt.pickup_date,
                bt.collector_id,
                col.name AS collector_name, col.phone AS collector_phone
         FROM bookings b
         LEFT JOIN users u ON b.user_id = u.id
         LEFT JOIN waste_categories c ON b.category_id = c.id
         LEFT JOIN batches bt ON b.batch_id = bt.id
         LEFT JOIN users col ON bt.collector_id = col.id
         WHERE b.id = ?
         LIMIT 1"
    );
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 'i', $bookingId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

if ($method === 'GET') {
    $idParam = isset($_GET['id']) ? (int) $_GET['id'] : 0;

    if ($idParam > 0) {
        $row = fetch_single_booking($conn, $idParam);
        if (!$row) {
            json_response(404, false, 'Pesanan penjemputan tidak ditemukan.');
        }

        if ($user['role'] === 'customer' && (int) $row['user_id'] !== $userId) {
            json_response(403, false, 'Anda tidak memiliki akses ke pesanan ini.');
        }
        if ($user['role'] === 'collector') {
            $isPendingUnbatched = ($row['status'] === 'pending' && $row['batch_id'] === null);
            $isInMyBatch = ((int) ($row['collector_id'] ?? 0) === $userId);
            if (!$isPendingUnbatched && !$isInMyBatch) {
                json_response(403, false, 'Pesanan ini bukan bagian dari batch Anda.');
            }
        }

        json_response(200, true, 'Detail pesanan berhasil dimuat.', [
            'booking' => format_booking_row($row),
        ]);
    }

    if ($user['role'] === 'customer') {
        $statusFilter = strtolower(trim((string) ($_GET['status'] ?? '')));
        $allowedStatuses = ['pending', 'assigned', 'completed', 'cancelled'];

        if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
            $stmt = mysqli_prepare(
                $conn,
                "SELECT b.*,
                        c.name AS category_name, c.price_per_kg, c.unit AS category_unit,
                        bt.batch_code, bt.name AS batch_name, bt.status AS batch_status, bt.pickup_date,
                        col.name AS collector_name, col.phone AS collector_phone
                 FROM bookings b
                 LEFT JOIN waste_categories c ON b.category_id = c.id
                 LEFT JOIN batches bt ON b.batch_id = bt.id
                 LEFT JOIN users col ON bt.collector_id = col.id
                 WHERE b.user_id = ? AND b.status = ?
                 ORDER BY b.id DESC"
            );
            mysqli_stmt_bind_param($stmt, 'is', $userId, $statusFilter);
        } else {
            $stmt = mysqli_prepare(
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
                 ORDER BY b.id DESC"
            );
            mysqli_stmt_bind_param($stmt, 'i', $userId);
        }

        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $bookings = [];
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $bookings[] = format_booking_row($row);
        }
        mysqli_stmt_close($stmt);

        json_response(200, true, 'Daftar pesanan berhasil dimuat.', [
            'bookings' => $bookings,
        ]);
    }

    // Daftar pesanan untuk pengepul -> antrean status 'pending' yang belum masuk batch
    $pool = strtolower(trim((string) ($_GET['pool'] ?? 'pending')));
    if ($pool === 'pending') {
        $sql = "SELECT b.*,
                       u.name AS customer_name, u.phone AS customer_phone,
                       c.name AS category_name, c.price_per_kg, c.unit AS category_unit
                FROM bookings b
                LEFT JOIN users u ON b.user_id = u.id
                LEFT JOIN waste_categories c ON b.category_id = c.id
                WHERE b.status = 'pending' AND b.batch_id IS NULL
                ORDER BY b.created_at ASC, b.id ASC";
        $res = mysqli_query($conn, $sql);
        $bookings = [];
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $bookings[] = format_booking_row($row);
        }

        json_response(200, true, 'Antrean pesanan menunggu berhasil dimuat.', [
            'bookings' => $bookings,
        ]);
    }

    json_response(400, false, 'Parameter pool tidak valid untuk peran pengepul.');
}

if ($method === 'POST') {
    $input = get_request_data();

    // Masyarakat: batalkan pesanan selama masih berstatus 'pending'
    if ($action === 'cancel') {
        if ($user['role'] !== 'customer') {
            json_response(403, false, 'Hanya masyarakat yang dapat membatalkan pesanannya.');
        }

        $bookingId = (int) ($input['booking_id'] ?? 0);
        if ($bookingId <= 0) {
            json_response(400, false, 'ID pesanan tidak valid.');
        }

        $row = fetch_single_booking($conn, $bookingId);
        if (!$row || (int) $row['user_id'] !== $userId) {
            json_response(404, false, 'Pesanan tidak ditemukan.');
        }
        if ($row['status'] !== 'pending') {
            json_response(400, false, 'Hanya pesanan berstatus Menunggu yang dapat dibatalkan.');
        }

        $upd = mysqli_prepare($conn, "UPDATE bookings SET status = 'cancelled', batch_id = NULL WHERE id = ? AND user_id = ?");
        mysqli_stmt_bind_param($upd, 'ii', $bookingId, $userId);
        if (!mysqli_stmt_execute($upd)) {
            mysqli_stmt_close($upd);
            json_response(500, false, 'Gagal membatalkan pesanan.');
        }
        mysqli_stmt_close($upd);

        $updated = fetch_single_booking($conn, $bookingId);
        json_response(200, true, 'Pesanan penjemputan berhasil dibatalkan.', [
            'booking' => $updated ? format_booking_row($updated) : null,
        ]);
    }

    // Pengepul: simpan berat aktual, hitung harga akhir, dan tandai titik sebagai 'completed'
    if ($action === 'complete_pickup') {
        if ($user['role'] !== 'collector') {
            json_response(403, false, 'Hanya pengepul yang dapat menyelesaikan penjemputan.');
        }

        $bookingId    = (int) ($input['booking_id'] ?? 0);
        $actualWeight = isset($input['actual_weight']) ? (float) $input['actual_weight'] : 0.0;
        $notesInput   = array_key_exists('notes', $input) ? trim((string) $input['notes']) : null;

        if ($bookingId <= 0) {
            json_response(400, false, 'ID pesanan tidak valid.');
        }
        if ($actualWeight <= 0) {
            json_response(400, false, 'Berat aktual (kg) harus lebih dari 0.');
        }

        $stmt = mysqli_prepare(
            $conn,
            "SELECT b.*, c.price_per_kg, bt.collector_id, bt.status AS batch_status, bt.id AS owned_batch_id
             FROM bookings b
             LEFT JOIN waste_categories c ON b.category_id = c.id
             INNER JOIN batches bt ON b.batch_id = bt.id
             WHERE b.id = ? AND bt.collector_id = ?
             LIMIT 1"
        );
        mysqli_stmt_bind_param($stmt, 'ii', $bookingId, $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $booking = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if (!$booking) {
            json_response(404, false, 'Titik penjemputan tidak ditemukan dalam batch Anda.');
        }

        if (!in_array($booking['batch_status'], ['open', 'on_progress'], true)) {
            json_response(400, false, 'Batch ini sudah selesai dan tidak dapat diubah lagi.');
        }

        if (!in_array($booking['status'], ['assigned', 'completed'], true)) {
            json_response(400, false, 'Status pesanan tidak valid untuk diselesaikan.');
        }

        $pricePerKg = (int) ($booking['price_per_kg'] ?? 0);
        $finalPrice = (isset($input['final_price']) && $input['final_price'] !== '' && (int) $input['final_price'] > 0)
            ? (int) $input['final_price']
            : (int) round($actualWeight * $pricePerKg);

        $batchId = (int) $booking['owned_batch_id'];

        // Gunakan transaksi agar status batch dan status booking tetap konsisten
        mysqli_begin_transaction($conn);

        if ($booking['batch_status'] === 'open') {
            $bUpd = mysqli_prepare($conn, "UPDATE batches SET status = 'on_progress' WHERE id = ?");
            mysqli_stmt_bind_param($bUpd, 'i', $batchId);
            mysqli_stmt_execute($bUpd);
            mysqli_stmt_close($bUpd);
        }

        if ($notesInput !== null && $notesInput !== '') {
            $upd = mysqli_prepare(
                $conn,
                "UPDATE bookings SET actual_weight = ?, final_price = ?, status = 'completed', notes = ? WHERE id = ?"
            );
            mysqli_stmt_bind_param($upd, 'disi', $actualWeight, $finalPrice, $notesInput, $bookingId);
        } else {
            $upd = mysqli_prepare(
                $conn,
                "UPDATE bookings SET actual_weight = ?, final_price = ?, status = 'completed' WHERE id = ?"
            );
            mysqli_stmt_bind_param($upd, 'dii', $actualWeight, $finalPrice, $bookingId);
        }

        if (!$upd || !mysqli_stmt_execute($upd)) {
            if ($upd) {
                mysqli_stmt_close($upd);
            }
            mysqli_rollback($conn);
            json_response(500, false, 'Gagal menyimpan hasil penjemputan.');
        }
        mysqli_stmt_close($upd);

        $remStmt = mysqli_prepare(
            $conn,
            "SELECT COUNT(*) AS remaining FROM bookings WHERE batch_id = ? AND status = 'assigned'"
        );
        mysqli_stmt_bind_param($remStmt, 'i', $batchId);
        mysqli_stmt_execute($remStmt);
        $remRes = mysqli_stmt_get_result($remStmt);
        $remRow = $remRes ? mysqli_fetch_assoc($remRes) : ['remaining' => 0];
        mysqli_stmt_close($remStmt);

        mysqli_commit($conn);

        $remainingStops = (int) ($remRow['remaining'] ?? 0);
        $updated = fetch_single_booking($conn, $bookingId);

        json_response(200, true, 'Penjemputan titik berhasil diselesaikan!', [
            'booking'             => $updated ? format_booking_row($updated) : null,
            'remaining_stops'     => $remainingStops,
            'all_stops_completed' => $remainingStops === 0,
        ]);
    }

    // Masyarakat: buat pesanan penjemputan baru (aksi default POST atau ?action=create)
    if ($action === '' || $action === 'create') {
        if ($user['role'] !== 'customer') {
            json_response(403, false, 'Hanya masyarakat yang dapat membuat pesanan penjemputan.');
        }

        $categoryId      = (int) ($input['category_id'] ?? 0);
        $estimatedWeight = isset($input['estimated_weight']) ? (float) $input['estimated_weight'] : 0.0;
        $address         = trim((string) ($input['address'] ?? ''));
        $notes           = trim((string) ($input['notes'] ?? ''));

        $latRaw = $input['latitude'] ?? null;
        $lngRaw = $input['longitude'] ?? null;
        if (!is_numeric($latRaw) || !is_numeric($lngRaw)) {
            json_response(400, false, 'Titik koordinat lokasi penjemputan wajib dipilih pada peta.');
        }
        $latitude  = (float) $latRaw;
        $longitude = (float) $lngRaw;

        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            json_response(400, false, 'Koordinat lokasi tidak valid.');
        }
        if ($categoryId <= 0) {
            json_response(400, false, 'Kategori sampah wajib dipilih.');
        }
        if ($estimatedWeight <= 0) {
            json_response(400, false, 'Estimasi berat sampah (kg) harus lebih dari 0.');
        }
        if ($address === '') {
            json_response(400, false, 'Alamat lengkap penjemputan wajib diisi.');
        }

        // Pastikan ID kategori sampah benar-benar ada di database
        $catStmt = mysqli_prepare($conn, 'SELECT id, name, price_per_kg FROM waste_categories WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($catStmt, 'i', $categoryId);
        mysqli_stmt_execute($catStmt);
        $catRes = mysqli_stmt_get_result($catStmt);
        $catRow = $catRes ? mysqli_fetch_assoc($catRes) : null;
        mysqli_stmt_close($catStmt);

        if (!$catRow) {
            json_response(404, false, 'Kategori sampah tidak ditemukan.');
        }

        // Buat kode booking unik format BK-YYYYMMDD-XXXX (maksimal 5 percobaan)
        $bookingCode = '';
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $candidate = 'BK-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
            $chk = mysqli_prepare($conn, 'SELECT id FROM bookings WHERE booking_code = ? LIMIT 1');
            mysqli_stmt_bind_param($chk, 's', $candidate);
            mysqli_stmt_execute($chk);
            mysqli_stmt_store_result($chk);
            $exists = mysqli_stmt_num_rows($chk) > 0;
            mysqli_stmt_close($chk);
            if (!$exists) {
                $bookingCode = $candidate;
                break;
            }
        }
        if ($bookingCode === '') {
            $bookingCode = 'BK-' . date('Ymd') . '-' . strtoupper(substr(uniqid('', true), -4));
        }

        $ins = mysqli_prepare(
            $conn,
            "INSERT INTO bookings (booking_code, user_id, category_id, batch_id, estimated_weight, actual_weight, final_price, address, latitude, longitude, notes, status)
             VALUES (?, ?, ?, NULL, ?, NULL, NULL, ?, ?, ?, ?, 'pending')"
        );
        if (!$ins) {
            json_response(500, false, 'Gagal menyiapkan penyimpanan pesanan.');
        }
        mysqli_stmt_bind_param(
            $ins,
            'siidsdds',
            $bookingCode,
            $userId,
            $categoryId,
            $estimatedWeight,
            $address,
            $latitude,
            $longitude,
            $notes
        );

        if (!mysqli_stmt_execute($ins)) {
            mysqli_stmt_close($ins);
            json_response(500, false, 'Gagal membuat pesanan penjemputan.');
        }
        $newId = (int) mysqli_insert_id($conn);
        mysqli_stmt_close($ins);

        $created = fetch_single_booking($conn, $newId);
        json_response(201, true, 'Pesanan penjemputan berhasil dibuat! Menunggu penjemputan oleh pengepul.', [
            'booking' => $created ? format_booking_row($created) : null,
        ]);
    }

    json_response(400, false, 'Aksi pesanan tidak dikenali.');
}

json_response(405, false, 'Metode HTTP tidak didukung.');
