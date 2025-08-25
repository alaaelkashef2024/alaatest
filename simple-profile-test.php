<?php
// اختبار بسيط للملف الشخصي
session_start();

echo "<h2>اختبار الملف الشخصي</h2>";

// فحص الجلسة
echo "<h3>معلومات الجلسة:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// فحص ملف profile.php
echo "<h3>فحص ملف profile.php:</h3>";
$profile_file = __DIR__ . '/profile.php';
echo "المسار: $profile_file<br>";
echo "موجود: " . (file_exists($profile_file) ? 'نعم' : 'لا') . "<br>";
echo "قابل للقراءة: " . (is_readable($profile_file) ? 'نعم' : 'لا') . "<br>";

// اختبار الرابط
echo "<h3>اختبار الرابط:</h3>";
echo "<a href='profile.php' style='color: blue; text-decoration: underline;'>انقر هنا للذهاب للملف الشخصي</a><br><br>";

// اختبار مباشر
echo "<h3>اختبار مباشر:</h3>";
if (isset($_SESSION['user_id'])) {
    echo "معرف المستخدم: " . $_SESSION['user_id'] . "<br>";
    echo "اسم المستخدم: " . ($_SESSION['username'] ?? 'غير محدد') . "<br>";
    echo "<a href='profile.php'>الملف الشخصي</a><br>";
} else {
    echo "لم يتم تسجيل الدخول<br>";
    echo "<a href='login.php'>تسجيل الدخول</a><br>";
}

echo "<hr>";
echo "<a href='index.php'>العودة للرئيسية</a>";
?>

<style>
body { font-family: Arial; direction: rtl; margin: 20px; }
h2, h3 { color: #333; }
pre { background: #f5f5f5; padding: 10px; border-radius: 5px; }
</style>