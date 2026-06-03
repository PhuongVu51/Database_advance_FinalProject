<?php
// header.php
// Đảm bảo session_start() đã được gọi ở các file trang gọi header này
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$role = $_SESSION['role'] ?? 'Guest'; 
$user_name = $_SESSION['name'] ?? 'Guest';
?>
<nav class="bg-white border-b border-slate-100 sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-6 lg:px-8">
        <div class="flex justify-between h-20 items-center">
            
            <!-- Left: Logo & Menu -->
            <div class="flex items-center space-x-12">
                <a href="<?= ($role === 'Doctor') ? 'doctor_dashboard.php' : 'index.php' ?>" class="flex items-center space-x-2">
                    <span class="text-2xl font-bold text-[#0A5B94] tracking-tight">VINMEC</span>
                </a>
                <div class="hidden md:flex items-center space-x-8 text-sm font-medium text-slate-600">
                    <?php if ($role === 'Doctor'): ?>
                        <!-- MENU DÀNH RIÊNG CHO DOCTOR -->
                        <a href="doctor_dashboard.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'doctor_dashboard.php') ? 'text-[#0A5B94] font-bold' : 'hover:text-[#0A5B94]' ?>">Home</a>
                        <a href="appointments.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'appointments.php') ? 'text-[#0A5B94] font-bold' : 'hover:text-[#0A5B94]' ?>">Appointments</a>
                        <a href="patients.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'patients.php') ? 'text-[#0A5B94] font-bold' : 'hover:text-[#0A5B94]' ?>">Patients</a>
                        <a href="consultations.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'consultations.php' || basename($_SERVER['PHP_SELF']) == 'consultation_details.php') ? 'text-[#0A5B94] font-bold' : 'hover:text-[#0A5B94]' ?>">Consultations</a>
                    <?php else: ?>
                        <!-- MENU CHUNG CHO PATIENT VÀ GUEST -->
                        <a href="#" class="hover:text-[#0A5B94]">Specialties</a>
                        <a href="#" class="hover:text-[#0A5B94]">Patient Guide</a>
                        <a href="#" class="hover:text-[#0A5B94]">About Us</a>
                        
                        <!-- CHỈ HIỂN THỊ SUSTAINABILITY CHO GUEST -->
                        <?php if ($role === 'Guest'): ?>
                            <a href="#" class="hover:text-[#0A5B94]">Sustainability</a>
                        <?php endif; ?>
                        
                        <!-- CHỈ RIÊNG PATIENT MỚI THẤY MỤC APPOINTMENTS NÀY -->
                        <?php if ($role === 'Patient'): ?>
                            <a href="patient_dashboard.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'patient_dashboard.php') ? 'text-[#0A5B94] font-bold' : 'hover:text-[#0A5B94]' ?>">Appointments</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right: Icons, Book Button & User Info -->
            <div class="flex items-center space-x-6">
                <!-- Icons (Globe, Search, Calendar) -->
                <div class="flex items-center gap-4 text-slate-600 text-lg">
                    <i class="fa-solid fa-globe cursor-pointer hover:text-[#0A5B94]"></i> 
                    <i class="fa-solid fa-magnifying-glass cursor-pointer hover:text-[#0A5B94]"></i> 
                    <i class="fa-regular fa-calendar cursor-pointer hover:text-[#0A5B94]"></i>
                </div>

                <!-- ẨN NÚT BOOK APPOINTMENT NẾU LÀ DOCTOR -->
                <?php if ($role !== 'Doctor'): ?>
                <a href="book_appointment.php" class="bg-[#0A5B94] hover:bg-[#084b7a] text-white px-4 py-2.5 rounded-lg text-sm font-bold transition shadow-sm">
                    Book Appointment
                </a>
                <?php endif; ?>

                <!-- Hiển thị theo User Role -->
                <?php if ($role === 'Patient' || $role === 'Doctor'): ?>
                    <div class="flex items-center space-x-4 border-l border-slate-200 pl-6">
                        <span class="text-sm font-semibold text-slate-700 flex items-center">
                            <?php if ($role === 'Doctor'): ?>
                                <i class="fa-solid fa-user-doctor border border-slate-300 text-slate-500 rounded-full p-2 mr-2"></i>
                            <?php else: ?>
                                <i class="fa-regular fa-user border border-slate-300 text-slate-500 rounded-full p-2 mr-2"></i> 
                            <?php endif; ?>
                            
                            Hi, <?= htmlspecialchars($user_name) ?>
                            <span class="bg-blue-50 text-[#0A5B94] text-[10px] font-bold px-2 py-1 rounded ml-2 uppercase"><?= htmlspecialchars($role) ?></span>
                        </span>
                        <a href="logout.php" class="text-xs text-rose-500 font-bold hover:underline">Log Out</a>
                    </div>
                <?php else: ?>
                    <div class="flex items-center space-x-4 border-l border-slate-200 pl-6">
                        <a href="login.php" class="border border-slate-300 hover:border-[#0A5B94] text-slate-600 hover:text-[#0A5B94] px-5 py-2.5 rounded-lg text-sm font-bold transition">Log In</a>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</nav>