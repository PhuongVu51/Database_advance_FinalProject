<?php
// signup.php
require_once 'db_connect.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $phone_number = trim($_POST['phone_number']);
    $email = trim($_POST['email']);
    $citizen_id = trim($_POST['citizen_id']);
    $password = trim($_POST['password']);
    
    // Các thông tin mở rộng
    $dob = $_POST['dob'] ?? null;
    $gender = $_POST['gender'] ?? 'Male';
    $address = trim($_POST['address'] ?? '');
    $weight = !empty($_POST['weight']) ? (float)$_POST['weight'] : null;
    $height = !empty($_POST['height']) ? (float)$_POST['height'] : null;
    $blood_type = trim($_POST['blood_type'] ?? '');

    if (!empty($first_name) && !empty($last_name) && !empty($phone_number) && !empty($email) && !empty($citizen_id) && !empty($password)) {
        try {
            // Check trùng lặp tài khoản dựa trên cấu trúc cột pa_...
            $check_stmt = $pdo->prepare("SELECT pa_email FROM Patients WHERE pa_email = ? OR pa_phone_number = ? OR pa_citizen_id = ?");
            $check_stmt->execute([$email, $phone_number, $citizen_id]);
            
            if ($check_stmt->rowCount() > 0) {
                $error = 'Email, Phone number, or Citizen ID already registered.';
            } else {
                // Cơ chế băm mật khẩu bảo mật chuẩn hệ thống
                $password_hash = password_hash($password, PASSWORD_BCRYPT);
                $salt = bin2hex(random_bytes(16)); 

                $insert_query = "
                    INSERT INTO Patients (pa_first_name, pa_last_name, pa_password_hash, pa_salt, pa_phone_number, pa_email, pa_citizen_id, pa_dob, pa_gender, pa_address, pa_weight, pa_height, pa_blood_type) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ";
                $insert_stmt = $pdo->prepare($insert_query);
                $insert_stmt->execute([$first_name, $last_name, $password_hash, $salt, $phone_number, $email, $citizen_id, $dob, $gender, $address, $weight, $height, $blood_type]);

                // Đăng ký xong nhảy thẳng về login kèm trạng thái thành công
                header("Location: login.php?signup=success");
                exit;
            }
        } catch (\PDOException $e) {
            $error = 'System error: ' . $e->getMessage();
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - Vinmec CRM</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-cover bg-center h-screen flex items-center justify-center relative" style="background-image: url('data3.webp');">
    
    <div class="absolute inset-0 bg-[#0A5B94]/30 backdrop-blur-sm"></div>

    <div class="bg-white rounded-3xl shadow-2xl p-10 max-w-lg w-full z-10 space-y-6 mx-4 overflow-y-auto max-h-[90vh]">
        <div class="text-center space-y-1">
            <h1 class="text-3xl font-bold text-[#0A5B94]">Create Account</h1>
            <p class="text-slate-500 text-sm">Join Vinmec CRM to manage appointments online.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="bg-rose-50 border border-rose-200 text-rose-600 text-xs p-3 rounded-lg text-center font-medium">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form action="signup.php" method="POST" class="grid grid-cols-2 gap-4">
            <div class="space-y-1 col-span-1">
                <label class="text-xs font-semibold text-slate-600">First Name *</label>
                <input type="text" name="first_name" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#0A5B94] transition">
            </div>
            <div class="space-y-1 col-span-1">
                <label class="text-xs font-semibold text-slate-600">Last Name *</label>
                <input type="text" name="last_name" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#0A5B94] transition">
            </div>
            <div class="space-y-1 col-span-2">
                <label class="text-xs font-semibold text-slate-600">Phone Number *</label>
                <input type="text" name="phone_number" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#0A5B94] transition">
            </div>
            <div class="space-y-1 col-span-2">
                <label class="text-xs font-semibold text-slate-600">Email Address *</label>
                <input type="email" name="email" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#0A5B94] transition">
            </div>
            <div class="space-y-1 col-span-2">
                <label class="text-xs font-semibold text-slate-600">Citizen ID (CCCD) *</label>
                <input type="text" name="citizen_id" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#0A5B94] transition">
            </div>
            <div class="space-y-1 col-span-2">
                <label class="text-xs font-semibold text-slate-600">Password *</label>
                <input type="password" name="password" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#0A5B94] transition">
            </div>

            <!-- Thông tin mở rộng -->
            <div class="space-y-1 col-span-1">
                <label class="text-xs font-semibold text-slate-600">Date of Birth</label>
                <input type="date" name="dob" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#0A5B94] transition">
            </div>
            <div class="space-y-1 col-span-1">
                <label class="text-xs font-semibold text-slate-600">Gender</label>
                <select name="gender" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#0A5B94] transition">
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="space-y-1 col-span-2">
                <label class="text-xs font-semibold text-slate-600">Address</label>
                <input type="text" name="address" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#0A5B94] transition">
            </div>
            <div class="space-y-1 col-span-1">
                <label class="text-xs font-semibold text-slate-600">Height (cm)</label>
                <input type="number" name="height" step="0.1" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#0A5B94] transition">
            </div>
            <div class="space-y-1 col-span-1">
                <label class="text-xs font-semibold text-slate-600">Weight (kg)</label>
                <input type="number" name="weight" step="0.1" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#0A5B94] transition">
            </div>
            <div class="space-y-1 col-span-2">
                <label class="text-xs font-semibold text-slate-600">Blood Type</label>
                <input type="text" name="blood_type" placeholder="e.g., O+, A-, B+, AB-" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#0A5B94] transition">
            </div>

            <button type="submit" class="col-span-2 w-full mt-2 bg-[#0A5B94] hover:bg-[#084b7a] text-white font-semibold py-3 rounded-xl transition shadow-md text-sm">
                Register Account
            </button>
        </form>

        <div class="text-center text-xs text-slate-500">
            Already have an account? <a href="login.php" class="text-[#0A5B94] font-bold hover:underline">Sign In</a>
        </div>
    </div>
</body>
</html>