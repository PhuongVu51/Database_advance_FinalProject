<?php
// book_appointment.php
session_start();
require_once 'db_connect.php';

// Kiểm tra xem đã đăng nhập hay chưa để điều chỉnh form
$is_logged_in = isset($_SESSION['user_id']) && $_SESSION['role'] === 'Patient';
$patient_info = null;

if ($is_logged_in) {
    $stmt = $pdo->prepare("SELECT * FROM Patients WHERE pa_patient_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $patient_info = $stmt->fetch();
}

$hospitals = $pdo->query("SELECT hp_hospital_id, hp_name FROM Hospitals WHERE hp_status = 'Active'")->fetchAll();
$specialties = $pdo->query("SELECT sp_spec_id, sp_spec_name FROM Specializations")->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctor_id = $_POST['doctor'];
    $appointment_date = $_POST['appointment_date'];
    $symptoms = trim($_POST['symptoms']);
    
    // Xử lý thông tin bệnh nhân (cũ hoặc khách)
    if ($is_logged_in) {
        $patient_id = $_SESSION['user_id'];
    } else {
        // Tạo tài khoản "khách" tạm thời cho người dùng chưa đăng nhập
        $insert_p = $pdo->prepare("INSERT INTO Patients (pa_first_name, pa_last_name, pa_phone_number, pa_email, pa_gender, pa_password_hash, pa_salt, pa_citizen_id) VALUES (?, ?, ?, ?, ?, 'guest', 'guest', ?)");
        $insert_p->execute([$_POST['guest_name'], 'Guest', $_POST['guest_phone'], $_POST['guest_email'], $_POST['guest_gender'], 'GUEST_' . time()]);
        $patient_id = $pdo->lastInsertId();
    }
    
    if (!empty($doctor_id) && !empty($appointment_date)) {
        try {
            $appointment_datetime = $appointment_date . ' 09:30:00';
            $qr_code_token = 'QR-' . strtoupper(bin2hex(random_bytes(6)));
            $service_id = 1; 

            $day_of_week = date('N', strtotime($appointment_date));
            $calculated_price = ($day_of_week >= 6) ? 300000 : 150000;

            $insert_query = "INSERT INTO Appointments (ap_patient_id, ap_doctor_id, ap_service_id, ap_qr_code_token, ap_appointment_datetime, ap_status, ap_symptoms_notes) VALUES (?, ?, ?, ?, ?, 'Pending', ?)";
            $stmt = $pdo->prepare($insert_query);
            $stmt->execute([$patient_id, $doctor_id, $service_id, $qr_code_token, $appointment_datetime, $symptoms]);
            
            $new_appointment_id = $pdo->lastInsertId();
            $invoice_code = 'INV-' . date('Ymd') . '-' . $new_appointment_id;
            
            $payment_stmt = $pdo->prepare("INSERT INTO Payments (py_appointment_id, py_patient_id, py_amount, py_payment_method, py_payment_status, py_invoice_code) VALUES (?, ?, ?, 'App_Transfer', 'Unpaid', ?)");
            $payment_stmt->execute([$new_appointment_id, $patient_id, $calculated_price, $invoice_code]);
            
            $success = 'Your appointment has been successfully booked!';
        } catch (\PDOException $e) {
            $error = 'Booking failed: ' . $e->getMessage();
        }
    } else {
        $error = 'Please fill in all required fields.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book an Appointment - Vinmec</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-800">
    <main class="max-w-6xl mx-auto p-12">
        <h1 class="text-3xl font-bold text-[#0A5B94] mb-8">Book an Appointment</h1>
        
        <?php if ($error) echo "<div class='bg-rose-50 text-rose-600 p-4 mb-4 rounded-xl'>$error</div>"; ?>
        <?php if ($success) echo "<div class='bg-emerald-50 text-emerald-600 p-4 mb-4 rounded-xl'>$success</div>"; ?>

        <form method="POST" class="grid grid-cols-2 gap-8">
            <div class="bg-white p-8 rounded-2xl border">
                <h3 class="font-bold mb-4">Booking Details</h3>
                <select name="hospital" required class="w-full p-3 border rounded-xl mb-4" id="hospitalSelect">
                    <option value="">Select facility</option>
                    <?php foreach ($hospitals as $hp) echo "<option value='{$hp['hp_hospital_id']}'>{$hp['hp_name']}</option>"; ?>
                </select>
                <select name="specialty" required class="w-full p-3 border rounded-xl mb-4" id="specialtySelect">
                    <option value="">Select specialty</option>
                    <?php foreach ($specialties as $sp) echo "<option value='{$sp['sp_spec_id']}'>{$sp['sp_spec_name']}</option>"; ?>
                </select>
                <select name="doctor" required class="w-full p-3 border rounded-xl" id="doctorSelect"><option value="">Select Doctor</option></select>
            </div>

            <div class="bg-white p-8 rounded-2xl border">
                <h3 class="font-bold mb-4">Patient Information</h3>
                <input type="text" name="guest_name" placeholder="Full Name" <?= $is_logged_in ? 'disabled value="'.htmlspecialchars($patient_info['pa_first_name'].' '.$patient_info['pa_last_name']).'"' : 'required' ?> class="w-full p-3 border rounded-xl mb-4">
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <input type="text" name="guest_phone" placeholder="Phone" <?= $is_logged_in ? 'disabled value="'.$patient_info['pa_phone_number'].'"' : 'required' ?> class="w-full p-3 border rounded-xl">
                    <input type="email" name="guest_email" placeholder="Email" <?= $is_logged_in ? 'disabled value="'.$patient_info['pa_email'].'"' : 'required' ?> class="w-full p-3 border rounded-xl">
                </div>
                <textarea name="symptoms" required placeholder="Reason for visit" class="w-full p-3 border rounded-xl"></textarea>
                <input type="date" name="appointment_date" required class="w-full mt-4 p-3 border rounded-xl">
            </div>

            <button type="submit" class="col-span-2 bg-[#0A5B94] text-white p-4 rounded-xl font-bold">BOOK APPOINTMENT NOW</button>
        </form>
    </main>

    <script>
        document.getElementById('hospitalSelect').addEventListener('change', function() {
            // Fetch doctors logic here...
        });
    </script>
</body>
</html>