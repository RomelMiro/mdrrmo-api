<?php
declare(strict_types=1);

/**
 * MDRRMO Emergency Reporting API
 * GET /api/incidents/list.php
 *
 * Public callers get map-safe fields for the last 7 days.
 * Callers with a valid X-Command-Key header also get the description
 * and persons_affected, with a longer history (Command Center).
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: https://mdrrmo-constituents-la9g.hatchable.site');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: X-Command-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET, OPTIONS');
    echo json_encode(['success' => false, 'message' => 'Use GET.']);
    exit;
}

try {
    require_once __DIR__ . '/../../../src/db_connection.php';

    $expected = (string)getenv('COMMAND_API_KEY');
    $given    = (string)($_SERVER['HTTP_X_COMMAND_KEY'] ?? '');
    $detailed = $expected !== '' && $given !== '' && hash_equals($expected, $given);

    $pdo = getDatabaseConnection();

    if ($detailed) {
        header('Cache-Control: no-store');
        $sql = "SELECT incident_id, emergency_type, description, persons_affected,
                       latitude, longitude, gps_accuracy, status, reported_at
                FROM public.emergency_incidents
                ORDER BY reported_at DESC
                LIMIT 500";
    } else {
        header('Cache-Control: public, max-age=30');
        $sql = "SELECT incident_id, emergency_type, latitude, longitude,
                       status, reported_at
                FROM public.emergency_incidents
                WHERE reported_at > NOW() - INTERVAL '7 days'
                ORDER BY reported_at DESC
                LIMIT 200";
    }

    echo json_encode([
        'success'   => true,
        'detailed'  => $detailed,
        'incidents' => $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('list incidents error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to load incidents.']);
}