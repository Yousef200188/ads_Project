<?php
require_once '../config/functions.php';
// Allow both admin and client access for PDF viewing
if (!isAdminLoggedIn() && !isClientLoggedIn()) {
    die('غير مصرح لك بالوصول');
}

// Check if contract ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die('معرف العقد غير محدد');
}

$contract_id = (int)$_GET['id'];

// Get contract details with client info
$contract = fetchOne("
    SELECT c.*, cl.name as client_name, cl.business_name, cl.phone, cl.currency, cl.created_at as client_created
    FROM contracts c 
    JOIN clients cl ON c.client_id = cl.id 
    WHERE c.id = ?
", [$contract_id]);

if (!$contract) {
    die('العقد غير موجود');
}

// Parse contract items
$contract_items = json_decode($contract['contract_items'], true);

// Set content type for HTML (not PDF as we're generating HTML)
header('Content-Type: text/html; charset=utf-8');

// Simple PDF generation using HTML to PDF conversion
// For a more advanced solution, you could use libraries like TCPDF or FPDF
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>عقد رقم <?= $contract_id ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap');
        
        body {
            font-family: 'Cairo', Arial, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
            background: white;
            color: #333;
        }
        
        .header {
            text-align: center;
            border-bottom: 3px solid #6a4c93;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        
        .logo {
            font-size: 28px;
            font-weight: bold;
            color: #6a4c93;
            margin-bottom: 10px;
        }
        
        .company-info {
            font-size: 14px;
            color: #666;
        }
        
        .contract-title {
            font-size: 24px;
            font-weight: bold;
            text-align: center;
            margin: 30px 0;
            color: #2d1b3d;
        }
        
        .section {
            margin-bottom: 25px;
        }
        
        .section-title {
            font-size: 18px;
            font-weight: bold;
            color: #6a4c93;
            border-bottom: 2px solid #e0e0e0;
            padding-bottom: 5px;
            margin-bottom: 15px;
        }
        
        .client-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border-right: 4px solid #6a4c93;
        }
        
        .services-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        .services-table th,
        .services-table td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: right;
        }
        
        .services-table th {
            background: #6a4c93;
            color: white;
            font-weight: bold;
        }
        
        .services-table tr:nth-child(even) {
            background: #f9f9f9;
        }
        
        .total-section {
            background: #e8f5e8;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin: 20px 0;
        }
        
        .total-amount {
            font-size: 24px;
            font-weight: bold;
            color: #2d5a2d;
        }
        
        .terms {
            background: #fff3cd;
            padding: 15px;
            border-radius: 8px;
            border-right: 4px solid #ffc107;
        }
        
        .footer {
            margin-top: 40px;
            text-align: center;
            font-size: 12px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }
        
        .signature-section {
            display: flex;
            justify-content: space-between;
            margin-top: 50px;
        }
        
        .signature-box {
            width: 200px;
            text-align: center;
        }
        
        .signature-line {
            border-top: 1px solid #333;
            margin-top: 50px;
            padding-top: 10px;
        }
        
        @media print {
            body { margin: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">سماحة للتسويق الرقمي</div>
        <div class="company-info">
            شركة متخصصة في التسويق الرقمي والحلول التقنية<br>
            الهاتف: 01016980727 | البريد الإلكتروني: info@samaha-digital.com
        </div>
    </div>

    <div class="contract-title">
        <?= htmlspecialchars($contract['contract_title']) ?>
    </div>

    <div class="section">
        <div class="section-title">معلومات العميل</div>
        <div class="client-info">
            <strong>اسم العميل:</strong> <?= htmlspecialchars($contract['client_name']) ?><br>
            <strong>اسم النشاط:</strong> <?= htmlspecialchars($contract['business_name']) ?><br>
            <strong>رقم الهاتف:</strong> <?= htmlspecialchars($contract['phone']) ?><br>
            <strong>تاريخ الانضمام:</strong> <?= date('Y/m/d', strtotime($contract['client_created'])) ?><br>
            <strong>العملة:</strong> <?= $contract['currency'] ?>
        </div>
    </div>

    <div class="section">
        <div class="section-title">الخدمات المشمولة في العقد</div>
        <table class="services-table">
            <thead>
                <tr>
                    <th>نوع الخدمة</th>
                    <th>السعر</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($contract_items): ?>
                    <?php foreach ($contract_items as $item): ?>
                        <tr>
                            <td>
                                <?php
                                $service_names = [
                                    'paid_ads' => 'إعلان مدفوع',
                                    'website' => 'موقع إلكتروني',
                                    'mobile_app' => 'تطبيق جوال',
                                    'motion_graphics' => 'موشن جرافيك'
                                ];
                                echo $service_names[$item['service_type']] ?? $item['service_type'];
                                ?>
                            </td>
                            <td><?= formatCurrency($item['price'], $contract['currency']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="total-section">
        <div>إجمالي قيمة العقد</div>
        <div class="total-amount"><?= formatCurrency($contract['total_price'], $contract['currency']) ?></div>
    </div>

    <div class="section">
        <div class="section-title">الشروط والأحكام</div>
        <div class="terms">
            <p><strong>1.</strong> يتم تنفيذ الخدمات وفقاً للمواصفات المتفق عليها.</p>
            <p><strong>2.</strong> يتم الدفع وفقاً لجدول المدفوعات المحدد.</p>
            <p><strong>3.</strong> أي تعديلات على العقد تتطلب موافقة كتابية من الطرفين.</p>
            <p><strong>4.</strong> الشركة غير مسؤولة عن التأخير الناتج عن عدم تعاون العميل.</p>
            <p><strong>5.</strong> يحق للشركة إيقاف الخدمة في حالة عدم الالتزام بالدفع.</p>
        </div>
    </div>

    <div class="signature-section">
        <div class="signature-box">
            <div>العميل</div>
            <div class="signature-line"><?= htmlspecialchars($contract['client_name']) ?></div>
        </div>
        <div class="signature-box">
            <div>سماحة للتسويق الرقمي</div>
            <div class="signature-line">الإدارة</div>
        </div>
    </div>

    <div class="footer">
        تاريخ إنشاء العقد: <?= date('Y/m/d H:i', strtotime($contract['created_at'])) ?><br>
        رقم العقد: <?= $contract_id ?><br>
        هذا العقد صالح ومعتمد من سماحة للتسويق الرقمي
    </div>

    <script>
        // Auto print when opened
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 1000);
        };
    </script>
</body>
</html>
