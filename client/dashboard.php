<?php
require_once '../config/functions.php';
requireClientLogin();

$client_id = $_SESSION['client_id'];
$client_info = getClientInfo($client_id);
$client_services = getClientServices($client_id);

// Handle complaint submission
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'submit_complaint') {
    $service_id = (int)$_POST['service_id'];
    $complaint_details = sanitizeInput($_POST['complaint_details']);
    
    if (empty($service_id) || empty($complaint_details)) {
        handleError('يرجى ملء جميع الحقول');
    } else {
        $sql = "INSERT INTO complaints (client_id, service_id, complaint_details) VALUES (?, ?, ?)";
        if (executeQuery($sql, [$client_id, $service_id, $complaint_details])) {
            handleSuccess('تم إرسال الشكوى بنجاح');
        } else {
            handleError('حدث خطأ أثناء إرسال الشكوى');
        }
    }
}

// Get client payments
$payments = fetchAll("
    SELECT p.*, s.title as service_title, s.service_type 
    FROM payments p 
    JOIN services s ON p.service_id = s.id 
    WHERE s.client_id = ? 
    ORDER BY p.created_at DESC
", [$client_id]);

// Get client contracts
$contracts = fetchAll("SELECT * FROM contracts WHERE client_id = ? ORDER BY created_at DESC", [$client_id]);

// Get client ads with results (with real-time updates)
$ads = fetchAll("
    SELECT s.id, s.title, s.description, s.price, s.status, s.created_at,
           pa.platform, pa.budget, pa.duration_days, pa.results_data
    FROM services s
    LEFT JOIN paid_ads pa ON s.id = pa.service_id
    WHERE s.client_id = ? AND s.service_type = 'paid_ads'
    ORDER BY s.updated_at DESC, s.created_at DESC
", [$client_id]);

// Get service stages with completion status
$service_stages = [];
foreach ($client_services as $service) {
    $stages = fetchAll("
        SELECT * FROM service_stages 
        WHERE service_id = ? 
        ORDER BY stage_order ASC
    ", [$service['id']]);
    $service_stages[$service['id']] = $stages;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم العميل - <?= htmlspecialchars($client_info['name']) ?></title>
    <link rel="icon" type="image/x-icon" href="../favicon.ico">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* تحسينات التنسيق العامة */
        :root {
            --glass-bg: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.2);
            --text-light: #ffffff;
            --light-purple: #a78bfa;
            --primary-purple: #8b5cf6;
            --success: #10b981;
            --warning: #f59e0b;
            --error: #ef4444;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1a202c 0%, #2d3748 100%);
            color: var(--text-light);
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }
        
        /* تحسين شريط التنقل العلوي */
        .desktop-header {
            display: flex;
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--glass-border);
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 100;
            align-items: center;
            justify-content: space-between;
        }
        
        .logo img {
            max-width: 120px;
            height: auto;
        }
        
        .nav-tabs {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }
        
        .tab-btn {
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.7);
            padding: 0.8rem 1.2rem;
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            position: relative;
            overflow: hidden;
        }
        
        .tab-btn::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--primary-purple);
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }
        
        .tab-btn:hover, .tab-btn.active {
            color: var(--text-light);
            background: rgba(255, 255, 255, 0.05);
        }
        
        .tab-btn.active::before {
            width: 70%;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-name {
            color: var(--text-light);
            font-size: 0.9rem;
        }
        
        /* تحسين المحتوى الرئيسي */
        .main-content {
            padding: 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .section-title {
            color: var(--text-light);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            font-size: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--glass-border);
        }
        
        /* تحسين البطاقات */
        .service-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .glass-card {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            height: fit-content;
        }
        
        .glass-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        
        .card-title {
            color: var(--text-light);
            margin: 0 0 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.1rem;
        }
        
        .card-badge {
            background: var(--primary-purple);
            padding: 0.25rem 0.5rem;
            border-radius: 8px;
            font-size: 0.8rem;
            white-space: nowrap;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.8rem;
            margin-bottom: 1rem;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-value {
            font-size: 1.1rem;
            font-weight: bold;
            margin-bottom: 0.2rem;
        }
        
        .stat-label {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.75rem;
        }
        
        .progress-bar {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            height: 8px;
            overflow: hidden;
            margin-bottom: 1rem;
        }
        
        .progress-fill {
            background: var(--success);
            height: 100%;
            transition: width 0.5s ease;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.3rem 0.6rem;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 500;
            text-align: center;
        }
        
        /* تحسين حالة عدم وجود بيانات */
        .empty-state {
            text-align: center;
            padding: 3rem;
            background: var(--glass-bg);
            border-radius: 12px;
            border: 1px solid var(--glass-border);
        }
        
        .empty-state i {
            font-size: 3.5rem;
            color: var(--light-purple);
            margin-bottom: 1rem;
            opacity: 0.7;
        }
        
        .empty-state h3 {
            color: var(--text-light);
            margin-bottom: 0.5rem;
        }
        
        .empty-state p {
            color: rgba(255, 255, 255, 0.7);
            margin: 0;
        }
        
        /* تحسين التنقل للجوال */
        .mobile-nav {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border-top: 1px solid var(--glass-border);
            z-index: 1000;
            padding: 0.5rem;
        }
        
        .mobile-nav-items {
            display: flex;
            justify-content: space-around;
        }
        
        .mobile-nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            padding: 0.5rem;
            font-size: 0.7rem;
            transition: color 0.3s ease;
        }
        
        .mobile-nav-item i {
            font-size: 1.2rem;
            margin-bottom: 0.3rem;
        }
        
        .mobile-nav-item.active, .mobile-nav-item:hover {
            color: var(--text-light);
        }
        
        /* زر الدعم */
        .support-btn {
            position: fixed;
            bottom: 2rem;
            left: 2rem;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--primary-purple);
            color: white;
            border: none;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
            cursor: pointer;
            z-index: 999;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }
        
        .support-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.4);
        }
        
        .support-btn i {
            font-size: 1.5rem;
        }
        
        /* تحسين المودال */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .modal.show {
            display: flex;
            opacity: 1;
        }
        
        .modal-content {
            background: #2d3748;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            animation: modalFadeIn 0.3s ease;
        }
        
        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h3 {
            margin: 0;
            color: var(--text-light);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .modal-close {
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.7);
            font-size: 1.2rem;
            cursor: pointer;
            transition: color 0.3s ease;
        }
        
        .modal-close:hover {
            color: var(--text-light);
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        /* تحسين النماذج */
        .form-group {
            margin-bottom: 1.2rem;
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
            padding: 0.8rem 1rem 0.8rem 2.5rem;
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-light);
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-purple);
            box-shadow: 0 0 0 2px rgba(139, 92, 246, 0.3);
        }
        
        .form-icon {
            position: absolute;
            left: 0.8rem;
            top: 2.4rem;
            color: rgba(255, 255, 255, 0.7);
        }
        
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }
        
        /* تحسين الأزرار */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .btn-primary {
            background: var(--primary-purple);
            color: white;
        }
        
        .btn-primary:hover {
            background: #7c3aed;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-light);
        }
        
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        .btn-full {
            width: 100%;
        }
        
        /* الرسوم المتحركة */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: scale(0.9) translateY(-20px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }
        
        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }
        
        /* التجاوب مع الشاشات المختلفة */
        @media (max-width: 1024px) {
            .service-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .desktop-header {
                display: none;
            }
            
            .main-content {
                padding: 1rem;
                padding-bottom: 5rem;
            }
            
            .section-title {
                font-size: 1.3rem;
            }
            
            .service-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .mobile-nav {
                display: block;
            }
            
            .support-btn {
                bottom: 5rem;
                left: 1rem;
                width: 50px;
                height: 50px;
            }
            
            .support-btn i {
                font-size: 1.2rem;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 0.5rem;
            }
            
            .modal-content {
                width: 95%;
                margin: 1rem;
            }
        }
        
        /* إخفاء المحتوى غير النشط */
        .tab-content {
            display: none;
            animation: fadeInUp 0.5s ease;
        }
        
        .tab-content.active {
            display: block;
        }
    </style>
</head>
<body>
    <!-- Preloader -->
    <div class="preloader" id="preloader">
        <div class="spinner"></div>
    </div>

    <!-- Desktop Header -->
    <header class="desktop-header">
        <div class="logo">
            <img src="../logo.png" alt="سماحة">
        </div>
        
        <nav class="nav-tabs">
            <button class="tab-btn" onclick="showTab('payments')">
                <i class="fas fa-credit-card"></i>المدفوعات
            </button>
            <button class="tab-btn" onclick="showTab('contracts')">
                <i class="fas fa-file-contract"></i>العقود
            </button>
            <button class="tab-btn active" onclick="showTab('ads')" id="adsTabBtn">
                <i class="fas fa-bullhorn"></i>إعلاناتي
            </button>
            <button class="tab-btn" onclick="showTab('services')">
                <i class="fas fa-cogs"></i>الخدمات
            </button>
        </nav>
        
        <div class="user-info">
            <span class="user-name">مرحباً <?= htmlspecialchars($client_info['name']) ?></span>
            <a href="../client_logout.php" class="btn btn-secondary" onclick="return confirmLogout()">
              <i class="fas fa-sign-out-alt"></i>خروج
            </a>
        </div>
    </header>

    <main class="main-content">
        <?= displayMessages() ?>

    <!-- Payments Tab -->
    <div id="payments-tab" class="tab-content">
            <h2 class="section-title">
                <i class="fas fa-credit-card"></i>المدفوعات
            </h2>
            
            <?php if ($payments): ?>
                <div class="service-grid">
                    <?php foreach ($payments as $payment): ?>
                        <div class="glass-card fade-in-up">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="<?= getServiceIcon($payment['service_type']) ?>"></i>
                                    <?= htmlspecialchars($payment['service_title']) ?>
                                </h3>
                            </div>
                            
                            <div class="stats-grid">
                                <div class="stat-item">
                                    <div class="stat-value" style="color: var(--light-purple);">
                                        <?= formatCurrency($payment['total_amount'], $client_info['currency']) ?>
                                    </div>
                                    <div class="stat-label">الإجمالي</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-value" style="color: var(--success);">
                                        <?= formatCurrency($payment['paid_amount'], $client_info['currency']) ?>
                                    </div>
                                    <div class="stat-label">المدفوع</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-value" style="color: var(--error);">
                                        <?= formatCurrency($payment['total_amount'] - $payment['paid_amount'], $client_info['currency']) ?>
                                    </div>
                                    <div class="stat-label">المتبقي</div>
                                </div>
                            </div>

                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= ($payment['paid_amount'] / $payment['total_amount']) * 100 ?>%"></div>
                            </div>
                            
                            <div style="text-align: center;">
                                <span class="status-badge" style="background: <?= $payment['payment_status'] === 'completed' ? 'var(--success)' : ($payment['payment_status'] === 'partial' ? 'var(--warning)' : 'var(--error)') ?>;">
                                    <?= $payment['payment_status'] === 'completed' ? 'مكتمل' : ($payment['payment_status'] === 'partial' ? 'جزئي' : 'معلق') ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-credit-card"></i>
                    <h3>لا توجد مدفوعات حتى الآن</h3>
                    <p>سيظهر هنا تفاصيل مدفوعاتك عند توفرها</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Contracts Tab -->
        <div id="contracts-tab" class="tab-content">
            <h2 class="section-title">
                <i class="fas fa-file-contract"></i>العقود
            </h2>
            
            <?php if ($contracts): ?>
                <div class="service-grid">
                    <?php foreach ($contracts as $contract): ?>
                        <div class="glass-card fade-in-up">
                            <div class="card-header">
                                <h3 class="card-title"><?= htmlspecialchars($contract['contract_title']) ?></h3>
                                <span class="card-badge">عقد</span>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding: 1rem; background: rgba(255, 255, 255, 0.05); border-radius: 8px;">
                                <span style="color: rgba(255, 255, 255, 0.7);">القيمة الإجمالية:</span>
                                <span style="color: var(--success); font-size: 1.2rem; font-weight: bold;">
                                    <?= formatCurrency($contract['total_price'], $client_info['currency']) ?>
                                </span>
                            </div>

                            <button class="btn btn-primary btn-full" onclick="downloadContract(<?= $contract['id'] ?>)">
                                <i class="fas fa-download"></i>تحميل العقد PDF
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-file-contract"></i>
                    <h3>لا توجد عقود حتى الآن</h3>
                    <p>سيظهر هنا تفاصيل عقودك عند توفرها</p>
                </div>
            <?php endif; ?>
        </div>

    <!-- Ads Tab -->
    <div id="ads-tab" class="tab-content active">
            <h2 class="section-title">
                <i class="fas fa-bullhorn"></i>إعلاناتي
            </h2>
            <?php if ($ads && count($ads) > 0): ?>
                <div class="service-grid">
                    <?php foreach ($ads as $ad): ?>
                        <div class="glass-card fade-in-up">
                            <div class="card-header">
                                <div>
                                    <h3 class="card-title"><?= htmlspecialchars($ad['title']) ?></h3>
                                    <p style="color: rgba(255, 255, 255, 0.8); display: flex; align-items: center; gap: 0.5rem; margin: 0;">
                                        <i class="<?= getPlatformIcon($ad['platform'] ?? '') ?>"></i>
                                        <?= !empty($ad['platform']) ? ucfirst($ad['platform']) : 'غير محدد' ?>
                                    </p>
                                </div>
                                <span class="card-badge">
                                    <?= isset($ad['budget']) ? formatCurrency($ad['budget'], $client_info['currency']) : '---' ?>
                                </span>
                            </div>
                            <div style="margin-bottom: 1rem; padding: 1rem; background: rgba(255, 255, 255, 0.05); border-radius: 8px;">
                                <h4 style="color: var(--text-light); margin-bottom: 0.5rem; font-size: 1rem;">نتائج الحملة:</h4>
                                <?php if (!empty($ad['results_data'])): ?>
                                    <p style="color: rgba(255, 255, 255, 0.8); font-size: 0.9rem; line-height: 1.5;">
                                        <?= nl2br(htmlspecialchars($ad['results_data'])) ?>
                                    </p>
                                <?php else: ?>
                                    <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">لا توجد نتائج بعد لهذا الإعلان. سيتم تحديث النتائج عند توفرها.</p>
                                <?php endif; ?>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1rem;">
                                <span style="color: rgba(255, 255, 255, 0.7); font-size: 0.8rem;">
                                    <?= isset($ad['duration_days']) ? $ad['duration_days'] : '---' ?> يوم
                                </span>
                                <span style="color: var(--success); font-size: 0.9rem;">
                                    <?= isset($ad['created_at']) ? date('Y-m-d', strtotime($ad['created_at'])) : '---' ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-bullhorn"></i>
                    <h3>لا توجد إعلانات حتى الآن</h3>
                    <p>سيظهر هنا تفاصيل إعلاناتك عند توفرها</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Services Tab -->
        <div id="services-tab" class="tab-content">
            <h2 class="section-title">
                <i class="fas fa-cogs"></i>الخدمات
            </h2>
            
            <?php if ($client_services): ?>
                <div class="service-grid">
                    <?php foreach ($client_services as $service): ?>
                        <div class="glass-card fade-in-up">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="<?= getServiceIcon($service['service_type']) ?>"></i>
                                    <?= htmlspecialchars($service['title']) ?>
                                </h3>
                                <span class="status-badge" style="background: <?= $service['status'] === 'active' ? 'var(--primary-purple)' : ($service['status'] === 'completed' ? 'var(--success)' : 'var(--error)') ?>;">
                                    <?= $service['status'] === 'active' ? 'نشط' : ($service['status'] === 'completed' ? 'مكتمل' : 'ملغي') ?>
                                </span>
                            </div>
                            
                            <?php if ($service['description']): ?>
                                <p style="color: rgba(255, 255, 255, 0.8); margin-bottom: 1.5rem; line-height: 1.5;">
                                    <?= htmlspecialchars($service['description']) ?>
                                </p>
                            <?php endif; ?>

                            <?php 
                            $stages = getServiceStages($service['id']);
                            if ($stages): ?>
                                <div style="margin-bottom: 1.5rem;">
                                    <h4 style="color: var(--text-light); margin-bottom: 0.8rem; font-size: 0.9rem;">مراحل التنفيذ:</h4>
                                    <?php foreach ($stages as $stage): ?>
                                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.8rem; padding: 0.8rem; background: rgba(255, 255, 255, 0.05); border-radius: 8px;">
                                            <i class="fas fa-<?= $stage['is_completed'] ? 'check-circle' : 'clock' ?>" style="color: <?= $stage['is_completed'] ? 'var(--success)' : 'var(--warning)' ?>;"></i>
                                            <span style="color: rgba(255, 255, 255, 0.8); font-size: 0.9rem; flex: 1;">
                                                <?= htmlspecialchars($stage['stage_name']) ?>
                                            </span>
                                        </div>
                                        <?php if ($stage['notes']): ?>
                                            <p style="color: rgba(255, 255, 255, 0.7); font-size: 0.8rem; margin: 0 0 0.8rem 2rem; padding: 0.5rem; background: rgba(255, 255, 255, 0.03); border-radius: 6px;">
                                                <?= htmlspecialchars($stage['notes']) ?>
                                            </p>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 1rem; border-top: 1px solid var(--glass-border);">
                                <span style="color: rgba(255, 255, 255, 0.7); font-size: 0.9rem;">السعر:</span>
                                <span style="color: var(--success); font-weight: bold;">
                                    <?= formatCurrency($service['price'], $client_info['currency']) ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-cogs"></i>
                    <h3>لا توجد خدمات حتى الآن</h3>
                    <p>سيظهر هنا تفاصيل خدماتك عند توفرها</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Mobile Navigation -->
    <nav class="mobile-nav">
        <div class="mobile-nav-items">
            <a href="#" class="mobile-nav-item active" onclick="showTab('payments')">
                <i class="fas fa-credit-card"></i><span>المدفوعات</span>
            </a>
            <a href="#" class="mobile-nav-item" onclick="showTab('contracts')">
                <i class="fas fa-file-contract"></i><span>العقود</span>
            </a>
            <a href="#" class="mobile-nav-item" onclick="showTab('ads')">
                <i class="fas fa-bullhorn"></i><span>إعلاناتي</span>
            </a>
            <a href="#" class="mobile-nav-item" onclick="showTab('services')">
                <i class="fas fa-cogs"></i><span>الخدمات</span>
            </a>
            <a href="#" class="mobile-nav-item" onclick="openComplaintModal()">
                <i class="fas fa-exclamation-triangle"></i><span>شكوى</span>
            </a>
        </div>
    </nav>

    <!-- Support Button (Desktop) -->
    <button class="support-btn" onclick="openComplaintModal()">
        <i class="fas fa-headset"></i>
    </button>

    <!-- Complaint Modal -->
    <div class="modal" id="complaintModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>
                    <i class="fas fa-exclamation-triangle"></i>تقديم شكوى
                </h3>
                <button class="modal-close" onclick="closeModal('complaintModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="modal-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="submit_complaint">
                    
                    <div class="form-group">
                        <label for="service_id">الخدمة</label>
                        <div class="form-icon"><i class="fas fa-cogs"></i></div>
                        <select id="service_id" name="service_id" class="form-control" required>
                            <option value="">اختر الخدمة</option>
                            <?php foreach ($client_services as $service): ?>
                                <option value="<?= $service['id'] ?>"><?= htmlspecialchars($service['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="complaint_details">تفاصيل الشكوى</label>
                        <div class="form-icon"><i class="fas fa-comment"></i></div>
                        <textarea id="complaint_details" name="complaint_details" class="form-control" placeholder="اكتب تفاصيل شكواك هنا..." rows="4" required></textarea>
                    </div>

                    <div style="display: flex; gap: 1rem;">
                        <button type="submit" class="btn btn-primary" style="flex: 1;">
                            <i class="fas fa-paper-plane"></i>إرسال الشكوى
                        </button>
                        <button type="button" class="btn btn-secondary" style="flex: 1;" onclick="closeModal('complaintModal')">
                            <i class="fas fa-times"></i>إلغاء
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Preloader
        window.addEventListener('load', function() {
            const preloader = document.getElementById('preloader');
            setTimeout(() => {
                preloader.classList.add('fade-out');
                setTimeout(() => {
                    preloader.style.display = 'none';
                }, 500);
            }, 1000);
        });

        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            // Remove active class from all buttons
            document.querySelectorAll('.tab-btn, .mobile-nav-item').forEach(btn => {
                btn.classList.remove('active');
            });
            // Show selected tab
            document.getElementById(tabName + '-tab').classList.add('active');
            // Add active class to clicked button
            if (event && event.currentTarget) {
                event.currentTarget.classList.add('active');
            } else {
                // If called programmatically, activate the correct tab button
                if(tabName === 'ads') {
                    document.getElementById('adsTabBtn').classList.add('active');
                }
            }
            // Scroll to top
            window.scrollTo(0, 0);
        }

        // تفعيل تبويب إعلاناتي افتراضياً عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            showTab('ads');
        });

        function openComplaintModal() {
            document.getElementById('complaintModal').classList.add('show');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
        }

        function downloadContract(contractId) {
            window.open(`../mng-ad-min-samaha/generate_contract_pdf.php?id=${contractId}`, '_blank');
        }

        // Close modal when clicking outside
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.classList.remove('show');
            }
        });

        // Add animations to cards on page load
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.glass-card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.classList.add('fade-in-up');
                }, index * 100);
            });
        });
        
        // Handle form submission with feedback
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري المعالجة...';
                submitBtn.disabled = true;
                
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 3000);
            });
        });
    </script>
</body>
</html>