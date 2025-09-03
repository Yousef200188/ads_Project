<?php
require_once '../config/functions.php';
requireAdminLogin();

$clients = fetchAll("SELECT id, name, business_name FROM clients ORDER BY name ASC");

if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_ad_results':
                $service_id = (int)$_POST['service_id'];
                $results_data = sanitizeInput($_POST['results_data']);
                
                $sql = "UPDATE paid_ads SET results_data = ? WHERE service_id = ?";
                if (executeQuery($sql, [$results_data, $service_id])) {
                    handleSuccess('تم تحديث نتائج الإعلان بنجاح');
                } else {
                    handleError('حدث خطأ أثناء تحديث النتائج');
                }
                break;
                
            case 'update_stage':
                $stage_id = (int)$_POST['stage_id'];
                $is_completed = isset($_POST['is_completed']) ? 1 : 0;
                $notes = sanitizeInput($_POST['notes']);
                
                $sql = "UPDATE service_stages SET is_completed = ?, notes = ? WHERE id = ?";
                if (executeQuery($sql, [$is_completed, $notes, $stage_id])) {
                    handleSuccess('تم تحديث المرحلة بنجاح');
                } else {
                    handleError('حدث خطأ أثناء تحديث المرحلة');
                }
                break;
                
            case 'add_service':
                $client_id = (int)$_POST['client_id'];
                $service_type = sanitizeInput($_POST['service_type']);
                $title = sanitizeInput($_POST['title']);
                $description = sanitizeInput($_POST['description']);
                $price = (float)$_POST['price'];
        
                if (empty($client_id) || empty($service_type) || empty($title)) {
                    handleError('يرجى ملء جميع الحقول المطلوبة');
                } else {
                    $sql = "INSERT INTO services (client_id, service_type, title, description, price) VALUES (?, ?, ?, ?, ?)";
                    if (executeQuery($sql, [$client_id, $service_type, $title, $description, $price])) {
                        $service_id = getLastInsertId();
                        
                        switch ($service_type) {
                            case 'paid_ads':
                                $platform = sanitizeInput($_POST['platform']);
                                $budget = (float)$_POST['budget'];
                                $duration_days = (int)$_POST['duration_days'];
                                $stop_date = $_POST['stop_date'];
                                
                                $sql = "INSERT INTO paid_ads (service_id, platform, budget, duration_days, stop_date) VALUES (?, ?, ?, ?, ?)";
                                executeQuery($sql, [$service_id, $platform, $budget, $duration_days, $stop_date]);
                                break;
                                
                            case 'website':
                                $website_type = sanitizeInput($_POST['website_type']);
                                $domain_info = sanitizeInput($_POST['domain_info']);
                                $hosting_info = sanitizeInput($_POST['hosting_info']);
                                
                                $sql = "INSERT INTO websites (service_id, website_type, domain_info, hosting_info) VALUES (?, ?, ?, ?)";
                                executeQuery($sql, [$service_id, $website_type, $domain_info, $hosting_info]);
                                
                                $stages = ['تحليل المتطلبات', 'تصميم الواجهات', 'البرمجة والتطوير', 'الاختبار والمراجعة', 'النشر والتسليم'];
                                foreach ($stages as $index => $stage) {
                                    $sql = "INSERT INTO service_stages (service_id, stage_name, stage_order) VALUES (?, ?, ?)";
                                    executeQuery($sql, [$service_id, $stage, $index + 1]);
                                }
                                break;
                        
                            case 'mobile_app':
                                $platform = sanitizeInput($_POST['app_platform']);
                                $app_details = sanitizeInput($_POST['app_details']);
                                
                                $sql = "INSERT INTO mobile_apps (service_id, platform, app_details) VALUES (?, ?, ?)";
                                executeQuery($sql, [$service_id, $platform, $app_details]);
                                
                                $stages = ['تحليل المتطلبات', 'تصميم UI/UX', 'تطوير التطبيق', 'الاختبار', 'النشر في المتاجر'];
                                foreach ($stages as $index => $stage) {
                                    $sql = "INSERT INTO service_stages (service_id, stage_name, stage_order) VALUES (?, ?, ?)";
                                    executeQuery($sql, [$service_id, $stage, $index + 1]);
                                }
                                break;
                                
                            case 'motion_graphics':
                                $duration_seconds = (int)$_POST['duration_seconds'];
                                $video_specs = sanitizeInput($_POST['video_specs']);
                                
                                $sql = "INSERT INTO motion_graphics (service_id, duration_seconds, video_specs) VALUES (?, ?, ?)";
                                executeQuery($sql, [$service_id, $duration_seconds, $video_specs]);
                                
                                $stages = ['كتابة السيناريو', 'تصميم الستوري بورد', 'الإنتاج والتحريك', 'المونتاج والصوت', 'التسليم النهائي'];
                                foreach ($stages as $index => $stage) {
                                    $sql = "INSERT INTO service_stages (service_id, stage_name, stage_order) VALUES (?, ?, ?)";
                                    executeQuery($sql, [$service_id, $stage, $index + 1]);
                                }
                                break;
                        }
                        
                        $sql = "INSERT INTO payments (service_id, total_amount) VALUES (?, ?)";
                        executeQuery($sql, [$service_id, $price]);
                        
                        handleSuccess('تم إضافة الخدمة بنجاح');
                    } else {
                        handleError('حدث خطأ أثناء إضافة الخدمة');
                    }
                }
                break;
        }
    }
}

$services = fetchAll("
    SELECT s.*, c.name as client_name, c.business_name, c.currency
    FROM services s 
    JOIN clients c ON s.client_id = c.id 
    ORDER BY s.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الخدمات - سماحة</title>
    <link rel="icon" type="image/x-icon" href="../favicon.ico">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #6d28d9;
            --primary-dark: #5b21b6;
            --secondary: #f3f4f6;
            --text: #1f2937;
            --text-light: #f9fafb;
            --glass-bg: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.2);
            --success: #10b981;
            --error: #ef4444;
            --warning: #f59e0b;
            --light-purple: #a78bfa;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
            color: var(--text-light);
            min-height: 100vh;
            line-height: 1.6;
        }
        
        /* حل مشكلة تخطيط القائمة الجانبية */
        .dashboard {
            display: flex;
            position: relative;
            min-height: 100vh;
            width: 100%;
        }
        
        .sidebar {
            width: 250px;
            position: fixed;
            top: 0;
            right: 0;
            height: 100vh;
            z-index: 1000;
            overflow-y: auto;
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border-left: 1px solid var(--glass-border);
        }
        
        .main-content {
            flex: 1;
            margin-right: 250px; /* مساحة للقائمة الجانبية */
            padding: 2rem;
            width: calc(100% - 250px);
        }
        
        /* تحسينات للشاشات الصغيرة */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: fixed;
                bottom: 0;
                top: auto;
                height: auto;
                border-left: none;
                border-top: 1px solid var(--glass-border);
                display: none; /* سنعرض فقط القائمة المتنقلة */
            }
            
            .main-content {
                margin-right: 0;
                width: 100%;
                padding: 1rem;
                margin-bottom: 60px; /* مساحة للقائمة المتنقلة */
            }
            
            .mobile-nav {
                display: flex;
            }
        }
        
        /* تحسينات عامة للتخطيط */
        .service-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
        
        .glass-card {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 1.5rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .glass-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        
        /* تحسينات التصميم العامة */
        .logo {
            padding: 2rem;
            text-align: center;
            border-bottom: 1px solid var(--glass-border);
        }
        
        .logo img {
            max-width: 150px;
        }
        
        .sidebar-nav {
            list-style: none;
            padding: 1rem 0;
        }
        
        .sidebar-nav li {
            margin-bottom: 0.5rem;
        }
        
        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 0.75rem 2rem;
            color: var(--text-light);
            text-decoration: none;
            transition: all 0.3s ease;
            gap: 0.75rem;
        }
        
        .sidebar-nav a:hover,
        .sidebar-nav a.active {
            background: rgba(255, 255, 255, 0.1);
            border-right: 3px solid var(--light-purple);
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        
        .btn-secondary {
            background: var(--glass-bg);
            color: var(--text-light);
            border: 1px solid var(--glass-border);
        }
        
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        .glass-container {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 2rem;
        }
        
        /* النماذج */
        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-light);
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 3rem;
            border-radius: 8px;
            border: 1px solid var(--glass-border);
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-light);
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--light-purple);
            box-shadow: 0 0 0 3px rgba(167, 139, 250, 0.3);
        }
        
        .form-icon {
            position: absolute;
            top: 2.5rem;
            right: 1rem;
            color: var(--text-light);
            opacity: 0.7;
        }
        
        /* النماذج المنبثقة */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            padding: 1rem;
        }
        
        .modal.show {
            opacity: 1;
            visibility: visible;
        }
        
        .modal-content {
            background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
            border-radius: 12px;
            border: 1px solid var(--glass-border);
            width: 100%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }
        
        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1.5rem;
            border-bottom: 1px solid var(--glass-border);
        }
        
        .modal-header h3 {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .modal-close {
            background: none;
            border: none;
            color: var(--text-light);
            font-size: 1.5rem;
            cursor: pointer;
            opacity: 0.7;
            transition: opacity 0.3s ease;
        }
        
        .modal-close:hover {
            opacity: 1;
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        /* خدمة البطاقات */
        .service-card {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .service-card:hover,
        .service-card.selected {
            background: rgba(109, 40, 217, 0.2);
            border-color: var(--primary);
        }
        
        .service-card i {
            font-size: 2rem;
            color: var(--light-purple);
            margin-bottom: 1rem;
        }
        
        /* القائمة المتنقلة */
        .mobile-nav {
            display: none;
            position: fixed;
            bottom: 0;
            right: 0;
            width: 100%;
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border-top: 1px solid var(--glass-border);
            z-index: 1000;
        }
        
        .mobile-nav-items {
            display: flex;
            justify-content: space-around;
        }
        
        .mobile-nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 0.75rem;
            color: var(--text-light);
            text-decoration: none;
            font-size: 0.8rem;
            gap: 0.25rem;
        }
        
        .mobile-nav-item.active {
            color: var(--light-purple);
        }
        
        .mobile-nav-item i {
            font-size: 1.25rem;
        }
        
        /* رسائل التنبيه */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .alert-success {
            background: rgba(16, 185, 129, 0.2);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #10b981;
        }
        
        .alert-error {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #ef4444;
        }
        
        /* عناصر أخرى */
        header {
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        h1 {
            color: var(--text-light);
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        @media (max-width: 768px) {
            .mobile-nav {
                display: block;
            }
            
            header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .service-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <div class="logo">
                <img src="../logo.png" alt="سماحة">
            </div>
            <nav>
                <ul class="sidebar-nav">
                    <li><a href="dashboard.php"><i class="fas fa-home"></i><span>الرئيسية</span></a></li>
                    <li><a href="clients.php"><i class="fas fa-users"></i><span>العملاء</span></a></li>
                    <li><a href="services.php" class="active"><i class="fas fa-cogs"></i><span>الخدمات</span></a></li>
                    <li><a href="payments.php"><i class="fas fa-credit-card"></i><span>المدفوعات</span></a></li>
                    <li><a href="contracts.php"><i class="fas fa-file-contract"></i><span>العقود وعروض السعر</span></a></li>
                    <li style="margin-top: 2rem; border-top: 1px solid var(--glass-border); padding-top: 1rem;">
                        <a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>تسجيل الخروج</span></a>
                    </li>
                </ul>
            </nav>
        </aside>

        <main class="main-content">
            <header>
                <div>
                    <h1>
                        <i class="fas fa-cogs"></i>إدارة الخدمات
                    </h1>
                    <p style="color: rgba(255, 255, 255, 0.8);">إضافة وإدارة خدمات العملاء</p>
                </div>
                <?php if ($clients): ?>
                    <button class="btn btn-primary" onclick="openAddServiceModal()">
                        <i class="fas fa-plus"></i>إضافة خدمة جديدة
                    </button>
                <?php endif; ?>
            </header>

            <?= displayMessages() ?>

            <?php if (!$clients): ?>
                <div class="glass-container" style="text-align: center; padding: 3rem;">
                    <i class="fas fa-users" style="font-size: 4rem; color: var(--light-purple); margin-bottom: 1rem;"></i>
                    <h3 style="color: var(--text-light); margin-bottom: 1rem;">لا توجد عملاء</h3>
                    <p style="color: rgba(255, 255, 255, 0.7); margin-bottom: 2rem;">يجب إضافة عملاء أولاً قبل إنشاء الخدمات</p>
                    <a href="clients.php" class="btn btn-primary">
                        <i class="fas fa-users"></i>إدارة العملاء
                    </a>
                </div>
            <?php else: ?>
                <div class="service-grid">
                    <?php if ($services): ?>
                        <?php foreach ($services as $service): ?>
                            <div class="glass-card">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                                    <div>
                                        <h3 style="color: var(--text-light); margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
                                            <i class="<?= getServiceIcon($service['service_type']) ?>"></i>
                                            <?= htmlspecialchars($service['title']) ?>
                                        </h3>
                                        <p style="color: rgba(255, 255, 255, 0.8); margin-bottom: 0.25rem;">
                                            <i class="fas fa-user"></i><?= htmlspecialchars($service['client_name']) ?>
                                        </p>
                                        <p style="color: rgba(255, 255, 255, 0.7); margin-bottom: 0.25rem;">
                                            <i class="fas fa-building"></i><?= htmlspecialchars($service['business_name']) ?>
                                        </p>
                                    </div>
                                    <div style="text-align: left;">
                                        <span class="btn btn-secondary" style="font-size: 0.8rem; padding: 0.25rem 0.5rem;">
                                            <?= $service['status'] === 'active' ? 'نشط' : ($service['status'] === 'completed' ? 'مكتمل' : 'ملغي') ?>
                                        </span>
                                    </div>
                                </div>

                                <?php if ($service['description']): ?>
                                    <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem; margin-bottom: 1rem;">
                                        <?= htmlspecialchars($service['description']) ?>
                                    </p>
                                <?php endif; ?>

                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; padding: 1rem; background: rgba(255, 255, 255, 0.05); border-radius: 8px;">
                                    <span style="color: rgba(255, 255, 255, 0.7);">السعر:</span>
                                    <span style="color: var(--success); font-size: 1.2rem; font-weight: bold;">
                                        <?= formatCurrency($service['price'], $service['currency']) ?>
                                    </span>
                                </div>

                                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                    <button class="btn btn-secondary" style="flex: 1; font-size: 0.8rem;">
                                        <i class="fas fa-eye"></i>عرض التفاصيل
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="glass-container" style="grid-column: 1 / -1; text-align: center; padding: 3rem;">
                            <i class="fas fa-cogs" style="font-size: 4rem; color: var(--light-purple); margin-bottom: 1rem;"></i>
                            <h3 style="color: var(--text-light); margin-bottom: 1rem;">لا توجد خدمات حتى الآن</h3>
                            <p style="color: rgba(255, 255, 255, 0.7); margin-bottom: 2rem;">ابدأ بإضافة خدمة جديدة للعملاء</p>
                            <button class="btn btn-primary" onclick="openAddServiceModal()">
                                <i class="fas fa-plus"></i>إضافة خدمة جديدة
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Add Service Modal -->
    <div class="modal" id="addServiceModal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3>
                    <i class="fas fa-plus"></i>إضافة خدمة جديدة
                </h3>
                <button class="modal-close" onclick="closeModal('addServiceModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" action="" id="addServiceForm">
                <input type="hidden" name="action" value="add_service">
                
                <div class="form-group">
                    <label for="client_id">العميل</label>
                    <div class="form-icon"><i class="fas fa-user"></i></div>
                    <select id="client_id" name="client_id" class="form-control" required>
                        <option value="">اختر العميل</option>
                        <?php foreach ($clients as $client): ?>
                            <option value="<?= $client['id'] ?>"><?= htmlspecialchars($client['name']) ?> - <?= htmlspecialchars($client['business_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>نوع الخدمة</label>
                    <div class="service-grid" style="grid-template-columns: repeat(2, 1fr); gap: 1rem;">
                        <div class="service-card" onclick="selectServiceType('paid_ads')">
                            <i class="fas fa-bullhorn"></i>
                            <h4>إعلان مدفوع</h4>
                        </div>
                        <div class="service-card" onclick="selectServiceType('website')">
                            <i class="fas fa-globe"></i>
                            <h4>موقع إلكتروني</h4>
                        </div>
                        <div class="service-card" onclick="selectServiceType('mobile_app')">
                            <i class="fas fa-mobile-alt"></i>
                            <h4>تطبيق جوال</h4>
                        </div>
                        <div class="service-card" onclick="selectServiceType('motion_graphics')">
                            <i class="fas fa-video"></i>
                            <h4>موشن جرافيك</h4>
                        </div>
                    </div>
                    <input type="hidden" id="service_type" name="service_type" required>
                </div>

                <div class="form-group">
                    <label for="title">عنوان الخدمة</label>
                    <div class="form-icon"><i class="fas fa-tag"></i></div>
                    <input type="text" id="title" name="title" class="form-control" placeholder="أدخل عنوان الخدمة" required>
                </div>

                <div class="form-group">
                    <label for="description">وصف الخدمة</label>
                    <div class="form-icon"><i class="fas fa-align-left"></i></div>
                    <textarea id="description" name="description" class="form-control" placeholder="أدخل وصف الخدمة" rows="3"></textarea>
                </div>

                <div class="form-group">
                    <label for="price">السعر</label>
                    <div class="form-icon"><i class="fas fa-money-bill"></i></div>
                    <input type="number" id="price" name="price" class="form-control" placeholder="أدخل السعر" step="0.01" min="0" required>
                </div>

                <div id="serviceSpecificFields"></div>

                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i>حفظ الخدمة
                    </button>
                    <button type="button" class="btn btn-secondary" style="flex: 1;" onclick="closeModal('addServiceModal')">
                        <i class="fas fa-times"></i>إلغاء
                    </button>
                </div>
            </form>
        </div>
    </div>

    <nav class="mobile-nav">
        <div class="mobile-nav-items">
            <a href="dashboard.php" class="mobile-nav-item"><i class="fas fa-home"></i><span>الرئيسية</span></a>
            <a href="clients.php" class="mobile-nav-item"><i class="fas fa-users"></i><span>العملاء</span></a>
            <a href="services.php" class="mobile-nav-item active"><i class="fas fa-cogs"></i><span>الخدمات</span></a>
            <a href="payments.php" class="mobile-nav-item"><i class="fas fa-credit-card"></i><span>المدفوعات</span></a>
            <a href="contracts.php" class="mobile-nav-item"><i class="fas fa-file-contract"></i><span>العقود</span></a>
        </div>
    </nav>

    <script>
        let selectedServiceType = null;

        function openAddServiceModal() {
            document.getElementById('addServiceModal').classList.add('show');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
        }

        function selectServiceType(type) {
            selectedServiceType = type;
            document.getElementById('service_type').value = type;
            
            document.querySelectorAll('.service-card').forEach(card => {
                card.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            
            showServiceSpecificFields(type);
        }

        function showServiceSpecificFields(type) {
            const container = document.getElementById('serviceSpecificFields');
            let html = '';
            
            switch (type) {
                case 'paid_ads':
                    html = `
                        <div class="form-group">
                            <label for="platform">المنصة الإعلانية</label>
                            <div class="form-icon"><i class="fas fa-bullhorn"></i></div>
                            <select id="platform" name="platform" class="form-control" required>
                                <option value="">اختر المنصة</option>
                                <option value="facebook">فيسبوك</option>
                                <option value="google">جوجل</option>
                                <option value="instagram">إنستجرام</option>
                                <option value="youtube">يوتيوب</option>
                                <option value="tiktok">تيك توك</option>
                                <option value="snapchat">سناب شات</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="budget">ميزانية الإعلان</label>
                            <div class="form-icon"><i class="fas fa-dollar-sign"></i></div>
                            <input type="number" id="budget" name="budget" class="form-control" placeholder="أدخل الميزانية" step="0.01" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="duration_days">عدد أيام الإعلان</label>
                            <div class="form-icon"><i class="fas fa-calendar-days"></i></div>
                            <input type="number" id="duration_days" name="duration_days" class="form-control" placeholder="عدد الأيام" min="1" required>
                        </div>
                        <div class="form-group">
                            <label for="stop_date">موعد إيقاف الإعلان</label>
                            <div class="form-icon"><i class="fas fa-calendar"></i></div>
                            <input type="date" id="stop_date" name="stop_date" class="form-control" required>
                        </div>
                    `;
                    break;
                    
                case 'website':
                    html = `
                        <div class="form-group">
                            <label for="website_type">نوع الموقع</label>
                            <div class="form-icon"><i class="fas fa-globe"></i></div>
                            <select id="website_type" name="website_type" class="form-control" required>
                                <option value="">اختر نوع الموقع</option>
                                <option value="custom">برمجة خاصة</option>
                                <option value="wordpress">ووردبريس</option>
                                <option value="educational">منصة تعليمية</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="domain_info">بيانات الدومين</label>
                            <div class="form-icon"><i class="fas fa-globe"></i></div>
                            <input type="text" id="domain_info" name="domain_info" class="form-control" placeholder="أدخل بيانات الدومين">
                        </div>
                        <div class="form-group">
                            <label for="hosting_info">بيانات الاستضافة</label>
                            <div class="form-icon"><i class="fas fa-server"></i></div>
                            <input type="text" id="hosting_info" name="hosting_info" class="form-control" placeholder="أدخل بيانات الاستضافة">
                        </div>
                    `;
                    break;
                    
                case 'mobile_app':
                    html = `
                        <div class="form-group">
                            <label for="app_platform">منصة التطبيق</label>
                            <div class="form-icon"><i class="fas fa-mobile-alt"></i></div>
                            <select id="app_platform" name="app_platform" class="form-control" required>
                                <option value="">اختر المنصة</option>
                                <option value="android">أندرويد</option>
                                <option value="ios">آيفون</option>
                                <option value="both">الاثنين معاً</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="app_details">تفاصيل التطبيق</label>
                            <div class="form-icon"><i class="fas fa-info"></i></div>
                            <textarea id="app_details" name="app_details" class="form-control" placeholder="أدخل تفاصيل التطبيق" rows="3"></textarea>
                        </div>
                    `;
                    break;
                    
                case 'motion_graphics':
                    html = `
                        <div class="form-group">
                            <label for="duration_seconds">مدة الفيديو (بالثواني)</label>
                            <div class="form-icon"><i class="fas fa-clock"></i></div>
                            <input type="number" id="duration_seconds" name="duration_seconds" class="form-control" placeholder="مدة الفيديو" min="1" required>
                        </div>
                        <div class="form-group">
                            <label for="video_specs">خصائص الفيديو</label>
                            <div class="form-icon"><i class="fas fa-video"></i></div>
                            <textarea id="video_specs" name="video_specs" class="form-control" placeholder="أدخل خصائص ومتطلبات الفيديو" rows="3"></textarea>
                        </div>
                    `;
                    break;
            }
            
            container.innerHTML = html;
        }

        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.classList.remove('show');
            }
        });
    </script>
</body>
</html>