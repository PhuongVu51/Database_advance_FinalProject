<?php
// header_admin.php
// Đảm bảo session_start() đã được gọi ở các file trang gọi header này
$admin_name = $_SESSION['name'] ?? 'Admin';
?>
<nav class="bg-white border-b border-slate-100 sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-6 lg:px-8">
        <div class="flex justify-between h-20 items-center">
            <div class="flex items-center space-x-12">
                <a href="admin_dashboard.php" class="flex items-center space-x-2">
                    <span class="text-2xl font-bold text-[#0A5B94] tracking-tight">VINMEC</span>
                    <span class="text-xs text-slate-400 font-normal border-l border-slate-200 pl-2 ml-2">Admin Portal</span>
                </a>
                <div class="hidden md:flex space-x-8 text-sm font-medium text-slate-600">
                    <a href="admin_dashboard.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php') ? 'text-[#0A5B94] font-bold' : '' ?>">Home</a>
                    <a href="admin_appointments.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'admin_appointments.php') ? 'text-[#0A5B94] font-bold' : '' ?>">Appointments</a>
                    <a href="admin_patients.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'admin_patients.php') ? 'text-[#0A5B94] font-bold' : '' ?>">Patients</a>
                    <a href="manage_doctors.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'manage_doctors.php') ? 'text-[#0A5B94] font-bold' : '' ?>">Doctors</a>
                    <a href="admin_consultations.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'admin_consultations.php') ? 'text-[#0A5B94] font-bold' : '' ?>">Consultations</a>
                </div>
            </div>

            <div class="flex items-center space-x-6">
                <span class="text-sm font-semibold text-slate-700">
                    <i class="fa-solid fa-user-shield border border-slate-300 rounded-full p-2 mr-1"></i> 
                    Hi, <?= htmlspecialchars($admin_name) ?>
                </span>
                <a href="logout.php" class="text-xs text-rose-500 font-bold hover:underline">Log Out</a>
            </div>
        </div>
    </div>
</nav>