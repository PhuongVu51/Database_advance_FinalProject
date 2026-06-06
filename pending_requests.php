<?php
session_start();
require_once 'db_connect.php';

// =========================================================================
// UPDATE - Xác nhận thanh toán appointment
// =========================================================================
// Mục đích: Khi admin click "Confirm Payment", thay đổi status từ 'Pending' → 'Confirmed'
// UPDATE: Cập nhật dữ liệu thay vì SELECT
// SET ap_status = 'Confirmed': Thay đổi status thành Confirmed
// WHERE ap_appointment_id = ?: Chỉ cập nhật appointment cụ thể
// Xử lý xác nhận thanh toán
if (isset($_POST['confirm_payment'])) {
    $ap_id = $_POST['appointment_id'];
    
    // UPDATE: Thay đổi status từ 'Pending' → 'Confirmed'
    $stmt = $pdo->prepare("UPDATE Appointments SET ap_status = 'Confirmed' WHERE ap_appointment_id = ?");
    $stmt->execute([$ap_id]);
    
    // Redirect lại trang để refresh danh sách
    header("Location: pending_requests.php");
    exit;
}

// =========================================================================
// SELECT - Lấy danh sách appointment chưa xác nhận
// =========================================================================
// Mục đích: Hiển thị danh sách appointment còn pending để admin xác nhận thanh toán
// ap.* = Lấy toàn bộ cột từ bảng Appointments
// p.pa_first_name, p.pa_last_name = Lấy tên, họ bệnh nhân
// JOIN Patients: Kết nối để lấy thông tin bệnh nhân
// WHERE ap.ap_status = 'Pending': Chỉ lấy appointment chưa được xác nhận
// ORDER BY ASC: Sắp xếp từ sớm đến muộn (appointment sớm được xử lý trước)
$stmt = $pdo->query("
    SELECT ap.*, 
           p.pa_first_name,                        -- Tên bệnh nhân
           p.pa_last_name                          -- Họ bệnh nhân
    FROM Appointments ap 
    JOIN Patients p ON ap.ap_patient_id = p.pa_patient_id 
    WHERE ap.ap_status = 'Pending'                 -- Chỉ lấy appointment chưa xác nhận
    ORDER BY ap.ap_appointment_datetime ASC        -- Sắp xếp theo thời gian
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