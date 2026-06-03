<?php
// consultation_details.php
session_start();
require_once 'db_connect.php';

// Kiểm tra quyền bác sĩ
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Doctor') {
    header("Location: login.php");
    exit;
}

$app_id = $_GET['app_id'] ?? 0;

// Truy vấn thông tin lịch hẹn và bệnh nhân
$query = "
    SELECT ap.*, p.* FROM Appointments ap 
    JOIN Patients p ON ap.ap_patient_id = p.pa_patient_id 
    WHERE ap.ap_appointment_id = ?
";
$stmt = $pdo->prepare($query);
$stmt->execute([$app_id]);
$data = $stmt->fetch();

if (!$data) {
    die("Appointment not found!");
}

// Lấy hồ sơ bệnh án cũ (nếu đã khám)
$record_stmt = $pdo->prepare("SELECT * FROM Health_Records WHERE hr_patient_id = ? ORDER BY hr_visit_date DESC LIMIT 1");
$record_stmt->execute([$data['pa_patient_id']]);
$record = $record_stmt->fetch();
$medicines = json_decode($record['hr_treatment_plan'] ?? '[]', true);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Clinical Consultation - Vinmec</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-50 p-8">
    <?php include 'header.php'; ?>
    
    <div class="max-w-4xl mx-auto bg-white p-8 rounded-2xl border shadow-sm">
        <a href="doctor_dashboard.php" class="text-sm text-slate-400 hover:text-[#0A5B94] mb-4 inline-block"><i class="fa-solid fa-arrow-left mr-2"></i>Back to Dashboard</a>
        
        <h2 class="text-2xl font-bold text-[#0A5B94] mb-6">Patient Consultation: <?= htmlspecialchars($data['pa_first_name'] . ' ' . $data['pa_last_name']) ?></h2>
        
        <div class="grid grid-cols-2 gap-4 mb-8 bg-slate-50 p-6 rounded-xl border border-slate-100">
            <div><p class="text-xs text-slate-400 font-bold uppercase">Date of Birth</p><p class="font-semibold"><?= $data['pa_dob'] ?></p></div>
            <div><p class="text-xs text-slate-400 font-bold uppercase">Phone Number</p><p class="font-semibold"><?= $data['pa_phone_number'] ?></p></div>
            <div class="col-span-2"><p class="text-xs text-slate-400 font-bold uppercase">Reported Symptoms</p><p class="mt-1 italic">"<?= htmlspecialchars($data['ap_symptoms_notes']) ?>"</p></div>
        </div>

        <form action="save_consultation.php" method="POST" class="space-y-6">
            <input type="hidden" name="app_id" value="<?= $app_id ?>">
            
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">Doctor's Diagnosis</label>
                <textarea name="diagnosis" class="w-full border border-slate-200 p-4 rounded-xl focus:border-[#0A5B94] outline-none" rows="3" placeholder="Enter clinical diagnosis..."><?= htmlspecialchars($record['hr_diagnosis_summary'] ?? '') ?></textarea>
            </div>

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">Prescription</label>
                <div id="medicineList" class="space-y-4">
                    <?php if (!empty($medicines)): foreach($medicines as $med): ?>
                        <div class="border border-slate-200 p-4 rounded-xl bg-slate-50">
                            <input type="text" name="med_name[]" value="<?= htmlspecialchars($med['name']) ?>" placeholder="Medicine Name" class="w-full border p-2 rounded mb-2">
                            <textarea name="med_instr[]" placeholder="Instructions" class="w-full border p-2 rounded" rows="2"><?= htmlspecialchars($med['instr']) ?></textarea>
                        </div>
                    <?php endforeach; else: ?>
                        <div class="border border-slate-200 p-4 rounded-xl bg-slate-50">
                            <input type="text" name="med_name[]" placeholder="Medicine Name" class="w-full border p-2 rounded mb-2">
                            <textarea name="med_instr[]" placeholder="Instructions (e.g., 2 times/day after meal)" class="w-full border p-2 rounded" rows="2"></textarea>
                        </div>
                    <?php endif; ?>
                </div>
                <button type="button" onclick="addMedicine()" class="mt-3 text-sm text-[#0A5B94] font-bold hover:underline">
                    <i class="fa-solid fa-plus mr-1"></i> Add Another Medicine
                </button>
            </div>

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">Doctor's Notes</label>
                <textarea name="notes" class="w-full border border-slate-200 p-4 rounded-xl focus:border-[#0A5B94] outline-none" rows="2" placeholder="Any additional notes..."><?= htmlspecialchars($record['hr_notes'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="w-full bg-[#0A5B94] text-white py-4 rounded-xl font-bold text-sm shadow-md hover:bg-[#084b7a] transition">Update Medical Record</button>
        </form>
    </div>

    <script>
        function addMedicine() {
            const container = document.getElementById('medicineList');
            const div = document.createElement('div');
            div.className = "border border-slate-200 p-4 rounded-xl bg-slate-50";
            div.innerHTML = `<input type="text" name="med_name[]" placeholder="Medicine Name" class="w-full border p-2 rounded mb-2">
                             <textarea name="med_instr[]" placeholder="Instructions" class="w-full border p-2 rounded" rows="2"></textarea>`;
            container.appendChild(div);
        }
    </script>
</body>
</html>