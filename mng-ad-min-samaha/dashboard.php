<?php
require_once '../config/functions.php';
requireAdminLogin();

// Get statistics
$total_clients = getTotalClients();
$total_services = getTotalActiveServices();
$total_payments = getTotalPayments();
$total_contracts = getTotalContracts();

// Get recent data for summary
$recent_clients = fetchAll("SELECT * FROM clients ORDER BY created_at DESC LIMIT 5");
$recent_payments = fetchAll("
    SELECT p.*, c.name as client_name, s.title as service_title 
    FROM payments p 
    JOIN services s ON p.service_id = s.id 
    JOIN clients c ON s.client_id = c.id 
    ORDER BY p.created_at DESC LIMIT 5
");
$recent_services = fetchAll("
    SELECT s.*, c.name as client_name 
    FROM services s 
    JOIN clients c ON s.client_id = c.id 
    ORDER BY s.created_at DESC LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - إدارة سماحة</title>
    <link rel="icon" type="image/x-icon" href="../favicon.ico">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        /* تنسيق القائمة الجانبية المحدث */
        .sidebar {
            position: fixed;
            right: 0;
            top: 0;
            height: 100vh;
            width: 280px;
            background: rgba(17, 25, 40, 0.95);
            backdrop-filter: blur(20px);
            border-left: 1px solid rgba(255, 255, 255, 0.1);
            z-index: 1000;
            overflow-y: auto;
            transition: transform 0.3s ease;
        }

        /* المحتوى الرئيسي */
        .main-content {
            margin-right: 300px; /* عرض القائمة الجانبية + هامش إضافي */
            padding: 2rem;
            min-height: 100vh;
            width: calc(100% - 300px);
        }

        /* تنسيق الـ dashboard container */
        .dashboard {
            display: flex;
            min-height: 100vh;
            direction: rtl;
        }

        /* تنسيق شعار القائمة الجانبية */
        .sidebar .logo {
            padding: 2rem;
            margin-bottom: 2rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }

        .sidebar .logo img {
            max-width: 150px;
            height: auto;
        }

        /* تنسيق عناصر القائمة */
        .sidebar-nav {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-nav li {
            margin-bottom: 0.5rem;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 2rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            border-right: 3px solid transparent;
        }

        .sidebar-nav a:hover {
            background: rgba(255, 255, 255, 0.05);
            color: var(--primary);
            border-right-color: var(--primary);
        }

        .sidebar-nav a.active {
            background: rgba(74, 144, 226, 0.1);
            color: var(--primary);
            border-right-color: var(--primary);
        }

        .sidebar-nav i {
            font-size: 1.2rem;
            width: 20px;
            text-align: center;
        }

        /* تنسيق زر القائمة للجوال */
        .mobile-menu-btn {
            display: none;
            position: fixed;
            top: 1rem;
            left: 1rem;
            z-index: 1001;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            color: var(--text-light);
            padding: 0.75rem;
            border-radius: 8px;
            backdrop-filter: blur(10px);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .mobile-menu-btn:hover {
            background: var(--primary);
        }

        /* overlay للجوال عند فتح القائمة */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        /* للشاشات المتوسطة */
        @media (max-width: 1024px) {
            .sidebar {
                width: 250px;
            }
            
            .main-content {
                margin-right: 270px;
                width: calc(100% - 270px);
            }
        }

        /* للشاشات الصغيرة (الجوال) */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(100%);
                width: 280px;
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-right: 0;
                width: 100%;
                padding: 1rem;
                padding-top: 4rem; /* مساحة لزر القائمة */
            }
            
            .mobile-menu-btn {
                display: block;
            }
            
            .sidebar.open + .sidebar-overlay {
                display: block;
            }
        }

        /* للشاشات الكبيرة جداً */
        @media (min-width: 1400px) {
            .sidebar {
                width: 320px;
            }
            
            .main-content {
                margin-right: 340px;
                width: calc(100% - 340px);
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo">
                <img src="../logo.png" alt="سماحة">
            </div>
            
            <nav>
                <ul class="sidebar-nav">
                    <li>
                        <a href="dashboard.php" class="active">
                            <i class="fas fa-home"></i>
                            <span>الرئيسية</span>
                        </a>
                    </li>
                    <li>
                        <a href="clients.php">
                            <i class="fas fa-users"></i>
                            <span>العملاء</span>
                        </a>
                    </li>
                    <li>
                        <a href="services.php">
                            <i class="fas fa-cogs"></i>
                            <span>الخدمات</span>
                        </a>
                    </li>
                    <li>
                        <a href="payments.php">
                            <i class="fas fa-credit-card"></i>
                            <span>المدفوعات</span>
                        </a>
                    </li>
                    <li>
                        <a href="contracts.php">
                            <i class="fas fa-file-contract"></i>
                            <span>العقود وعروض السعر</span>
                        </a>
                    </li>
                    <li style="margin-top: 2rem; border-top: 1px solid var(--glass-border); padding-top: 1rem;">
                        <a href="logout.php">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>تسجيل الخروج</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header style="margin-bottom: 2rem;">
                <h1 style="color: var(--text-light); display: flex; align-items: center; gap: 1rem;">
                    <i class="fas fa-tachometer-alt"></i>
                    لوحة التحكم الرئيسية
                </h1>
                <p style="color: rgba(255, 255, 255, 0.8);">
                    مرحباً <?= $_SESSION['admin_username'] ?> - نظرة عامة على النشاط
                </p>
            </header>

            <?= displayMessages() ?>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?= $total_clients ?></div>
                    <div class="stat-label">عدد العملاء</div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-cogs"></i>
                    </div>
                    <div class="stat-number"><?= $total_services ?></div>
                    <div class="stat-label">الخدمات النشطة</div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number"><?= formatCurrency($total_payments) ?></div>
                    <div class="stat-label">إجمالي المدفوعات</div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-file-contract"></i>
                    </div>
                    <div class="stat-number"><?= $total_contracts ?></div>
                    <div class="stat-label">إجمالي العقود</div>
                </div>
            </div>

            <!-- Summary Sections -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 2rem;">
                <!-- Recent Clients -->
                <div class="glass-container" style="padding: 2rem;">
                    <h3 style="color: var(--text-light); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-users"></i>
                        العملاء الجدد
                    </h3>
                    <?php if ($recent_clients): ?>
                        <?php foreach ($recent_clients as $client): ?>
                            <div class="glass-card" style="padding: 1rem; margin-bottom: 1rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <h4 style="color: var(--text-light); margin-bottom: 0.25rem;">
                                            <?= htmlspecialchars($client['name']) ?>
                                        </h4>
                                        <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">
                                            <?= htmlspecialchars($client['business_name']) ?>
                                        </p>
                                        <p style="color: rgba(255, 255, 255, 0.6); font-size: 0.8rem;">
                                            <?= $client['phone'] ?>
                                        </p>
                                    </div>
                                    <div style="text-align: left;">
                                        <span style="background: var(--glass-bg); padding: 0.25rem 0.5rem; border-radius: 8px; font-size: 0.8rem;">
                                            <?= $client['currency'] ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: rgba(255, 255, 255, 0.7); text-align: center; padding: 2rem;">
                            لا توجد عملاء حتى الآن
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Recent Services -->
                <div class="glass-container" style="padding: 2rem;">
                    <h3 style="color: var(--text-light); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-cogs"></i>
                        الخدمات الحديثة
                    </h3>
                    <?php if ($recent_services): ?>
                        <?php foreach ($recent_services as $service): ?>
                            <div class="glass-card" style="padding: 1rem; margin-bottom: 1rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <h4 style="color: var(--text-light); margin-bottom: 0.25rem; display: flex; align-items: center; gap: 0.5rem;">
                                            <i class="<?= getServiceIcon($service['service_type']) ?>"></i>
                                            <?= htmlspecialchars($service['title']) ?>
                                        </h4>
                                        <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">
                                            العميل: <?= htmlspecialchars($service['client_name']) ?>
                                        </p>
                                    </div>
                                    <div style="text-align: left;">
                                        <span style="background: var(--glass-bg); padding: 0.25rem 0.5rem; border-radius: 8px; font-size: 0.8rem;">
                                            <?= $service['status'] === 'active' ? 'نشط' : ($service['status'] === 'completed' ? 'مكتمل' : 'ملغي') ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: rgba(255, 255, 255, 0.7); text-align: center; padding: 2rem;">
                            لا توجد خدمات حتى الآن
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Recent Payments -->
                <div class="glass-container" style="padding: 2rem;">
                    <h3 style="color: var(--text-light); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-credit-card"></i>
                        المدفوعات الحديثة
                    </h3>
                    <?php if ($recent_payments): ?>
                        <?php foreach ($recent_payments as $payment): ?>
                            <div class="glass-card" style="padding: 1rem; margin-bottom: 1rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <h4 style="color: var(--text-light); margin-bottom: 0.25rem;">
                                            <?= htmlspecialchars($payment['client_name']) ?>
                                        </h4>
                                        <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">
                                            <?= htmlspecialchars($payment['service_title']) ?>
                                        </p>
                                        <p style="color: rgba(255, 255, 255, 0.6); font-size: 0.8rem;">
                                            مدفوع: <?= formatCurrency($payment['paid_amount']) ?> من <?= formatCurrency($payment['total_amount']) ?>
                                        </p>
                                    </div>
                                    <div style="text-align: left;">
                                        <span style="background: <?= $payment['payment_status'] === 'completed' ? 'var(--success)' : ($payment['payment_status'] === 'partial' ? 'var(--warning)' : 'var(--error)') ?>; padding: 0.25rem 0.5rem; border-radius: 8px; font-size: 0.8rem;">
                                            <?= $payment['payment_status'] === 'completed' ? 'مكتمل' : ($payment['payment_status'] === 'partial' ? 'جزئي' : 'معلق') ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: rgba(255, 255, 255, 0.7); text-align: center; padding: 2rem;">
                            لا توجد مدفوعات حتى الآن
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Mobile Navigation -->
    <nav class="mobile-nav">
        <div class="mobile-nav-items">
            <a href="dashboard.php" class="mobile-nav-item active">
                <i class="fas fa-home"></i>
                <span>الرئيسية</span>
            </a>
            <a href="clients.php" class="mobile-nav-item">
                <i class="fas fa-users"></i>
                <span>العملاء</span>
            </a>
            <a href="services.php" class="mobile-nav-item">
                <i class="fas fa-cogs"></i>
                <span>الخدمات</span>
            </a>
            <a href="payments.php" class="mobile-nav-item">
                <i class="fas fa-credit-card"></i>
                <span>المدفوعات</span>
            </a>
            <a href="contracts.php" class="mobile-nav-item">
                <i class="fas fa-file-contract"></i>
                <span>العقود</span>
            </a>
        </div>
    </nav>

    <script>
        // تحميل الصفحة والتحقق من الأحداث
        document.addEventListener('DOMContentLoaded', function() {
            // إضافة تأثيرات بصرية للبطاقات الإحصائية
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.animation = 'fadeInUp 0.6s ease-out';
                }, index * 100);
            });

            // إضافة تأثيرات بصرية لبطاقات الملخص
            const summaryCards = document.querySelectorAll('.glass-container');
            summaryCards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.animation = 'slideInRight 0.6s ease-out';
                }, (index + 4) * 100);
            });

            // إنشاء زر القائمة للجوال
            createMobileMenuButton();
            
            // إنشاء overlay للجوال
            createSidebarOverlay();
        });

        // دالة إنشاء زر القائمة للجوال
        function createMobileMenuButton() {
            if (window.innerWidth <= 768) {
                // التحقق من وجود الزر مسبقاً
                if (!document.querySelector('.mobile-menu-btn')) {
                    const menuBtn = document.createElement('button');
                    menuBtn.innerHTML = '<i class="fas fa-bars"></i>';
                    menuBtn.className = 'mobile-menu-btn';
                    menuBtn.setAttribute('aria-label', 'فتح القائمة');
                    menuBtn.onclick = toggleSidebar;
                    document.body.appendChild(menuBtn);
                }
            }
        }

        // دالة إنشاء overlay للجوال
        function createSidebarOverlay() {
            if (!document.querySelector('.sidebar-overlay')) {
                const overlay = document.createElement('div');
                overlay.className = 'sidebar-overlay';
                overlay.onclick = closeSidebar;
                document.body.appendChild(overlay);
            }
        }

        // دالة تبديل حالة القائمة الجانبية
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            
            if (sidebar.classList.contains('open')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        }

        // دالة فتح القائمة الجانبية
        function openSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            const menuBtn = document.querySelector('.mobile-menu-btn');
            
            sidebar.classList.add('open');
            if (overlay) overlay.style.display = 'block';
            
            if (menuBtn) {
                menuBtn.innerHTML = '<i class="fas fa-times"></i>';
                menuBtn.setAttribute('aria-label', 'إغلاق القائمة');
            }
            
            // منع التمرير في الخلفية
            document.body.style.overflow = 'hidden';
        }

        // دالة إغلاق القائمة الجانبية
        function closeSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            const menuBtn = document.querySelector('.mobile-menu-btn');
            
            sidebar.classList.remove('open');
            if (overlay) overlay.style.display = 'none';
            
            if (menuBtn) {
                menuBtn.innerHTML = '<i class="fas fa-bars"></i>';
                menuBtn.setAttribute('aria-label', 'فتح القائمة');
            }
            
            // السماح بالتمرير في الخلفية
            document.body.style.overflow = 'auto';
        }

        // إغلاق القائمة عند الضغط على Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeSidebar();
            }
        });

        // إعادة تنظيم القائمة عند تغيير حجم الشاشة
        window.addEventListener('resize', function() {
            const sidebar = document.querySelector('.sidebar');
            const menuBtn = document.querySelector('.mobile-menu-btn');
            
            if (window.innerWidth > 768) {
                // إغلاق القائمة وإزالة زر القائمة في الشاشات الكبيرة
                closeSidebar();
                if (menuBtn) {
                    menuBtn.remove();
                }
                document.body.style.overflow = 'auto';
            } else {
                // إنشاء زر القائمة في الشاشات الصغيرة إذا لم يكن موجوداً
                if (!menuBtn) {
                    createMobileMenuButton();
                }
            }
        });

        // تحديث تلقائي للإحصائيات كل 30 ثانية
        setInterval(function() {
            console.log('Checking for updates...');
            // يمكنك تطوير AJAX refresh هنا لاحقاً
        }, 30000);
    </script>
</body>
</html>