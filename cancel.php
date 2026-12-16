<?php
/**
 * Cancel Appointment API
 * POST /backend/api/appointments/cancel.php
 */
require_once __DIR__ . '/../../config/database.php';

if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'DELETE'])) {
    sendResponse(false, "Method Not Allowed. Use POST or DELETE.", null, 405);
}

$input = getJsonInput();
$id = (int)($input['id'] ?? ($_GET['id'] ?? 0));

if ($id <= 0) {
    sendResponse(false, "Valid appointment ID is required.", null, 400);
}

try {
    $db = getDb();

    $chkStmt = $db->prepare("SELECT id, status FROM appointments WHERE id = :id LIMIT 1");
    $chkStmt->execute([':id' => $id]);
    $appointment = $chkStmt->fetch();

    if (!$appointment) {
        sendResponse(false, "Appointment not found.", null, 404);
    }

    $updateStmt = $db->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = :id");
    $updateStmt->execute([':id' => $id]);

    sendResponse(true, "Appointment #{$id} has been successfully cancelled.", [
        "id" => $id,
        "status" => "Cancelled"
    ]);

} catch (Exception $e) {
    error_log("Cancel appointment error: " . $e->getMessage());
    sendResponse(false, "Failed to cancel appointment.", null, 500);
}
