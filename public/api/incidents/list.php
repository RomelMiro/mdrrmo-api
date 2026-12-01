<?php
declare(strict_types=1);

/**
 * MDRRMO Emergency Reporting API
 * GET /api/incidents/list.php
 *
 * Returns recent incidents for the public map.
 * Descriptions are left out on purpose (may contain personal details).
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: https://mdrrmo-constituents-la9g.hatchable.site');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Cache-Control: public, max-age=30');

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

    $pdo  = getDatabaseConnection();
    $stmt = $pdo->query(
        "SELECT incident_id, emergency_type, latitude, longitude,
                status, reported_at
         FROM public.emergency_incidents
         WHERE reported_at > NOW() - INTERVAL '7 days'
         ORDER BY reported_at DESC
         LIMIT 200"
    );

    echo json_encode([
        'success'   => true,
        'incidents' => $stmt->fetchAll(PDO::FETCH_ASSOC),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('list incidents error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to load incidents.']);
}