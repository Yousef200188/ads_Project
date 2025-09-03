<?php
require_once '../config/functions.php';
requireAdminLogin();

// Get all clients for dropdown
$clients = fetchAll("SELECT id, name, business_name FROM clients ORDER BY name ASC");

// Handle form submissions
if ($_POST) {
    if (isset($_POST['action']) && $_POST['action'] === 'create_contract') {
        $client_id = (int)$_POST['client_id'];
        $contract_title = sanitizeInput($_POST['contract_title']);
        $selected_services = $_POST['selected_services'] ?? [];
        $service_prices = $_POST['service_prices'] ?? [];
        
        if (empty($client_id) || empty($contract_title) || empty($selected_services)) {
            handleError('يرجى ملء جميع الحقول المطلوبة');
        } else {
            $total_price = 0;
            $contract_items = [];
            
            foreach ($selected_services as $index => $service_type) {
                $price = (float)($service_prices[$index] ?? 0);
                $total_price += $price;
                $contract_items[] = [
                    'service_type' => $service_type,
                    'price' => $price
                ];
            }
            
            // Insert contract
            $sql = "INSERT INTO contracts (client_id, contract_title, contract_items, total_price) VALUES (?, ?, ?, ?)";
            if (executeQuery($sql, [$client_id, $contract_title, json_encode($contract_items), $total_price])) {
                $contract_id = getLastInsertId();
                
                // Insert contract services
                foreach ($contract_items as $item) {
                    $sql = "INSERT INTO contract_services (contract_id, service_type, service_price) VALUES (?, ?, ?)";
                    executeQuery($sql, [$contract_id, $item['service_type'], $item['price']]);
                }
                
                handleSuccess('تم إنشاء العقد بنجاح');
            } else {
                handleError('حدث خطأ أثناء إنشاء العقد');
            }
        }
    }
}

// Get contracts with client info
$contracts = fetchAll("
    SELECT c.*, cl.name as client_name, cl.business_name, cl.phone, cl.currency
    FROM contracts c 
    JOIN clients cl ON c.client_id = cl.id 
    ORDER BY c.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>العقود وعروض السعر - سماحة</title>
    <link rel="icon" type="image/x-icon" href="../favicon.ico">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        /* إصلاح مشكلة القائمة الجانبية */
        .sidebar {
            position: fixed !important;
            top: 0 !important;
            right: 0 !important;
            height: 100vh !important;
            width: 280px !important;
            background: rgba(30, 30, 30, 0.95) !important;
            backdrop-filter: blur(10px) !important;
            border-left: 1px solid rgba(255, 255, 255, 0.1) !important;
            z-index: 1000 !important;
            overflow-y: auto !important;
            transition: transform 0.3s ease !important;
        }

        /* للشاشات الصغيرة */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(100%) !important;
                z-index: 9999 !important;
            }
            
            .sidebar.show {
                transform: translateX(0) !important;
            }
            
            .main-content {
                margin-right: 0 !important;
                padding: 1rem !important;
            }
        }

        /* للشاشات الكبيرة */
        @media (min-width: 769px) {
            .sidebar {
                transform: translateX(0) !important;
            }
            
            .main-content {
                margin-right: 280px !important;
                padding: 2rem !important;
            }
        }

        /* تأكد من أن المحتوى الرئيسي لا يتداخل */
        .main-content {
            position: relative !important;
            z-index: 1 !important;
            min-height: 100vh !important;
        }

        /* النصوص والعناصر داخل القائمة */
        .sidebar * {
            z-index: inherit !important;
        }

        .sidebar .logo {
            padding: 2rem !important;
            margin-bottom: 2rem !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
            z-index: inherit !important;
        }

        .sidebar .logo img {
            max-width: 150px !important;
            height: auto !important;
            z-index: inherit !important;
        }

        .sidebar-nav {
            list-style: none !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        .sidebar-nav li {
            margin: 0 !important;
        }

        .sidebar-nav a {
            display: flex !important;
            align-items: center !important;
            gap: 1rem !important;
            padding: 1rem 2rem !important;
            color: rgba(255, 255, 255, 0.8) !important;
            text-decoration: none !important;
            transition: all 0.3s ease !important;
            border-right: 3px solid transparent !important;
            z-index: inherit !important;
        }

        .sidebar-nav a:hover {
            background: rgba(255, 255, 255, 0.1) !important;
            color: white !important;
            border-right-color: #8B5CF6 !important;
        }

        .sidebar-nav a.active {
            background: rgba(139, 92, 246, 0.2) !important;
            color: #8B5CF6 !important;
            border-right-color: #8B5CF6 !important;
        }

        .sidebar-nav a i {
            width: 20px !important;
            text-align: center !important;
            z-index: inherit !important;
        }

        /* زر القائمة للموبايل */
        .mobile-menu-toggle {
            display: none !important;
            position: fixed !important;
            top: 1rem !important;
            right: 1rem !important;
            z-index: 10000 !important;
            background: rgba(139, 92, 246, 0.9) !important;
            color: white !important;
            border: none !important;
            padding: 0.75rem !important;
            border-radius: 8px !important;
            font-size: 1.2rem !important;
            cursor: pointer !important;
            backdrop-filter: blur(10px) !important;
        }

        @media (max-width: 768px) {
            .mobile-menu-toggle {
                display: block !important;
            }
        }

        /* تأكد من أن المودال يظهر فوق القائمة */
        .modal {
            z-index: 10001 !important;
        }

        .modal.show {
            z-index: 10001 !important;
        }

        /* خلفية تتداخل للموبايل عندما تكون القائمة مفتوحة */
        .sidebar-overlay {
            display: none !important;
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100% !important;
            height: 100% !important;
            background: rgba(0, 0, 0, 0.5) !important;
            z-index: 999 !important;
        }

        @media (max-width: 768px) {
            .sidebar-overlay.show {
                display: block !important;
            }
        }
    </style>
</head>
<body>
    <!-- زر فتح القائمة للموبايل -->
    <button class="mobile-menu-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- خلفية تتداخل للموبايل -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

    <div class="dashboard">
        <aside class="sidebar" id="sidebar">
            <div class="logo" style="padding: 0 2rem; margin-bottom: 2rem;">
                <img src="../logo.png" alt="سماحة" style="max-width: 150px;">
            </div>
            <nav>
                <ul class="sidebar-nav">
                    <li><a href="dashboard.php"><i class="fas fa-home"></i><span>الرئيسية</span></a></li>
                    <li><a href="clients.php"><i class="fas fa-users"></i><span>العملاء</span></a></li>
                    <li><a href="services.php"><i class="fas fa-cogs"></i><span>الخدمات</span></a></li>
                    <li><a href="payments.php"><i class="fas fa-credit-card"></i><span>المدفوعات</span></a></li>
                    <li><a href="contracts.php" class="active"><i class="fas fa-file-contract"></i><span>العقود وعروض السعر</span></a></li>
                    <li style="margin-top: 2rem; border-top: 1px solid var(--glass-border); padding-top: 1rem;">
                        <a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>تسجيل الخروج</span></a>
                    </li>
                </ul>
            </nav>
        </aside>

        <main class="main-content">
            <header style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h1 style="color: var(--text-light); display: flex; align-items: center; gap: 1rem;">
                        <i class="fas fa-file-contract"></i>العقود وعروض السعر
                    </h1>
                    <p style="color: rgba(255, 255, 255, 0.8);">إنشاء وإدارة العقود وعروض الأسعار</p>
                </div>
                <?php if ($clients): ?>
                    <button class="btn btn-primary" onclick="openCreateContractModal()">
                        <i class="fas fa-plus"></i>إنشاء عقد جديد
                    </button>
                <?php endif; ?>
            </header>

            <?= displayMessages() ?>

            <?php if (!$clients): ?>
                <div class="glass-container" style="text-align: center; padding: 3rem;">
                    <i class="fas fa-users" style="font-size: 4rem; color: var(--light-purple); margin-bottom: 1rem;"></i>
                    <h3 style="color: var(--text-light); margin-bottom: 1rem;">لا توجد عملاء</h3>
                    <p style="color: rgba(255, 255, 255, 0.7); margin-bottom: 2rem;">يجب إضافة عملاء أولاً قبل إنشاء العقود</p>
                    <a href="clients.php" class="btn btn-primary">
                        <i class="fas fa-users"></i>إدارة العملاء
                    </a>
                </div>
            <?php else: ?>
                <div class="service-grid">
                    <?php if ($contracts): ?>
                        <?php foreach ($contracts as $contract): ?>
                            <div class="glass-card">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                                    <div>
                                        <h3 style="color: var(--text-light); margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
                                            <i class="fas fa-file-contract"></i>
                                            <?= htmlspecialchars($contract['contract_title']) ?>
                                        </h3>
                                        <p style="color: rgba(255, 255, 255, 0.8); margin-bottom: 0.25rem;">
                                            <i class="fas fa-user"></i><?= htmlspecialchars($contract['client_name']) ?>
                                        </p>
                                        <p style="color: rgba(255, 255, 255, 0.7); margin-bottom: 0.25rem;">
                                            <i class="fas fa-building"></i><?= htmlspecialchars($contract['business_name']) ?>
                                        </p>
                                        <p style="color: rgba(255, 255, 255, 0.6); font-size: 0.9rem;">
                                            <i class="fas fa-phone"></i><?= htmlspecialchars($contract['phone']) ?>
                                        </p>
                                    </div>
                                    <div style="text-align: left;">
                                        <span style="background: var(--success); padding: 0.25rem 0.5rem; border-radius: 8px; font-size: 0.8rem; color: white;">
                                            <?= formatCurrency($contract['total_price'], $contract['currency']) ?>
                                        </span>
                                    </div>
                                </div>

                                <!-- Contract Services -->
                                <div style="margin-bottom: 1rem; padding: 1rem; background: rgba(255, 255, 255, 0.05); border-radius: 8px;">
                                    <h4 style="color: var(--text-light); margin-bottom: 0.5rem; font-size: 0.9rem;">الخدمات المشمولة:</h4>
                                    <?php 
                                    $items = json_decode($contract['contract_items'], true);
                                    if ($items): ?>
                                        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                                            <?php foreach ($items as $item): ?>
                                                <span style="background: var(--glass-bg); padding: 0.25rem 0.5rem; border-radius: 6px; font-size: 0.8rem; display: flex; align-items: center; gap: 0.25rem;">
                                                    <i class="<?= getServiceIcon($item['service_type']) ?>"></i>
                                                    <?= $item['service_type'] === 'paid_ads' ? 'إعلان مدفوع' : ($item['service_type'] === 'website' ? 'موقع إلكتروني' : ($item['service_type'] === 'mobile_app' ? 'تطبيق جوال' : 'موشن جرافيك')) ?>
                                                    (<?= formatCurrency($item['price'], $contract['currency']) ?>)
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Action Buttons -->
                                <div style="display: flex; gap: 0.5rem;">
                                    <button class="btn btn-primary" style="flex: 1; font-size: 0.8rem;" onclick="generatePDF(<?= $contract['id'] ?>)">
                                        <i class="fas fa-file-pdf"></i>تحميل PDF
                                    </button>
                                    <button class="btn btn-secondary" style="flex: 1; font-size: 0.8rem;" onclick="viewContract(<?= $contract['id'] ?>)">
                                        <i class="fas fa-eye"></i>عرض العقد
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="glass-container" style="grid-column: 1 / -1; text-align: center; padding: 3rem;">
                            <i class="fas fa-file-contract" style="font-size: 4rem; color: var(--light-purple); margin-bottom: 1rem;"></i>
                            <h3 style="color: var(--text-light); margin-bottom: 1rem;">لا توجد عقود حتى الآن</h3>
                            <p style="color: rgba(255, 255, 255, 0.7); margin-bottom: 2rem;">ابدأ بإنشاء عقد جديد للعملاء</p>
                            <button class="btn btn-primary" onclick="openCreateContractModal()">
                                <i class="fas fa-plus"></i>إنشاء عقد جديد
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Create Contract Modal -->
    <div class="modal" id="createContractModal">
        <div class="modal-content" style="max-width: 700px;">
            <div class="modal-header">
                <h3 style="color: var(--text-light);">
                    <i class="fas fa-plus"></i>إنشاء عقد جديد
                </h3>
                <button class="modal-close" onclick="closeModal('createContractModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" action="" id="createContractForm">
                <input type="hidden" name="action" value="create_contract">
                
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
                    <label for="contract_title">عنوان العقد</label>
                    <div class="form-icon"><i class="fas fa-file-contract"></i></div>
                    <input type="text" id="contract_title" name="contract_title" class="form-control" placeholder="أدخل عنوان العقد" required>
                </div>

                <div class="form-group">
                    <label>الخدمات المشمولة</label>
                    <div class="service-grid" style="grid-template-columns: repeat(2, 1fr); gap: 1rem; margin-bottom: 1rem;">
                        <div class="service-card" onclick="toggleService('paid_ads')">
                            <i class="fas fa-bullhorn"></i>
                            <h4>إعلان مدفوع</h4>
                            <input type="checkbox" style="display: none;" data-service="paid_ads">
                        </div>
                        <div class="service-card" onclick="toggleService('website')">
                            <i class="fas fa-globe"></i>
                            <h4>موقع إلكتروني</h4>
                            <input type="checkbox" style="display: none;" data-service="website">
                        </div>
                        <div class="service-card" onclick="toggleService('mobile_app')">
                            <i class="fas fa-mobile-alt"></i>
                            <h4>تطبيق جوال</h4>
                            <input type="checkbox" style="display: none;" data-service="mobile_app">
                        </div>
                        <div class="service-card" onclick="toggleService('motion_graphics')">
                            <i class="fas fa-video"></i>
                            <h4>موشن جرافيك</h4>
                            <input type="checkbox" style="display: none;" data-service="motion_graphics">
                        </div>
                    </div>
                </div>

                <div id="servicePrices"></div>

                <div id="totalPrice" style="display: none; margin-bottom: 1rem; padding: 1rem; background: rgba(255, 255, 255, 0.05); border-radius: 8px; text-align: center;">
                    <h4 style="color: var(--text-light);">الإجمالي: <span id="totalAmount" style="color: var(--success);">0.00</span></h4>
                </div>

                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i>إنشاء العقد
                    </button>
                    <button type="button" class="btn btn-secondary" style="flex: 1;" onclick="closeModal('createContractModal')">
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
            <a href="services.php" class="mobile-nav-item"><i class="fas fa-cogs"></i><span>الخدمات</span></a>
            <a href="payments.php" class="mobile-nav-item"><i class="fas fa-credit-card"></i><span>المدفوعات</span></a>
            <a href="contracts.php" class="mobile-nav-item active"><i class="fas fa-file-contract"></i><span>العقود</span></a>
        </div>
    </nav>

    <script>
        let selectedServices = [];

        // دوال التحكم في القائمة الجانبية للموبايل
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }

        function closeSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        }

        // إغلاق القائمة عند تغيير حجم الشاشة
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                closeSidebar();
            }
        });

        function openCreateContractModal() {
            document.getElementById('createContractModal').classList.add('show');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
            if (modalId === 'createContractModal') {
                resetForm();
            }
        }

        function resetForm() {
            selectedServices = [];
            document.querySelectorAll('.service-card').forEach(card => {
                card.classList.remove('selected');
            });
            document.getElementById('servicePrices').innerHTML = '';
            document.getElementById('totalPrice').style.display = 'none';
            document.getElementById('createContractForm').reset();
        }

        function toggleService(serviceType) {
            const card = event.currentTarget;
            const checkbox = card.querySelector('input[type="checkbox"]');
            
            if (selectedServices.includes(serviceType)) {
                selectedServices = selectedServices.filter(s => s !== serviceType);
                card.classList.remove('selected');
                checkbox.checked = false;
            } else {
                selectedServices.push(serviceType);
                card.classList.add('selected');
                checkbox.checked = true;
            }
            
            updateServicePrices();
        }

        function updateServicePrices() {
            const container = document.getElementById('servicePrices');
            const totalPriceDiv = document.getElementById('totalPrice');
            
            if (selectedServices.length === 0) {
                container.innerHTML = '';
                totalPriceDiv.style.display = 'none';
                return;
            }
            
            let html = '<h4 style="color: var(--text-light); margin-bottom: 1rem;">أسعار الخدمات:</h4>';
            
            const serviceNames = {
                'paid_ads': 'إعلان مدفوع',
                'website': 'موقع إلكتروني',
                'mobile_app': 'تطبيق جوال',
                'motion_graphics': 'موشن جرافيك'
            };
            
            selectedServices.forEach((service, index) => {
                html += `
                    <div class="form-group">
                        <label for="price_${service}">سعر ${serviceNames[service]}</label>
                        <div class="form-icon"><i class="fas fa-money-bill"></i></div>
                        <input type="number" id="price_${service}" name="service_prices[]" class="form-control" placeholder="أدخل السعر" step="0.01" min="0" required onchange="calculateTotal()">
                        <input type="hidden" name="selected_services[]" value="${service}">
                    </div>
                `;
            });
            
            container.innerHTML = html;
            totalPriceDiv.style.display = 'block';
            calculateTotal();
        }

        function calculateTotal() {
            let total = 0;
            selectedServices.forEach(service => {
                const input = document.getElementById(`price_${service}`);
                if (input && input.value) {
                    total += parseFloat(input.value);
                }
            });
            
            document.getElementById('totalAmount').textContent = total.toFixed(2);
        }

        function generatePDF(contractId) {
            window.open(`generate_contract_pdf.php?id=${contractId}`, '_blank');
        }

        function viewContract(contractId) {
            window.open(`view_contract.php?id=${contractId}`, '_blank');
        }

        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.classList.remove('show');
            }
        });
    </script>
</body>
</html>