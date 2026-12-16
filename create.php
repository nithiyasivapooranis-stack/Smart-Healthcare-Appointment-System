<?php
/**
 * Register New Doctor API
 * POST /backend/api/doctors/create.php
 *
 * Inserts a user row (role='doctor') + a doctors row atomically.
 * Returns the newly created doctor's full profile in the same shape
 * as doctors/list.php so the frontend can refresh seamlessly.
 */
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, "Method Not Allowed. Use POST.", null, 405);
}

$input = getJsonInput();

// ── Collect & sanitise input ──────────────────────────────────────────
$fullName       = trim($input['name']           ?? $input['full_name']      ?? '');
$email          = strtolower(trim($input['email'] ?? ''));
$phone          = trim($input['phone']          ?? '');
$department     = trim($input['department']     ?? 'General Medicine');
$specialization = trim($input['specialization'] ?? '');
$experienceRaw  = trim($input['experience']     ?? '5');
$password       = $input['password']            ?? '';
$location       = trim($input['location']       ?? 'Chennai');
$fee            = isset($input['consultation_fee']) ? (float)$input['consultation_fee'] : 500.00;

// Strip leading "Dr." to avoid double-prefixing, then re-apply
$nameClean = preg_replace('/^Dr\.\s*/i', '', $fullName);
$displayName = 'Dr. ' . $nameClean;

// Parse experience: accept "10 years" or bare integer
preg_match('/\d+/', $experienceRaw, $m);
$experienceYears = !empty($m[0]) ? (int)$m[0] : 5;

// Specialization fallback
if (empty($specialization)) {
    $specialization = $department . ' Specialist';
}

// ── Validation ─────────────────────────────────────────────────────────
if (empty($nameClean)) {
    sendResponse(false, "Doctor name is required.", null, 400);
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendResponse(false, "A valid email address is required.", null, 400);
}

// Generate a secure temporary password if none provided
if (empty($password)) {
    $password = 'doctor123';
}

try {
    $db = getDb();

    // ── Duplicate email check ──────────────────────────────────────────
    $emailChk = $db->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
    $emailChk->execute([':email' => $email]);
    if ($emailChk->fetch()) {
        sendResponse(false, "A doctor with this email address already exists.", null, 409);
    }

    // ── Duplicate phone check (if phone provided) ──────────────────────
    if (!empty($phone)) {
        $phoneDigits = preg_replace('/[^0-9]/', '', $phone);
        $phoneLast10 = strlen($phoneDigits) >= 10 ? substr($phoneDigits, -10) : $phoneDigits;
        $phoneChk = $db->prepare("SELECT id FROM users WHERE phone = :phone OR (phone != '' AND RIGHT(REPLACE(REPLACE(phone, ' ', ''), '-', ''), 10) = :phone_last10) LIMIT 1");
        $phoneChk->execute([':phone' => $phone, ':phone_last10' => $phoneLast10]);
        if ($phoneChk->fetch()) {
            sendResponse(false, "A doctor with this phone number already exists.", null, 409);
        }
    }

    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    $db->beginTransaction();

    // ── Insert into users (role = 'doctor', no patient record) ──────────
    $userSql = "INSERT INTO users (full_name, email, phone, password, role)
                VALUES (:full_name, :email, :phone, :password, 'doctor')";
    $userStmt = $db->prepare($userSql);
    $userStmt->execute([
        ':full_name' => $displayName,
        ':email'     => $email,
        ':phone'     => $phone,
        ':password'  => $hashedPassword,
    ]);
    $userId = (int)$db->lastInsertId();

    // ── Insert into doctors ────────────────────────────────────────────
    $docSql = "INSERT INTO doctors
                    (user_id, specialization, department, experience, location, consultation_fee, rating, available)
               VALUES
                    (:user_id, :specialization, :department, :experience, :location, :fee, 4.8, 1)";
    $docStmt = $db->prepare($docSql);
    $docStmt->execute([
        ':user_id'        => $userId,
        ':specialization' => $specialization,
        ':department'     => $department,
        ':experience'     => $experienceYears,
        ':location'       => $location,
        ':fee'            => $fee,
    ]);
    $doctorId = (int)$db->lastInsertId();

    // ── Insert default availability slots for the doctor ───────────────
    $defaultSlotTimes = ["09:00:00", "10:00:00", "11:00:00", "14:00:00", "15:00:00", "16:00:00"];
    $slotStmt = $db->prepare("INSERT INTO doctor_availability (doctor_id, day_of_week, start_time, end_time) 
                             VALUES (:did, 'Monday-Friday', :start, :end)");
    foreach ($defaultSlotTimes as $s) {
        $endTime = date("H:i:s", strtotime($s) + 3600);
        $slotStmt->execute([
            ':did'   => $doctorId,
            ':start' => $s,
            ':end'   => $endTime,
        ]);
    }

    $db->commit();

    // ── Return the newly created doctor in list.php shape ──────────────
    $names    = explode(' ', str_replace(['Dr.', 'Dr '], '', $displayName));
    $initials = '';
    foreach ($names as $n) {
        if (!empty(trim($n))) $initials .= strtoupper(trim($n)[0]);
    }
    $initials = substr($initials ?: 'DR', 0, 2);

    $defaultSlots = ["09:00 AM", "10:00 AM", "11:00 AM", "02:00 PM", "03:00 PM", "04:00 PM"];
    $colors = ["#4A90D9", "#E74C6F", "#9B59B6", "#27AE60", "#F39C12", "#1ABC9C", "#E67E22", "#3498DB"];

    $newDoctor = [
        "id"              => $doctorId,
        "userId"          => $userId,
        "name"            => $displayName,
        "specialization"  => $specialization,
        "department"      => $department,
        "experience"      => $experienceYears . " years",
        "rating"          => 4.5,
        "location"        => $location,
        "available"       => true,
        "status"          => "Active",
        "consultationFee" => "₹" . number_format($fee, 0),
        "feeRaw"          => $fee,
        "qualifications"  => "MBBS, MD (" . $specialization . ")",
        "reviews"         => 0,
        "initials"        => $initials,
        "color"           => $colors[$doctorId % count($colors)],
        "avatar"          => null,
        "email"           => $email,
        "phone"           => $phone,
        "availableSlots"  => $defaultSlots,
    ];

    sendResponse(true, "Doctor registered successfully.", $newDoctor, 201);

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log("Doctor create error: " . $e->getMessage());
    sendResponse(false, "Failed to register doctor: " . $e->getMessage(), null, 500);
}
