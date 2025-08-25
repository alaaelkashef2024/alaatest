<?php
require_once 'config/config.php';

// التأكد من أن المستخدم مسجل دخول
if (!isLoggedIn()) {
    header('Location: index.php');
    exit();
}

// تسجيل نشاط تسجيل الخروج
if (function_exists('logActivity')) {
    logActivity('logout', 'user', $_SESSION['user_id'], 'تسجيل خروج');
}

// حذف جلسة المستخدم من قاعدة البيانات
if (isset($_SESSION['user_id'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "DELETE FROM user_sessions WHERE user_id = ? AND session_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$_SESSION['user_id'], session_id()]);
}

// تدمير الجلسة
session_destroy();

// إعادة التوجيه إلى الصفحة الرئيسية
header('Location: index.php?message=logout_success');
exit();
?>