<?php
// اختبار مشكلة الملف الشخصي
require_once 'config/config.php';

echo "<h2>اختبار مشكلة الملف الشخصي</h2>";

// فحص حالة تسجيل الدخول
echo "<h3>1. حالة تسجيل الدخول:</h3>";
if (isLoggedIn()) {
    echo "<p style='color: green;'>✅ المستخدم مسجل الدخول</p>";
    echo "<p>اسم المستخدم: " . htmlspecialchars($_SESSION['username']) . "</p>";
    echo "<p>معرف المستخدم: " . $_SESSION['user_id'] . "</p>";
} else {
    echo "<p style='color: red;'>❌ المستخدم غير مسجل الدخول</p>";
    echo "<p><a href='login.php'>تسجيل الدخول</a></p>";
}

// فحص وجود ملف profile.php
echo "<h3>2. فحص ملف profile.php:</h3>";
$profile_path = __DIR__ . '/profile.php';
if (file_exists($profile_path)) {
    echo "<p style='color: green;'>✅ ملف profile.php موجود</p>";
    echo "<p>المسار: $profile_path</p>";
    echo "<p>الحجم: " . filesize($profile_path) . " بايت</p>";
} else {
    echo "<p style='color: red;'>❌ ملف profile.php غير موجود</p>";
}

// فحص صحة الملف
echo "<h3>3. فحص صحة الملف:</h3>";
$output = [];
$return_var = 0;
exec("php -l \"$profile_path\" 2>&1", $output, $return_var);
if ($return_var === 0) {
    echo "<p style='color: green;'>✅ الملف سليم من ناحية الصيغة</p>";
} else {
    echo "<p style='color: red;'>❌ خطأ في الصيغة:</p>";
    echo "<pre>" . implode("\n", $output) . "</pre>";
}

// اختبار الرابط
echo "<h3>4. اختبار الرابط:</h3>";
echo "<p><a href='profile.php' target='_blank'>اختبار رابط الملف الشخصي</a></p>";

// فحص الروابط في header.php
echo "<h3>5. فحص الروابط في header.php:</h3>";
$header_content = file_get_contents(__DIR__ . '/includes/header.php');
if (strpos($header_content, 'href="profile.php"') !== false) {
    echo "<p style='color: green;'>✅ رابط الملف الشخصي موجود في header.php</p>";
} else {
    echo "<p style='color: red;'>❌ رابط الملف الشخصي غير موجود في header.php</p>";
}

// فحص قاعدة البيانات
echo "<h3>6. فحص قاعدة البيانات:</h3>";
try {
    $database = new Database();
    $db = $database->getConnection();
    
    if (isLoggedIn()) {
        $query = "SELECT * FROM users WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            echo "<p style='color: green;'>✅ بيانات المستخدم موجودة في قاعدة البيانات</p>";
            echo "<p>الاسم الكامل: " . htmlspecialchars($user['full_name']) . "</p>";
            echo "<p>البريد الإلكتروني: " . htmlspecialchars($user['email']) . "</p>";
        } else {
            echo "<p style='color: red;'>❌ بيانات المستخدم غير موجودة في قاعدة البيانات</p>";
        }
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ خطأ في قاعدة البيانات: " . $e->getMessage() . "</p>";
}

// فحص الصلاحيات
echo "<h3>7. فحص الصلاحيات:</h3>";
$permissions = [
    'profile.php' => is_readable($profile_path),
    'includes/header.php' => is_readable(__DIR__ . '/includes/header.php'),
    'config/config.php' => is_readable(__DIR__ . '/config/config.php')
];

foreach ($permissions as $file => $readable) {
    if ($readable) {
        echo "<p style='color: green;'>✅ $file قابل للقراءة</p>";
    } else {
        echo "<p style='color: red;'>❌ $file غير قابل للقراءة</p>";
    }
}

// اختبار مباشر للملف
echo "<h3>8. اختبار مباشر:</h3>";
if (isLoggedIn()) {
    echo "<p>جاري اختبار تحميل الملف...</p>";
    
    ob_start();
    $error_occurred = false;
    
    try {
        // محاولة تضمين الملف
        include 'profile.php';
    } catch (Exception $e) {
        $error_occurred = true;
        echo "<p style='color: red;'>❌ خطأ في تحميل الملف: " . $e->getMessage() . "</p>";
    } catch (Error $e) {
        $error_occurred = true;
        echo "<p style='color: red;'>❌ خطأ في تحميل الملف: " . $e->getMessage() . "</p>";
    }
    
    $output = ob_get_clean();
    
    if (!$error_occurred && !empty($output)) {
        echo "<p style='color: green;'>✅ الملف يتم تحميله بنجاح</p>";
    } elseif ($error_occurred) {
        echo "<p style='color: red;'>❌ فشل في تحميل الملف</p>";
    }
} else {
    echo "<p>يجب تسجيل الدخول أولاً لاختبار الملف</p>";
}

echo "<hr>";
echo "<p><a href='index.php'>العودة للرئيسية</a></p>";
?>

<style>
body {
    font-family: Arial, sans-serif;
    margin: 20px;
    direction: rtl;
}
h2, h3 {
    color: #333;
}
p {
    margin: 10px 0;
}
pre {
    background: #f5f5f5;
    padding: 10px;
    border-radius: 5px;
}
</style>