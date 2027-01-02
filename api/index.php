<?php
declare(strict_types=1);

/**
 * Endpoint health check REST API Mulungin (GET /api/index.php).
 * Dipakai aplikasi mobile untuk menguji apakah server API dan database db_mulungin aktif.
 */
require_once __DIR__ . '/bootstrap.php';

json_response(200, true, 'Mulungin Mobile REST API berjalan normal.', [
    'app'           => 'Mulungin Mobile REST API',
    'version'       => '1.0.0',
    'database'      => 'db_mulungin',
    'allowed_roles' => ['customer', 'collector'],
    'server_time'   => date('Y-m-d H:i:s'),
]);
