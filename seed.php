<?php
/**
 * Database Seeder for Smart Healthcare System
 * Populates sample doctors, patients, admin, appointments, records & prescriptions.
 * Can be run via CLI or accessed via browser: http://localhost/backend/seed.php
 */
require_once __DIR__ . '/config/database.php';

try {
    $db = getDb();

    // Check if doctors already seeded
    $stmt = $db->query("SELECT COUNT(*) AS total FROM doctors");
    $totalDocs = (int)$stmt->fetch()['total'];

    $force = isset($_GET['force']) || (isset($argv[1]) && $argv[1] === '--force');

    if ($totalDocs > 0 && !$force) {
        sendResponse(true, "Database is already seeded ({$totalDocs} doctors found). To re-seed, add ?force=1", [
            "doctors_count" => $totalDocs
        ]);
    }

    // Clean up existing data if forced (TRUNCATE causes implicit commit in MySQL)
    if ($force) {
        $db->exec("SET FOREIGN_KEY_CHECKS = 0;");
        $db->exec("TRUNCATE TABLE prescriptions;");
        $db->exec("TRUNCATE TABLE medical_records;");
        $db->exec("TRUNCATE TABLE appointments;");
        $db->exec("TRUNCATE TABLE doctor_availability;");
        $db->exec("TRUNCATE TABLE doctors;");
        $db->exec("TRUNCATE TABLE patients;");
        $db->exec("TRUNCATE TABLE users;");
        $db->exec("SET FOREIGN_KEY_CHECKS = 1;");
    }

    $db->beginTransaction();

    $defaultPasswordHash = password_hash("password123", PASSWORD_BCRYPT);
    $adminPasswordHash = password_hash("admin123", PASSWORD_BCRYPT);
    $doctorPasswordHash = password_hash("doctor123", PASSWORD_BCRYPT);

    // 1. Create Admin
    $adminStmt = $db->prepare("INSERT INTO users (full_name, email, phone, password, role) 
                               VALUES ('System Administrator', 'admin@healthcare.com', '9999999999', :pwd, 'admin')");
    $adminStmt->execute([':pwd' => $adminPasswordHash]);

    // 2. Create Sample Patient (Rahul Sharma)
    $patientUserStmt = $db->prepare("INSERT INTO users (full_name, email, phone, password, role) 
                                     VALUES ('Rahul Sharma', 'rahul.sharma@example.com', '9876543210', :pwd, 'patient')");
    $patientUserStmt->execute([':pwd' => $defaultPasswordHash]);
    $patientUserId = (int)$db->lastInsertId();

    $patientStmt = $db->prepare("INSERT INTO patients (user_id, age, gender, date_of_birth, address) 
                                 VALUES (:uid, 29, 'Male', '1997-04-15', 'Flat 402, Green Glen Layout, Bellandur, Bangalore - 560103')");
    $patientStmt->execute([':uid' => $patientUserId]);
    $patientId = (int)$db->lastInsertId();

    // 3. Create Doctors
    $doctorsData = [
        [
            "name" => "Dr. Priya Sharma",
            "email" => "priya.sharma@healthcare.com",
            "phone" => "9845011111",
            "specialization" => "General Physician",
            "department" => "General Medicine",
            "experience" => 12,
            "location" => "Chennai",
            "fee" => 500.00,
            "rating" => 4.8,
            "available" => 1,
            "slots" => ["09:00:00", "10:00:00", "11:00:00", "14:00:00", "15:00:00", "16:00:00"]
        ],
        [
            "name" => "Dr. Arun Kumar",
            "email" => "arun.kumar@healthcare.com",
            "phone" => "9845022222",
            "specialization" => "Cardiologist",
            "department" => "Cardiology",
            "experience" => 18,
            "location" => "Bangalore",
            "fee" => 1200.00,
            "rating" => 4.9,
            "available" => 1,
            "slots" => ["09:00:00", "10:00:00", "14:00:00", "15:00:00", "16:00:00"]
        ],
        [
            "name" => "Dr. Sneha R",
            "email" => "sneha.r@healthcare.com",
            "phone" => "9845033333",
            "specialization" => "Dermatologist",
            "department" => "Dermatology",
            "experience" => 8,
            "location" => "Chennai",
            "fee" => 800.00,
            "rating" => 4.7,
            "available" => 1,
            "slots" => ["10:00:00", "11:00:00", "14:00:00", "15:00:00", "16:00:00"]
        ],
        [
            "name" => "Dr. Rajesh Menon",
            "email" => "rajesh.menon@healthcare.com",
            "phone" => "9845044444",
            "specialization" => "Orthopedic Surgeon",
            "department" => "Orthopedics",
            "experience" => 22,
            "location" => "Hyderabad",
            "fee" => 1500.00,
            "rating" => 4.9,
            "available" => 0,
            "slots" => ["09:00:00", "11:00:00", "15:00:00"]
        ],
        [
            "name" => "Dr. Kavitha Nair",
            "email" => "kavitha.nair@healthcare.com",
            "phone" => "9845055555",
            "specialization" => "Pediatrician",
            "department" => "Pediatrics",
            "experience" => 14,
            "location" => "Mumbai",
            "fee" => 700.00,
            "rating" => 4.8,
            "available" => 1,
            "slots" => ["09:00:00", "10:00:00", "11:00:00", "14:00:00", "16:00:00"]
        ],
        [
            "name" => "Dr. Suresh Babu",
            "email" => "suresh.babu@healthcare.com",
            "phone" => "9845066666",
            "specialization" => "Neurologist",
            "department" => "Neurology",
            "experience" => 16,
            "location" => "Bangalore",
            "fee" => 1100.00,
            "rating" => 4.6,
            "available" => 1,
            "slots" => ["09:00:00", "10:00:00", "14:00:00", "15:00:00"]
        ],
        [
            "name" => "Dr. Meena Krishnan",
            "email" => "meena.krishnan@healthcare.com",
            "phone" => "9845077777",
            "specialization" => "Gynecologist",
            "department" => "Gynecology",
            "experience" => 20,
            "location" => "Chennai",
            "fee" => 900.00,
            "rating" => 4.9,
            "available" => 1,
            "slots" => ["09:00:00", "10:00:00", "11:00:00", "14:00:00", "15:00:00"]
        ],
        [
            "name" => "Dr. Vikram Singh",
            "email" => "vikram.singh@healthcare.com",
            "phone" => "9845088888",
            "specialization" => "Psychiatrist",
            "department" => "Psychiatry",
            "experience" => 11,
            "location" => "Delhi",
            "fee" => 1000.00,
            "rating" => 4.7,
            "available" => 0,
            "slots" => ["10:00:00", "11:00:00", "15:00:00", "16:00:00"]
        ]
    ];

    $createdDoctorIds = [];

    $insUser = $db->prepare("INSERT INTO users (full_name, email, phone, password, role) VALUES (:name, :email, :phone, :pwd, 'doctor')");
    $insDoc = $db->prepare("INSERT INTO doctors (user_id, specialization, department, experience, location, consultation_fee, rating, available) 
                            VALUES (:uid, :spec, :dept, :exp, :loc, :fee, :rating, :avail)");
    $insSlot = $db->prepare("INSERT INTO doctor_availability (doctor_id, day_of_week, start_time, end_time) 
                             VALUES (:did, 'Monday-Friday', :start, :end)");

    foreach ($doctorsData as $d) {
        $insUser->execute([
            ':name' => $d['name'],
            ':email' => $d['email'],
            ':phone' => $d['phone'],
            ':pwd' => $doctorPasswordHash
        ]);
        $docUserId = (int)$db->lastInsertId();

        $insDoc->execute([
            ':uid' => $docUserId,
            ':spec' => $d['specialization'],
            ':dept' => $d['department'],
            ':exp' => $d['experience'],
            ':loc' => $d['location'],
            ':fee' => $d['fee'],
            ':rating' => $d['rating'],
            ':avail' => $d['available']
        ]);
        $docId = (int)$db->lastInsertId();
        $createdDoctorIds[$d['name']] = $docId;

        foreach ($d['slots'] as $s) {
            $endTime = date("H:i:s", strtotime($s) + 3600);
            $insSlot->execute([
                ':did' => $docId,
                ':start' => $s,
                ':end' => $endTime
            ]);
        }
    }

    // 4. Sample Appointments for Rahul Sharma
    $insApt = $db->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason, status) 
                            VALUES (:pid, :did, :date, :time, :reason, :status)");

    $sampleApts = [
        // Dr. Priya Sharma (General Physician)
        [
            "doctor" => "Dr. Priya Sharma",
            "date" => date("Y-m-d"),
            "time" => "10:00:00",
            "reason" => "Quarterly wellness review & seasonal allergy consultation",
            "status" => "confirmed"
        ],
        [
            "doctor" => "Dr. Priya Sharma",
            "date" => date("Y-m-d"),
            "time" => "11:30:00",
            "reason" => "Viral fever and acute throat irritation follow-up",
            "status" => "pending"
        ],
        [
            "doctor" => "Dr. Priya Sharma",
            "date" => "2026-07-12",
            "time" => "09:00:00",
            "reason" => "General routine health checkup",
            "status" => "completed"
        ],
        // Dr. Arun Kumar (Cardiologist)
        [
            "doctor" => "Dr. Arun Kumar",
            "date" => date("Y-m-d"),
            "time" => "09:30:00",
            "reason" => "Preventive cardiac screening and ECG evaluation",
            "status" => "confirmed"
        ],
        [
            "doctor" => "Dr. Arun Kumar",
            "date" => date("Y-m-d"),
            "time" => "14:00:00",
            "reason" => "Hypertensive blood pressure review & Holter telemetry",
            "status" => "pending"
        ],
        // Dr. Sneha R (Dermatologist)
        [
            "doctor" => "Dr. Sneha R",
            "date" => date("Y-m-d"),
            "time" => "10:00:00",
            "reason" => "Contact dermatitis and skin allergy follow-up",
            "status" => "confirmed"
        ],
        [
            "doctor" => "Dr. Sneha R",
            "date" => date("Y-m-d"),
            "time" => "15:00:00",
            "reason" => "Cystic acne and skin barrier evaluation",
            "status" => "pending"
        ],
        // Dr. Rajesh Menon (Orthopedic Surgeon)
        [
            "doctor" => "Dr. Rajesh Menon",
            "date" => date("Y-m-d"),
            "time" => "09:00:00",
            "reason" => "Right ankle sprain & joint mobility evaluation",
            "status" => "confirmed"
        ],
        [
            "doctor" => "Dr. Rajesh Menon",
            "date" => date("Y-m-d"),
            "time" => "11:00:00",
            "reason" => "Knee osteoarthritis follow-up and physiotherapy plan",
            "status" => "pending"
        ],
        // Dr. Kavitha Nair (Pediatrician)
        [
            "doctor" => "Dr. Kavitha Nair",
            "date" => date("Y-m-d"),
            "time" => "09:30:00",
            "reason" => "Pediatric developmental checkup & vaccination booster",
            "status" => "confirmed"
        ],
        [
            "doctor" => "Dr. Kavitha Nair",
            "date" => date("Y-m-d"),
            "time" => "14:00:00",
            "reason" => "Child seasonal bronchitis and wheezing consultation",
            "status" => "pending"
        ],
        // Dr. Suresh Babu (Neurologist)
        [
            "doctor" => "Dr. Suresh Babu",
            "date" => date("Y-m-d"),
            "time" => "10:00:00",
            "reason" => "Chronic migraine prophylaxis and nerve review",
            "status" => "confirmed"
        ],
        [
            "doctor" => "Dr. Suresh Babu",
            "date" => date("Y-m-d"),
            "time" => "15:00:00",
            "reason" => "Epileptic aura & EEG monitoring assessment",
            "status" => "pending"
        ],
        // Dr. Meena Krishnan (Gynecologist)
        [
            "doctor" => "Dr. Meena Krishnan",
            "date" => date("Y-m-d"),
            "time" => "09:15:00",
            "reason" => "Second trimester antenatal routine ultrasound review",
            "status" => "confirmed"
        ],
        [
            "doctor" => "Dr. Meena Krishnan",
            "date" => date("Y-m-d"),
            "time" => "14:00:00",
            "reason" => "PCOS hormonal profile & dietary counselling",
            "status" => "pending"
        ],
        // Dr. Vikram Singh (Psychiatrist)
        [
            "doctor" => "Dr. Vikram Singh",
            "date" => date("Y-m-d"),
            "time" => "10:00:00",
            "reason" => "Generalized anxiety disorder therapy review",
            "status" => "confirmed"
        ],
        [
            "doctor" => "Dr. Vikram Singh",
            "date" => date("Y-m-d"),
            "time" => "15:00:00",
            "reason" => "Insomnia management and cognitive sleep hygiene",
            "status" => "pending"
        ]
    ];

    foreach ($sampleApts as $apt) {
        $dId = $createdDoctorIds[$apt['doctor']] ?? 1;
        $insApt->execute([
            ':pid' => $patientId,
            ':did' => $dId,
            ':date' => $apt['date'],
            ':time' => $apt['time'],
            ':reason' => $apt['reason'],
            ':status' => $apt['status']
        ]);
    }

    // 5. Sample Medical Records
    $insRec = $db->prepare("INSERT INTO medical_records (patient_id, doctor_id, visit_date, diagnosis, symptoms, treatment, blood_pressure, heart_rate, temperature, weight, notes)
                            VALUES (:pid, :did, :date, :diag, :sym, :treat, :bp, :hr, :temp, :wt, :notes)");

    $rec1DoctorId = $createdDoctorIds["Dr. Sneha R"] ?? 3;
    $insRec->execute([
        ':pid' => $patientId,
        ':did' => $rec1DoctorId,
        ':date' => '2026-08-20',
        ':diag' => 'Subacute Contact Dermatitis (Forearms)',
        ':sym' => 'Mild erythema, pruritus after handling cleaning solvent.',
        ':treat' => 'Topical corticosteroid lotion for 10 days, oral antihistamine at bedtime.',
        ':bp' => '120/80',
        ':hr' => 74,
        ':temp' => 98.4,
        ':wt' => 71.0,
        ':notes' => 'Follow up in 2 weeks if symptoms persist.'
    ]);
    $rec1Id = (int)$db->lastInsertId();

    $rec2DoctorId = $createdDoctorIds["Dr. Priya Sharma"] ?? 1;
    $insRec->execute([
        ':pid' => $patientId,
        ':did' => $rec2DoctorId,
        ':date' => '2026-07-12',
        ':diag' => 'Acute Viral Pharyngitis with Mild Dehydration',
        ':sym' => 'High fever, sore throat, generalized body ache for 2 days.',
        ':treat' => 'Paracetamol 650mg TDS, warm saline gargles thrice daily, ORS hydration.',
        ':bp' => '118/76',
        ':hr' => 82,
        ':temp' => 100.8,
        ':wt' => 70.5,
        ':notes' => 'Complete recovery achieved within 5 days.'
    ]);
    $rec2Id = (int)$db->lastInsertId();

    // 6. Sample Prescriptions
    $insRx = $db->prepare("INSERT INTO prescriptions (patient_id, doctor_id, medical_record_id, medicine_name, dosage, frequency, duration, instructions, prescribed_date)
                           VALUES (:pid, :did, :mid, :med, :dose, :freq, :dur, :inst, :pdate)");

    $insRx->execute([
        ':pid' => $patientId,
        ':did' => $rec1DoctorId,
        ':mid' => $rec1Id,
        ':med' => 'Mometasone Furoate 0.1% Cream',
        ':dose' => 'Apply thin film',
        ':freq' => 'Twice daily',
        ':dur' => '10 Days',
        ':inst' => 'External use only. Avoid contact with eyes.',
        ':pdate' => '2026-08-20'
    ]);

    $insRx->execute([
        ':pid' => $patientId,
        ':did' => $rec1DoctorId,
        ':mid' => $rec1Id,
        ':med' => 'Levocetirizine 5mg Tablets',
        ':dose' => '1 Tablet',
        ':freq' => 'Once at bedtime',
        ':dur' => '7 Days',
        ':inst' => 'May cause mild drowsiness.',
        ':pdate' => '2026-08-20'
    ]);

    $insRx->execute([
        ':pid' => $patientId,
        ':did' => $rec2DoctorId,
        ':mid' => $rec2Id,
        ':med' => 'Paracetamol 650mg',
        ':dose' => '1 Tablet',
        ':freq' => 'Thrice daily after food',
        ':dur' => '5 Days',
        ':inst' => 'Take when temperature exceeds 99.5 F.',
        ':pdate' => '2026-07-12'
    ]);

    $db->commit();

    sendResponse(true, "Database successfully seeded with realistic healthcare data!", [
        "admin" => [
            "email" => "admin@healthcare.com",
            "password" => "admin123",
            "role" => "admin"
        ],
        "patient" => [
            "email" => "rahul.sharma@example.com",
            "password" => "password123",
            "role" => "patient"
        ],
        "doctors" => [
            "email" => "priya.sharma@healthcare.com",
            "password" => "doctor123",
            "role" => "doctor"
        ],
        "doctors_count" => count($doctorsData),
        "appointments_count" => count($sampleApts),
        "medical_records_count" => 2,
        "prescriptions_count" => 3
    ], 201);

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log("Seeding error: " . $e->getMessage());
    sendResponse(false, "Seeding failed: " . $e->getMessage(), null, 500);
}
