<?php
// get_doctors.php
require_once 'db_connect.php';

if (isset($_GET['spec_id'])) {
    $spec_id = intval($_GET['spec_id']);
    
    // Câu lệnh truy vấn đồng bộ hoàn toàn theo tiền tố bảng do_ và do_spec_id của bạn
    $stmt = $pdo->prepare("
        SELECT 
            do_doctor_id AS doctor_id, 
            do_first_name AS first_name, 
            do_last_name AS last_name, 
            do_degree AS degree 
        FROM Doctors 
        WHERE do_spec_id = ? AND do_is_active = 1
    ");
    $stmt->execute([$spec_id]);
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Trả về dữ liệu JSON sạch cho phía giao diện nhận
    header('Content-Type: application/json');
    echo json_encode($doctors);
    exit;
}
?>