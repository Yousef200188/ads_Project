<?php
require_once 'config/functions.php';

// Redirect if already logged in
if (isClientLoggedIn()) {
    header('Location: client/dashboard.php');
    exit();
}

// Handle login
if ($_POST) {
    $phone = sanitizeInput($_POST['phone']);
    $secret_code = sanitizeInput($_POST['secret_code']);
    
    if (empty($phone) || empty($secret_code)) {
        handleError('يرجى إدخال رقم الهاتف والرقم السري');
    } elseif (!validatePhone($phone)) {
        handleError('رقم الهاتف غير صحيح');
    } elseif (strlen($secret_code) !== 4 || !is_numeric($secret_code)) {
        handleError('الرقم السري يجب أن يكون مكون من 4 أرقام');
    } else {
        if (loginClient($phone, $secret_code)) {
            // Verify client data is properly set in session
            if (isset($_SESSION['client_id']) && !empty($_SESSION['client_id'])) {
                header('Location: client/dashboard.php');
                exit();
            } else {
                handleError('حدث خطأ في تسجيل الدخول، يرجى المحاولة مرة أخرى');
            }
        } else {
            handleError('رقم الهاتف أو الرقم السري غير صحيح');
        }
    }
}

$whatsapp_message = getRandomSupportMessage();
$whatsapp_url = sendWhatsAppMessage($whatsapp_message);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - سماحة للتسويق الرقمي</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Preloader -->
    <div class="preloader" id="preloader">
        <div class="spinner"></div>
    </div>

    <div class="container">
        <div class="form-container glass-container fade-in-up">
            <!-- Logo -->
            <div class="logo">
                <img src="logo.png" alt="سماحة للتسويق الرقمي">
            </div>

            <!-- Login Form -->
            <form method="POST" action="" id="loginForm">
                <h2 style="text-align: center; margin-bottom: 2rem; color: var(--text-light);">
                    <i class="fas fa-sign-in-alt"></i>
                    تسجيل دخول العملاء
                </h2>

                <?= displayMessages() ?>

                <div class="form-group">
                    <label for="phone">
                        <i class="fas fa-phone"></i>
                        رقم الهاتف
                    </label>
                    <div class="form-icon">
                        <i class="fas fa-phone"></i>
                    </div>
                    <input 
                        type="tel" 
                        id="phone" 
                        name="phone" 
                        class="form-control" 
                        placeholder="أدخل رقم الهاتف"
                        value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="secret_code">
                        <i class="fas fa-key"></i>
                        الرقم السري (4 أرقام)
                    </label>
                    <div class="form-icon">
                        <i class="fas fa-key"></i>
                    </div>
                    <input 
                        type="password" 
                        id="secret_code" 
                        name="secret_code" 
                        class="form-control" 
                        placeholder="أدخل الرقم السري"
                        maxlength="4"
                        pattern="[0-9]{4}"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: 1rem;">
                    <i class="fas fa-sign-in-alt"></i>
                    تسجيل الدخول
                </button>
            </form>

            <!-- WhatsApp Support Button -->
            <div style="text-align: center; margin-top: 2rem;">
                <p style="color: rgba(255, 255, 255, 0.8); margin-bottom: 1rem;">
                    لا تملك رقم سري؟
                </p>
                <a href="<?= $whatsapp_url ?>" target="_blank" class="btn btn-whatsapp">
                    <i class="fab fa-whatsapp"></i>
                    كلم الدعم لطلب الرقم السري
                </a>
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

        // Form validation and effects
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const phone = document.getElementById('phone').value.trim();
            const secretCode = document.getElementById('secret_code').value.trim();

            if (!phone || !secretCode) {
                e.preventDefault();
                showAlert('يرجى ملء جميع الحقول', 'error');
                return;
            }

            if (secretCode.length !== 4 || !/^\d{4}$/.test(secretCode)) {
                e.preventDefault();
                showAlert('الرقم السري يجب أن يكون مكون من 4 أرقام', 'error');
                return;
            }

            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري التحقق...';
            submitBtn.disabled = true;

            // Re-enable button after 3 seconds if form doesn't submit
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 3000);
        });

        // Input formatting
        document.getElementById('secret_code').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '').substring(0, 4);
        });

        // Phone input validation
        document.getElementById('phone').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9+\-\s()]/g, '');
        });

        // Alert function
        function showAlert(message, type) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`;
            alertDiv.innerHTML = `<i class="fas fa-${type === 'error' ? 'exclamation-triangle' : 'check-circle'}"></i> ${message}`;
            
            const form = document.getElementById('loginForm');
            form.insertBefore(alertDiv, form.firstChild);
            
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
        }

        // Add animation classes
        document.addEventListener('DOMContentLoaded', function() {
            const formContainer = document.querySelector('.form-container');
            formContainer.classList.add('fade-in-up');
        });

        // Random WhatsApp message and number on page load
        const messages = [
            'محتاج رقم السرى لمتابعة اعلانى وتنفيذ خدمتى',
            'أريد الحصول على الرقم السري للدخول إلى حسابي',
            'طلب رقم سري جديد لمتابعة الخدمات',
            'أحتاج المساعدة في الحصول على رقم الدخول'
        ];

        const whatsappNumbers = ['01016980727', '01005442028', '01068230580'];

        function updateWhatsAppLink() {
            const randomMessage = messages[Math.floor(Math.random() * messages.length)];
            const randomNumber = whatsappNumbers[Math.floor(Math.random() * whatsappNumbers.length)];
            const whatsappBtn = document.querySelector('.btn-whatsapp');
            const encodedMessage = encodeURIComponent(randomMessage);
            whatsappBtn.href = `https://wa.me/${randomNumber}?text=${encodedMessage}`;
        }

        // Update WhatsApp link every time user clicks
        document.querySelector('.btn-whatsapp').addEventListener('click', function() {
            updateWhatsAppLink();
        });
    </script>
</body>
</html>
