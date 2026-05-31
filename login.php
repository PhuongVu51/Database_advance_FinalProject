<?php
// login.php
session_start();
require_once 'db_connect.php';

$error = '';
$success_msg = '';

if (isset($_GET['signup']) && $_GET['signup'] === 'success') {
    $success_msg = 'Account created successfully! Please sign in with your credentials.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (!empty($email) && !empty($password)) {
        // 1. Kiểm tra bảng Admins (Cột mới: ad_...)
        $stmt = $pdo->prepare("SELECT * FROM Admins WHERE ad_email = ? AND ad_status = 'Active'");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin) {
            if ($password === $admin['ad_password_hash'] || password_verify($password, $admin['ad_password_hash'])) {
                $_SESSION['user_id'] = $admin['ad_admin_id'];
                $_SESSION['role'] = 'Admin';
                $_SESSION['name'] = $admin['ad_full_name'];
                header("Location: index.php"); 
                exit;
            }
        }

        // 2. Kiểm tra bảng Doctors (Cột mới: do_...)
        $stmt = $pdo->prepare("SELECT * FROM Doctors WHERE do_email = ? AND do_is_active = 1");
        $stmt->execute([$email]);
        $doctor = $stmt->fetch();

        if ($doctor) {
            if ($password === $doctor['do_password_hash'] || password_verify($password, $doctor['do_password_hash'])) {
                $_SESSION['user_id'] = $doctor['do_doctor_id'];
                $_SESSION['role'] = 'Doctor';
                $_SESSION['name'] = $doctor['do_first_name'] . ' ' . $doctor['do_last_name'];
                header("Location: index.php"); 
                exit;
            }
        }

        // 3. Kiểm tra bảng Patients (Cột mới: pa_...)
        $stmt = $pdo->prepare("SELECT * FROM Patients WHERE pa_email = ?");
        $stmt->execute([$email]);
        $patient = $stmt->fetch();

        if ($patient) {
            if ($password === $patient['pa_password_hash'] || password_verify($password, $patient['pa_password_hash'])) {
                $_SESSION['user_id'] = $patient['pa_patient_id'];
                $_SESSION['role'] = 'Patient';
                $_SESSION['name'] = $patient['pa_first_name'] . ' ' . $patient['pa_last_name'];
                header("Location: index.php"); 
                exit;
            }
        }

        $error = 'Invalid email or password.';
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
<body class="bg-cover bg-center h-screen flex items-center justify-center relative" style="background-image: url('https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&q=80&w=2000');">
    <div class="absolute inset-0 bg-[#0A5B94]/30 backdrop-blur-sm"></div>
    <div class="bg-white rounded-3xl shadow-2xl p-10 max-w-md w-full z-10 space-y-6 mx-4">
        <div class="text-center space-y-2">
            <h1 class="text-3xl font-bold text-[#0A5B94]">Sign In</h1>
            <p class="text-slate-500 text-sm">Access your CRM platform account.</p>
        </div>

        <?php if (!empty($success_msg)): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-600 text-xs p-3 rounded-lg text-center font-medium"><?= $success_msg ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="bg-rose-50 border border-rose-200 text-rose-600 text-xs p-3 rounded-lg text-center font-medium"><?= $error ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST" class="space-y-4">
            <input type="email" name="email" required placeholder="Email Address" class="w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:border-[#0A5B94]">
            <input type="password" name="password" required placeholder="Password" class="w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:border-[#0A5B94]">
            <button type="submit" class="w-full bg-[#0A5B94] hover:bg-[#084b7a] text-white font-semibold py-3 rounded-xl text-sm transition">Sign In</button>
        </form>
        <div class="text-center text-xs text-slate-500">New to Vinmec? <a href="signup.php" class="text-[#0A5B94] font-bold hover:underline">Create an account</a></div>
    </div>
</body>
</html>