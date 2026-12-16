<?php
/**
 * Admin Reports Analytics API
 * GET /backend/api/admin/reports.php?timeframe=This+Month
 *
 * Returns real-time analytics from MySQL:
 *   - summary: total footfall, completed consultations, avg/day, leading diagnosis
 *   - footfall: day-by-day appointment counts for the selected timeframe
 *   - doctorConsultations: all doctors with their counts
 *   - diagnoses: distribution from medical_records
 */
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendResponse(false, 'Method Not Allowed. Use GET.', null, 405);
}

$timeframe = trim($_GET['timeframe'] ?? 'This Month');

/**
 * Calculate the [startDate, endDate] window for the given timeframe label.
 */
function getDateRange(string $tf): array {
    $today = date('Y-m-d');
    switch ($tf) {
        case 'Today':
            return [$today, $today];
        case 'This Week':
            return [
                date('Y-m-d', strtotime('monday this week')),
                date('Y-m-d', strtotime('sunday this week')),
            ];
        case 'Last Quarter':
            return [date('Y-m-d', strtotime('-3 months')), $today];
        case 'Year to Date':
            return [date('Y-01-01'), $today];
        case 'This Month':
        default:
            return [date('Y-m-01'), date('Y-m-t')];
    }
}

[$startDate, $endDate] = getDateRange($timeframe);

try {
    $db = getDb();

    // ── 1. Aggregate footfall & appointment counts in range ──────────────────
    $aggStmt = $db->prepare("
        SELECT
            COUNT(DISTINCT patient_id) AS total_footfall,
            COUNT(*)                   AS total_appointments,
            SUM(CASE WHEN LOWER(status) = 'completed' THEN 1 ELSE 0 END) AS total_completed,
            SUM(CASE WHEN LOWER(status) IN ('completed','confirmed') THEN 1 ELSE 0 END) AS total_fulfilled,
            COUNT(DISTINCT appointment_date)                              AS active_days
        FROM appointments
        WHERE appointment_date BETWEEN :start AND :end
    ");
    $aggStmt->execute([':start' => $startDate, ':end' => $endDate]);
    $agg = $aggStmt->fetch();

    $totalFootfall    = (int)($agg['total_footfall']    ?? 0);
    $totalAppts       = (int)($agg['total_appointments'] ?? 0);
    $totalCompleted   = (int)($agg['total_completed']   ?? 0);
    $totalFulfilled   = (int)($agg['total_fulfilled']   ?? 0);
    $activeDays       = (int)($agg['active_days']       ?? 0);
    $avgPerDay        = $activeDays > 0 ? round($totalAppts / $activeDays, 1) : 0;
    $onTimePct        = $totalAppts > 0 ? round(($totalFulfilled / $totalAppts) * 100, 1) : 0;

    // ── 2. Total registered patients & doctors (all-time, not timeframe scoped) ─
    $totalPatients = (int)$db->query("SELECT COUNT(*) FROM patients")->fetchColumn();
    $totalDoctors  = (int)$db->query("SELECT COUNT(*) FROM doctors")->fetchColumn();

    // ── 3. Day-by-day footfall breakdown ────────────────────────────────────
    $dailyStmt = $db->prepare("
        SELECT
            appointment_date             AS appt_date,
            DATE_FORMAT(appointment_date,'%a') AS day_abbr,
            DAYNAME(appointment_date)    AS day_full,
            COUNT(*)                     AS cnt
        FROM appointments
        WHERE appointment_date BETWEEN :start AND :end
        GROUP BY appointment_date
        ORDER BY appointment_date ASC
    ");
    $dailyStmt->execute([':start' => $startDate, ':end' => $endDate]);
    $dailyRows = $dailyStmt->fetchAll();

    $footfallData = array_map(fn($r) => [
        'date'     => $r['appt_date'],
        'day'      => $r['day_abbr'],
        'dayFull'  => $r['day_full'],
        'patients' => (int)$r['cnt'],
    ], $dailyRows);

    $totalWeeklyFootfall = array_sum(array_column($footfallData, 'patients'));

    // ── 4. Doctor-wise consultations (ALL doctors, even those with 0 in range) ─
    $drStmt = $db->prepare("
        SELECT
            d.id             AS doctor_id,
            u.full_name      AS doctor_name,
            d.department,
            d.specialization,
            d.rating,
            COALESCE(a.total_count,     0) AS total_count,
            COALESCE(a.completed_count, 0) AS completed_count
        FROM doctors d
        JOIN users u ON d.user_id = u.id
        LEFT JOIN (
            SELECT
                doctor_id,
                COUNT(*)                                                                AS total_count,
                SUM(CASE WHEN LOWER(status) = 'completed' THEN 1 ELSE 0 END)           AS completed_count
            FROM appointments
            WHERE appointment_date BETWEEN :start AND :end
            GROUP BY doctor_id
        ) a ON a.doctor_id = d.id
        ORDER BY total_count DESC, completed_count DESC, u.full_name ASC
    ");
    $drStmt->execute([':start' => $startDate, ':end' => $endDate]);
    $drRows = $drStmt->fetchAll();

    $maxConsult = max(1, max(array_column($drRows, 'total_count') ?: [0]));

    $doctorConsultations = array_map(fn($r) => [
        'doctorId'       => (int)$r['doctor_id'],
        'doctor'         => $r['doctor_name'],
        'dept'           => $r['department'],
        'specialization' => $r['specialization'],
        'rating'         => (float)$r['rating'],
        'consultations'  => (int)$r['total_count'],
        'completed'      => (int)$r['completed_count'],
        'workloadIndex'  => (int)round(((int)$r['total_count'] / $maxConsult) * 100),
    ], $drRows);

    // ── 5. Diagnosis distribution from medical_records in range ─────────────
    $diagStmt = $db->prepare("
        SELECT diagnosis, COUNT(*) AS cnt
        FROM medical_records
        WHERE visit_date BETWEEN :start AND :end
          AND diagnosis IS NOT NULL AND TRIM(diagnosis) != ''
        GROUP BY diagnosis
        ORDER BY cnt DESC
        LIMIT 10
    ");
    $diagStmt->execute([':start' => $startDate, ':end' => $endDate]);
    $diagRows = $diagStmt->fetchAll();

    // Fall back to all-time diagnoses if none found in selected window
    if (empty($diagRows)) {
        $diagRows = $db->query("
            SELECT diagnosis, COUNT(*) AS cnt
            FROM medical_records
            WHERE diagnosis IS NOT NULL AND TRIM(diagnosis) != ''
            GROUP BY diagnosis
            ORDER BY cnt DESC
            LIMIT 10
        ")->fetchAll();
    }

    $totalDiagCases = (int)array_sum(array_column($diagRows, 'cnt'));
    $diagnoses = array_map(fn($r) => [
        'diagnosis'  => $r['diagnosis'],
        'count'      => (int)$r['cnt'],
        'percentage' => $totalDiagCases > 0
                        ? (int)round(((int)$r['cnt'] / $totalDiagCases) * 100)
                        : 0,
    ], $diagRows);

    // ── 6. Leading diagnosis ─────────────────────────────────────────────────
    $leadingDiagnosis    = !empty($diagnoses) ? $diagnoses[0]['diagnosis'] : null;
    $leadingDiagnosisPct = !empty($diagnoses) ? $diagnoses[0]['percentage'] : 0;
    $leadingDiagShort    = $leadingDiagnosis
        ? (strlen($leadingDiagnosis) > 32
            ? substr($leadingDiagnosis, 0, 29) . '...'
            : $leadingDiagnosis)
        : null;

    // ── Build final response ─────────────────────────────────────────────────
    sendResponse(true, 'Admin analytics report generated successfully.', [
        'timeframe' => $timeframe,
        'dateRange' => ['start' => $startDate, 'end' => $endDate],

        'summary' => [
            'totalFootfall'           => $totalFootfall,
            'totalAppointments'       => $totalAppts,
            'totalWeeklyFootfall'     => $totalWeeklyFootfall,
            'totalCompleted'          => $totalCompleted,
            'avgConsultationsPerDay'  => $avgPerDay,
            'onTimeFulfillmentPct'    => $onTimePct,
            'leadingDiagnosis'        => $leadingDiagShort,
            'leadingDiagnosisPct'     => $leadingDiagnosisPct,
            'totalRegisteredPatients' => $totalPatients,
            'totalRegisteredDoctors'  => $totalDoctors,
        ],

        'footfall'            => $footfallData,
        'doctorConsultations' => $doctorConsultations,
        'diagnoses'           => $diagnoses,
    ]);

} catch (Exception $e) {
    error_log('Admin reports error: ' . $e->getMessage());
    sendResponse(false, 'Failed to generate report. Please try again.', null, 500);
}
