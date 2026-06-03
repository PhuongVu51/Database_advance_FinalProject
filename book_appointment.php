<?php
session_start();
require_once 'db_connect.php';

$is_logged_in = isset($_SESSION['user_id']) && $_SESSION['role'] === 'Patient';
$patient = null;
$success = '';
$error = '';

if ($is_logged_in) {
    $stmt = $pdo->prepare("SELECT * FROM Patients WHERE pa_patient_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $patient = $stmt->fetch();
}

$hospitals = $pdo->query("SELECT hp_hospital_id, hp_name FROM Hospitals WHERE hp_status = 'Active'")->fetchAll();
$specialties = $pdo->query("SELECT sp_spec_id, sp_spec_name FROM Specializations")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Xác định patient_id
    if ($is_logged_in) {
        $patient_id = $_SESSION['user_id'];
    } else {
        $phone = $_POST['guest_phone'] ?? '';
        $stmt = $pdo->prepare("SELECT pa_patient_id FROM Patients WHERE pa_phone_number = ?");
        $stmt->execute([$phone]);
        $existing = $stmt->fetch();
        if ($existing) {
            $patient_id = $existing['pa_patient_id'];
        } else {
            $stmt = $pdo->prepare("INSERT INTO Patients (pa_first_name, pa_last_name, pa_phone_number, pa_email, pa_gender, pa_dob, pa_height, pa_weight, pa_blood_type, pa_password_hash) VALUES (?, 'Guest', ?, ?, ?, ?, ?, ?, ?, 'guest')");
            $stmt->execute([$_POST['guest_name'] ?? 'Guest', $phone, $_POST['guest_email'] ?? '', $_POST['guest_gender'] ?? 'Male', $_POST['guest_dob'] ?? null, $_POST['guest_height'] ?? null, $_POST['guest_weight'] ?? null, $_POST['guest_blood_type'] ?? null]);
            $patient_id = $pdo->lastInsertId();
        }
    }

    // 2. Insert Appointment
    $date = ($_POST['appointment_date'] === 'other') ? $_POST['other_date'] : $_POST['appointment_date'];
    $time = $_POST['appointment_time'];
    $stmt = $pdo->prepare("INSERT INTO Appointments (ap_patient_id, ap_doctor_id, ap_appointment_datetime, ap_status, ap_symptoms_notes) VALUES (?, ?, ?, 'Pending', ?)");
    
    if ($stmt->execute([$patient_id, $_POST['doctor'], "$date $time", $_POST['symptoms'] ?? ''])) {
        // Sau khi insert thành công, tạo thông báo
        $day = date('N', strtotime($date));
        $price = ($day >= 6) ? 300000 : 150000;
        $appointment_id = $pdo->lastInsertId();
        
        $success = "Appointment booked successfully! Please check your email and SMS for confirmation.";
        
        // GIẢ LẬP GỬI MAIL/SMS (Trong thực tế bạn sẽ dùng thư viện PHPMailer hoặc Twilio API)
        $doctor_name = "Doctor";
        $stmt_doc = $pdo->prepare("SELECT do_first_name, do_last_name FROM Doctors WHERE do_doctor_id = ?");
        $stmt_doc->execute([$_POST['doctor']]);
        $doc = $stmt_doc->fetch();
        if ($doc) {
            $doctor_name = $doc['do_first_name'] . " " . $doc['do_last_name'];
        }
        
        $message = "Dear patient, your appointment with Vinmec is confirmed for $date at $time with $doctor_name. Please arrive 15 minutes early.";
        
        // Bạn có thể lưu log hoặc gọi hàm gửi mail ở đây
        error_log("[Appointment #$appointment_id] Sending Email to " . ($_POST['guest_email'] ?? 'N/A') . ": " . $message);
        error_log("[Appointment #$appointment_id] Sending SMS to " . ($_POST['guest_phone'] ?? 'N/A') . ": " . $message);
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
            <input type="text" name="guest_name" value="<?= htmlspecialchars($patient['pa_first_name'] ?? '') ?>" placeholder="Full Name" required class="w-full p-3 border rounded-xl mb-4">
            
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
                <input type="number" name="guest_height" value="<?= htmlspecialchars($patient['pa_height'] ?? '') ?>" placeholder="Height (cm)" class="w-full p-3 border rounded-xl">
                <input type="number" name="guest_weight" value="<?= htmlspecialchars($patient['pa_weight'] ?? '') ?>" placeholder="Weight (kg)" class="w-full p-3 border rounded-xl">
            </div>

            <textarea name="symptoms" required placeholder="Reason for visit" class="w-full p-3 border rounded-xl mb-4"></textarea>
            <button type="submit" class="w-full bg-[#0A5B94] text-white p-4 rounded-xl font-bold hover:bg-[#084b7a]">BOOK APPOINTMENT NOW</button>
        </div>
    </form>

    <script>
        specSelect.addEventListener('change', function() {
            fetch('get_doctors.php?spec_id=' + this.value).then(res => res.json()).then(data => {
                const sel = document.getElementById('doctorSelect');
                sel.innerHTML = '<option value="">Select Doctor</option>';
                data.forEach(d => sel.innerHTML += `<option value="${d.doctor_id}">${d.degree}. ${d.first_name} ${d.last_name}</option>`);
            });
        });

        const fetchSlots = () => {
            let d = document.querySelector('input[name="appointment_date"]:checked')?.value;
            if(d === 'other') d = document.getElementById('otherDateInput').value;
            const id = document.getElementById('doctorSelect').value;
            if(!d || !id) return;
            document.getElementById('feeValue').innerText = ([0,6].includes(new Date(d).getDay())) ? '300,000' : '150,000';
            fetch(`get_slots.php?doctor_id=${id}&date=${d}`).then(res => res.json()).then(booked => {
                const con = document.getElementById('timeSlotContainer'); con.innerHTML = '';
                ['08:00:00','08:30:00','09:00:00','09:30:00','10:00:00','10:30:00','14:00:00','14:30:00','15:00:00','15:30:00','16:00:00','16:30:00'].forEach(s => {
                    const isB = booked.includes(s);
                    con.innerHTML += `<button type="button" class="p-2 border rounded ${isB ? 'bg-slate-300' : 'bg-white hover:border-[#0A5B94]'}" ${isB ? 'disabled' : `onclick="document.getElementById('selectedTime').value='${s}'"`}>${s.substring(0,5)}</button>`;
                });
            });
        };
        document.querySelectorAll('input[name="appointment_date"]').forEach(i => i.addEventListener('change', fetchSlots));
        document.getElementById('doctorSelect').addEventListener('change', fetchSlots);
        document.getElementById('otherRadio').addEventListener('change', () => document.getElementById('otherDateInput').classList.remove('hidden'));
    </script>
</body>
</html>