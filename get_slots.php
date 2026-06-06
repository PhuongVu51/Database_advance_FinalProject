<?php
require_once 'db_connect.php';

// Nhận doctor_id và date từ GET request (được gọi từ JavaScript trong book_appointment.php)
if (isset($_GET['doctor_id']) && isset($_GET['date'])) {
    $doctor_id = intval($_GET['doctor_id']); // Chuyển đổi sang số nguyên để tránh SQL injection
    $date = $_GET['date']; // Ngày dưới dạng YYYY-MM-DD
    
    // QUERY: Lấy danh sách các giờ đã được booked cho bác sĩ vào ngày cụ thể
    // TIME(ap_appointment_datetime) = Lấy chỉ phần giờ:phút:giây từ cột DATETIME
    // DATE(ap_appointment_datetime) = Lấy chỉ phần ngày từ cột DATETIME
    // ap_status != 'Cancelled' = Chỉ lấy những appointment chưa bị hủy
    $stmt = $pdo->prepare("
        SELECT TIME(ap_appointment_datetime) as booked_time
        FROM Appointments
        WHERE ap_doctor_id = ? 
          AND DATE(ap_appointment_datetime) = ? 
          AND ap_status != 'Cancelled'
    ");
    
    // Thực thi query với parameter binding (tránh SQL injection)
    $stmt->execute([$doctor_id, $date]);
    
    // Lấy tất cả kết quả và chỉ lấy cột 'booked_time' (PDO::FETCH_COLUMN)
    $booked = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Trả về JSON để JavaScript xử lý
    header('Content-Type: application/json');
    echo json_encode($booked);
    exit;
}

// Nếu không có parameter, trả về array rỗng
header('Content-Type: application/json');
echo json_encode([]);
?>
