<?php
session_start();

// تدمير جلسة العميل فقط
unset($_SESSION['client_id']);
unset($_SESSION['client_name']);
unset($_SESSION['client_business']);

// إذا كنت تريد تدمير الجلسة completely
session_unset();
session_destroy();

// حذف cookie الجلسة إذا needed
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// إعادة التوجيه إلى الصفحة الرئيسية
header("Location: ./index.php");
exit();
?>