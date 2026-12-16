<?php
/**
 * Prescriptions API (List & Create)
 * GET/POST /backend/api/prescriptions/list.php
 */
require_once __DIR__ . '/../../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $db = getDb();

    // GET: List Prescriptions
    if ($method === 'GET') {
        $patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
        $doctorId = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
        $recordId = isset($_GET['medical_record_id']) ? (int)$_GET['medical_record_id'] : 0;

        $sql = "SELECT 
                    pr.id,
                    pr.patient_id,
                    pr.doctor_id,
                    pr.medical_record_id,
                    pr.medicine_name,
                    pr.dosage,
                    pr.frequency,
                    pr.duration,
                    pr.instructions,
                    pr.prescribed_date,
                    pu.full_name AS patient_name,
                    du.full_name AS doctor_name,
                    d.specialization,
                    d.department,
                    m.diagnosis
                FROM prescriptions pr
                INNER JOIN patients p ON pr.patient_id = p.id
                INNER JOIN users pu ON p.user_id = pu.id
                INNER JOIN doctors d ON pr.doctor_id = d.id
                INNER JOIN users du ON d.user_id = du.id
                LEFT JOIN medical_records m ON pr.medical_record_id = m.id
                WHERE 1=1";

        $params = [];
        if ($patientId > 0) {
            $sql .= " AND pr.patient_id = :pid";
            $params[':pid'] = $patientId;
        }

        if ($doctorId > 0) {
            $sql .= " AND pr.doctor_id = :did";
            $params[':did'] = $doctorId;
        }

        if ($recordId > 0) {
            $sql .= " AND pr.medical_record_id = :mid";
            $params[':mid'] = $recordId;
        }

        $sql .= " ORDER BY pr.prescribed_date DESC, pr.id DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        // Group prescriptions by doctor & date for rich frontend prescription slips
        $prescriptions = [];
        foreach ($rows as $r) {
            $prescriptions[] = [
                "id" => "RX-" . str_pad($r['id'], 3, "0", STR_PAD_LEFT),
                "rawId" => (int)$r['id'],
                "patientId" => (int)$r['patient_id'],
                "patientName" => $r['patient_name'],
                "doctorId" => (int)$r['doctor_id'],
                "doctor" => $r['doctor_name'],
                "doctorName" => $r['doctor_name'],
                "specialization" => $r['specialization'],
                "department" => $r['department'],
                "visitDate" => $r['prescribed_date'] ?: date('Y-m-d'),
                "prescribedDate" => $r['prescribed_date'] ?: date('Y-m-d'),
                "diagnosis" => $r['diagnosis'] ?: "Clinical Prescription",
                "notes" => $r['instructions'] ?: "Take medications as directed.",
                "medicineName" => $r['medicine_name'],
                "dosage" => $r['dosage'],
                "frequency" => $r['frequency'],
                "duration" => $r['duration'],
                "instructions" => $r['instructions'],
                "medicines" => [
                    [
                        "name" => $r['medicine_name'],
                        "dosage" => $r['dosage'] ?: "1 Tablet",
                        "frequency" => $r['frequency'] ?: "Twice daily",
                        "duration" => $r['duration'] ?: "5 Days",
                        "instructions" => $r['instructions'] ?: "After meals"
                    ]
                ]
            ];
        }

        sendResponse(true, "Prescriptions retrieved successfully.", $prescriptions);
    }

    // POST: Create Prescription
    if ($method === 'POST') {
        $input = getJsonInput();

        $patientId = (int)($input['patientId'] ?? $input['patient_id'] ?? 0);
        $doctorId = (int)($input['doctorId'] ?? $input['doctor_id'] ?? 0);
        $medicalRecordId = !empty($input['medicalRecordId'] ?? $input['medical_record_id']) ? (int)($input['medicalRecordId'] ?? $input['medical_record_id']) : null;
        $medicineName = trim($input['medicineName'] ?? $input['medicine_name'] ?? '');
        $dosage = trim($input['dosage'] ?? '1 Tablet');
        $frequency = trim($input['frequency'] ?? 'Twice daily');
        $duration = trim($input['duration'] ?? '5 Days');
        $instructions = trim($input['instructions'] ?? 'After meals');
        $prescribedDate = trim($input['prescribedDate'] ?? $input['prescribed_date'] ?? date('Y-m-d'));

        if ($patientId <= 0 || $doctorId <= 0) {
            sendResponse(false, "Patient ID and Doctor ID are required.", null, 400);
        }

        if (empty($medicineName)) {
            sendResponse(false, "Medicine name is required.", null, 400);
        }

        $sql = "INSERT INTO prescriptions (patient_id, doctor_id, medical_record_id, medicine_name, dosage, frequency, duration, instructions, prescribed_date)
                VALUES (:patient_id, :doctor_id, :medical_record_id, :medicine_name, :dosage, :frequency, :duration, :instructions, :prescribed_date)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':patient_id' => $patientId,
            ':doctor_id' => $doctorId,
            ':medical_record_id' => $medicalRecordId,
            ':medicine_name' => $medicineName,
            ':dosage' => $dosage,
            ':frequency' => $frequency,
            ':duration' => $duration,
            ':instructions' => $instructions,
            ':prescribed_date' => $prescribedDate
        ]);

        $newId = (int)$db->lastInsertId();

        sendResponse(true, "Prescription issued successfully.", [
            "id" => "RX-" . $newId,
            "rawId" => $newId,
            "patientId" => $patientId,
            "doctorId" => $doctorId,
            "medicineName" => $medicineName,
            "dosage" => $dosage,
            "duration" => $duration,
            "prescribedDate" => $prescribedDate
        ], 201);
    }

    sendResponse(false, "Method Not Allowed.", null, 405);

} catch (Exception $e) {
    error_log("Prescriptions error: " . $e->getMessage());
    sendResponse(false, "Failed to process prescription request.", null, 500);
}
