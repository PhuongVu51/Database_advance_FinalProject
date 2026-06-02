<nav class="bg-white border-b px-8 py-4 flex justify-between items-center">
    <div class="flex items-center gap-12">
        <h1 class="text-2xl font-bold text-[#0A5B94]">VINMEC <span class="text-xs text-slate-400 font-normal">| Admin Portal</span></h1>
        <div class="flex gap-6 text-sm font-medium text-slate-600">
            <a href="admin_dashboard.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php') ? 'text-[#0A5B94] font-bold' : '' ?>">Home</a>
            <a href="admin_appointments.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'admin_appointments.php') ? 'text-[#0A5B94] font-bold' : '' ?>">Appointments</a>
            <a href="#">Patients</a>
            <a href="manage_doctors.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'manage_doctors.php') ? 'text-[#0A5B94] font-bold' : '' ?>">Doctors</a>
            <a href="#">Consultations</a>
        </div>
    </div>
    <div class="flex items-center gap-6">
        <a href="logout.php" class="bg-[#0A5B94] text-white px-4 py-2 rounded-lg text-sm font-bold">Log out</a>
    </div>
</nav>