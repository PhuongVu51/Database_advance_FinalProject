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

    if (!empty($first_name) && !empty($last_name) && !empty($phone_number) && !empty($email) && !empty($citizen_id) && !empty($password)) {
        try {
            // Check trùng lặp theo tên cột mới (pa_...)
            $check_stmt = $pdo->prepare("SELECT pa_email FROM Patients WHERE pa_email = ? OR pa_phone_number = ? OR pa_citizen_id = ?");
            $check_stmt->execute([$email, $phone_number, $citizen_id]);
            
            if ($check_stmt->rowCount() > 0) {
                $error = 'Email, Phone number, or Citizen ID already registered.';
            } else {
                $password_hash = password_hash($password, PASSWORD_BCRYPT);
                $salt = bin2hex(random_bytes(16)); 

                $insert_query = "
                    INSERT INTO Patients (pa_first_name, pa_last_name, pa_password_hash, pa_salt, pa_phone_number, pa_email, pa_citizen_id) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ";
                $insert_stmt = $pdo->prepare($insert_query);
                $insert_stmt->execute([$first_name, $last_name, $password_hash, $salt, $phone_number, $email, $citizen_id]);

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
</head>
<body class="bg-cover bg-center h-screen flex items-center justify-center relative" style="background-image: url('https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&q=80&w=2000');">
    <div class="absolute inset-0 bg-[#0A5B94]/30 backdrop-blur-sm"></div>
    <div class="bg-white rounded-3xl shadow-2xl p-10 max-w-lg w-full z-10 space-y-6 mx-4">
        <h1 class="text-3xl font-bold text-center text-[#0A5B94]">Create Account</h1>
        <?php if (!empty($error)): ?><div class="bg-rose-50 text-rose-600 text-xs p-3 rounded-lg text-center"><?= $error ?></div><?php endif; ?>
        <form action="signup.php" method="POST" class="grid grid-cols-2 gap-4">
            <input type="text" name="first_name" required placeholder="First Name" class="w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:border-[#0A5B94]">
            <input type="text" name="last_name" required placeholder="Last Name" class="w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:border-[#0A5B94]">
            <input type="text" name="phone_number" required placeholder="Phone Number" class="col-span-2 w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:border-[#0A5B94]">
            <input type="email" name="email" required placeholder="Email Address" class="col-span-2 w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:border-[#0A5B94]">
            <input type="text" name="citizen_id" required placeholder="Citizen ID" class="col-span-2 w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:border-[#0A5B94]">
            <input type="password" name="password" required placeholder="Password" class="col-span-2 w-full px-4 py-2.5 rounded-xl border text-sm focus:outline-none focus:border-[#0A5B94]">
            <button type="submit" class="col-span-2 bg-[#0A5B94] hover:bg-[#084b7a] text-white font-semibold py-3 rounded-xl text-sm transition shadow-md">Register Account</button>
        </form>
    </div>
</body>
</html>