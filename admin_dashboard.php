<?php
session_start();
require_once 'db_connect.php';

// Kiểm tra quyền Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

// 1. Truy vấn thống kê Overview (Data thật từ DB)
$stats = $pdo->query("
    SELECT 
        (SELECT COUNT(*) FROM Doctors WHERE do_is_active = 1) as total_doctors,
        (SELECT COUNT(*) FROM Patients) as total_patients,
        (SELECT COUNT(*) FROM Appointments WHERE DATE(ap_appointment_datetime) = CURDATE()) as today_appointments,
        (SELECT COUNT(*) FROM Appointments WHERE ap_status = 'Pending') as pending_requests
")->fetch();

// 2. Truy vấn Today's Schedule (Lịch khám hôm nay cho Admin)
$schedule_stmt = $pdo->query("
    SELECT ap.ap_appointment_datetime, p.pa_first_name, p.pa_last_name, 
           d.do_first_name as d_first, d.do_last_name as d_last, ap.ap_status
    FROM Appointments ap
    JOIN Patients p ON ap.ap_patient_id = p.pa_patient_id
    JOIN Doctors d ON ap.ap_doctor_id = d.do_doctor_id
    WHERE DATE(ap.ap_appointment_datetime) = CURDATE()
    ORDER BY ap.ap_appointment_datetime ASC LIMIT 5
");
$schedules = $schedule_stmt->fetchAll();

// 3. Truy vấn Consultation Hub (Các yêu cầu khẩn cấp hoặc câu hỏi chưa trả lời)
$hubs = $pdo->query("
    SELECT qt_question_content, qt_created_at, p.pa_first_name, p.pa_last_name 
    FROM Questions q
    JOIN Patients p ON q.qt_patient_id = p.pa_patient_id
    WHERE qt_is_answered = FALSE
    LIMIT 2
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Vinmec</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-800">

    <?php include 'header_admin.php'; ?>

    <main class="max-w-7xl mx-auto p-8 space-y-8">
        <div>
            <h2 class="text-2xl font-bold">Hospital Overview</h2>
            <p class="text-sm text-slate-500"><?= date('l, M d, Y') ?> • Clinical Management Portal</p>
        </div>
        
        <div class="grid grid-cols-4 gap-6">
            <div class="bg-white p-6 rounded-xl border shadow-sm">
                <p class="text-slate-400 text-xs font-bold uppercase">Total Active Doctors</p>
                <p class="text-3xl font-bold mt-2"><?= $stats['total_doctors'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl border shadow-sm">
                <p class="text-slate-400 text-xs font-bold uppercase">Total Registered Patients</p>
                <p class="text-3xl font-bold mt-2"><?= $stats['total_patients'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl border shadow-sm">
                <p class="text-slate-400 text-xs font-bold uppercase">Appointments Today</p>
                <p class="text-3xl font-bold mt-2"><?= $stats['today_appointments'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl border shadow-sm">
                <a href="pending_requests.php" class="text-slate-400 text-xs font-bold uppercase">Pending Requests</a>
                <p class="text-3xl font-bold mt-2"><?= $stats['pending_requests'] ?></p>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl border shadow-sm">
            <div class="flex justify-between mb-4">
                <h3 class="font-bold">Today's Schedule & Navigation</h3>
                <a href="#" class="text-[#0A5B94] font-bold text-sm">View All &rarr;</a>
            </div>
            <table class="w-full text-left">
                <thead>
                    <tr class="text-slate-400 text-xs border-b">
                        <th class="pb-4 uppercase">Time</th>
                        <th class="pb-4 uppercase">Patient</th>
                        <th class="pb-4 uppercase">Doctor Assigned</th>
                        <th class="pb-4 uppercase">Status</th>
                        <th class="pb-4 uppercase">Action</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    <?php foreach($schedules as $s): ?>
                    <tr class="border-b">
                        <td class="py-4"><?= date('H:i A', strtotime($s['ap_appointment_datetime'])) ?></td>
                        <td class="py-4 font-bold"><?= $s['pa_first_name'].' '.$s['pa_last_name'] ?></td>
                        <td class="py-4"><?= 'Dr. '.$s['d_last'] ?></td>
                        <td class="py-4">
                            <span class="px-2 py-1 rounded bg-slate-100 text-xs uppercase font-bold"><?= $s['ap_status'] ?></span>
                        </td>
                        <td class="py-4"><a href="#" class="text-[#0A5B94] font-bold">View</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="bg-white p-6 rounded-xl border shadow-sm">
            <h3 class="font-bold mb-4">Consultation Hub</h3>
            <?php foreach($hubs as $hub): ?>
            <div class="border-l-4 border-red-500 bg-slate-50 p-4 mb-4 rounded-r-lg">
                <p class="font-bold text-sm"><?= htmlspecialchars($hub['qt_question_content']) ?></p>
                <p class="text-xs text-slate-500 mt-1">Patient: <?= $hub['pa_first_name'].' '.$hub['pa_last_name'] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </main>
</body>
</html>