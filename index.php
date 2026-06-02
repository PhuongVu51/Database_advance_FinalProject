<?php
// index.php
session_start(); // Khởi tạo session để kiểm tra trạng thái đăng nhập
require_once 'db_connect.php';

// =========================================================================
// [ADVANCED QUERY] - Truy vấn nâng cao phục vụ hiển thị giao diện động
// Sử dụng LEFT JOIN và GROUP BY theo đúng chuẩn tên cột mới của hệ thống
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

// Ánh xạ icon y tế tương ứng cho từng chuyên khoa để giao diện sinh động giống ảnh mẫu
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
    <style>
        html { scroll-behavior: smooth; }
    </style>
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
                    <a href="book_appointment.php" class="bg-[#0A5B94] hover:bg-[#084b7a] text-white text-sm font-semibold px-6 py-2.5 rounded-md transition">Book Appointment</a>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <div class="flex items-center space-x-4">
                            <span class="text-sm font-semibold text-slate-700">
                                <i class="fa-regular fa-user border border-slate-300 rounded-full p-2 mr-1"></i> 
                                Hi, <?= htmlspecialchars($_SESSION['name']) ?> 
                                <span class="text-xs bg-blue-100 text-blue-800 px-2 py-0.5 rounded-full ml-1 font-bold"><?= $_SESSION['role'] ?></span>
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

    <header class="relative bg-cover bg-center overflow-hidden py-20 lg:py-32" style="background-image: url('data1.png');">
        <div class="absolute inset-0 bg-white/80 backdrop-blur-sm"></div>

        <div class="max-w-7xl mx-auto px-6 lg:px-8 grid lg:grid-cols-12 gap-12 items-center relative z-10">
            <div class="lg:col-span-6 space-y-6">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-800">Global Standards. Local Care.</span>
                <h1 class="text-4xl lg:text-5xl font-bold tracking-tight text-[#0A5B94] leading-[1.15]">Clinical Excellence &<br>Compassionate Care</h1>
                <p class="text-slate-600 text-lg leading-relaxed">Experience world-class healthcare at Vinmec, where advanced medical technology meets human-centered hospitality.</p>
                <div class="flex flex-wrap gap-4 pt-2">
                    <a href="book_appointment.php" class="bg-[#0A5B94] hover:bg-[#084b7a] text-white font-medium px-6 py-3 rounded-md shadow-sm transition flex items-center space-x-2">
                        <span href="book_appointment.php">Book Appointment</span> <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                    <a href="#" class="border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-medium px-6 py-3 rounded-md shadow-sm transition">Learn More</a>
                </div>
            </div>
            <div class="lg:col-span-6 hidden lg:block"></div>
        </div>

        <div class="max-w-7xl mx-auto px-6 lg:px-8 mt-12 relative z-10">
            <div class="bg-white/90 backdrop-blur rounded-xl shadow-lg border border-slate-100 p-6 grid md:grid-cols-3 gap-6">
                <div class="flex items-center space-x-4 p-4 border-b md:border-b-0 md:border-r border-slate-100">
                    <div class="w-12 h-12 rounded-full bg-blue-50 flex items-center justify-center text-[#0A5B94] text-xl"><i class="fa-solid fa-phone"></i></div>
                    <div><p class="text-xs text-slate-400 font-medium">Call Hotline</p><p class="text-lg font-bold text-slate-800">1900 23 23 89</p></div>
                </div>
                <div class="flex items-center space-x-4 p-4 border-b md:border-b-0 md:border-r border-slate-100">
                    <div class="w-12 h-12 rounded-full bg-teal-50 flex items-center justify-center text-teal-600 text-xl"><i class="fa-solid fa-calendar-check"></i></div>
                    <div><p class="text-xs text-slate-400 font-medium">Book Appointment</p><p class="text-lg font-bold text-slate-800">Fast & Direct</p></div>
                </div>
                <div class="flex items-center space-x-4 p-4">
                    <div class="w-12 h-12 rounded-full bg-indigo-50 flex items-center justify-center text-indigo-600 text-xl"><i class="fa-solid fa-user-doctor"></i></div>
                    <div><p class="text-xs text-slate-400 font-medium">Find a Doctor</p><p class="text-lg font-bold text-slate-800">Search Specialists</p></div>
                </div>
            </div>
        </div>
    </header>

    <section class="max-w-7xl mx-auto px-6 lg:px-8 py-24 grid lg:grid-cols-12 gap-16 items-center">
        <div class="lg:col-span-6 relative pr-4 pb-4">
            <div class="rounded-2xl overflow-hidden shadow-md border border-slate-100 bg-slate-50">
                <img src="data2.png" alt="Vinmec Specialists" class="w-full h-auto object-cover">
            </div>
            <div class="absolute -bottom-4 right-4 bg-white border border-slate-100 p-5 rounded-2xl shadow-xl max-w-[260px] space-y-1 z-10">
                <h3 class="text-2xl font-bold text-[#0A5B94] tracking-tight">JCI</h3>
                <p class="text-[11px] text-slate-500 font-medium leading-relaxed">First hospital in Vietnam to achieve JCI international medical accreditation.</p>
            </div>
        </div>
        
        <div class="lg:col-span-6 space-y-8">
            <h2 class="text-3xl font-bold text-[#0A5B94] tracking-tight">Why Choose Vinmec?</h2>
            <div class="space-y-6">
                <div class="flex items-start space-x-4">
                    <div class="mt-1 text-xl text-[#0A5B94]"><i class="fa-solid fa-notes-medical"></i></div>
                    <div>
                        <h4 class="font-bold text-slate-900 text-lg">Clinical Excellence</h4>
                        <p class="text-slate-500 text-sm mt-1 leading-relaxed">Utilizing state-of-the-art medical technology and internationally certified treatment protocols.</p>
                    </div>
                </div>
                <div class="flex items-start space-x-4">
                    <div class="mt-1 text-xl text-[#0A5B94]"><i class="fa-solid fa-heart-pulse"></i></div>
                    <div>
                        <h4 class="font-bold text-slate-900 text-lg">Patient-Centered Care</h4>
                        <p class="text-slate-500 text-sm mt-1 leading-relaxed">We treat our patients with the same empathy and care as we would our own family members.</p>
                    </div>
                </div>
                <div class="flex items-start space-x-4">
                    <div class="mt-1 text-xl text-[#0A5B94]"><i class="fa-solid fa-hotel"></i></div>
                    <div>
                        <h4 class="font-bold text-slate-900 text-lg">Premium Hospitality</h4>
                        <p class="text-slate-500 text-sm mt-1 leading-relaxed">Luxury facilities designed to provide comfort and peace of mind during your recovery journey.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="specialties" class="bg-slate-50 py-24 border-t border-b border-slate-100">
        <div class="max-w-7xl mx-auto px-6 lg:px-8 space-y-12">
            <div class="flex justify-between items-end">
                <div class="space-y-3">
                    <h2 class="text-3xl font-bold text-[#0A5B94] tracking-tight">Our Medical Specialties</h2>
                    <p class="text-slate-500 max-w-xl text-sm">Comprehensive healthcare solutions across a wide range of medical fields, led by world-class specialists.</p>
                </div>
                <a href="#" class="text-sm font-semibold text-[#0A5B94] hover:underline flex items-center space-x-1">
                    <span>View All Specialties</span> <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                </a>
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

    <section class="max-w-7xl mx-auto px-6 lg:px-8 py-16">
        <div class="bg-gradient-to-r from-[#0A5B94] to-[#1271b3] rounded-2xl p-12 text-white relative overflow-hidden shadow-lg">
            <div class="max-w-2xl space-y-4 relative z-10">
                <h2 class="text-3xl font-bold tracking-tight">Ready to prioritize<br>your health?</h2>
                <p class="text-blue-100 text-sm">Schedule an appointment with our specialists today and take the first step towards a healthier future.</p>
                <div class="pt-4 flex space-x-4">
                    <a href="#" class="bg-amber-100 hover:bg-amber-200 text-slate-800 font-bold px-6 py-3 rounded-md text-sm transition shadow-sm">Book Appointment Now</a>
                    <a href="#" class="border border-white/30 bg-white/10 hover:bg-white/20 text-white font-semibold px-6 py-3 rounded-md text-sm transition">Contact Us</a>
                </div>
            </div>
            <div class="absolute right-0 bottom-0 top-0 w-1/3 hidden lg:block opacity-10 pointer-events-none">
                <i class="fa-solid fa-notes-medical text-[25rem] -translate-y-12"></i>
            </div>
        </div>
    </section>

    <footer class="bg-slate-50 text-slate-500 py-16 border-t border-slate-100 text-sm">
        <div class="max-w-7xl mx-auto px-6 lg:px-8 grid md:grid-cols-4 gap-12">
            <div class="space-y-4">
                <span class="text-xl font-bold text-[#0A5B94]">VINMEC</span>
                <p class="text-xs leading-relaxed text-slate-400">The leading private healthcare system in Vietnam, committed to clinical excellence and patient-centered service.</p>
                <div class="flex space-x-4 pt-2">
                    <a href="#" class="text-slate-400 hover:text-[#0A5B94]"><i class="fa-brands fa-facebook-f text-lg"></i></a>
                    <a href="#" class="text-slate-400 hover:text-[#0A5B94]"><i class="fa-brands fa-youtube text-lg"></i></a>
                    <a href="#" class="text-slate-400 hover:text-[#0A5B94]"><i class="fa-brands fa-instagram text-lg"></i></a>
                </div>
            </div>
            <div class="space-y-3">
                <h4 class="font-bold text-slate-800 uppercase tracking-wider text-xs">Quick Links</h4>
                <ul class="space-y-2 text-xs">
                    <li><a href="#" class="hover:text-[#0A5B94]">Find a Doctor</a></li>
                    <li><a href="book_appointment.php" class="hover:text-[#0A5B94]">Book Appointment</a></li>
                    <li><a href="#" class="hover:text-[#0A5B94]">Medical Specialties</a></li>
                </ul>
            </div>
            <div class="space-y-3">
                <h4 class="font-bold text-slate-800 uppercase tracking-wider text-xs">Information</h4>
                <ul class="space-y-2 text-xs">
                    <li><a href="#" class="hover:text-[#0A5B94]">Privacy Policy</a></li>
                    <li><a href="#" class="hover:text-[#0A5B94]">Terms of Service</a></li>
                    <li><a href="#" class="hover:text-[#0A5B94]">Careers</a></li>
                </ul>
            </div>
            <div class="space-y-3">
                <h4 class="font-bold text-slate-800 uppercase tracking-wider text-xs">Headquarters</h4>
                <p class="text-xs text-slate-400 leading-relaxed"><i class="fa-solid fa-location-dot text-[#0A5B94] mr-2"></i>458 Minh Khai, Hai Ba Trung, Hanoi, Vietnam</p>
                <p class="text-xs text-slate-400"><i class="fa-solid fa-envelope text-[#0A5B94] mr-2"></i>info@vinmec.com</p>
            </div>
        </div>
        <div class="max-w-7xl mx-auto px-6 lg:px-8 mt-12 pt-6 border-t border-slate-100 text-center text-xs text-slate-400">
            &copy; <?= date('Y') ?> Vinmec International Hospital. Clinical Excellence & Compassionate Care.
        </div>
    </footer>
</body>
</html>