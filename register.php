<?php
/**
 * Patient Registration API
 * POST /backend/api/auth/register.php
 */
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, "Method Not Allowed. Use POST.", null, 405);
}

$input = getJsonInput();

$fullName   = trim($input['fullName'] ?? $input['full_name'] ?? '');
$email      = strtolower(trim($input['email'] ?? ''));
$phone      = trim($input['phone'] ?? '');
$password   = $input['password'] ?? '';
$age        = !empty($input['age']) ? (int)$input['age'] : null;
$gender     = trim($input['gender'] ?? '');
$dob        = !empty($input['dob']) ? trim($input['dob']) : (!empty($input['date_of_birth']) ? trim($input['date_of_birth']) : null);
$address    = trim($input['address'] ?? '');
$bloodGroup = trim($input['bloodGroup'] ?? $input['blood_group'] ?? '');

// 1. Full Name Validation
if (empty($fullName) || mb_strlen($fullName) < 3) {
    sendResponse(false, "Full name must be at least 3 characters long.", null, 400);
}
if (!preg_match("/^[\p{L}\s'.-]+$/u", $fullName)) {
    sendResponse(false, "Full name should only contain letters and spaces.", null, 400);
}

// 2. Email Validation
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendResponse(false, "A valid email address is required.", null, 400);
}

// 3. Phone Number Normalization & Validation
$cleanPhone = preg_replace('/[^\d]/', '', $phone);
if (strlen($cleanPhone) === 12 && str_starts_with($cleanPhone, '91')) {
    $cleanPhone = substr($cleanPhone, 2);
} elseif (strlen($cleanPhone) === 11 && str_starts_with($cleanPhone, '0')) {
    $cleanPhone = substr($cleanPhone, 1);
}

if (empty($cleanPhone) || strlen($cleanPhone) !== 10) {
    sendResponse(false, "Please provide a valid 10-digit mobile number.", null, 400);
}
if (!in_array($cleanPhone[0], ['6', '7', '8', '9'])) {
    sendResponse(false, "Mobile number must start with 6, 7, 8, or 9.", null, 400);
}

// 6. Date of Birth Validation & Accurate Age Synchronization
if (empty($dob)) {
    sendResponse(false, "Date of birth is required.", null, 400);
}
$dobTime = strtotime($dob);
if (!$dobTime || $dobTime > time()) {
    sendResponse(false, "Date of birth cannot be in the future.", null, 400);
}

// Derive age accurately from Date of Birth
try {
    $dobDateObj = new DateTime(date('Y-m-d', $dobTime));
    $todayDateObj = new DateTime();
    $calculatedAge = $todayDateObj->diff($dobDateObj)->y;
    // Keep age synchronized with Date of Birth
    if ($age === null || abs($age - $calculatedAge) > 1) {
        $age = $calculatedAge;
    }
} catch (Exception $e) {
    // Fallback if parsing fails
}

// 4. Age Validation
if ($age === null || $age < 0 || $age > 120) {
    sendResponse(false, "Please provide a valid age between 0 and 120.", null, 400);
}

// 5. Gender Validation
if (empty($gender) || !in_array($gender, ['Male', 'Female', 'Other'], true)) {
    sendResponse(false, "Please select a valid gender option (Male, Female, or Other).", null, 400);
}

// 7. Residential Address Validation
if (empty($address) || mb_strlen($address) < 8) {
    sendResponse(false, "Residential address must be at least 8 characters long.", null, 400);
}

// 8. Password Validation
if (empty($password) || strlen($password) < 6) {
    sendResponse(false, "Password must be at least 6 characters long.", null, 400);
}
if (!preg_match("/(?=.*[a-zA-Z])(?=.*\d)/", $password)) {
    sendResponse(false, "Password must contain at least one letter and one number.", null, 400);
}

// 9. Blood Group (Optional) Validation
$allowedBloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
if (!empty($bloodGroup) && !in_array($bloodGroup, $allowedBloodGroups, true)) {
    sendResponse(false, "Please select a valid blood group option.", null, 400);
}

try {
    $db = getDb();

    // Check if email already exists
    $checkStmt = $db->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
    $checkStmt->execute([':email' => $email]);
    if ($checkStmt->fetch()) {
        sendResponse(false, "An account with this email address already exists. Please sign in instead.", null, 409);
    }

    // Check if phone number already exists
    $checkPhoneStmt = $db->prepare("SELECT id FROM users WHERE phone = :phone LIMIT 1");
    $checkPhoneStmt->execute([':phone' => $cleanPhone]);
    if ($checkPhoneStmt->fetch()) {
        sendResponse(false, "An account with this mobile number already exists.", null, 409);
    }

    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    $db->beginTransaction();

    // Insert user
    $userSql = "INSERT INTO users (full_name, email, phone, password, role) 
                VALUES (:full_name, :email, :phone, :password, 'patient')";
    $userStmt = $db->prepare($userSql);
    $userStmt->execute([
        ':full_name' => $fullName,
        ':email'     => $email,
        ':phone'     => $cleanPhone,
        ':password'  => $hashedPassword
    ]);
    $userId = (int)$db->lastInsertId();

    // Insert patient record
    $patientSql = "INSERT INTO patients (user_id, age, gender, date_of_birth, address, blood_group) 
                   VALUES (:user_id, :age, :gender, :date_of_birth, :address, :blood_group)";
    $patientStmt = $db->prepare($patientSql);
    $patientStmt->execute([
        ':user_id'       => $userId,
        ':age'           => $age,
        ':gender'        => $gender,
        ':date_of_birth' => $dob,
        ':address'       => $address,
        ':blood_group'   => !empty($bloodGroup) ? $bloodGroup : null
    ]);
    $patientId = (int)$db->lastInsertId();

    $db->commit();

    sendResponse(true, "Registration successful! You can now log in.", [
        "user_id"    => $userId,
        "patient_id" => $patientId,
        "full_name"  => $fullName,
        "email"      => $email,
        "role"       => "patient"
    ], 201);

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log("Registration error: " . $e->getMessage());
    sendResponse(false, "Registration failed due to a server error. Please try again.", null, 500);
}
?>
