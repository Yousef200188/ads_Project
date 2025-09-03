<?php
require_once '../config/functions.php';
requireAdminLogin();

// Handle form submissions
if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_client':
                $name = sanitizeInput($_POST['name']);
                $business_name = sanitizeInput($_POST['business_name']);
                $phone = sanitizeInput($_POST['phone']);
                $currency = sanitizeInput($_POST['currency']);
                $secret_code = generateSecretCode();
                
                if (empty($name) || empty($business_name) || empty($phone)) {
                    handleError('يرجى ملء جميع الحقول المطلوبة');
                } elseif (!validatePhone($phone)) {
                    handleError('رقم الهاتف غير صحيح');
                } else {
                    $sql = "INSERT INTO clients (name, business_name, phone, secret_code, currency) VALUES (?, ?, ?, ?, ?)";
                    if (executeQuery($sql, [$name, $business_name, $phone, $secret_code, $currency])) {
                        handleSuccess("تم إضافة العميل بنجاح. الرقم السري: $secret_code");
                    } else {
                        handleError('حدث خطأ أثناء إضافة العميل');
                    }
                }
                break;
                
            case 'update_client':
                $client_id = (int)$_POST['client_id'];
                $name = sanitizeInput($_POST['name']);
                $business_name = sanitizeInput($_POST['business_name']);
                $phone = sanitizeInput($_POST['phone']);
                $currency = sanitizeInput($_POST['currency']);
                
                if (empty($name) || empty($business_name) || empty($phone)) {
                    handleError('يرجى ملء جميع الحقول المطلوبة');
                } else {
                    $sql = "UPDATE clients SET name = ?, business_name = ?, phone = ?, currency = ? WHERE id = ?";
                    if (executeQuery($sql, [$name, $business_name, $phone, $currency, $client_id])) {
                        handleSuccess('تم تحديث بيانات العميل بنجاح');
                    } else {
                        handleError('حدث خطأ أثناء تحديث البيانات');
                    }
                }
                break;
                
            case 'delete_client':
                $client_id = (int)$_POST['client_id'];
                $sql = "DELETE FROM clients WHERE id = ?";
                if (executeQuery($sql, [$client_id])) {
                    handleSuccess('تم حذف العميل بنجاح');
                } else {
                    handleError('حدث خطأ أثناء حذف العميل');
                }
                break;
                
            case 'generate_new_code':
                $client_id = (int)$_POST['client_id'];
                $new_code = generateSecretCode();
                $sql = "UPDATE clients SET secret_code = ? WHERE id = ?";
                if (executeQuery($sql, [$new_code, $client_id])) {
                    handleSuccess("تم توليد رقم سري جديد: $new_code");
                    // Redirect to avoid form resubmission
                    header("Location: " . $_SERVER['PHP_SELF']);
                    exit();
                } else {
                    handleError('حدث خطأ أثناء توليد الرقم السري');
                }
                break;
        }
    }
}

// Get all clients with their statistics
$clients = fetchAll("
    SELECT c.*, 
           COUNT(s.id) as total_services,
           COALESCE(SUM(p.paid_amount), 0) as total_paid,
           COALESCE(SUM(p.total_amount), 0) as total_amount
    FROM clients c 
    LEFT JOIN services s ON c.id = s.client_id 
    LEFT JOIN payments p ON s.id = p.service_id 
    GROUP BY c.id 
    ORDER BY c.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة العملاء - سماحة</title>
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
                        <a href="dashboard.php">
                            <i class="fas fa-home"></i>
                            <span>الرئيسية</span>
                        </a>
                    </li>
                    <li>
                        <a href="clients.php" class="active">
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
            <header style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h1 style="color: var(--text-light); display: flex; align-items: center; gap: 1rem;">
                        <i class="fas fa-users"></i>
                        إدارة العملاء
                    </h1>
                    <p style="color: rgba(255, 255, 255, 0.8);">
                        إضافة وإدارة عملاء النظام
                    </p>
                </div>
                <button class="btn btn-primary" onclick="openAddClientModal()">
                    <i class="fas fa-plus"></i>
                    إضافة عميل جديد
                </button>
            </header>

            <?= displayMessages() ?>

            <!-- Clients Grid -->
            <div class="service-grid">
                <?php if ($clients): ?>
                    <?php foreach ($clients as $client): ?>
                        <div class="glass-card">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                                <div>
                                    <h3 style="color: var(--text-light); margin-bottom: 0.5rem;">
                                        <i class="fas fa-user"></i>
                                        <?= htmlspecialchars($client['name']) ?>
                                    </h3>
                                    <p style="color: rgba(255, 255, 255, 0.8); margin-bottom: 0.25rem;">
                                        <i class="fas fa-building"></i>
                                        <?= htmlspecialchars($client['business_name']) ?>
                                    </p>
                                    <p style="color: rgba(255, 255, 255, 0.7); margin-bottom: 0.25rem;">
                                        <i class="fas fa-phone"></i>
                                        <?= htmlspecialchars($client['phone']) ?>
                                    </p>
                                    <div style="background: rgba(139, 95, 191, 0.2); border: 1px solid rgba(139, 95, 191, 0.4); border-radius: 8px; padding: 0.75rem; margin-top: 0.5rem;">
                                        <p style="color: var(--text-light); font-size: 0.9rem; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                                            <i class="fas fa-key" style="color: var(--light-purple);"></i>
                                            الرقم السري: <strong style="color: var(--light-purple); font-size: 1.1rem;"><?= $client['secret_code'] ?></strong>
                                        </p>
                                    </div>
                                </div>
                                <div style="text-align: left;">
                                    <span class="btn btn-secondary" style="font-size: 0.8rem; padding: 0.25rem 0.5rem;">
                                        <?= $client['currency'] ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Statistics -->
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem; padding: 1rem; background: rgba(255, 255, 255, 0.05); border-radius: 8px;">
                                <div style="text-align: center;">
                                    <div style="color: var(--light-purple); font-size: 1.5rem; font-weight: bold;">
                                        <?= $client['total_services'] ?>
                                    </div>
                                    <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.8rem;">
                                        الخدمات
                                    </div>
                                </div>
                                <div style="text-align: center;">
                                    <div style="color: var(--success); font-size: 1.2rem; font-weight: bold;">
                                        <?= formatCurrency($client['total_paid'], $client['currency']) ?>
                                    </div>
                                    <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.8rem;">
                                        المدفوع
                                    </div>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                <button class="btn btn-secondary" style="flex: 1; font-size: 0.8rem;" onclick="editClient(<?= $client['id'] ?>, '<?= htmlspecialchars($client['name']) ?>', '<?= htmlspecialchars($client['business_name']) ?>', '<?= htmlspecialchars($client['phone']) ?>', '<?= $client['currency'] ?>')">
                                    <i class="fas fa-edit"></i>
                                    تعديل
                                </button>
                                <button class="btn btn-primary" style="flex: 1; font-size: 0.8rem;" onclick="generateNewCode(<?= $client['id'] ?>)">
                                    <i class="fas fa-refresh"></i>
                                    رقم سري جديد
                                </button>
                                <button class="btn" style="background: var(--error); flex: 1; font-size: 0.8rem;" onclick="deleteClient(<?= $client['id'] ?>, '<?= htmlspecialchars($client['name']) ?>')">
                                    <i class="fas fa-trash"></i>
                                    حذف
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="glass-container" style="grid-column: 1 / -1; text-align: center; padding: 3rem;">
                        <i class="fas fa-users" style="font-size: 4rem; color: var(--light-purple); margin-bottom: 1rem;"></i>
                        <h3 style="color: var(--text-light); margin-bottom: 1rem;">لا توجد عملاء حتى الآن</h3>
                        <p style="color: rgba(255, 255, 255, 0.7); margin-bottom: 2rem;">ابدأ بإضافة عميل جديد للنظام</p>
                        <button class="btn btn-primary" onclick="openAddClientModal()">
                            <i class="fas fa-plus"></i>
                            إضافة عميل جديد
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Add Client Modal -->
    <div class="modal" id="addClientModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 style="color: var(--text-light);">
                    <i class="fas fa-user-plus"></i>
                    إضافة عميل جديد
                </h3>
                <button class="modal-close" onclick="closeModal('addClientModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="action" value="add_client">
                
                <div class="form-group">
                    <label for="name">اسم العميل</label>
                    <div class="form-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <input type="text" id="name" name="name" class="form-control" placeholder="أدخل اسم العميل" required>
                </div>

                <div class="form-group">
                    <label for="business_name">اسم النشاط</label>
                    <div class="form-icon">
                        <i class="fas fa-building"></i>
                    </div>
                    <input type="text" id="business_name" name="business_name" class="form-control" placeholder="أدخل اسم النشاط" required>
                </div>

                <div class="form-group">
                    <label for="phone">رقم الهاتف</label>
                    <div class="form-icon">
                        <i class="fas fa-phone"></i>
                    </div>
                    <input type="tel" id="phone" name="phone" class="form-control" placeholder="أدخل رقم الهاتف" required>
                </div>

                <div class="form-group">
                    <label for="currency">العملة</label>
                    <div class="form-icon">
                        <i class="fas fa-money-bill"></i>
                    </div>
                    <select id="currency" name="currency" class="form-control" required>
                        <option value="EGP">جنيه مصري (EGP)</option>
                        <option value="USD">دولار أمريكي (USD)</option>
                        <option value="EUR">يورو (EUR)</option>
                        <option value="SAR">ريال سعودي (SAR)</option>
                    </select>
                </div>

                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i>
                        حفظ العميل
                    </button>
                    <button type="button" class="btn btn-secondary" style="flex: 1;" onclick="closeModal('addClientModal')">
                        <i class="fas fa-times"></i>
                        إلغاء
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Client Modal -->
    <div class="modal" id="editClientModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 style="color: var(--text-light);">
                    <i class="fas fa-user-edit"></i>
                    تعديل بيانات العميل
                </h3>
                <button class="modal-close" onclick="closeModal('editClientModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_client">
                <input type="hidden" name="client_id" id="edit_client_id">
                
                <div class="form-group">
                    <label for="edit_name">اسم العميل</label>
                    <div class="form-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <input type="text" id="edit_name" name="name" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="edit_business_name">اسم النشاط</label>
                    <div class="form-icon">
                        <i class="fas fa-building"></i>
                    </div>
                    <input type="text" id="edit_business_name" name="business_name" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="edit_phone">رقم الهاتف</label>
                    <div class="form-icon">
                        <i class="fas fa-phone"></i>
                    </div>
                    <input type="tel" id="edit_phone" name="phone" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="edit_currency">العملة</label>
                    <div class="form-icon">
                        <i class="fas fa-money-bill"></i>
                    </div>
                    <select id="edit_currency" name="currency" class="form-control" required>
                        <option value="EGP">جنيه مصري (EGP)</option>
                        <option value="USD">دولار أمريكي (USD)</option>
                        <option value="EUR">يورو (EUR)</option>
                        <option value="SAR">ريال سعودي (SAR)</option>
                    </select>
                </div>

                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i>
                        حفظ التغييرات
                    </button>
                    <button type="button" class="btn btn-secondary" style="flex: 1;" onclick="closeModal('editClientModal')">
                        <i class="fas fa-times"></i>
                        إلغاء
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Mobile Navigation -->
    <nav class="mobile-nav">
        <div class="mobile-nav-items">
            <a href="dashboard.php" class="mobile-nav-item">
                <i class="fas fa-home"></i>
                <span>الرئيسية</span>
            </a>
            <a href="clients.php" class="mobile-nav-item active">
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
            // إنشاء زر القائمة للجوال
            createMobileMenuButton();
            
            // إنشاء overlay للجوال
            createSidebarOverlay();

            // Phone validation
            const phoneInputs = document.querySelectorAll('input[type="tel"]');
            phoneInputs.forEach(input => {
                input.addEventListener('input', function() {
                    this.value = this.value.replace(/[^0-9+\-\s()]/g, '');
                });
            });
        });

        // دالة إنشاء زر القائمة للجوال
        function createMobileMenuButton() {
            if (window.innerWidth <= 768) {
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
            
            document.body.style.overflow = 'auto';
        }

        // إغلاق القائمة عند الضغط على Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeSidebar();
                // إغلاق النوافذ المنبثقة أيضاً
                const modals = document.querySelectorAll('.modal.show');
                modals.forEach(modal => modal.classList.remove('show'));
            }
        });

        // إعادة تنظيم القائمة عند تغيير حجم الشاشة
        window.addEventListener('resize', function() {
            const sidebar = document.querySelector('.sidebar');
            const menuBtn = document.querySelector('.mobile-menu-btn');
            
            if (window.innerWidth > 768) {
                closeSidebar();
                if (menuBtn) {
                    menuBtn.remove();
                }
                document.body.style.overflow = 'auto';
            } else {
                if (!menuBtn) {
                    createMobileMenuButton();
                }
            }
        });

        // Modal functions
        function openAddClientModal() {
            document.getElementById('addClientModal').classList.add('show');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
        }

        function editClient(id, name, businessName, phone, currency) {
            document.getElementById('edit_client_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_business_name').value = businessName;
            document.getElementById('edit_phone').value = phone;
            document.getElementById('edit_currency').value = currency;
            document.getElementById('editClientModal').classList.add('show');
        }

        function generateNewCode(clientId) {
            if (confirm('هل أنت متأكد من توليد رقم سري جديد؟ سيتم إلغاء الرقم السري الحالي.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="generate_new_code">
                    <input type="hidden" name="client_id" value="${clientId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function deleteClient(clientId, clientName) {
            if (confirm(`هل أنت متأكد من حذف العميل "${clientName}"؟ سيتم حذف جميع البيانات المرتبطة به.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_client">
                    <input type="hidden" name="client_id" value="${clientId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Close modal when clicking outside
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.classList.remove('show');
            }
        });
    </script>
</body>
</html>