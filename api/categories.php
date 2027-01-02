<?php
declare(strict_types=1);

/**
 * Endpoint katalog harga sampah (GET /api/categories.php).
 * Mengembalikan seluruh kategori sampah beserta tarif beli per kilogram dari tabel waste_categories.
 */
require_once __DIR__ . '/bootstrap.php';
/** @var mysqli $conn */

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(405, false, 'Metode HTTP tidak didukung.');
}

$sql = 'SELECT id, name, price_per_kg, unit, description, created_at FROM waste_categories ORDER BY id ASC';
$res = mysqli_query($conn, $sql);
if (!$res) {
    json_response(500, false, 'Gagal mengambil katalog kategori sampah.');
}

$categories = [];
while ($row = mysqli_fetch_assoc($res)) {
    $categories[] = [
        'id'           => (int) $row['id'],
        'name'         => (string) $row['name'],
        'price_per_kg' => (int) $row['price_per_kg'],
        'unit'         => (string) ($row['unit'] ?? 'kg'),
        'description'  => (string) ($row['description'] ?? ''),
        'created_at'   => (string) ($row['created_at'] ?? ''),
    ];
}

json_response(200, true, 'Katalog harga sampah berhasil dimuat.', [
    'categories' => $categories,
]);
