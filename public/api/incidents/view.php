<?php
declare(strict_types=1);

/**
 * MDRRMO Emergency Reporting API
 * GET /api/incidents/view.php?id=123
 */

header('Content-Type: application/json; charset=utf-8');

try {
    require_once __DIR__ . '/../../../src/db_connection.php';

    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

    if ($id === false || $id === null || $id < 1) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'A valid incident ID is required.'
        ]);
        exit;
    }

    $pdo  = getDatabaseConnection();
    $stmt = $pdo->prepare(
        'SELECT incident_id, emergency_type, description, persons_affected,
                latitude, longitude, gps_accuracy, status, reported_at
         FROM public.emergency_incidents
         WHERE incident_id = :id'
    );
    $stmt->execute([':id' => $id]);
    $incident = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$incident) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Incident not found.'
        ]);
        exit;
    }

    echo json_encode(['success' => true, 'data' => $incident]);
} catch (Throwable $e) {
    error_log('view incident error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to load the incident.'
    ]);
}