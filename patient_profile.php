<?php
session_start();
require_once 'db_connect.php';

$app_id = $_GET['app_id'] ?? 0;

// 1. Lấy thông tin chi tiết bệnh nhân, lịch hẹn và bác sĩ
$stmt = $pdo->prepare("
    SELECT ap.*, p.*, d.do_first_name, d.do_last_name 
    FROM Appointments ap 
    JOIN Patients p ON ap.ap_patient_id = p.pa_patient_id 
    JOIN Doctors d ON ap.ap_doctor_id = d.do_doctor_id
    WHERE ap.ap_appointment_id = ?
");
$stmt->execute([$app_id]);
$patient = $stmt->fetch();

if (!$patient) die("Appointment not found!");

// 2. Lấy lịch sử khám (Medical History)
$history_stmt = $pdo->prepare("
    SELECT hr.*, d.do_first_name, d.do_last_name 
    FROM Health_Records hr 
    JOIN Doctors d ON hr.hr_doctor_id = d.do_doctor_id 
    WHERE hr.hr_patient_id = ? ORDER BY hr.hr_visit_date DESC
");
$history_stmt->execute([$patient['pa_patient_id']]);
$histories = $history_stmt->fetchAll();

// Tính tuổi
$age = (new DateTime())->diff(new DateTime($patient['pa_dob']))->y;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patient Profile - Vinmec</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-800">
    <?php include 'header.php'; ?>

    <main class="max-w-7xl mx-auto p-8">
        <div class="bg-white p-8 rounded-2xl border mb-6 flex justify-between items-center shadow-sm">
            <div class="flex items-center gap-6">
                <div class="w-20 h-20 bg-blue-100 rounded-full flex items-center justify-center text-3xl font-bold text-[#0A5B94]">
                    <?= substr($patient['pa_first_name'], 0, 1) ?>
                </div>
                <div>
                    <h2 class="text-3xl font-bold"><?= htmlspecialchars($patient['pa_first_name'] . ' ' . $patient['pa_last_name']) ?></h2>
                    <div class="flex gap-4 text-slate-500 mt-2">
                        <span><i class="fa-solid fa-cake-candles mr-2"></i><?= $age ?> yrs</span>
                        <span><i class="fa-solid fa-venus-mars mr-2"></i><?= $patient['pa_gender'] ?></span>
                        <span><i class="fa-solid fa-droplet mr-2"></i><?= $patient['pa_blood_type'] ?></span>
                    </div>
                </div>
            </div>
            <div class="flex gap-3">
                <?php if ($patient['ap_status'] !== 'Completed'): ?>
                    <a href="consultation_details.php?app_id=<?= $app_id ?>" class="bg-[#0A5B94] text-white px-6 py-3 rounded-xl font-bold hover:bg-[#084b7a]">
                        <i class="fa-solid fa-play mr-2"></i>Start Consultation
                    </a>
                <?php endif; ?>
                <button class="border px-6 py-3 rounded-xl font-bold hover:bg-slate-50"><i class="fa-solid fa-file-medical mr-2"></i>Full Record</button>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-8">
            <div class="col-span-2 space-y-6">
                <div class="bg-white p-6 rounded-2xl border shadow-sm">
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-2">Reason for visit</p>
                    <h3 class="text-lg font-bold"><?= htmlspecialchars($patient['ap_symptoms_notes']) ?></h3>
                    <span class="inline-block mt-4 bg-emerald-100 text-emerald-700 px-4 py-2 rounded-full text-sm font-bold">Ready for Consultation</span>
                </div>

                <div class="grid grid-cols-3 gap-6">
                    <div class="bg-white p-6 rounded-2xl border shadow-sm">
                        <p class="text-xs text-slate-400">Height</p>
                        <p class="text-2xl font-bold"><?= $patient['pa_height'] ?> <span class="text-sm font-normal text-slate-500">cm</span></p>
                    </div>
                    <div class="bg-white p-6 rounded-2xl border shadow-sm">
                        <p class="text-xs text-slate-400">Weight</p>
                        <p class="text-2xl font-bold"><?= $patient['pa_weight'] ?> <span class="text-sm font-normal text-slate-500">kg</span></p>
                    </div>
                    <div class="bg-white p-6 rounded-2xl border shadow-sm">
                        <p class="text-xs text-slate-400">Blood Type</p>
                        <p class="text-2xl font-bold text-[#0A5B94]"><?= $patient['pa_blood_type'] ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white p-8 rounded-2xl border shadow-sm">
                <h3 class="font-bold mb-6"><i class="fa-solid fa-clock-rotate-left mr-2"></i>Medical History</h3>
                <div class="space-y-8 relative border-l-2 border-slate-100 ml-2 pl-6">
                    <?php foreach($histories as $h): ?>
                    <div class="relative">
                        <div class="absolute -left-[33px] w-4 h-4 bg-[#0A5B94] rounded-full border-4 border-white"></div>
                        <p class="text-[10px] text-slate-400 font-bold uppercase"><?= date('M d, Y', strtotime($h['hr_visit_date'])) ?></p>
                        <p class="font-bold text-sm mt-1"><?= htmlspecialchars($h['hr_diagnosis_summary']) ?></p>
                        <p class="text-xs text-slate-500 italic">Doctor: <?= htmlspecialchars($h['do_first_name'] . ' ' . $h['do_last_name']) ?></p>
                        <p class="text-xs mt-2 bg-slate-50 p-2 rounded border italic">"<?= htmlspecialchars($h['hr_notes'] ?? 'No additional notes') ?>"</p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>
</body>
</html>