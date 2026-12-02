<?php
declare(strict_types=1);

/**
 * MDRRMO Emergency Reporting API
 * POST /api/incidents/update.php
 *
 * Updates the status and/or photo_path of one incident.
 * Requires an X-Command-Key header equal to the COMMAND_API_KEY
 * environment variable on Render. Used server to server by the
 * Command Center (status) and the Constituents website (photo_path).
 */

header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, ['success' => false, 'message' => 'Use POST.']);
}

$expected = (string)getenv('COMMAND_API_KEY');
$given    = (string)($_SERVER['HTTP_X_COMMAND_KEY'] ?? '');

if ($expected === '' || $given === '' || !hash_equals($expected, $given)) {
    respond(401, ['success' => false, 'message' => 'Not authorized.']);
}

try {
    require_once __DIR__ . '/../../../src/db_connection.php';

    // Accept JSON or form data.
    $in = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($in)) {
        $in = $_POST;
    }

    $id = filter_var($in['incident_id'] ?? null, FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id < 1) {
        respond(422, ['success' => false, 'message' => 'A valid incident_id is required.']);
    }

    $sets   = [];
    $params = [':id' => $id];

    if (array_key_exists('status', $in)) {
        $status = strtolower(trim((string)$in['status']));
        $allowed = ['reported', 'assessment', 'dispatched', 'resolved'];
        if (!in_array($status, $allowed, true)) {
            respond(422, ['success' => false, 'message' => 'Invalid status.']);
        }
        $sets[] = 'status = :status';
        $params[':status'] = $status;
    }

    if (array_key_exists('photo_path', $in)) {
        $photo = trim((string)$in['photo_path']);
        if (strlen($photo) > 500 || !preg_match('#^https://\S+$#', $photo)) {
            respond(422, ['success' => false, 'message' => 'photo_path must be an https address.']);
        }
        $sets[] = 'photo_path = :photo_path';
        $params[':photo_path'] = $photo;
    }

    if (!$sets) {
        respond(422, ['success' => false, 'message' => 'Nothing to update.']);
    }

    $sets[] = 'updated_at = CURRENT_TIMESTAMP';

    $pdo  = getDatabaseConnection();
    $stmt = $pdo->prepare(
        'UPDATE public.emergency_incidents SET ' . implode(', ', $sets) .
        ' WHERE incident_id = :id
          RETURNING incident_id, status, photo_path, updated_at'
    );
    $stmt->execute($params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        respond(404, ['success' => false, 'message' => 'Incident not found.']);
    }

    respond(200, ['success' => true, 'incident' => $row]);
} catch (Throwable $e) {
    error_log('update incident error: ' . $e->getMessage());
    respond(500, ['success' => false, 'message' => 'Unable to update the incident.']);
}