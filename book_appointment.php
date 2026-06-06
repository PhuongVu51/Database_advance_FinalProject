<?php
session_start();
require_once 'db_connect.php';

$is_logged_in = isset($_SESSION['user_id']) && $_SESSION['role'] === 'Patient';
$patient = null;
$success = '';
$error = '';

// Nếu người dùng đã đăng nhập, lấy thông tin của họ để điền sẵn trong form
if ($is_logged_in) {
    // QUERY 1: Lấy toàn bộ thông tin bệnh nhân đã đăng nhập
    $stmt = $pdo->prepare("SELECT * FROM Patients WHERE pa_patient_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $patient = $stmt->fetch(); // fetch() lấy 1 record (đủ vì pa_patient_id là PRIMARY KEY)
}

// QUERY 2: Lấy danh sách tất cả bệnh viện đang hoạt động
// Để hiển thị trong dropdown "Select facility"
$hospitals = $pdo->query("SELECT hp_hospital_id, hp_name FROM Hospitals WHERE hp_status = 'Active'")->fetchAll();

// QUERY 3: Lấy danh sách tất cả chuyên khoa
// Để hiển thị trong dropdown "Select specialty"
$specialties = $pdo->query("SELECT sp_spec_id, sp_spec_name FROM Specializations")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ========== BƯỚC 1: XÁC ĐỊNH PATIENT_ID ==========
    if ($is_logged_in) {
        // Nếu đã login, dùng ID từ session
        $patient_id = $_SESSION['user_id'];
    } else {
        // Nếu là guest, tìm hoặc tạo mới bệnh nhân
        $phone = $_POST['guest_phone'] ?? '';
        
        // QUERY 4: Kiểm tra xem SĐT này đã tồn tại hay chưa
        // SELECT pa_patient_id = Chỉ lấy cột ID (sau này không cần toàn bộ info)
        $stmt = $pdo->prepare("SELECT pa_patient_id FROM Patients WHERE pa_phone_number = ?");
        $stmt->execute([$phone]);
        $existing = $stmt->fetch(); // fetch() lấy 1 record nếu tồn tại, hoặc FALSE nếu không
        
        if ($existing) {
            // Nếu SĐT này đã tồn tại, dùng patient_id cũ
            $patient_id = $existing['pa_patient_id'];
        } else {
            // QUERY 5: Nếu SĐT chưa tồn tại, tạo mới bệnh nhân
            // Tạo citizen_id tạm thời duy nhất: GUEST_<phone>_<timestamp> để tránh UNIQUE constraint violation
            $guest_citizen_id = 'GUEST_' . $phone . '_' . time();
            
            $stmt = $pdo->prepare("INSERT INTO Patients (pa_first_name, pa_last_name, pa_password_hash, pa_salt, pa_phone_number, pa_email, pa_citizen_id, pa_gender, pa_dob, pa_height, pa_weight, pa_blood_type) VALUES (?, 'Guest', 'guest', 'salt', ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$_POST['guest_name'] ?? 'Guest', $phone, $_POST['guest_email'] ?? '', $guest_citizen_id, $_POST['guest_gender'] ?? 'Male', $_POST['guest_dob'] ?? null, $_POST['guest_height'] ?? null, $_POST['guest_weight'] ?? null, $_POST['guest_blood_type'] ?? null]);
            // lastInsertId() = Lấy ID tự động được sinh từ INSERT vừa rồi
            $patient_id = $pdo->lastInsertId();
        }
    }

    // ========== BƯỚC 2: INSERT APPOINTMENT ==========
    // Lấy ngày và giờ người dùng chọn
    $date = ($_POST['appointment_date'] === 'other') ? $_POST['other_date'] : $_POST['appointment_date'];
    $time = $_POST['appointment_time'];
    
    // QUERY 6A: Tự động xác định xem ngày khám là cuối tuần hay trong tuần
    // date('N') trả về: 1=Thứ 2, 2=Thứ 3, ..., 6=Thứ 7, 7=Chủ Nhật
    // Nếu >= 6 (Thứ 7 hoặc Chủ Nhật) = cuối tuần = 300.000đ
    // Ngược lại = trong tuần = 150.000đ
    $is_weekend = (date('N', strtotime($date)) >= 6);
    $service_price = $is_weekend ? 300000 : 150000;

    // QUERY 6B: Truy vấn vào bảng Services để lấy đúng ap_service_id
    $stmt_service = $pdo->prepare("SELECT sv_service_id FROM Services WHERE sv_price = ? LIMIT 1");
    $stmt_service->execute([$service_price]);
    $service_row = $stmt_service->fetch();
    $ap_service_id = $service_row ? $service_row['sv_service_id'] : 1; 

    // QUERY 6C: TẠO MÃ QR TOKEN DUY NHẤT (MỚI BỔ SUNG)
    // Dùng hàm uniqid kết hợp tiền tố 'VN_' và ID bệnh nhân để đảm bảo không bao giờ trùng lặp
    $qr_token = uniqid('VN_') . '_' . $patient_id . rand(100, 999);

    // QUERY 6D: Tạo một appointment mới (Đã bổ sung cột ap_qr_code_token)
    $stmt = $pdo->prepare("INSERT INTO Appointments (ap_patient_id, ap_doctor_id, ap_service_id, ap_appointment_datetime, ap_status, ap_symptoms_notes, ap_qr_code_token) VALUES (?, ?, ?, ?, 'Pending', ?, ?)");
    
    // Truyền thêm biến $qr_token vào cuối mảng execute
    if ($stmt->execute([$patient_id, $_POST['doctor'], $ap_service_id, "$date $time", $_POST['symptoms'] ?? '', $qr_token])) {
        // Sau khi insert thành công
        $appointment_id = $pdo->lastInsertId(); 
        $success = "✓ Appointment booked successfully! ID: #$appointment_id. Please check your email and SMS for confirmation.";
        
        // QUERY 7: Lấy tên bác sĩ để gửi thông báo
        $stmt_doc = $pdo->prepare("SELECT do_first_name, do_last_name FROM Doctors WHERE do_doctor_id = ?");
        $stmt_doc->execute([$_POST['doctor']]);
        $doc = $stmt_doc->fetch();
        $doctor_name = $doc ? $doc['do_first_name'] . " " . $doc['do_last_name'] : "Doctor";
        
        // Log thông báo
        $message = "Your appointment with Vinmec is confirmed for $date at $time with $doctor_name. Please arrive 15 minutes early.";
        error_log("[Appointment #$appointment_id] QR Token: $qr_token | Service ID: $ap_service_id | Price: " . number_format($service_price) . " VND | Email: " . ($_POST['guest_email'] ?? 'N/A'));
        error_log("[Appointment #$appointment_id] SMS: " . ($_POST['guest_phone'] ?? 'N/A'));
    } else {
        $error = "Failed to book appointment. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book Appointment - Vinmec</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-50">
    <?php include 'header.php'; ?>
    
    <div class="max-w-6xl mx-auto p-10">
        <?php if (!empty($success)): ?>
            <div class="bg-emerald-100 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded-r-lg" role="alert">
                <p class="font-bold">✓ Success!</p>
                <p><?= htmlspecialchars($success) ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-r-lg" role="alert">
                <p class="font-bold">✗ Error!</p>
                <p><?= htmlspecialchars($error) ?></p>
            </div>
        <?php endif; ?>
    </div>
    
    <form method="POST" class="max-w-6xl mx-auto grid grid-cols-2 gap-8 p-10">
        <div class="bg-white p-8 rounded-2xl border shadow-sm">
            <h3 class="font-bold mb-4">Booking Details</h3>
            <select name="hospital" required class="w-full p-3 border rounded-xl mb-4"><option value="">Select facility</option><?php foreach ($hospitals as $hp) echo "<option value='{$hp['hp_hospital_id']}'>{$hp['hp_name']}</option>"; ?></select>
            <select name="specialty" id="specSelect" required class="w-full p-3 border rounded-xl mb-4"><option value="">Select specialty</option><?php foreach ($specialties as $sp) echo "<option value='{$sp['sp_spec_id']}'>{$sp['sp_spec_name']}</option>"; ?></select>
            <select name="doctor" id="doctorSelect" required class="w-full p-3 border rounded-xl mb-4"><option value="">Select Doctor</option></select>
            
            <label class="block text-sm font-bold mb-2">Appointment Date *</label>
            <div id="dateSelection" class="grid grid-cols-4 gap-2 mb-4">
                <?php for ($i = 0; $i < 3; $i++) { $d = strtotime("+$i days"); echo "<label class='cursor-pointer'><input type='radio' name='appointment_date' value='".date('Y-m-d', $d)."' class='peer sr-only' required><div class='text-center p-3 border-2 rounded-xl peer-checked:border-[#0A5B94]'>".date('d/m', $d)."<br>".date('D', $d)."</div></label>"; } ?>
                <label class="cursor-pointer"><input type='radio' name='appointment_date' value='other' class='peer sr-only' id='otherRadio'><div class='text-center p-3 border-2 rounded-xl peer-checked:border-[#0A5B94]'>Other</div></label>
            </div>
            <input type="date" name="other_date" id="otherDateInput" class="w-full p-3 border rounded-xl mb-4 hidden">
            <div id="timeSlotContainer" class="grid grid-cols-4 gap-2 mb-4"></div>
            <input type="hidden" name="appointment_time" id="selectedTime" required>
            <div class="p-4 bg-blue-50 rounded-xl font-bold text-[#0A5B94]">Fee: <span id="feeValue">--</span> VND</div>
        </div>

        <div class="bg-white p-8 rounded-2xl border shadow-sm">
            <input type="text" name="guest_name" value="<?= htmlspecialchars($patient['pa_first_name'] . ' ' . $patient['pa_last_name'] ?? '') ?>" placeholder="Full Name" required class="w-full p-3 border rounded-xl mb-4">
            
            <div class="grid grid-cols-2 gap-4 mb-4">
                <input type="text" name="guest_phone" value="<?= htmlspecialchars($patient['pa_phone_number'] ?? '') ?>" placeholder="Phone" required class="w-full p-3 border rounded-xl">
                <input type="email" name="guest_email" value="<?= htmlspecialchars($patient['pa_email'] ?? '') ?>" placeholder="Email" required class="w-full p-3 border rounded-xl">
            </div>

            <div class="grid grid-cols-3 gap-4 mb-4">
                <select name="guest_gender" class="w-full p-3 border rounded-xl">
                    <option value="Male" <?= ($patient['pa_gender'] ?? '') == 'Male' ? 'selected' : '' ?>>Male</option>
                    <option value="Female" <?= ($patient['pa_gender'] ?? '') == 'Female' ? 'selected' : '' ?>>Female</option>
                </select>
                <input type="date" name="guest_dob" value="<?= htmlspecialchars($patient['pa_dob'] ?? '') ?>" class="w-full p-3 border rounded-xl">
                <input type="text" name="guest_blood_type" value="<?= htmlspecialchars($patient['pa_blood_type'] ?? '') ?>" placeholder="Blood" class="w-full p-3 border rounded-xl">
            </div>

            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="text-xs text-slate-500 font-semibold block mb-1">Height (cm)</label>
                    <input type="number" name="guest_height" value="<?= htmlspecialchars($patient['pa_height'] ?? '') ?>" step="0.1" class="w-full p-3 border rounded-xl">
                </div>
                <div>
                    <label class="text-xs text-slate-500 font-semibold block mb-1">Weight (kg)</label>
                    <input type="number" name="guest_weight" value="<?= htmlspecialchars($patient['pa_weight'] ?? '') ?>" step="0.1" class="w-full p-3 border rounded-xl">
                </div>
            </div>

            <textarea name="symptoms" required placeholder="Reason for visit" class="w-full p-3 border rounded-xl mb-4"></textarea>
            <button type="submit" class="w-full bg-[#0A5B94] text-white p-4 rounded-xl font-bold hover:bg-[#084b7a]">BOOK APPOINTMENT NOW</button>
        </div>
    </form>

    <script>
        // Hàm highlight time slot khi click
        const selectTime = (btn, time) => {
            // Bỏ highlight từ tất cả button khác
            document.querySelectorAll('.timeSlot').forEach(b => {
                b.classList.remove('bg-[#0A5B94]', 'text-white', 'border-[#0A5B94]');
                b.classList.add('bg-white', 'border-slate-300');
            });
            // Highlight button vừa click
            btn.classList.add('bg-[#0A5B94]', 'text-white', 'border-[#0A5B94]');
            btn.classList.remove('bg-white', 'border-slate-300');
            // Lưu giờ vào hidden input
            document.getElementById('selectedTime').value = time;
        };

        // Lấy danh sách bác sĩ khi chọn chuyên khoa
        const specSelect = document.getElementById('specSelect');
        specSelect.addEventListener('change', function() {
            const specId = this.value;
            console.log('Fetching doctors for spec_id:', specId);
            fetch('get_doctors.php?spec_id=' + specId)
                .then(res => {
                    console.log('Response status:', res.status);
                    return res.json();
                })
                .then(data => {
                    console.log('Doctors received:', data);
                    const sel = document.getElementById('doctorSelect');
                    sel.innerHTML = '<option value="">Select Doctor</option>';
                    if (data && data.length > 0) {
                        data.forEach(d => {
                            sel.innerHTML += `<option value="${d.doctor_id}">${d.degree}. ${d.first_name} ${d.last_name}</option>`;
                        });
                    } else {
                        sel.innerHTML += '<option disabled>No doctors available</option>';
                    }
                })
                .catch(err => {
                    console.error('Error fetching doctors:', err);
                    document.getElementById('doctorSelect').innerHTML = '<option disabled>Error loading doctors</option>';
                });
        });

        // Lấy danh sách giờ trống theo bác sĩ + ngày
        const fetchSlots = () => {
            let d = document.querySelector('input[name="appointment_date"]:checked')?.value;
            if(d === 'other') d = document.getElementById('otherDateInput').value;
            const id = document.getElementById('doctorSelect').value;
            
            // Nếu chưa chọn đủ thông tin, không làm gì
            if(!d || !id) return;
            
            // Cập nhật tiền dựa trên ngày chọn (0=Chủ Nhật, 6=Thứ 7 = cuối tuần = 300k)
            document.getElementById('feeValue').innerText = ([0,6].includes(new Date(d).getDay())) ? '300,000' : '150,000';
            
            // Gọi API lấy giờ đã booked
            fetch(`get_slots.php?doctor_id=${id}&date=${d}`)
                .then(res => res.json())
                .then(booked => {
                    const con = document.getElementById('timeSlotContainer');
                    con.innerHTML = '';
                    const timeSlots = ['08:00:00','08:30:00','09:00:00','09:30:00','10:00:00','10:30:00','14:00:00','14:30:00','15:00:00','15:30:00','16:00:00','16:30:00'];
                    
                    timeSlots.forEach(s => {
                        const isBooked = booked.includes(s);
                        const timeDisplay = s.substring(0,5); // Hiển thị "08:00" thay vì "08:00:00"
                        
                        if(isBooked) {
                            // Giờ này đã booked - hiển thị disabled
                            con.innerHTML += `<button type="button" class="p-2 border rounded-lg bg-slate-300 text-slate-500 cursor-not-allowed" disabled>${timeDisplay}</button>`;
                        } else {
                            // Giờ này trống - cho phép click
                            con.innerHTML += `<button type="button" class="p-2 border rounded-lg bg-white border-slate-300 hover:border-[#0A5B94] cursor-pointer timeSlot" onclick="selectTime(this, '${s}')">${timeDisplay}</button>`;
                        }
                    });
                });
        };

        // Trigger fetchSlots khi chọn ngày
        document.querySelectorAll('input[name="appointment_date"]').forEach(i => i.addEventListener('change', fetchSlots));
        
        // Trigger fetchSlots khi chọn bác sĩ
        document.getElementById('doctorSelect').addEventListener('change', fetchSlots);
        
        // Xử lý "Other date" button
        document.getElementById('otherRadio').addEventListener('change', () => {
            document.getElementById('otherDateInput').classList.remove('hidden');
            document.getElementById('otherDateInput').addEventListener('change', fetchSlots);
        });
    </script>
</body>
</html>