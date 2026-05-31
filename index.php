<?php
// index.php
session_start(); 
require_once 'db_connect.php';

// =========================================================================
// [ADVANCED QUERY] 
// =========================================================================
$spec_query = "
    SELECT 
        s.sp_spec_id, 
        s.sp_spec_name, 
        s.sp_description,
        COUNT(d.do_doctor_id) as active_doctors
    FROM Specializations s
    LEFT JOIN Doctors d ON s.sp_spec_id = d.do_spec_id AND d.do_is_active = 1
    GROUP BY s.sp_spec_id, s.sp_spec_name, s.sp_description
    LIMIT 6
";
$spec_stmt = $pdo->query($spec_query);
$specialties = $spec_stmt->fetchAll();

$icons = [
    'Cardiology' => ['icon' => 'fa-heart-pulse', 'color' => 'text-rose-500', 'bg' => 'bg-rose-50'],
    'Pediatrics' => ['icon' => 'fa-child-reaching', 'color' => 'text-emerald-500', 'bg' => 'bg-emerald-50'],
    'Oncology' => ['icon' => 'fa-microscope', 'color' => 'text-amber-600', 'bg' => 'bg-amber-50'],
    'Orthopedics' => ['icon' => 'fa-bone', 'color' => 'text-blue-500', 'bg' => 'bg-blue-50'],
    'Obstetrics & Gynecology' => ['icon' => 'fa-person-pregnant', 'color' => 'text-indigo-500', 'bg' => 'bg-indigo-50'],
    'General Health Checkup' => ['icon' => 'fa-user-shield', 'color' => 'text-teal-500', 'bg' => 'bg-teal-50']
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vinmec International Hospital</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>html { scroll-behavior: smooth; }</style>
</head>
<body class="bg-white text-slate-800 font-sans antialiased">

    <nav class="bg-white border-b border-slate-100 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-6 lg:px-8">
            <div class="flex justify-between h-20 items-center">
                <div class="flex items-center space-x-12">
                    <a href="index.php" class="flex items-center space-x-2">
                        <span class="text-2xl font-bold text-[#0A5B94] tracking-tight">VINMEC</span>
                    </a>
                    <div class="hidden lg:flex space-x-8 text-sm font-medium text-slate-600">
                        <a href="#specialties" class="hover:text-[#0A5B94] transition">Specialties</a>
                        <a href="#" class="hover:text-[#0A5B94] transition">Patient Guide</a>
                        <a href="#" class="hover:text-[#0A5B94] transition">Sustainability</a>
                        <a href="#" class="hover:text-[#0A5B94] transition">About Us</a>
                    </div>
                </div>
                <div class="flex items-center space-x-6">
                    <button class="text-slate-600 hover:text-[#0A5B94]"><i class="fa-solid fa-globe text-lg"></i></button>
                    <button class="text-slate-600 hover:text-[#0A5B94]"><i class="fa-solid fa-magnifying-glass text-lg"></i></button>
                    <button class="text-slate-600 hover:text-[#0A5B94]"><i class="fa-regular fa-calendar-days text-lg"></i></button>
                    <a href="#" class="bg-[#0A5B94] hover:bg-[#084b7a] text-white text-sm font-semibold px-6 py-2.5 rounded-md transition">Book Appointment</a>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <div class="flex items-center space-x-4">
                            <span class="text-sm font-semibold text-slate-700">
                                <i class="fa-regular fa-user border border-slate-300 rounded-full p-2 mr-1"></i> 
                                Hi, <?= htmlspecialchars($_SESSION['name']) ?> (<?= $_SESSION['role'] ?>)
                            </span>
                            <a href="logout.php" class="text-xs text-rose-500 font-bold hover:underline">Log Out</a>
                        </div>
                    <?php else: ?>
                        <a href="login.php" class="border border-[#0A5B94] text-[#0A5B94] hover:bg-slate-50 text-sm font-semibold px-6 py-2.5 rounded-md transition">Log In</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <header class="relative bg-slate-50 overflow-hidden py-20 lg:py-32">
        <div class="max-w-7xl mx-auto px-6 lg:px-8 grid lg:grid-cols-12 gap-12 items-center">
            <div class="lg:col-span-6 space-y-6 z-10">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-800">Global Standards. Local Care.</span>
                <h1 class="text-4xl lg:text-5xl font-bold tracking-tight text-[#0A5B94] leading-[1.15]">Clinical Excellence &<br>Compassionate Care</h1>
                <p class="text-slate-600 text-lg leading-relaxed">Experience world-class healthcare at Vinmec, where advanced medical technology meets human-centered hospitality.</p>
                <div class="flex flex-wrap gap-4 pt-2">
                    <a href="#" class="bg-[#0A5B94] hover:bg-[#084b7a] text-white font-medium px-6 py-3 rounded-md shadow-sm transition flex items-center space-x-2">
                        <span>Book Appointment</span> <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                    <a href="#" class="border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-medium px-6 py-3 rounded-md shadow-sm transition">Learn More</a>
                </div>
            </div>
            <div class="lg:col-span-6 relative flex justify-center">
                <div class="w-full h-[350px] lg:h-[450px] bg-slate-200 rounded-lg shadow-inner overflow-hidden flex items-center justify-center text-slate-400">
                    <i class="fa-solid fa-hospital text-9xl opacity-40"></i>
                </div>
            </div>
        </div>
    </header>

    <section id="specialties" class="bg-slate-50 py-24 border-t border-b border-slate-100">
        <div class="max-w-7xl mx-auto px-6 lg:px-8 space-y-12">
            <div class="flex justify-between items-end">
                <div class="space-y-3">
                    <h2 class="text-3xl font-bold text-[#0A5B94] tracking-tight">Our Medical Specialties</h2>
                    <p class="text-slate-500 max-w-xl text-sm">Comprehensive healthcare solutions across a wide range of medical fields, led by world-class specialists.</p>
                </div>
            </div>

            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($specialties as $spec): 
                    $meta = $icons[$spec['sp_spec_name']] ?? ['icon' => 'fa-stethoscope', 'color' => 'text-teal-600', 'bg' => 'bg-teal-50'];
                ?>
                    <div class="bg-white rounded-xl border border-slate-100 p-8 shadow-sm flex flex-col justify-between hover:shadow-md transition group relative">
                        <div class="space-y-6">
                            <div class="flex justify-between items-start">
                                <div class="w-12 h-12 rounded-lg <?= $meta['bg'] ?> flex items-center justify-center <?= $meta['color'] ?> text-xl">
                                    <i class="fa-solid <?= $meta['icon'] ?>"></i>
                                </div>
                                <i class="fa-solid fa-arrow-up-right text-slate-300 group-hover:text-[#0A5B94] transition text-sm"></i>
                            </div>
                            <div class="space-y-2">
                                <h3 class="text-xl font-bold text-slate-900"><?= htmlspecialchars($spec['sp_spec_name']) ?></h3>
                                <p class="text-slate-500 text-sm leading-relaxed line-clamp-3"><?= htmlspecialchars($spec['sp_description']) ?></p>
                            </div>
                        </div>
                        <div class="mt-6 pt-4 border-t border-slate-50 flex justify-between items-center text-xs font-semibold text-slate-400">
                            <span>Available Doctors: <span class="text-[#0A5B94] font-bold"><?= $spec['active_doctors'] ?></span></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</body>
</html>