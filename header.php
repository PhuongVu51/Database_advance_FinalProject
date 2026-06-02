<?php
// header.php
?>
<nav class="bg-white border-b px-8 py-4 flex justify-between items-center">
    <div class="flex items-center gap-12">
        <h1 class="text-2xl font-bold text-[#0A5B94]">VINMEC</h1>
        <div class="flex gap-6 text-sm font-medium text-slate-600">
            <a href="doctor_dashboard.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'doctor_dashboard.php') ? 'text-[#0A5B94] font-bold' : '' ?>">Home</a>
            <a href="appointments.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'appointments.php') ? 'text-[#0A5B94] font-bold' : '' ?>">Appointments</a>
            <a href="patients.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'patients.php') ? 'text-[#0A5B94] font-bold' : '' ?>">Patients</a>
            <a href="consultations-details.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'consultations-details.php') ? 'text-[#0A5B94] font-bold' : '' ?>">Consultations</a>
        </div>
    </div>
    <div class="flex items-center gap-6">
        <div class="flex items-center gap-4 text-slate-600">
            <i class="fa-solid fa-globe"></i> <i class="fa-solid fa-magnifying-glass"></i> <i class="fa-regular fa-calendar"></i>
        </div>
        <a href="logout.php" class="bg-[#0A5B94] text-white px-4 py-2 rounded-lg text-sm font-bold">Log out</a>
    </div>
</nav>