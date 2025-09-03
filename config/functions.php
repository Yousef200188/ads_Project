<?php
require_once 'database.php';

// Authentication functions
function isClientLoggedIn() {
    return isset($_SESSION['client_id']) && !empty($_SESSION['client_id']);
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function requireClientLogin() {
    if (!isClientLoggedIn()) {
        header('Location: ../index.php');
        exit();
    }
}

function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: index.php');
        exit();
    }
}

function loginClient($phone, $secret_code) {
    $sql = "SELECT id, name, business_name FROM clients WHERE phone = ? AND secret_code = ?";
    $client = fetchOne($sql, [$phone, $secret_code]);
    
    if ($client) {
        $_SESSION['client_id'] = $client['id'];
        $_SESSION['client_name'] = $client['name'];
        $_SESSION['client_business'] = $client['business_name'];
        return true;
    }
    return false;
}

function loginAdmin($username, $password) {
    $sql = "SELECT id, username, password FROM admin_users WHERE username = ?";
    $admin = fetchOne($sql, [$username]);
    
    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        return true;
    }
    return false;
}

function logout() {
    session_destroy();
    session_start();
}

// Utility functions
function generateSecretCode() {
    return str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
}

function formatCurrency($amount, $currency = 'EGP') {
    $symbols = [
        'USD' => '$',
        'EUR' => '€',
        'EGP' => 'ج.م',
        'SAR' => 'ر.س'
    ];
    
    return number_format($amount, 2) . ' ' . ($symbols[$currency] ?? $currency);
}

function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function validatePhone($phone) {
    return preg_match('/^[0-9+\-\s()]+$/', $phone);
}

function getClientInfo($client_id) {
    $sql = "SELECT * FROM clients WHERE id = ?";
    return fetchOne($sql, [$client_id]);
}

function getClientServices($client_id) {
    $sql = "SELECT * FROM services WHERE client_id = ? ORDER BY created_at DESC";
    return fetchAll($sql, [$client_id]);
}

function getServicePayments($service_id) {
    $sql = "SELECT * FROM payments WHERE service_id = ?";
    return fetchOne($sql, [$service_id]);
}

function getServiceStages($service_id) {
    $sql = "SELECT * FROM service_stages WHERE service_id = ? ORDER BY stage_order ASC";
    return fetchAll($sql, [$service_id]);
}

// Statistics functions for admin dashboard
function getTotalClients() {
    $sql = "SELECT COUNT(*) as count FROM clients";
    $result = fetchOne($sql);
    return $result['count'] ?? 0;
}

function getTotalActiveServices() {
    $sql = "SELECT COUNT(*) as count FROM services WHERE status = 'active'";
    $result = fetchOne($sql);
    return $result['count'] ?? 0;
}

function getTotalPayments() {
    $sql = "SELECT SUM(paid_amount) as total FROM payments";
    $result = fetchOne($sql);
    return $result['total'] ?? 0;
}

function getTotalContracts() {
    $sql = "SELECT COUNT(*) as count FROM contracts";
    $result = fetchOne($sql);
    return $result['count'] ?? 0;
}

// WhatsApp integration
function getRandomWhatsAppNumber() {
    $numbers = ['01016980727', '01005442028', '01068230580'];
    return $numbers[array_rand($numbers)];
}

function sendWhatsAppMessage($message) {
    $whatsapp_number = getRandomWhatsAppNumber();
    $encoded_message = urlencode($message);
    return "https://wa.me/{$whatsapp_number}?text={$encoded_message}";
}

function getRandomSupportMessage() {
    $messages = [
        'محتاج رقم السرى لمتابعة اعلانى وتنفيذ خدمتى',
        'أريد الحصول على الرقم السري للدخول إلى حسابي',
        'طلب رقم سري جديد لمتابعة الخدمات',
        'أحتاج المساعدة في الحصول على رقم الدخول'
    ];
    
    return $messages[array_rand($messages)];
}

// File upload functions
function uploadFile($file, $directory = 'uploads/') {
    if (!file_exists($directory)) {
        mkdir($directory, 0777, true);
    }
    
    $filename = uniqid() . '_' . basename($file['name']);
    $target_path = $directory . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return $target_path;
    }
    
    return false;
}

// Platform icons mapping
function getPlatformIcon($platform) {
    $icons = [
        'facebook' => 'fab fa-facebook',
        'google' => 'fab fa-google',
        'instagram' => 'fab fa-instagram',
        'youtube' => 'fab fa-youtube',
        'tiktok' => 'fab fa-tiktok',
        'snapchat' => 'fab fa-snapchat',
        'twitter' => 'fab fa-twitter'
    ];
    
    return $icons[$platform] ?? 'fas fa-globe';
}

function getServiceIcon($service_type) {
    $icons = [
        'paid_ads' => 'fas fa-bullhorn',
        'website' => 'fas fa-globe',
        'mobile_app' => 'fas fa-mobile-alt',
        'motion_graphics' => 'fas fa-video'
    ];
    
    return $icons[$service_type] ?? 'fas fa-cog';
}

// Error handling
function handleError($message, $redirect = null) {
    $_SESSION['error'] = $message;
    if ($redirect) {
        header("Location: $redirect");
        exit();
    }
}

function handleSuccess($message, $redirect = null) {
    $_SESSION['success'] = $message;
    if ($redirect) {
        $_SESSION['redirect_to'] = $redirect;
    }
}

function displayMessages() {
    $html = '';
    
    if (isset($_SESSION['error'])) {
        $html .= '<div class="alert alert-error"><i class="fas fa-exclamation-triangle"></i> ' . $_SESSION['error'] . '</div>';
        unset($_SESSION['error']);
    }
    
    if (isset($_SESSION['success'])) {
        $html .= '<div class="alert alert-success"><i class="fas fa-check-circle"></i> ' . $_SESSION['success'] . '</div>';
        unset($_SESSION['success']);
        
        // Add redirect script if needed
        if (isset($_SESSION['redirect_to'])) {
            $redirect = $_SESSION['redirect_to'];
            unset($_SESSION['redirect_to']);
            $html .= "<script>
                setTimeout(function() {
                    window.location.href = '$redirect';
                }, 2000);
            </script>";
        }
    }
    
    return $html;
}
?>
