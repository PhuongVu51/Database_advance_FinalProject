<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Doctor') {
    header("Location: login.php");
    exit;
}

$doctor_id = $_SESSION['user_id'];

// 1. Truy vấn lịch gần nhất (Upcoming) cho Big Card
$upcoming_stmt = $pdo->prepare("
    SELECT ap.*, p.pa_first_name, p.pa_last_name, s.sv_service_name 
    FROM Appointments ap 
    JOIN Patients p ON ap.ap_patient_id = p.pa_patient_id 
    LEFT JOIN Services s ON ap.ap_service_id = s.sv_service_id
    WHERE ap.ap_doctor_id = ? AND ap.ap_status IN ('Pending', 'Confirmed')
    AND ap.ap_appointment_datetime >= NOW()
    ORDER BY ap.ap_appointment_datetime ASC LIMIT 1
");
$upcoming_stmt->execute([$doctor_id]);
$upcoming = $upcoming_stmt->fetch();

// 2. Truy vấn TẤT CẢ lịch hẹn cho bảng
$stmt = $pdo->prepare("
    SELECT ap.*, p.pa_first_name, p.pa_last_name, s.sv_service_name 
    FROM Appointments ap 
    JOIN Patients p ON ap.ap_patient_id = p.pa_patient_id 
    LEFT JOIN Services s ON ap.ap_service_id = s.sv_service_id
    WHERE ap.ap_doctor_id = ?
    ORDER BY ap.ap_appointment_datetime ASC
");
$stmt->execute([$doctor_id]);
$all_appointments = $stmt->fetchAll();

// Hàm màu sắc
function getStatusStyle($status) {
    switch($status) {
        case 'Confirmed': return 'bg-emerald-100 text-emerald-700'; // Hiện là IN QUEUE
        case 'Pending': return 'bg-blue-100 text-blue-700';       // Hiện là SCHEDULED
        case 'Completed': return 'bg-gray-100 text-gray-500';     // Hiện là COMPLETED
        default: return 'bg-slate-100 text-slate-600';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Daily Appointments - Vinmec</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-800">
    <?php include 'header.php'; ?>

    <main class="max-w-7xl mx-auto p-8">
        <h2 class="text-3xl font-bold mb-6">Daily Appointments</h2>
        
        <?php if ($upcoming): ?>
        <div class="bg-[#0A5B94] text-white p-8 rounded-2xl mb-8 flex justify-between items-center shadow-lg">
            <div class="flex items-center gap-6">
                <div class="w-16 h-16 bg-white/20 rounded-full flex items-center justify-center text-2xl font-bold">
                    <?= substr($upcoming['pa_first_name'], 0, 1) ?>
                </div>
                <div>
                    <p class="text-emerald-300 font-bold uppercase text-xs mb-1 tracking-widest">Upcoming Appointment</p>
                    <h3 class="text-2xl font-bold"><?= htmlspecialchars($upcoming['pa_first_name'] . ' ' . $upcoming['pa_last_name']) ?></h3>
                    <p class="text-blue-100 text-sm"><?= htmlspecialchars($upcoming['sv_service_name'] ?? 'Consultation') ?></p>
                    <p class="text-xs mt-2 opacity-80"><i class="fa-regular fa-clock mr-1"></i> <?= date('h:i A', strtotime($upcoming['ap_appointment_datetime'])) ?></p>
                </div>
            </div>
            <a href="consultation_details.php?app_id=<?= $upcoming['ap_appointment_id'] ?>" 
               class="bg-white text-[#0A5B94] px-6 py-3 rounded-xl font-bold hover:bg-blue-50 transition shadow-md">
               <i class="fa-solid fa-play mr-2"></i>Start Consultation
            </a>
        </div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl border shadow-sm p-6">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="text-slate-400 text-sm border-b">
                        <th class="p-6">PATIENT</th>
                        <th class="p-6">TIME</th>
                        <th class="p-6">TYPE</th>
                        <th class="p-6">STATUS</th>
                        <th class="p-6">ACTIONS</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    <?php foreach($all_appointments as $ap): ?>
                    <tr class="border-b last:border-0 hover:bg-slate-50">
                        <td class="p-6 font-bold">
                            <?= htmlspecialchars($ap['pa_first_name'] . ' ' . $ap['pa_last_name']) ?>
                            <p class="text-slate-400 font-normal text-xs">ID: #VN-<?= $ap['ap_patient_id'] ?></p>
                        </td>
                        <td class="p-6"><?= date('h:i A', strtotime($ap['ap_appointment_datetime'])) ?></td>
                        <td class="p-6"><?= htmlspecialchars($ap['sv_service_name'] ?? 'General') ?></td>
                        <td class="p-6">
                            <span class="px-3 py-1 rounded-full <?= getStatusStyle($ap['ap_status']) ?> uppercase text-[10px] font-bold tracking-wider">
                                <?= $ap['ap_status'] == 'Confirmed' ? 'IN QUEUE' : ($ap['ap_status'] == 'Pending' ? 'SCHEDULED' : strtoupper($ap['ap_status'])) ?>
                            </span>
                        </td>
                        <td class="p-6">
                            <a href="patient_profile.php?app_id=<?= $ap['ap_appointment_id'] ?>" class="text-[#0A5B94] font-bold hover:underline">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>