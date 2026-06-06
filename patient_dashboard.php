<?php
// patient_dashboard.php
session_start();
require_once 'db_connect.php';

// Kiểm tra bảo mật: Nếu chưa đăng nhập hoặc không phải vai trò Patient thì đá về trang login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Patient') {
    header("Location: login.php");
    exit;
}

$patient_id = $_SESSION['user_id'];
$patient_name = $_SESSION['name'];

// =========================================================================
// Lấy appointment sắp tới của bệnh nhân (kết hợp 5 bảng)
// =========================================================================
// Mục đích: Hiển thị lịch khám gần nhất của bệnh nhân với thông tin đầy đủ
// Các JOIN được dùng:
//   - INNER JOIN Doctors: Lấy thông tin bác sĩ (tên, bằng cấp)
//   - INNER JOIN Specializations: Lấy tên chuyên khoa
//   - INNER JOIN Hospitals: Lấy tên, địa chỉ bệnh viện
//   - LEFT JOIN Payments: Lấy thông tin thanh toán (nếu có)
//     * LEFT JOIN vì có thể appointment chưa có payment
// WHERE:
//   - ap.ap_patient_id = ? : Chỉ lấy appointment của bệnh nhân hiện tại
//   - ap_status IN ('Pending', 'Confirmed', 'Checked-In') : Bỏ appointment đã khám xong
// ORDER BY & LIMIT: Sắp xếp sớm đến muộn, chỉ lấy 1 ca gần nhất
$appointment_query = "
    SELECT 
        ap.ap_appointment_id AS appointment_id,
        ap.ap_appointment_datetime AS appointment_datetime,  -- Ngày giờ khám
        ap.ap_status AS status,                              -- Trạng thái (Pending/Confirmed/Checked-In)
        ap.ap_symptoms_notes AS symptoms_notes,              -- Ghi chú triệu chứng
        ap.ap_qr_code_token AS qr_token,                     -- Mã QR check-in
        do.do_first_name AS doc_first_name,                  -- Tên bác sĩ
        do.do_last_name AS doc_last_name,                    -- Họ bác sĩ
        do.do_degree AS doc_degree,                          -- Bằng cấp (Dr., Prof.)
        sp.sp_spec_name AS spec_name,                        -- Tên chuyên khoa
        hp.hp_name AS hospital_name,                         -- Tên bệnh viện
        hp.hp_address AS hospital_address,                   -- Địa chỉ bệnh viện
        hp.hp_hot_line AS hospital_hotline,                  -- Hotline bệnh viện
        py.py_amount AS payment_amount,                      -- Số tiền thanh toán
        py.py_payment_status AS payment_status,              -- Trạng thái thanh toán
        py.py_invoice_code AS invoice_code                   -- Mã hóa đơn
    FROM Appointments ap
    INNER JOIN Doctors do ON ap.ap_doctor_id = do.do_doctor_id
    INNER JOIN Specializations sp ON do.do_spec_id = sp.sp_spec_id
    INNER JOIN Hospitals hp ON do.do_hospital_id = hp.hp_hospital_id
    LEFT JOIN Payments py ON ap.ap_appointment_id = py.py_appointment_id
    WHERE ap.ap_patient_id = ? 
      AND ap.ap_status IN ('Pending', 'Confirmed', 'Checked-In')
    ORDER BY ap.ap_appointment_datetime ASC
    LIMIT 1
";
$ap_stmt = $pdo->prepare($appointment_query);
$ap_stmt->execute([$patient_id]);  // Thực thi với patient_id từ session
$upcoming_appointment = $ap_stmt->fetch();

// =========================================================================
// Gợi ý 3 bác sĩ ngẫu nhiên từ hệ thống
// =========================================================================
// Mục đích: Hiển thị 3 bác sĩ tiêu biểu để bệnh nhân có thể khám
// INNER JOIN: Lấy bác sĩ cùng với thông tin chuyên khoa
// WHERE d.do_is_active = 1: Chỉ lấy bác sĩ đang hoạt động
// ORDER BY RAND(): Sắp xếp ngẫu nhiên để hiển thị khác nhau mỗi lần
// LIMIT 3: Chỉ lấy 3 bác sĩ
$doctors_query = "
    SELECT 
        d.do_doctor_id AS doctor_id,                     -- ID bác sĩ
        d.do_first_name AS first_name,                   -- Tên bác sĩ
        d.do_last_name AS last_name,                     -- Họ bác sĩ
        d.do_degree AS degree,                           -- Bằng cấp
        d.do_qualifications AS qualifications,           -- Bằng cấp chi tiết
        s.sp_spec_name AS spec_name                      -- Tên chuyên khoa
    FROM Doctors d
    INNER JOIN Specializations s ON d.do_spec_id = s.sp_spec_id
    WHERE d.do_is_active = 1                             -- Chỉ lấy bác sĩ hoạt động
    ORDER BY RAND()                                      -- Sắp xếp ngẫu nhiên
    LIMIT 3                                              -- Chỉ lấy 3 bác sĩ
";
$docs_stmt = $pdo->query($doctors_query);
$recommended_doctors = $docs_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard - Vinmec</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased">

    <?php include 'header.php'; ?>

    <main class="max-w-7xl mx-auto px-6 lg:px-8 py-10 space-y-12">
        
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div class="space-y-1">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700">
                    <i class="fa-solid fa-shield-heart mr-1.5"></i> Welcome back
                </span>
                <h1 class="text-4xl font-bold text-[#0A5B94] tracking-tight">Hello, <?= htmlspecialchars($patient_name) ?></h1>
                <p class="text-slate-500 text-sm">Your health journey is our priority. We've optimized your dashboard with live data records.</p>
            </div>
            <div class="bg-blue-50/70 border border-blue-100 rounded-xl p-4 flex items-center space-x-4 max-w-xs shadow-sm">
                <div class="text-blue-600 text-xl"><i class="fa-regular fa-lightbulb"></i></div>
                <div>
                    <h5 class="text-xs font-bold text-blue-900 uppercase tracking-wide">Daily Tip</h5>
                    <p class="text-xs text-blue-800 mt-0.5">Hydration boosts cognitive focus and cellular healing rates.</p>
                </div>
            </div>
        </div>

        <div class="grid lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-8 space-y-10">
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 space-y-4">
                    <h2 class="text-lg font-bold text-slate-900 tracking-tight">Upcoming Appointment</h2>
                    
                    <?php if ($upcoming_appointment): 
                        $dt = new DateTime($upcoming_appointment['appointment_datetime']);
                        $formatted_date = $dt->format('M d, Y');
                        $formatted_time = $dt->format('h:i A');
                        
                        // Đọc trạng thái hóa đơn
                        $is_paid = ($upcoming_appointment['payment_status'] === 'Paid');
                    ?>
                        <div onclick="openAppointmentModal()" class="bg-slate-50 rounded-xl p-6 grid md:grid-cols-12 gap-6 items-center border border-slate-100 cursor-pointer hover:bg-slate-100/70 transition">
                            <div class="md:col-span-6 flex items-center space-x-4">
                                <div class="w-14 h-14 rounded-full bg-[#0A5B94]/10 flex items-center justify-center text-[#0A5B94] text-2xl">
                                    <i class="fa-solid fa-user-doctor"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-blue-600 uppercase tracking-wider"><?= htmlspecialchars($upcoming_appointment['spec_name']) ?> Specialist</p>
                                    <h4 class="text-lg font-bold text-slate-900 mt-0.5">
                                        <?= htmlspecialchars($upcoming_appointment['doc_degree'] . '. ' . $upcoming_appointment['doc_first_name'] . ' ' . $upcoming_appointment['doc_last_name']) ?>
                                    </h4>
                                    <p class="text-xs text-slate-400 flex items-center mt-1">
                                        <i class="fa-solid fa-location-dot mr-1 text-slate-300"></i> <?= htmlspecialchars($upcoming_appointment['hospital_name']) ?>
                                    </p>

                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold mt-2 <?= $is_paid ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                                        <i class="fa-solid <?= $is_paid ? 'fa-circle-check' : 'fa-circle-exclamation' ?> mr-1"></i>
                                        <?= $is_paid ? 'Paid' : 'Unpaid' ?>
                                    </span>
                                </div>
                            </div>
                            <div class="md:col-span-6 bg-white border border-slate-100 rounded-lg p-4 grid grid-cols-2 text-center shadow-inner">
                                <div class="border-r border-slate-100">
                                    <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Date</p>
                                    <p class="text-sm font-bold text-slate-800 mt-1"><?= $formatted_date ?></p>
                                </div>
                                <div>
                                    <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Time</p>
                                    <p class="text-sm font-bold text-slate-800 mt-1"><?= $formatted_time ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex space-x-4 pt-2">
                            <button onclick="openAppointmentModal()" class="flex-1 bg-[#0A5B94] hover:bg-[#084b7a] text-white font-semibold text-sm py-2.5 rounded-lg shadow-sm transition">View Details & Invoice</button>
                            <button class="flex-1 border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-sm py-2.5 rounded-lg transition">Reschedule</button>
                        </div>
                    <?php else: ?>
                        <div class="bg-slate-50/50 rounded-xl border border-dashed border-slate-200 p-8 text-center space-y-3">
                            <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mx-auto text-xl">
                                <i class="fa-regular fa-calendar-minus"></i>
                            </div>
                            <p class="font-bold text-slate-700 text-sm">No Upcoming Appointments Found</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="space-y-4">
                    <h2 class="text-lg font-bold text-slate-900 tracking-tight">Premium Health Packages</h2>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div class="bg-white p-5 rounded-xl border border-slate-100 shadow-sm flex items-center space-x-4">
                            <div class="w-10 h-10 rounded-lg bg-blue-50 flex items-center justify-center text-blue-600 text-lg"><i class="fa-solid fa-stethoscope"></i></div>
                            <div><h4 class="font-bold text-slate-800 text-sm">General Health Checkup</h4><p class="text-[11px] text-slate-400 mt-0.5">Comprehensive screening</p></div>
                        </div>
                        <div class="bg-white p-5 rounded-xl border border-slate-100 shadow-sm flex items-center space-x-4">
                            <div class="w-10 h-10 rounded-lg bg-emerald-50 flex items-center justify-center text-emerald-600 text-lg"><i class="fa-solid fa-droplet"></i></div>
                            <div><h4 class="font-bold text-slate-800 text-sm">Blood Test Package</h4><p class="text-[11px] text-slate-400 mt-0.5">Full metabolic profiles</p></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-4 bg-[#0A5B94] rounded-2xl shadow-xl p-6 text-white space-y-6">
                <h3 class="text-lg font-bold tracking-tight">Quick Actions</h3>
                <div class="space-y-3 text-sm">
                    <a href="book_appointment.php" class="flex justify-between items-center bg-white/10 hover:bg-white/20 p-3.5 rounded-xl font-medium transition group">
                        <span class="flex items-center space-x-3"><i class="fa-regular fa-calendar-plus text-base"></i> <span>Book New Appointment</span></span>
                        <i class="fa-solid fa-chevron-right text-xs"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="space-y-6 pt-6">
            <h2 class="text-xl font-bold text-slate-900 tracking-tight">Recommended Doctors</h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($recommended_doctors as $doc): ?>
                    <div class="bg-white border border-slate-100 rounded-2xl p-6 text-center shadow-sm flex flex-col justify-between hover:shadow-md transition group">
                        <div class="space-y-4">
                            <div class="w-20 h-20 rounded-full bg-slate-100 border flex items-center justify-center mx-auto text-slate-400 text-3xl">
                                <i class="fa-solid fa-user-md"></i>
                            </div>
                            <div>
                                <p class="text-[10px] uppercase font-extrabold text-[#0A5B94] tracking-wider"><?= htmlspecialchars($doc['spec_name']) ?></p>
                                <h3 class="text-base font-bold text-slate-900 mt-0.5"><?= htmlspecialchars($doc['degree'] . '. ' . $doc['first_name'] . ' ' . $doc['last_name']) ?></h3>
                                <p class="text-xs text-slate-400 line-clamp-2 mt-1 px-4 leading-relaxed"><?= htmlspecialchars($doc['qualifications']) ?></p>
                            </div>
                        </div>
                        <div class="pt-4">
                            <a href="book_appointment.php" class="w-full inline-block border border-[#0A5B94] text-[#0A5B94] hover:bg-[#0A5B94] hover:text-white font-bold text-xs py-2.5 rounded-lg transition">Book Now</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <?php if ($upcoming_appointment): 
        // Lấy số tiền lưu thực tế từ câu SQL nâng cao, nếu trống gán mặc định ngày thường
        $invoice_amount = !empty($upcoming_appointment['payment_amount']) ? intval($upcoming_appointment['payment_amount']) : 150000;
    ?>
    <div id="appointmentModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-2xl w-full p-8 shadow-2xl relative grid md:grid-cols-12 gap-6 items-start max-h-[90vh] overflow-y-auto">
            
            <button onclick="closeAppointmentModal()" class="absolute top-5 right-5 text-slate-400 hover:text-slate-600 transition text-lg">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <div class="md:col-span-7 space-y-4">
                <span class="bg-blue-50 text-[#0A5B94] text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">Appointment Dossier</span>
                <h3 class="text-2xl font-bold text-slate-900 mt-2">Clinical Visit Details</h3>

                <div class="border-t border-slate-100 pt-4 space-y-3 text-sm">
                    <p><span class="text-slate-400 font-medium">Assigned Doctor:</span> <span class="font-bold text-slate-800"><?= htmlspecialchars($upcoming_appointment['doc_degree'] . '. ' . $upcoming_appointment['doc_first_name'] . ' ' . $upcoming_appointment['doc_last_name']) ?></span></p>
                    <p><span class="text-slate-400 font-medium">Medical Specialty:</span> <span class="font-semibold text-[#0A5B94]"><?= htmlspecialchars($upcoming_appointment['spec_name']) ?></span></p>
                    <p><span class="text-slate-400 font-medium">Facility Branch:</span> <span class="text-slate-700"><?= htmlspecialchars($upcoming_appointment['hospital_name']) ?></span></p>
                    <p><span class="text-slate-400 font-medium">Full Address:</span> <span class="text-xs text-slate-500 leading-relaxed"><?= htmlspecialchars($upcoming_appointment['hospital_address']) ?></span></p>
                    <p><span class="text-slate-400 font-medium">Schedule Slot:</span> <span class="font-bold text-slate-800 bg-amber-50 border border-amber-200 px-2.5 py-0.5 rounded-md text-xs inline-block"><i class="fa-regular fa-clock mr-1 text-amber-600"></i> <?= $formatted_date ?> @ <?= $formatted_time ?></span></p>
                    <div class="bg-slate-50 p-3 rounded-xl text-xs border">
                        <span class="text-[11px] text-slate-400 font-bold block mb-1">Patient Symptoms:</span>
                        <span class="text-slate-600 italic">"<?= htmlspecialchars($upcoming_appointment['symptoms_notes'] ?: 'No custom notes provided.') ?>"</span>
                    </div>
                </div>

                <div class="bg-[#0A5B94]/5 border border-[#0A5B94]/20 rounded-xl p-3 flex items-center space-x-3">
                    <div class="text-[#0A5B94] text-base"><i class="fa-solid fa-headset"></i></div>
                    <div class="text-xs text-slate-600">
                        Need help? Call **<?= htmlspecialchars($upcoming_appointment['hospital_name']) ?>** helpdesk at 
                        <a href="tel:<?= $upcoming_appointment['hospital_hotline'] ?>" class="font-bold text-[#0A5B94] hover:underline"><?= htmlspecialchars($upcoming_appointment['hospital_hotline']) ?></a>
                    </div>
                </div>
            </div>

            <div class="md:col-span-5 bg-slate-50 rounded-2xl p-5 border text-center space-y-4 self-stretch flex flex-col justify-between">
                <div>
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Billing Statement</h4>
                    <div class="space-y-0.5 bg-white py-3 rounded-xl border shadow-sm">
                        <p class="text-[10px] text-slate-400 font-bold uppercase">Total Amount Due</p>
                        <p class="text-2xl font-black text-emerald-600">VND <?= number_format($invoice_amount, 0, ',', '.') ?></p>
                    </div>
                </div>

                <?php if ($is_paid): ?>
                    <div class="bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs p-4 rounded-xl font-bold space-y-1">
                        <i class="fa-solid fa-circle-check text-2xl block text-emerald-600 mb-1"></i>
                        <span>PAYMENT CONFIRMED</span>
                        <p class="text-[9px] font-mono text-emerald-600 font-medium mt-1">Ref: <?= htmlspecialchars($upcoming_appointment['invoice_code']) ?></p>
                    </div>
                <?php else: ?>
                    <div class="space-y-2">
                        <p class="text-[11px] text-slate-500 font-bold">Scan via Mobile Banking</p>
                        <div class="bg-white p-2.5 rounded-xl border inline-block shadow-sm">
                            <img src="https://api.vietqr.io/image/970415-19035415256015-oA6pZ01.jpg?accountName=VINMEC%20HOSPITAL&amount=<?= $invoice_amount ?>&addInfo=VINMEC%20<?= htmlspecialchars($upcoming_appointment['qr_token']) ?>" 
                                 alt="VietQR Payment Code" class="w-36 h-36 object-contain mx-auto">
                        </div>
                        <p class="text-[9px] text-slate-400 font-mono">Memo: VINMEC <?= htmlspecialchars($upcoming_appointment['qr_token']) ?></p>
                    </div>
                <?php endif; ?>

                <button onclick="closeAppointmentModal()" class="w-full bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold py-2 rounded-xl text-xs transition">
                    Close Sheet
                </button>
            </div>

        </div>
    </div>

    <script>
        function openAppointmentModal() {
            const modal = document.getElementById('appointmentModal');
            modal.classList.remove('hidden');
        }

        function closeAppointmentModal() {
            document.getElementById('appointmentModal').classList.add('hidden');
        }
    </script>
    <?php endif; ?>
</body>
</html>