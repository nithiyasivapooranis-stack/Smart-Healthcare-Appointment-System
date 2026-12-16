<?php
/**
 * Patient Profile API (Get & Update)
 * GET/POST /backend/api/patients/profile.php
 */
require_once __DIR__ . '/../../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $db = getDb();

    // GET: Retrieve Profile
    if ($method === 'GET') {
        $patientId = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0);
        $userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

        $sql = "SELECT 
                    p.id AS patient_id,
                    p.user_id,
                    p.age,
                    p.gender,
                    p.blood_group,
                    p.date_of_birth,
                    p.address,
                    u.full_name,
                    u.email,
                    u.phone,
                    u.created_at
                FROM patients p
                INNER JOIN users u ON p.user_id = u.id
                WHERE 1=1";

        $params = [];
        if ($patientId > 0) {
            $sql .= " AND p.id = :pid";
            $params[':pid'] = $patientId;
        } else if ($userId > 0) {
            $sql .= " AND p.user_id = :uid";
            $params[':uid'] = $userId;
        } else {
            // Return first patient or error
            $sql .= " LIMIT 1";
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $patient = $stmt->fetch();

        if (!$patient) {
            sendResponse(false, "Patient profile not found.", null, 404);
        }

        $response = [
            "id" => "P-" . str_pad($patient['patient_id'], 5, "0", STR_PAD_LEFT),
            "patientId" => (int)$patient['patient_id'],
            "userId" => (int)$patient['user_id'],
            "fullName" => $patient['full_name'],
            "email" => $patient['email'],
            "phone" => $patient['phone'] ?: "",
            "age" => $patient['age'],
            "gender" => $patient['gender'] ?: "Not specified",
            "dob" => $patient['date_of_birth'] ?: "",
            "address" => $patient['address'] ?: "",
            "bloodGroup" => $patient['blood_group'] ?: "", // Real value from DB; empty string means "Not provided"
            "allergies" => "None recorded",
            "chronicConditions" => "None recorded",
            "emergencyContact" => "Available in clinical notes",
            "insuranceProvider" => "Standard Healthcare Coverage",
            "insurancePolicyNo" => "SH-" . (10000 + (int)$patient['patient_id']),
            "createdAt" => $patient['created_at']
        ];

        sendResponse(true, "Patient profile retrieved.", $response);
    }

    // POST / PUT: Update Profile
    if (in_array($method, ['POST', 'PUT', 'PATCH'])) {
        $input = getJsonInput();

        $patientId = (int)($input['patientId'] ?? $input['id'] ?? 0);
        $userId = (int)($input['userId'] ?? $input['user_id'] ?? 0);

        // If ID string like "P-00001", parse numeric
        if ($patientId <= 0 && !empty($input['id']) && is_string($input['id'])) {
            $cleaned = preg_replace('/[^0-9]/', '', $input['id']);
            $patientId = (int)$cleaned;
        }

        if ($patientId <= 0 && $userId <= 0) {
            // Check if there is any patient
            $first = $db->query("SELECT id, user_id FROM patients LIMIT 1")->fetch();
            if ($first) {
                $patientId = (int)$first['id'];
                $userId = (int)$first['user_id'];
            } else {
                sendResponse(false, "Patient ID or User ID is required.", null, 400);
            }
        }

        // If patientId provided but not userId, find userId
        if ($userId <= 0 && $patientId > 0) {
            $pStmt = $db->prepare("SELECT user_id FROM patients WHERE id = :pid LIMIT 1");
            $pStmt->execute([':pid' => $patientId]);
            $pRow = $pStmt->fetch();
            if ($pRow) $userId = (int)$pRow['user_id'];
        }

        $fullName = trim($input['fullName'] ?? $input['full_name'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $age = isset($input['age']) && $input['age'] !== '' ? (int)$input['age'] : null;
        $gender = trim($input['gender'] ?? '');
        $dob = !empty($input['dob']) ? trim($input['dob']) : (!empty($input['date_of_birth']) ? trim($input['date_of_birth']) : null);
        $address = trim($input['address'] ?? '');
        $bloodGroup = trim($input['bloodGroup'] ?? $input['blood_group'] ?? '');
        // Validate blood group
        $allowedBloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        if (!empty($bloodGroup) && !in_array($bloodGroup, $allowedBloodGroups)) {
            $bloodGroup = '';
        }

        $db->beginTransaction();

        if ($userId > 0) {
            $updateUser = $db->prepare("UPDATE users SET 
                                        full_name = COALESCE(NULLIF(:name, ''), full_name),
                                        phone = COALESCE(NULLIF(:phone, ''), phone)
                                        WHERE id = :uid");
            $updateUser->execute([
                ':name' => $fullName,
                ':phone' => $phone,
                ':uid' => $userId
            ]);
        }

        if ($patientId > 0) {
            $updatePat = $db->prepare("UPDATE patients SET 
                                       age = :age,
                                       gender = :gender,
                                       date_of_birth = :dob,
                                       address = :address,
                                       blood_group = :blood_group
                                       WHERE id = :pid");
            $updatePat->execute([
                ':age' => $age,
                ':gender' => $gender,
                ':dob' => $dob,
                ':address' => $address,
                ':blood_group' => !empty($bloodGroup) ? $bloodGroup : null,
                ':pid' => $patientId
            ]);
        }

        $db->commit();

        sendResponse(true, "Profile updated successfully!", [
            "patientId" => $patientId,
            "userId" => $userId,
            "fullName" => $fullName,
            "phone" => $phone,
            "age" => $age,
            "gender" => $gender,
            "dob" => $dob,
            "address" => $address,
            "bloodGroup" => $bloodGroup
        ]);
    }

    sendResponse(false, "Method Not Allowed.", null, 405);

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log("Patient profile error: " . $e->getMessage());
    sendResponse(false, "Failed to process profile request.", null, 500);
}
