<?php
// login.php
session_start();
require_once 'db_connect.php';

$error = '';
$success_msg = '';

// Nhận thông báo từ trang đăng ký chuyển hướng sang (Query String)
if (isset($_GET['signup']) && $_GET['signup'] === 'success') {
    $success_msg = 'Account created successfully! Please sign in with your credentials.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (!empty($email) && !empty($password)) {
        
        // =================================================================
        // VAI TRÒ 1: KIỂM TRA BẢNG ADMINS (Admin)
        // =================================================================
        // Tìm admin có email này và status = 'Active'
        // SELECT * = Lấy toàn bộ cột để có password_hash
        // WHERE ad_status = 'Active' = Chỉ lấy admin đang hoạt động
        $stmt = $pdo->prepare("SELECT * FROM Admins WHERE ad_email = ? AND ad_status = 'Active'");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin) {
            // Kiểm tra password: Hỗ trợ cả plain text (=) và hash (password_verify)
            if ($password === $admin['ad_password_hash'] || password_verify($password, $admin['ad_password_hash'])) {
                // Login thành công - Lưu session
                $_SESSION['user_id'] = $admin['ad_admin_id'];      // ID admin
                $_SESSION['role'] = 'Admin';                       // Vai trò
                $_SESSION['name'] = $admin['ad_full_name'];        // Tên hiển thị
                
                // Chuyển hướng về dashboard của admin
                header("Location: admin_dashboard.php"); 
                exit;
            }
        }

        // =================================================================
        // VAI TRÒ 2: KIỂM TRA BẢNG DOCTORS (Bác sĩ)
        // =================================================================
        // Tìm bác sĩ có email này và status = 1 (hoạt động)
        // do_is_active = 1 = Chỉ lấy bác sĩ đang hoạt động
        $stmt = $pdo->prepare("SELECT * FROM Doctors WHERE do_email = ? AND do_is_active = 1");
        $stmt->execute([$email]);
        $doctor = $stmt->fetch();

        if ($doctor) {
            // Kiểm tra password
            if ($password === $doctor['do_password_hash'] || password_verify($password, $doctor['do_password_hash'])) {
                // Login thành công - Lưu session
                $_SESSION['user_id'] = $doctor['do_doctor_id'];
                $_SESSION['role'] = 'Doctor';
                $_SESSION['name'] = $doctor['do_first_name'] . ' ' . $doctor['do_last_name'];
                
                // Chuyển hướng về dashboard của bác sĩ
                header("Location: doctor_dashboard.php");
                exit;
            }
        }

        // =================================================================
        // VAI TRÒ 3: KIỂM TRA BẢNG PATIENTS (Bệnh nhân)
        // =================================================================
        // Tìm bệnh nhân có email này
        // Không cần kiểm tra status vì Patients không có cột status
        $stmt = $pdo->prepare("SELECT * FROM Patients WHERE pa_email = ?");
        $stmt->execute([$email]);
        $patient = $stmt->fetch();

        if ($patient) {
            // Kiểm tra password
            if ($password === $patient['pa_password_hash'] || password_verify($password, $patient['pa_password_hash'])) {
                // Login thành công - Lưu session
                $_SESSION['user_id'] = $patient['pa_patient_id'];
                $_SESSION['role'] = 'Patient';
                $_SESSION['name'] = $patient['pa_first_name'] . ' ' . $patient['pa_last_name'];
                
                // Chuyển hướng về trang chủ patient
                header("Location: index.php"); 
                exit;
            }
        }

        // Nếu email không tồn tại trong 3 bảng trên hoặc password sai
        $error = 'Incorrect email or password, or account has been deactivated.';
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - Vinmec CRM</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-cover bg-center h-screen flex items-center justify-center relative" style="background-image: url('data3.webp');">
    
    <div class="absolute inset-0 bg-[#0A5B94]/30 backdrop-blur-sm"></div>

    <div class="bg-white rounded-3xl shadow-2xl p-10 max-w-md w-full z-10 space-y-6 mx-4">
        <div class="text-center space-y-2">
            <h1 class="text-3xl font-bold text-[#0A5B94]">Sign In</h1>
            <p class="text-slate-500 text-sm">Access your medical records and book appointments.</p>
        </div>

        <?php if (!empty($success_msg)): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-600 text-xs p-3 rounded-lg text-center font-medium">
                <?= htmlspecialchars($success_msg) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="bg-rose-50 border border-rose-200 text-rose-600 text-xs p-3 rounded-lg text-center font-medium">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST" class="space-y-4">
            <div class="space-y-1">
                <label class="text-xs font-semibold text-slate-600">Email Address</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i class="fa-regular fa-envelope"></i></span>
                    <input type="email" name="email" required placeholder="hachi@example.com" class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#0A5B94] transition">
                </div>
            </div>

            <div class="space-y-1">
                <label class="text-xs font-semibold text-slate-600">Password</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" id="password" name="password" required placeholder="••••••••" class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#0A5B94] transition">
                    <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 cursor-pointer hover:text-slate-600" onclick="togglePassword()"><i class="fa-regular fa-eye" id="toggleIcon"></i></span>
                </div>
            </div>

            <div class="flex justify-between items-center text-xs pt-1">
                <label class="flex items-center space-x-2 text-slate-500 cursor-pointer">
                    <input type="checkbox" class="rounded border-slate-300 text-[#0A5B94] focus:ring-[#0A5B94]">
                    <span>Remember me</span>
                </label>
                <a href="#" class="text-[#0A5B94] font-semibold hover:underline">Forgot Password?</a>
            </div>

            <button type="submit" class="w-full bg-[#0A5B94] hover:bg-[#084b7a] text-white font-semibold py-3 rounded-xl transition shadow-md flex items-center justify-center space-x-2 text-sm">
                <span>Sign In</span> <i class="fa-solid fa-arrow-right text-xs"></i>
            </button>
        </form>

        <div class="relative flex py-2 items-center text-xs text-slate-400 uppercase">
            <div class="flex-grow border-t border-slate-200"></div>
            <span class="flex-shrink mx-4">Or continue with</span>
            <div class="flex-grow border-t border-slate-200"></div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <button class="border border-slate-200 rounded-xl py-2 flex items-center justify-center space-x-2 text-xs font-medium text-slate-600 hover:bg-slate-50 transition"><i class="fa-brands fa-google text-rose-500 text-sm"></i> <span>Google</span></button>
            <button class="border border-slate-200 rounded-xl py-2 flex items-center justify-center space-x-2 text-xs font-medium text-slate-600 hover:bg-slate-50 transition"><i class="fa-brands fa-facebook text-blue-600 text-sm"></i> <span>Facebook</span></button>
        </div>

        <div class="text-center text-xs text-slate-500 pt-2">
            New to Vinmec? <a href="signup.php" class="text-[#0A5B94] font-bold hover:underline">Create an account</a>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordField = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>