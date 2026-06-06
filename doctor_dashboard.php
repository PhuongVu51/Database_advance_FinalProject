<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Doctor') {
    header("Location: login.php");
    exit;
}

$doctor_id = $_SESSION['user_id'];

// Lấy thông tin bác sĩ hiện tại từ session
// Dùng để hiển thị tên, bằng cấp, chuyên khoa của bác sĩ trên giao diện
$doc_stmt = $pdo->prepare("SELECT * FROM Doctors WHERE do_doctor_id = ?");
$doc_stmt->execute([$doctor_id]);
$doctor = $doc_stmt->fetch();

// Lấy thống kê (các con số trên card)
// - new_app: Đếm appointment có status = 'Pending' (chờ xác nhận)
// - remaining_app: Đếm appointment có status = 'Confirmed' (đã xác nhận, chưa khám)
// - unread_msg: Đếm question chưa được trả lời (qt_is_answered = FALSE)
$stats_query = "
    SELECT 
        (SELECT COUNT(*) FROM Appointments WHERE ap_doctor_id = ? AND ap_status = 'Pending') as new_app,
        (SELECT COUNT(*) FROM Appointments WHERE ap_doctor_id = ? AND ap_status = 'Confirmed') as remaining_app,
        (SELECT COUNT(*) FROM Questions WHERE qt_doctor_id = ? AND qt_is_answered = FALSE) as unread_msg
";
$stmt = $pdo->prepare($stats_query);
$stmt->execute([$doctor_id, $doctor_id, $doctor_id]);
$stats = $stmt->fetch();

// Lấy danh sách "Consultation Hub" (5 appointment gần nhất chưa hoàn thành)
// ap.* = từ bảng Appointments, p.* = từ bảng Patients
// JOIN: Kết nối Appointments với Patients để lấy tên, SĐT bệnh nhân
// WHERE ap_status IN ('Pending', 'Confirmed') = Chỉ lấy những ca chưa khám/đang chờ
// LIMIT 5 = Chỉ lấy 5 ca gần nhất
$hub_stmt = $pdo->prepare("
    SELECT ap.ap_appointment_id, ap.ap_status, ap.ap_symptoms_notes, p.pa_first_name, p.pa_last_name, p.pa_phone_number 
    FROM Appointments ap 
    JOIN Patients p ON ap.ap_patient_id = p.pa_patient_id 
    WHERE ap.ap_doctor_id = ? AND ap.ap_status IN ('Pending', 'Confirmed')
    LIMIT 5
");
$hub_stmt->execute([$doctor_id]);
$hubs = $hub_stmt->fetchAll();

// Lấy lịch khám hôm nay của bác sĩ
// DATE(ap.ap_appointment_datetime) = CURDATE() = Lọc chỉ appointment của hôm nay
// ORDER BY ap.ap_appointment_datetime ASC = Sắp xếp từ sớm đến muộn
// Dùng để hiển thị "Today's Schedule" trên giao diện
$today_schedule_query = "
    SELECT ap.ap_appointment_datetime, ap.ap_status, p.pa_first_name, p.pa_last_name 
    FROM Appointments ap 
    JOIN Patients p ON ap.ap_patient_id = p.pa_patient_id 
    WHERE ap.ap_doctor_id = ? AND DATE(ap.ap_appointment_datetime) = CURDATE()
    ORDER BY ap.ap_appointment_datetime ASC
";
$schedule_stmt = $pdo->prepare($today_schedule_query);
$schedule_stmt->execute([$doctor_id]);
$schedules = $schedule_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Doctor Dashboard - Vinmec</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-800">

    <?php include 'header.php'; ?>

    <main class="max-w-7xl mx-auto p-8 space-y-8">
        <div class="flex justify-between items-center">
            <h2 class="text-3xl font-bold">Daily Overview</h2>
            <div class="text-sm text-slate-500"><i class="fa-regular fa-calendar mr-2"></i> <?= date('l, M d, Y') ?></div>
        </div>

        <div class="grid grid-cols-4 gap-6">
            <div class="bg-white p-6 rounded-xl border flex items-center gap-4 shadow-sm">
                <div class="bg-emerald-100 text-emerald-600 p-4 rounded-lg"><i class="fa-solid fa-plus"></i></div>
                <div><p class="text-xs text-slate-400">New Appointments</p><p class="text-xl font-bold"><?= $stats['new_app'] ?></p></div>
            </div>
            <div class="bg-white p-6 rounded-xl border flex items-center gap-4 shadow-sm">
                <div class="bg-blue-100 text-blue-600 p-4 rounded-lg"><i class="fa-regular fa-calendar-check"></i></div>
                <div><p class="text-xs text-slate-400">Remaining</p><p class="text-xl font-bold"><?= $stats['remaining_app'] ?></p></div>
            </div>
            <div class="bg-white p-6 rounded-xl border flex items-center gap-4 shadow-sm">
                <div class="bg-teal-100 text-teal-600 p-4 rounded-lg"><i class="fa-regular fa-envelope"></i></div>
                <div><p class="text-xs text-slate-400">Unread Messages</p><p class="text-xl font-bold"><?= $stats['unread_msg'] ?></p></div>
            </div>
            <div class="bg-white p-6 rounded-xl border flex items-center gap-4 shadow-sm">
                <div class="bg-amber-100 text-amber-600 p-4 rounded-lg"><i class="fa-solid fa-flask"></i></div>
                <div><p class="text-xs text-slate-400">Pending Lab Results</p><p class="text-xl font-bold">0</p></div>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-8">
            <div class="col-span-2 bg-[#0A5B94] rounded-2xl p-8 text-white">
                <p class="text-sm text-blue-200 mb-2 uppercase tracking-widest"><i class="fa-solid fa-circle mr-2 text-emerald-400"></i>Active Consultation</p>
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center text-[#0A5B94] text-2xl font-bold">
                        <?= substr($doctor['do_first_name'], 0, 1) ?>
                    </div>
                    <div>
                        <h3 class="text-2xl font-bold"><?= htmlspecialchars($doctor['do_degree'] . '. ' . $doctor['do_first_name'] . ' ' . $doctor['do_last_name']) ?></h3>
                        <p class="text-blue-100">ID: VN-<?= $doctor['do_doctor_id'] ?> • <?= htmlspecialchars($doctor['do_qualifications']) ?></p>
                    </div>
                </div>
                <div class="mt-6 flex gap-4">
                    <button class="bg-white/20 px-6 py-3 rounded-lg font-bold hover:bg-white/30 transition"><i class="fa-solid fa-pen mr-2"></i>Start Clinical Note</button>
                    <button class="bg-white/20 px-6 py-3 rounded-lg font-bold hover:bg-white/30 transition"><i class="fa-solid fa-clock-rotate-left mr-2"></i>View Full History</button>
                </div>
            </div>

            <div class="bg-white p-8 rounded-2xl border shadow-sm">
                <h3 class="font-bold mb-4">Quick Actions</h3>
                <div class="space-y-3">
                    <button class="w-full text-left p-4 border rounded-xl hover:bg-slate-50 transition"><i class="fa-solid fa-file-prescription mr-3 text-slate-400"></i>Write Prescription</button>
                    <button class="w-full text-left p-4 border rounded-xl hover:bg-slate-50 transition"><i class="fa-solid fa-microscope mr-3 text-slate-400"></i>Order Lab Test</button>
                    <button class="w-full text-left p-4 border rounded-xl hover:bg-slate-50 transition"><i class="fa-solid fa-user-doctor mr-3 text-slate-400"></i>Refer to Specialist</button>
                </div>
            </div>
        </div>

        <div class="bg-white p-8 rounded-2xl border shadow-sm">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-lg font-bold">Consultation Hub</h3>
                <a href="appointments.php" class="text-[#0A5B94] font-bold">View All &rarr;</a>
            </div>
            <div class="space-y-4">
                <?php foreach($hubs as $hub): ?>
                    <div class="p-4 border rounded-xl flex items-center justify-between hover:bg-slate-50 transition cursor-pointer">
                        <p><i class="fa-solid fa-user-clock mr-3 text-slate-400"></i><b>Patient:</b> <?= htmlspecialchars($hub['pa_first_name'] . ' ' . $hub['pa_last_name']) ?> <span class="text-slate-400 ml-2">| Status: <?= $hub['ap_status'] ?></span></p>
                        <a href="consultation_details.php?app_id=<?= $hub['ap_appointment_id'] ?>" class="text-xs bg-[#0A5B94] text-white px-3 py-1 rounded">View</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="bg-white p-8 rounded-2xl border shadow-sm">
    <div class="flex justify-between items-center mb-10">
        <h3 class="text-xl font-bold text-slate-800">Today's Schedule</h3>
        <div class="flex gap-4 text-xs">
            <div class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-emerald-400"></span> Completed</div>
            <div class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-[#0A5B94]"></span> In Progress</div>
            <div class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-slate-300"></span> Upcoming</div>
        </div>
    </div>

    <div class="relative flex items-center justify-between">
        <div class="absolute top-0 left-0 w-full h-0.5 bg-slate-100 mt-2.5"></div>
        
        <?php if (count($schedules) > 0): ?>
            <?php foreach ($schedules as $sch): 
                $time = date('h:i A', strtotime($sch['ap_appointment_datetime']));
                // Phân loại màu theo trạng thái từ DB
                $status_color = 'bg-slate-300'; // Mặc định Upcoming
                if ($sch['ap_status'] == 'Completed') $status_color = 'bg-emerald-400';
                elseif ($sch['ap_status'] == 'Checked-In') $status_color = 'bg-[#0A5B94]';
            ?>
                <div class="relative z-10 flex flex-col items-center">
                    <div class="w-5 h-5 rounded-full border-4 border-white <?= $status_color ?> shadow-md"></div>
                    <p class="text-xs font-bold mt-4"><?= $time ?></p>
                    <p class="text-sm font-bold text-slate-800"><?= htmlspecialchars($sch['pa_first_name'] . ' ' . $sch['pa_last_name']) ?></p>
                    <p class="text-[10px] text-slate-400 uppercase tracking-wide font-semibold"><?= $sch['ap_status'] ?></p>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="w-full text-center py-8">
                <p class="text-slate-400 text-sm"><i class="fa-regular fa-calendar-xmark mr-2"></i>No appointments today</p>
            </div>
        <?php endif; ?>

        <div class="relative z-10 flex flex-col items-center">
            <a href="appointments.php" class="w-12 h-12 rounded-lg border-2 border-dashed border-slate-300 flex items-center justify-center text-slate-400 hover:bg-slate-50 transition">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </a>
            <p class="text-[10px] font-bold mt-1 uppercase text-slate-400">View All (12)</p>
        </div>
    </div>
</div>
    </main>

    <div id="infoModal" class="fixed inset-0 bg-black/50 hidden flex items-center justify-center p-4">
        <div class="bg-white p-8 rounded-2xl w-96 shadow-2xl">
            <h3 id="modalTitle" class="text-xl font-bold mb-4">Patient Info</h3>
            <div id="modalBody" class="space-y-2 text-sm"></div>
            <button onclick="closeModal()" class="mt-6 w-full bg-slate-100 hover:bg-slate-200 py-2 rounded-xl font-bold">Close</button>
        </div>
    </div>

    <script>
        function openModal(name, phone, note) {
            document.getElementById('modalTitle').innerText = "Patient: " + name;
            document.getElementById('modalBody').innerHTML = `<p><b>Phone:</b> ${phone}</p><p><b>Notes:</b> ${note}</p>`;
            document.getElementById('infoModal').classList.remove('hidden');
        }
        function closeModal() { document.getElementById('infoModal').classList.add('hidden'); }
    </script>
</body>
</html>