<?php
session_start();
require_once 'db_connect.php';

// Kiểm tra quyền Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

// 1. Lấy số liệu thống kê
$stats = $pdo->query("SELECT 
    (SELECT COUNT(*) FROM Appointments WHERE DATE(ap_appointment_datetime) = CURDATE()) as total_today,
    (SELECT COUNT(*) FROM Appointments WHERE ap_status = 'Pending') as pending_count,
    (SELECT COUNT(*) FROM Appointments WHERE ap_status = 'Confirmed') as confirmed_count
")->fetch();

// 2. Lấy yêu cầu mới (Pending Requests)
$requests = $pdo->query("SELECT ap.*, p.pa_first_name, p.pa_last_name, p.pa_dob, p.pa_gender 
    FROM Appointments ap 
    JOIN Patients p ON ap.ap_patient_id = p.pa_patient_id 
    WHERE ap.ap_status = 'Pending' LIMIT 5")->fetchAll();

// 3. Lấy lịch trình hôm nay
$today_schedules = $pdo->query("SELECT ap.*, p.pa_first_name, p.pa_last_name, d.do_first_name, d.do_last_name 
    FROM Appointments ap 
    JOIN Patients p ON ap.ap_patient_id = p.pa_patient_id 
    JOIN Doctors d ON ap.ap_doctor_id = d.do_doctor_id
    WHERE DATE(ap.ap_appointment_datetime) = CURDATE() ORDER BY ap.ap_appointment_datetime ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Appointment Management - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-50">
    <?php include 'header_admin.php'; ?>

    <main class="max-w-7xl mx-auto p-8">
        <h1 class="text-3xl font-bold text-slate-800 mb-6">Appointment Management</h1>
        
        <div class="grid grid-cols-3 gap-6 mb-8">
            <div class="bg-white p-6 rounded-2xl border shadow-sm">
                <p class="text-slate-400 text-sm font-bold">Total Today</p>
                <p class="text-3xl font-bold text-[#0A5B94]"><?= $stats['total_today'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-2xl border shadow-sm">
                <p class="text-slate-400 text-sm font-bold">Pending Requests</p>
                <p class="text-3xl font-bold text-amber-500"><?= $stats['pending_count'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-2xl border shadow-sm">
                <p class="text-slate-400 text-sm font-bold">Confirmed</p>
                <p class="text-3xl font-bold text-emerald-500"><?= $stats['confirmed_count'] ?></p>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border mb-8">
            <div class="flex justify-between mb-4">
                <h3 class="font-bold text-lg"><i class="fa-solid fa-envelope mr-2"></i> Incoming Appointment Requests</h3>
                <a href="#" class="text-[#0A5B94] text-sm font-bold">View All Requests &rarr;</a>
            </div>
            <?php foreach($requests as $req): ?>
            <div class="flex items-center justify-between border-b py-4">
                <div>
                    <p class="font-bold"><?= $req['pa_first_name'] . ' ' . $req['pa_last_name'] ?></p>
                    <p class="text-xs text-slate-500"><?= $req['ap_symptoms_notes'] ?></p>
                </div>
                <div class="space-x-2">
                    <button class="border px-4 py-2 rounded-lg text-sm font-bold">Contact</button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="bg-white p-6 rounded-2xl border">
            <h3 class="font-bold text-lg mb-4"><i class="fa-solid fa-calendar-days mr-2"></i> Today's Schedule</h3>
            <table class="w-full text-left">
                <thead><tr class="text-slate-400 text-xs uppercase border-b"><th class="pb-3">Time</th><th>Patient</th><th>Doctor</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach($today_schedules as $s): ?>
                    <tr class="border-b last:border-0">
                        <td class="py-4 font-bold"><?= date('H:i A', strtotime($s['ap_appointment_datetime'])) ?></td>
                        <td class="py-4"><?= $s['pa_first_name'] . ' ' . $s['pa_last_name'] ?></td>
                        <td class="py-4">Dr. <?= $s['do_last_name'] ?></td>
                        <td class="py-4"><span class="px-2 py-1 rounded-full bg-slate-100 text-xs"><?= $s['ap_status'] ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>