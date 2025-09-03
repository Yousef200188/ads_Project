<?php
require_once '../config/functions.php';
requireAdminLogin();

// Handle payment updates
if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_payment':
                $payment_id = (int)$_POST['payment_id'];
                $paid_amount = (float)$_POST['paid_amount'];
                $notes = sanitizeInput($_POST['notes']);
                
                $payment = fetchOne("SELECT * FROM payments WHERE id = ?", [$payment_id]);
                if ($payment) {
                    $new_paid_amount = $payment['paid_amount'] + $paid_amount;
                    $payment_status = 'partial';
                    
                    if ($new_paid_amount >= $payment['total_amount']) {
                        $new_paid_amount = $payment['total_amount'];
                        $payment_status = 'completed';
                    }
                    
                    $sql = "UPDATE payments SET paid_amount = ?, payment_status = ? WHERE id = ?";
                    if (executeQuery($sql, [$new_paid_amount, $payment_status, $payment_id])) {
                        $sql = "INSERT INTO payment_transactions (payment_id, amount, notes) VALUES (?, ?, ?)";
                        executeQuery($sql, [$payment_id, $paid_amount, $notes]);
                        handleSuccess('تم تحديث المدفوعات بنجاح');
                    } else {
                        handleError('حدث خطأ أثناء تحديث المدفوعات');
                    }
                }
                break;
        }
    }
}

$payments = fetchAll("
    SELECT p.*, s.title as service_title, s.service_type, c.name as client_name, c.business_name, c.currency
    FROM payments p 
    JOIN services s ON p.service_id = s.id 
    JOIN clients c ON s.client_id = c.id 
    ORDER BY p.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المدفوعات - سماحة</title>
    <link rel="icon" type="image/x-icon" href="../favicon.ico">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .dashboard {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 250px;
            flex-shrink: 0;
            background: rgba(0,0,0,0.6);
            height: 100vh;
            position: fixed;
            top: 0;
            right: 0;
            z-index: 1000;
            overflow-y: auto;
            transition: transform .3s ease-in-out;
        }
        .main-content {
            flex: 1;
            margin-right: 250px;
            padding: 2rem;
            transition: margin .3s ease-in-out;
        }
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(100%);
            }
            .sidebar.show {
                transform: translateX(0);
            }
            .main-content {
                margin-right: 0;
                padding: 1rem;
            }
            .menu-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
                background: var(--light-purple);
                color: #fff;
                font-size: 1.5rem;
                padding: .5rem 1rem;
                border-radius: 8px;
                cursor: pointer;
                z-index: 1100;
            }
        }
        .overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            display: none;
            z-index: 900;
        }
        .overlay.show {
            display: block;
        }
    </style>
</head>
<body>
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
                    <li><a href="payments.php" class="active"><i class="fas fa-credit-card"></i><span>المدفوعات</span></a></li>
                    <li><a href="contracts.php"><i class="fas fa-file-contract"></i><span>العقود وعروض السعر</span></a></li>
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
                        <i class="fas fa-credit-card"></i>إدارة المدفوعات
                    </h1>
                    <p style="color: rgba(255, 255, 255, 0.8);">متابعة وإدارة مدفوعات العملاء</p>
                </div>
                <div class="menu-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </div>
            </header>

            <?= displayMessages() ?>

            <?php if ($payments): ?>
                <div class="service-grid">
                    <?php foreach ($payments as $payment): ?>
                        <div class="glass-card">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                                <div>
                                    <h3 style="color: var(--text-light); margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
                                        <i class="<?= getServiceIcon($payment['service_type']) ?>"></i>
                                        <?= htmlspecialchars($payment['service_title']) ?>
                                    </h3>
                                    <p style="color: rgba(255, 255, 255, 0.8); margin-bottom: 0.25rem;">
                                        <i class="fas fa-user"></i><?= htmlspecialchars($payment['client_name']) ?>
                                    </p>
                                    <p style="color: rgba(255, 255, 255, 0.7); margin-bottom: 0.25rem;">
                                        <i class="fas fa-building"></i><?= htmlspecialchars($payment['business_name']) ?>
                                    </p>
                                </div>
                                <div style="text-align: left;">
                                    <span class="btn" style="font-size: 0.8rem; padding: 0.25rem 0.5rem; background: <?= $payment['payment_status'] === 'completed' ? 'var(--success)' : ($payment['payment_status'] === 'partial' ? 'var(--warning)' : 'var(--error)') ?>;">
                                        <?= $payment['payment_status'] === 'completed' ? 'مكتمل' : ($payment['payment_status'] === 'partial' ? 'جزئي' : 'معلق') ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Payment Details -->
                            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; margin-bottom: 1rem; padding: 1rem; background: rgba(255, 255, 255, 0.05); border-radius: 8px;">
                                <div style="text-align: center;">
                                    <div style="color: var(--light-purple); font-size: 1.2rem; font-weight: bold;">
                                        <?= formatCurrency($payment['total_amount'], $payment['currency']) ?>
                                    </div>
                                    <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.8rem;">الإجمالي</div>
                                </div>
                                <div style="text-align: center;">
                                    <div style="color: var(--success); font-size: 1.2rem; font-weight: bold;">
                                        <?= formatCurrency($payment['paid_amount'], $payment['currency']) ?>
                                    </div>
                                    <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.8rem;">المدفوع</div>
                                </div>
                                <div style="text-align: center;">
                                    <div style="color: var(--error); font-size: 1.2rem; font-weight: bold;">
                                        <?= formatCurrency($payment['total_amount'] - $payment['paid_amount'], $payment['currency']) ?>
                                    </div>
                                    <div style="color: rgba(255, 255, 255, 0.7); font-size: 0.8rem;">المتبقي</div>
                                </div>
                            </div>

                            <!-- Progress Bar -->
                            <div style="margin-bottom: 1rem;">
                                <div style="background: rgba(255, 255, 255, 0.1); border-radius: 10px; height: 8px; overflow: hidden;">
                                    <div style="background: var(--success); height: 100%; width: <?= ($payment['paid_amount'] / $payment['total_amount']) * 100 ?>%; transition: width 0.3s ease;"></div>
                                </div>
                                <div style="text-align: center; margin-top: 0.5rem; color: rgba(255, 255, 255, 0.8); font-size: 0.9rem;">
                                    <?= round(($payment['paid_amount'] / $payment['total_amount']) * 100, 1) ?>% مكتمل
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <?php if ($payment['payment_status'] !== 'completed'): ?>
                                <div style="display: flex; gap: 0.5rem;">
                                    <button class="btn btn-primary" style="flex: 1; font-size: 0.8rem;" onclick="updatePayment(<?= $payment['id'] ?>, '<?= htmlspecialchars($payment['service_title']) ?>', <?= $payment['total_amount'] - $payment['paid_amount'] ?>)">
                                        <i class="fas fa-plus"></i>إضافة دفعة
                                    </button>
                                    <button class="btn btn-success" style="flex: 1; font-size: 0.8rem;" onclick="completePayment(<?= $payment['id'] ?>, <?= $payment['total_amount'] - $payment['paid_amount'] ?>)">
                                        <i class="fas fa-check"></i>إكمال الدفع
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="glass-container" style="text-align: center; padding: 3rem;">
                    <i class="fas fa-credit-card" style="font-size: 4rem; color: var(--light-purple); margin-bottom: 1rem;"></i>
                    <h3 style="color: var(--text-light); margin-bottom: 1rem;">لا توجد مدفوعات حتى الآن</h3>
                    <p style="color: rgba(255, 255, 255, 0.7); margin-bottom: 2rem;">ستظهر المدفوعات هنا عند إضافة خدمات للعملاء</p>
                    <a href="services.php" class="btn btn-primary">
                        <i class="fas fa-cogs"></i>إدارة الخدمات
                    </a>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Overlay -->
    <div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

    <!-- Update Payment Modal -->
    <div class="modal" id="updatePaymentModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 style="color: var(--text-light);">
                    <i class="fas fa-plus"></i>إضافة دفعة جديدة
                </h3>
                <button class="modal-close" onclick="closeModal('updatePaymentModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_payment">
                <input type="hidden" name="payment_id" id="update_payment_id">
                
                <div style="margin-bottom: 1rem; padding: 1rem; background: rgba(255, 255, 255, 0.05); border-radius: 8px;">
                    <h4 style="color: var(--text-light); margin-bottom: 0.5rem;" id="payment_service_title"></h4>
                    <p style="color: rgba(255, 255, 255, 0.7);">المبلغ المتبقي: <span id="remaining_amount" style="color: var(--error); font-weight: bold;"></span></p>
                </div>

                <div class="form-group">
                    <label for="paid_amount">مبلغ الدفعة</label>
                    <div class="form-icon"><i class="fas fa-money-bill"></i></div>
                    <input type="number" id="paid_amount" name="paid_amount" class="form-control" placeholder="أدخل مبلغ الدفعة" step="0.01" min="0" required>
                </div>

                <div class="form-group">
                    <label for="notes">ملاحظات</label>
                    <div class="form-icon"><i class="fas fa-sticky-note"></i></div>
                    <textarea id="notes" name="notes" class="form-control" placeholder="ملاحظات على الدفعة (اختياري)" rows="3"></textarea>
                </div>

                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i>حفظ الدفعة
                    </button>
                    <button type="button" class="btn btn-secondary" style="flex: 1;" onclick="closeModal('updatePaymentModal')">
                        <i class="fas fa-times"></i>إلغاء
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
            document.getElementById('overlay').classList.toggle('show');
        }
        function updatePayment(paymentId, serviceTitle, remainingAmount) {
            document.getElementById('update_payment_id').value = paymentId;
            document.getElementById('payment_service_title').textContent = serviceTitle;
            document.getElementById('remaining_amount').textContent = remainingAmount.toFixed(2);
            document.getElementById('paid_amount').max = remainingAmount;
            document.getElementById('updatePaymentModal').classList.add('show');
        }
        function completePayment(paymentId, remainingAmount) {
            if (confirm('هل أنت متأكد من إكمال الدفع؟')) {
                document.getElementById('update_payment_id').value = paymentId;
                document.getElementById('paid_amount').value = remainingAmount;
                document.getElementById('notes').value = 'إكمال الدفع';
                const form = document.querySelector('#updatePaymentModal form');
                form.submit();
            }
        }
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
        }
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.classList.remove('show');
            }
        });
    </script>
</body>
</html>
