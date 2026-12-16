<?php
/**
 * Update Doctor API
 * POST /backend/api/doctors/update.php
 *
 * Supports:
 *   - Toggle available/status: { id, action: "toggle_status" }
 *   - Edit doctor details:     { id, name, department, specialization, email, phone, experience }
 */
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, "Method Not Allowed. Use POST.", null, 405);
}

$input = getJsonInput();

$doctorId = isset($input['id']) ? (int)$input['id'] : 0;
if ($doctorId <= 0) {
    sendResponse(false, "Valid doctor ID is required.", null, 400);
}

$action = trim($input['action'] ?? 'update');

try {
    $db = getDb();

    // ── Verify the doctor exists ────────────────────────────────────────
    $check = $db->prepare("SELECT d.id, d.user_id, d.available FROM doctors d WHERE d.id = :id LIMIT 1");
    $check->execute([':id' => $doctorId]);
    $doc = $check->fetch();

    if (!$doc) {
        sendResponse(false, "Doctor not found.", null, 404);
    }

    // ── Toggle available status ─────────────────────────────────────────
    if ($action === 'toggle_status') {
        $newAvailable = $doc['available'] ? 0 : 1;
        $upd = $db->prepare("UPDATE doctors SET available = :av WHERE id = :id");
        $upd->execute([':av' => $newAvailable, ':id' => $doctorId]);

        sendResponse(true, "Doctor status updated.", [
            "id"      => $doctorId,
            "status"  => $newAvailable ? "Active" : "Inactive",
            "available" => (bool)$newAvailable,
        ]);
    }

    // ── Full edit update ────────────────────────────────────────────────
    $fullName       = trim($input['name']           ?? '');
    $email          = strtolower(trim($input['email'] ?? ''));
    $phone          = trim($input['phone']          ?? '');
    $department     = trim($input['department']     ?? '');
    $specialization = trim($input['specialization'] ?? '');
    $experienceRaw  = trim($input['experience']     ?? '');

    if (empty($fullName) || empty($email)) {
        sendResponse(false, "Name and email are required.", null, 400);
    }

    // Normalise name
    $nameClean   = preg_replace('/^Dr\.\s*/i', '', $fullName);
    $displayName = 'Dr. ' . $nameClean;

    // Parse experience
    preg_match('/\d+/', $experienceRaw, $m);
    $experienceYears = !empty($m[0]) ? (int)$m[0] : 5;

    $userId = (int)$doc['user_id'];

    // Duplicate email check (exclude current user)
    $emailChk = $db->prepare("SELECT id FROM users WHERE email = :email AND id != :uid LIMIT 1");
    $emailChk->execute([':email' => $email, ':uid' => $userId]);
    if ($emailChk->fetch()) {
        sendResponse(false, "Another account with this email already exists.", null, 409);
    }

    // Duplicate phone check (exclude current user)
    if (!empty($phone)) {
        $phoneChk = $db->prepare("SELECT id FROM users WHERE phone = :phone AND id != :uid LIMIT 1");
        $phoneChk->execute([':phone' => $phone, ':uid' => $userId]);
        if ($phoneChk->fetch()) {
            sendResponse(false, "Another account with this phone number already exists.", null, 409);
        }
    }

    $db->beginTransaction();

    // Update users row
    $db->prepare("UPDATE users SET full_name = :name, email = :email, phone = :phone WHERE id = :uid")
       ->execute([
           ':name'  => $displayName,
           ':email' => $email,
           ':phone' => $phone,
           ':uid'   => $userId,
       ]);

    // Update doctors row
    $db->prepare("UPDATE doctors SET specialization = :spec, department = :dept, experience = :exp WHERE id = :id")
       ->execute([
           ':spec' => $specialization ?: ($department . ' Specialist'),
           ':dept' => $department,
           ':exp'  => $experienceYears,
           ':id'   => $doctorId,
       ]);

    $db->commit();

    sendResponse(true, "Doctor details updated successfully.", [
        "id"             => $doctorId,
        "name"           => $displayName,
        "email"          => $email,
        "phone"          => $phone,
        "department"     => $department,
        "specialization" => $specialization,
        "experience"     => $experienceYears . " years",
    ]);

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log("Doctor update error: " . $e->getMessage());
    sendResponse(false, "Failed to update doctor: " . $e->getMessage(), null, 500);
}
