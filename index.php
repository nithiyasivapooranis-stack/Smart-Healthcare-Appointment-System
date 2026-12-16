<?php
/**
 * Smart Healthcare API Entry Point & Health Check
 */
require_once __DIR__ . '/config/database.php';

try {
    $db = getDb();
    
    // Check tables and record counts
    $counts = [];
    $tables = ['users', 'doctors', 'patients', 'appointments', 'medical_records', 'prescriptions', 'doctor_availability'];
    foreach ($tables as $table) {
        try {
            $stmt = $db->query("SELECT COUNT(*) AS total FROM `{$table}`");
            $counts[$table] = (int)$stmt->fetch()['total'];
        } catch (Exception $e) {
            $counts[$table] = "Unavailable";
        }
    }

    sendResponse(true, "Smart Healthcare System REST API is operational and connected to MySQL.", [
        "system" => "Smart Healthcare API",
        "version" => "1.0.0",
        "php_version" => PHP_VERSION,
        "database" => "smart_healthcare",
        "table_counts" => $counts,
        "endpoints" => [
            "POST /api/auth/register.php" => "Patient registration",
            "POST /api/auth/login.php" => "Authentication for Patient, Doctor, Admin",
            "GET  /api/doctors/list.php" => "Doctor directory with search/filters",
            "GET  /api/doctors/get.php?id=X" => "Doctor detail with slots",
            "POST /api/appointments/create.php" => "Book an appointment",
            "GET  /api/appointments/list.php" => "View appointments by patient/doctor/status",
            "POST /api/appointments/update.php" => "Update appointment status",
            "POST /api/appointments/cancel.php" => "Cancel appointment",
            "GET  /api/patients/profile.php" => "Get patient profile",
            "POST /api/patients/profile.php" => "Update patient profile",
            "GET  /api/medical_records/list.php" => "Medical history records",
            "POST /api/medical_records/list.php" => "Create medical record",
            "GET  /api/prescriptions/list.php" => "Prescriptions list",
            "POST /api/prescriptions/list.php" => "Issue prescription"
        ]
    ]);
} catch (Exception $e) {
    sendResponse(false, "API Error: " . $e->getMessage(), null, 500);
}
