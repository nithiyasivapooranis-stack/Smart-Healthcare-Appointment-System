<?php
/**
 * Authentication Login API (Patient, Doctor, Admin)
 * POST /backend/api/auth/login.php
 */
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, "Method Not Allowed. Use POST.", null, 405);
}

$input = getJsonInput();

$identifier = trim($input['email'] ?? $input['phone'] ?? $input['username'] ?? '');
$password = $input['password'] ?? '';
$expectedRole = trim($input['role'] ?? '');

if (empty($identifier) || empty($password)) {
    sendResponse(false, "Please provide email/phone and password.", null, 400);
}

try {
    $db = getDb();

    // Find user by email or phone
    $stmt = $db->prepare("SELECT id, full_name, email, phone, password, role, created_at 
                          FROM users 
                          WHERE email = :id_email OR phone = :id_phone 
                          LIMIT 1");
    $stmt->execute([
        ':id_email' => $identifier,
        ':id_phone' => $identifier
    ]);
    $user = $stmt->fetch();

    if (!$user) {
        sendResponse(false, "Invalid credentials. User not found.", null, 401);
    }

    // Verify password (supports bcrypt hash or plain text for demo/seed data)
    $passwordValid = password_verify($password, $user['password']) || ($password === $user['password']);
    if (!$passwordValid) {
        sendResponse(false, "Invalid email or password.", null, 401);
    }

    // If a specific portal role was requested, verify match
    if (!empty($expectedRole) && strtolower($expectedRole) !== strtolower($user['role'])) {
        sendResponse(false, "Account found, but role is '{$user['role']}', not '{$expectedRole}'. Please select the correct portal.", null, 403);
    }

    $userData = [
        "id" => (int)$user['id'],
        "fullName" => $user['full_name'],
        "email" => $user['email'],
        "phone" => $user['phone'],
        "role" => $user['role'],
        "createdAt" => $user['created_at']
    ];

    // Attach role-specific metadata
    if ($user['role'] === 'patient') {
        $pStmt = $db->prepare("SELECT id, age, gender, date_of_birth, address FROM patients WHERE user_id = :uid LIMIT 1");
        $pStmt->execute([':uid' => $user['id']]);
        $patient = $pStmt->fetch();
        if ($patient) {
            $userData['patientId'] = (int)$patient['id'];
            $userData['age'] = $patient['age'];
            $userData['gender'] = $patient['gender'];
            $userData['dob'] = $patient['date_of_birth'];
            $userData['address'] = $patient['address'];
        }
    } else if ($user['role'] === 'doctor') {
        $dStmt = $db->prepare("SELECT id, specialization, department, experience, location, consultation_fee, rating, available 
                               FROM doctors WHERE user_id = :uid LIMIT 1");
        $dStmt->execute([':uid' => $user['id']]);
        $doctor = $dStmt->fetch();
        if ($doctor) {
            $userData['doctorId'] = (int)$doctor['id'];
            $userData['specialization'] = $doctor['specialization'];
            $userData['department'] = $doctor['department'];
            $userData['experience'] = $doctor['experience'];
            $userData['location'] = $doctor['location'];
            $userData['consultationFee'] = $doctor['consultation_fee'];
            $userData['rating'] = $doctor['rating'];
            $userData['available'] = (bool)$doctor['available'];
        }
    }

    sendResponse(true, "Login successful! Welcome back, {$user['full_name']}.", [
        "user" => $userData,
        "token" => base64_encode(json_encode([
            "sub" => $user['id'],
            "role" => $user['role'],
            "exp" => time() + (86400 * 7)
        ]))
    ]);

} catch (Exception $e) {
    error_log("Login error: " . $e->getMessage());
    sendResponse(false, "Authentication failed due to a server error.", null, 500);
}
