<?php
/**
 * Admin Dashboard Analytics API
 * GET /backend/api/admin/dashboard.php
 *
 * Returns live dashboard metrics from MySQL:
 *   - stats: totalPatients, totalDoctors, totalAppointments (lifetime), todayAppointments
 *   - footfall: 7-day breakdown (Current Week Mon-Sun) with actual appointment counts
 *   - doctorConsultations: doctor-wise consultation counts from appointments
 *   - diagnoses: primary diagnoses distribution from medical_records
 */
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendResponse(false, 'Method Not Allowed. Use GET.', null, 405);
}

try {
    $db = getDb();
    $today = date('Y-m-d');

    // ── 1. KPI Stats ────────────────────────────────────────────────────────
    // Total Registered Patients
    $totalPatients = (int)$db->query("SELECT COUNT(*) FROM patients")->fetchColumn();

    // Total Certified Doctors
    $totalDoctors = (int)$db->query("SELECT COUNT(*) FROM doctors")->fetchColumn();

    // Total Lifetime Appointments
    $totalAppointments = (int)$db->query("SELECT COUNT(*) FROM appointments")->fetchColumn();

    // Today's Scheduled Consults
    $todayStmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE appointment_date = :today");
    $todayStmt->execute([':today' => $today]);
    $todayAppointments = (int)$todayStmt->fetchColumn();

    // ── 2. Patient Footfall Telemetry (Current Week Mon-Sun) ─────────────────
    $mondayTimestamp = strtotime('monday this week');
    $footfallMap = [];
    for ($i = 0; $i < 7; $i++) {
        $dateStr = date('Y-m-d', strtotime("+$i days", $mondayTimestamp));
        $dayAbbr = date('D', strtotime($dateStr)); // Mon, Tue, etc.
        $dayFull = date('l', strtotime($dateStr)); // Monday, Tuesday, etc.
        $footfallMap[$dateStr] = [
            'date'     => $dateStr,
            'day'      => $dayAbbr,
            'dayFull'  => $dayFull,
            'patients' => 0,
        ];
    }

    $startWeek = date('Y-m-d', $mondayTimestamp);
    $endWeek   = date('Y-m-d', strtotime('+6 days', $mondayTimestamp));

    $footfallStmt = $db->prepare("
        SELECT appointment_date, COUNT(*) AS cnt
        FROM appointments
        WHERE appointment_date BETWEEN :start AND :end
        GROUP BY appointment_date
    ");
    $footfallStmt->execute([':start' => $startWeek, ':end' => $endWeek]);
    while ($row = $footfallStmt->fetch()) {
        $d = $row['appointment_date'];
        if (isset($footfallMap[$d])) {
            $footfallMap[$d]['patients'] = (int)$row['cnt'];
        }
    }
    $footfallData = array_values($footfallMap);

    // ── 3. Doctor-Wise Consultations (all-time / lifetime workload) ──────────
    $drStmt = $db->query("
        SELECT
            d.id             AS doctor_id,
            u.full_name      AS doctor_name,
            d.department,
            d.specialization,
            COALESCE(a.total_count, 0) AS consultations
        FROM doctors d
        JOIN users u ON d.user_id = u.id
        LEFT JOIN (
            SELECT
                doctor_id,
                COUNT(*) AS total_count
            FROM appointments
            GROUP BY doctor_id
        ) a ON a.doctor_id = d.id
        ORDER BY consultations DESC, u.full_name ASC
    ");
    $drRows = $drStmt->fetchAll();

    $doctorConsultations = array_map(fn($r) => [
        'doctorId'      => (int)$r['doctor_id'],
        'doctor'        => $r['doctor_name'],
        'dept'          => $r['department'],
        'consultations' => (int)$r['consultations'],
    ], $drRows);

    // ── 4. Epidemiological Diagnoses Distribution (medical_records) ─────────
    $diagStmt = $db->query("
        SELECT diagnosis, COUNT(*) AS cnt
        FROM medical_records
        WHERE diagnosis IS NOT NULL AND TRIM(diagnosis) != ''
        GROUP BY diagnosis
        ORDER BY cnt DESC
        LIMIT 6
    ");
    $diagRows = $diagStmt->fetchAll();

    $totalCases = (int)array_sum(array_column($diagRows, 'cnt'));
    $diagnoses = array_map(fn($r) => [
        'diagnosis'  => $r['diagnosis'],
        'count'      => (int)$r['cnt'],
        'percentage' => $totalCases > 0 ? (int)round(((int)$r['cnt'] / $totalCases) * 100) : 0,
    ], $diagRows);

    // ── Send Response ────────────────────────────────────────────────────────
    sendResponse(true, 'Admin dashboard metrics fetched successfully.', [
        'stats' => [
            'totalPatients'     => $totalPatients,
            'totalDoctors'      => $totalDoctors,
            'totalAppointments' => $totalAppointments,
            'todayAppointments' => $todayAppointments,
        ],
        'footfall'            => $footfallData,
        'doctorConsultations' => $doctorConsultations,
        'diagnoses'           => $diagnoses,
    ]);

} catch (Exception $e) {
    error_log('Admin dashboard error: ' . $e->getMessage());
    sendResponse(false, 'Failed to fetch dashboard metrics.', null, 500);
}
