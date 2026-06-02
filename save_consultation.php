<?php
session_start();
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $app_id = $_POST['app_id'];
    $diagnosis = $_POST['diagnosis'];
    $notes = $_POST['notes'];
    
    // 1. Lưu hồ sơ bệnh án (vào Health_Records)
    $stmt = $pdo->prepare("SELECT ap_patient_id, ap_doctor_id FROM Appointments WHERE ap_appointment_id = ?");
    $stmt->execute([$app_id]);
    $app = $stmt->fetch();

    $insert = $pdo->prepare("INSERT INTO Health_Records (hr_patient_id, hr_doctor_id, hr_diagnosis_summary, hr_notes, hr_visit_date) VALUES (?, ?, ?, ?, NOW())");
    $insert->execute([$app['ap_patient_id'], $app['ap_doctor_id'], $diagnosis, $notes]);

    // 2. Lưu thuốc vào bảng Prescriptions
    if (!empty($_POST['med_name'])) {
        $stmt_med = $pdo->prepare("INSERT INTO Prescriptions (pr_appointment_id, pr_medicine_name, pr_instructions) VALUES (?, ?, ?)");
        for ($i = 0; $i < count($_POST['med_name']); $i++) {
            if (!empty($_POST['med_name'][$i])) {
                $stmt_med->execute([$app_id, $_POST['med_name'][$i], $_POST['med_instr'][$i]]);
            }
        }
    }

    // 3. Cập nhật trạng thái
    $update_app = $pdo->prepare("UPDATE Appointments SET ap_status = 'Completed' WHERE ap_appointment_id = ?");
    $update_app->execute([$app_id]);

    header("Location: doctor_dashboard.php?status=success");
    exit;
}
?>