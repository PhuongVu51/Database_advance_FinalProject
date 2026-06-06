<?php
require_once 'db_connect.php';

echo "=== CHECK DATABASE ===" . PHP_EOL;

// Check specialties
$specs = $pdo->query("SELECT * FROM Specializations")->fetchAll(PDO::FETCH_ASSOC);
echo "\nSpecialties:\n";
print_r($specs);

// Check doctors
$doctors = $pdo->query("SELECT do_doctor_id, do_first_name, do_last_name, do_spec_id, do_is_active FROM Doctors LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
echo "\nDoctors:\n";
print_r($doctors);

// Check doctors with spec_id = 2 (Cardiology)
$cardio_doctors = $pdo->query("SELECT do_doctor_id, do_first_name, do_last_name, do_spec_id, do_is_active FROM Doctors WHERE do_spec_id = 2 AND do_is_active = 1")->fetchAll(PDO::FETCH_ASSOC);
echo "\nCardiology Doctors (active):\n";
print_r($cardio_doctors);
?>