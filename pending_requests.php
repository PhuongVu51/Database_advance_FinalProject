<?php
session_start();
require_once 'db_connect.php';

// Xử lý xác nhận thanh toán
if (isset($_POST['confirm_payment'])) {
    $ap_id = $_POST['appointment_id'];
    $stmt = $pdo->prepare("UPDATE Appointments SET ap_status = 'Confirmed' WHERE ap_appointment_id = ?");
    $stmt->execute([$ap_id]);
    header("Location: pending_requests.php");
    exit;
}

$stmt = $pdo->query("
    SELECT ap.*, p.pa_first_name, p.pa_last_name 
    FROM Appointments ap 
    JOIN Patients p ON ap.ap_patient_id = p.pa_patient_id 
    WHERE ap.ap_status = 'Pending'
    ORDER BY ap.ap_appointment_datetime ASC
");
$pending_list = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Pending Payments - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50">
    <?php include 'header_admin.php'; ?>
    <main class="max-w-6xl mx-auto p-8">
        <h2 class="text-2xl font-bold mb-6">Pending Payment Requests</h2>
        <div class="bg-white rounded-xl border shadow-sm p-6">
            <table class="w-full text-left">
                <thead>
                    <tr class="text-slate-400 text-xs border-b">
                        <th class="pb-4">PATIENT</th>
                        <th class="pb-4">DATE & TIME</th>
                        <th class="pb-4">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($pending_list as $row): ?>
                    <tr class="border-b">
                        <td class="py-4 font-bold"><?= $row['pa_first_name'].' '.$row['pa_last_name'] ?></td>
                        <td class="py-4"><?= $row['ap_appointment_datetime'] ?></td>
                        <td class="py-4">
                            <form method="POST">
                                <input type="hidden" name="appointment_id" value="<?= $row['ap_appointment_id'] ?>">
                                <button type="submit" name="confirm_payment" class="bg-[#0A5B94] text-white px-4 py-2 rounded-lg text-xs font-bold hover:bg-[#084b7a]">
                                    Confirm Payment
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>