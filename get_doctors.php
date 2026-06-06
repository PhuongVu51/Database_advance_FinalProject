<?php
require_once 'db_connect.php';

// Nhận specialty_id từ GET request (được gọi từ JavaScript khi người dùng chọn specialty)
if (isset($_GET['spec_id'])) {
    $spec_id = intval($_GET['spec_id']); // Chuyển đổi sang số nguyên để tránh SQL injection
    
    // QUERY: Lấy danh sách bác sĩ theo chuyên khoa
    // do_spec_id = ? = Lọc những bác sĩ có chuyên khoa trùng với spec_id
    // do_is_active = 1 = Chỉ lấy những bác sĩ đang hoạt động (không bị khóa)
    // Rename cột: AS doctor_id, AS first_name, v.v. để khớp với expect của JavaScript
    $stmt = $pdo->prepare("
        SELECT 
            do_doctor_id AS doctor_id,          -- ID bác sĩ
            do_first_name AS first_name,        -- Tên
            do_last_name AS last_name,          -- Họ
            do_degree AS degree                 -- Bằng cấp (VD: Dr., Prof.)
        FROM Doctors 
        WHERE do_spec_id = ?                    -- Lọc theo chuyên khoa
          AND do_is_active = 1                  -- Chỉ lấy bác sĩ hoạt động
    ");
    
    // Thực thi query với parameter binding
    $stmt->execute([$spec_id]);
    
    // Lấy tất cả bác sĩ dưới dạng array
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug: Log spec_id và số bác sĩ tìm được
    error_log("GET_DOCTORS: spec_id=$spec_id, found=" . count($doctors) . " doctors");
    
    // Nếu không tìm thấy bác sĩ, log tất cả bác sĩ trong database
    if (empty($doctors)) {
        $all_doctors = $pdo->query("SELECT do_doctor_id, do_first_name, do_spec_id, do_is_active FROM Doctors")->fetchAll(PDO::FETCH_ASSOC);
        error_log("ALL_DOCTORS_IN_DB: " . json_encode($all_doctors));
    }
    
    // Trả về JSON để JavaScript xử lý
    header('Content-Type: application/json');
    echo json_encode($doctors);
    exit;
}
?>