<?php
session_start();
require_once 'db_connect.php';

$is_logged_in = isset($_SESSION['user_id']) && $_SESSION['role'] === 'Patient';
$hospitals = $pdo->query("SELECT hp_hospital_id, hp_name FROM Hospitals WHERE hp_status = 'Active'")->fetchAll();
$specialties = $pdo->query("SELECT sp_spec_id, sp_spec_name FROM Specializations")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Logic lưu booking
    $doctor_id = $_POST['doctor'];
    $date = $_POST['appointment_date'];
    $time = $_POST['appointment_time'];
    $patient_id = $is_logged_in ? $_SESSION['user_id'] : 0; // Xử lý guest như trước
    
    $stmt = $pdo->prepare("INSERT INTO Appointments (ap_patient_id, ap_doctor_id, ap_appointment_datetime, ap_status, ap_symptoms_notes) VALUES (?, ?, ?, 'Pending', ?)");
    $stmt->execute([$patient_id, $doctor_id, "$date $time", $_POST['symptoms']]);
    $success = "Booking successful!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book Appointment - Vinmec</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 p-10">
    <form method="POST" class="max-w-6xl mx-auto grid grid-cols-2 gap-8">
        <div class="bg-white p-8 rounded-2xl border shadow-sm">
            <h3 class="font-bold mb-4">Booking Details</h3>
            <select name="hospital" required class="w-full p-3 border rounded-xl mb-4"><option value="">Select facility</option><?php foreach ($hospitals as $hp) echo "<option value='{$hp['hp_hospital_id']}'>{$hp['hp_name']}</option>"; ?></select>
            <select name="specialty" id="specSelect" required class="w-full p-3 border rounded-xl mb-4"><option value="">Select specialty</option><?php foreach ($specialties as $sp) echo "<option value='{$sp['sp_spec_id']}'>{$sp['sp_spec_name']}</option>"; ?></select>
            <select name="doctor" id="doctorSelect" required class="w-full p-3 border rounded-xl mb-4"><option value="">Select Doctor</option></select>
            
            <label class="block text-sm font-bold mb-2">Appointment Date *</label>
            <div id="dateSelection" class="grid grid-cols-4 gap-2 mb-4">
                <?php for ($i = 0; $i < 3; $i++) { $d = strtotime("+$i days"); echo "<label class='cursor-pointer'><input type='radio' name='appointment_date' value='".date('Y-m-d', $d)."' class='peer sr-only' required><div class='text-center p-3 border-2 rounded-xl peer-checked:border-[#0A5B94]'>".date('d/m', $d)."<br>".date('D', $d)."</div></label>"; } ?>
                <label class="cursor-pointer"><input type="radio" name="appointment_date" value="other" class="peer sr-only" id="otherDateRadio"><div class="text-center p-3 border-2 rounded-xl peer-checked:border-[#0A5B94]"><i class="fa-regular fa-calendar"></i></div></label>
            </div>
            <input type="date" name="appointment_date" id="otherDateInput" class="w-full p-3 border rounded-xl mb-4 hidden">
            
            <div id="timeSlotContainer" class="grid grid-cols-4 gap-2"></div>
            <input type="hidden" name="appointment_time" id="selectedTime" required>
        </div>

        <div class="bg-white p-8 rounded-2xl border shadow-sm">
            <input type="text" name="guest_name" placeholder="Full Name" required class="w-full p-3 border rounded-xl mb-4">
            <div class="grid grid-cols-2 gap-4 mb-4">
                <input type="text" name="guest_phone" placeholder="Phone" required class="w-full p-3 border rounded-xl">
                <input type="email" name="guest_email" placeholder="Email" required class="w-full p-3 border rounded-xl">
            </div>
            <div class="grid grid-cols-3 gap-4 mb-4">
                <select name="guest_gender" class="w-full p-3 border rounded-xl"><option>Male</option><option>Female</option></select>
                <input type="date" name="guest_dob" required class="w-full p-3 border rounded-xl">
                <input type="text" name="guest_blood_type" placeholder="Blood" class="w-full p-3 border rounded-xl">
            </div>
            <div class="grid grid-cols-2 gap-4 mb-4">
                <input type="number" name="guest_height" placeholder="Height (cm)" class="w-full p-3 border rounded-xl">
                <input type="number" name="guest_weight" placeholder="Weight (kg)" class="w-full p-3 border rounded-xl">
            </div>
            <textarea name="symptoms" required placeholder="Reason for visit" class="w-full p-3 border rounded-xl mb-4"></textarea>
            <button type="submit" class="w-full bg-[#0A5B94] text-white p-4 rounded-xl font-bold">BOOK APPOINTMENT NOW</button>
        </div>
    </form>

    <script>
        // Fetch bác sĩ
        document.getElementById('specSelect').onchange = function() {
            fetch('get_doctors.php?spec_id=' + this.value).then(res => res.json()).then(data => {
                const sel = document.getElementById('doctorSelect');
                sel.innerHTML = '<option value="">Select Doctor</option>';
                data.forEach(d => sel.innerHTML += `<option value="${d.doctor_id}">${d.degree}. ${d.first_name} ${d.last_name}</option>`);
            });
        };

        // Fetch giờ khám
        const fetchSlots = () => {
            let date = document.querySelector('input[name="appointment_date"]:checked')?.value;
            if(date === 'other') date = document.getElementById('otherDateInput').value;
            const docId = document.getElementById('doctorSelect').value;
            if(!date || !docId) return;
            
            fetch(`get_slots.php?doctor_id=${docId}&date=${date}`).then(res => res.json()).then(booked => {
                const container = document.getElementById('timeSlotContainer');
                container.innerHTML = '';
                const slots = ['08:00:00','08:30:00','09:00:00','09:30:00','10:00:00','10:30:00','14:00:00','14:30:00','15:00:00','15:30:00','16:00:00','16:30:00'];
                slots.forEach(s => {
                    const isBooked = booked.includes(s);
                    container.innerHTML += `<button type="button" class="p-2 border rounded ${isBooked ? 'bg-slate-300 cursor-not-allowed' : 'bg-white hover:border-[#0A5B94]'}" ${isBooked ? 'disabled' : `onclick="document.getElementById('selectedTime').value='${s}'"`}>${s.substring(0,5)}</button>`;
                });
            });
        };
        document.querySelectorAll('input[name="appointment_date"]').forEach(i => i.addEventListener('change', fetchSlots));
        document.getElementById('doctorSelect').addEventListener('change', fetchSlots);
        document.getElementById('otherDateRadio').addEventListener('change', () => document.getElementById('otherDateInput').classList.remove('hidden'));
    </script>
</body>
</html>