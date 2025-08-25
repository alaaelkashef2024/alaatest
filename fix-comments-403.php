<?php
// إصلاح مشكلة خطأ 403 في حذف التعليقات
require_once 'config/config.php';

echo "<h2>إصلاح مشكلة خطأ 403 في إدارة التعليقات</h2>";

$fixes = [];
$errors = [];

// 1. فحص ملف .htaccess
echo "<h3>1. فحص ملف .htaccess:</h3>";
$htaccess_path = __DIR__ . '/.htaccess';
if (file_exists($htaccess_path)) {
    $htaccess_content = file_get_contents($htaccess_path);
    
    // فحص القواعد المشكلة
    if (strpos($htaccess_content, 'RedirectMatch 404 /config/') !== false) {
        $errors[] = "❌ قاعدة /config/ قد تسبب مشاكل";
    } else {
        $fixes[] = "✅ قاعدة /config/ مُصلحة";
    }
    
    if (strpos($htaccess_content, '!^/admin/') !== false) {
        $fixes[] = "✅ استثناء مجلد admin موجود";
    } else {
        $errors[] = "❌ استثناء مجلد admin مفقود";
    }
    
    $fixes[] = "✅ ملف .htaccess موجود";
} else {
    $errors[] = "❌ ملف .htaccess غير موجود";
}

// 2. فحص صفحة 403.php
echo "<h3>2. فحص صفحة الخطأ 403:</h3>";
$error_403_path = __DIR__ . '/403.php';
if (file_exists($error_403_path)) {
    $fixes[] = "✅ صفحة 403.php موجودة";
} else {
    $errors[] = "❌ صفحة 403.php مفقودة";
}

// 3. فحص ملف comments.php
echo "<h3>3. فحص ملف إدارة التعليقات:</h3>";
$comments_path = __DIR__ . '/admin/comments.php';
if (file_exists($comments_path)) {
    $comments_content = file_get_contents($comments_path);
    
    // فحص استخدام POST للحذف
    if (strpos($comments_content, 'method="POST"') !== false) {
        $fixes[] = "✅ تم تغيير الحذف إلى POST";
    } else {
        $errors[] = "❌ الحذف لا يزال يستخدم GET";
    }
    
    // فحص وجود معالجة POST
    if (strpos($comments_content, '$_POST[\'action\']') !== false) {
        $fixes[] = "✅ معالجة POST موجودة";
    } else {
        $errors[] = "❌ معالجة POST مفقودة";
    }
    
    $fixes[] = "✅ ملف comments.php موجود";
} else {
    $errors[] = "❌ ملف comments.php غير موجود";
}

// 4. اختبار الصلاحيات
echo "<h3>4. اختبار الصلاحيات:</h3>";
if (isLoggedIn()) {
    $fixes[] = "✅ المستخدم مسجل الدخول: " . $_SESSION['username'];
    
    if (isModerator() || isAdmin()) {
        $fixes[] = "✅ المستخدم لديه صلاحيات إدارة التعليقات";
    } else {
        $errors[] = "❌ المستخدم ليس لديه صلاحيات إدارة";
    }
} else {
    $errors[] = "❌ المستخدم غير مسجل الدخول";
}

// 5. فحص قاعدة البيانات
echo "<h3>5. فحص قاعدة البيانات:</h3>";
try {
    $database = new Database();
    $db = $database->getConnection();
    
    // فحص جدول التعليقات
    $query = "SHOW TABLES LIKE 'comments'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $fixes[] = "✅ جدول comments موجود";
        
        // عدد التعليقات
        $count_query = "SELECT COUNT(*) FROM comments";
        $count_stmt = $db->prepare($count_query);
        $count_stmt->execute();
        $comments_count = $count_stmt->fetchColumn();
        
        $fixes[] = "✅ عدد التعليقات: $comments_count";
    } else {
        $errors[] = "❌ جدول comments غير موجود";
    }
    
} catch (Exception $e) {
    $errors[] = "❌ خطأ في قاعدة البيانات: " . $e->getMessage();
}

// 6. اختبار الوصول لصفحة التعليقات
echo "<h3>6. اختبار الوصول:</h3>";
$admin_url = 'admin/comments.php';
if (file_exists(__DIR__ . '/' . $admin_url)) {
    $fixes[] = "✅ ملف admin/comments.php موجود";
    
    // محاولة قراءة الملف
    if (is_readable(__DIR__ . '/' . $admin_url)) {
        $fixes[] = "✅ ملف admin/comments.php قابل للقراءة";
    } else {
        $errors[] = "❌ ملف admin/comments.php غير قابل للقراءة";
    }
} else {
    $errors[] = "❌ ملف admin/comments.php غير موجود";
}

// عرض النتائج
echo "<hr>";
echo "<h3>ملخص الإصلاحات:</h3>";

if (!empty($fixes)) {
    echo "<div style='color: green;'>";
    foreach ($fixes as $fix) {
        echo "<p>$fix</p>";
    }
    echo "</div>";
}

if (!empty($errors)) {
    echo "<div style='color: red;'>";
    foreach ($errors as $error) {
        echo "<p>$error</p>";
    }
    echo "</div>";
}

// الحلول المقترحة
echo "<hr>";
echo "<h3>الحلول المقترحة:</h3>";
echo "<ol>";

if (!isLoggedIn()) {
    echo "<li><strong>سجل الدخول:</strong> <a href='login.php'>تسجيل الدخول</a></li>";
}

if (isLoggedIn() && !isModerator() && !isAdmin()) {
    echo "<li><strong>تحتاج صلاحيات مشرف:</strong> اتصل بالمدير لمنحك صلاحيات</li>";
}

echo "<li><strong>امسح ذاكرة التخزين المؤقت:</strong> Ctrl+F5 في المتصفح</li>";
echo "<li><strong>جرب في نافذة خاصة:</strong> للتأكد من عدم وجود مشاكل في الكوكيز</li>";
echo "<li><strong>تحقق من سجلات الخطأ:</strong> في cPanel أو ملفات السجل</li>";
echo "</ol>";

// روابط مفيدة
echo "<hr>";
echo "<h3>روابط مفيدة:</h3>";
echo "<ul>";
echo "<li><a href='test-comments.php'>اختبار التعليقات</a></li>";
if (isModerator() || isAdmin()) {
    echo "<li><a href='admin/comments.php'>إدارة التعليقات</a></li>";
}
echo "<li><a href='admin/index.php'>لوحة التحكم</a></li>";
echo "<li><a href='index.php'>الصفحة الرئيسية</a></li>";
echo "</ul>";

echo "<hr>";
echo "<p><strong>ملاحظة:</strong> إذا استمرت المشكلة، تأكد من أن الخادم يدعم mod_rewrite وأن ملف .htaccess يعمل بشكل صحيح.</p>";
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
    margin: 5px 0;
}
a {
    color: #007bff;
    text-decoration: none;
}
a:hover {
    text-decoration: underline;
}
ol, ul {
    padding-right: 20px;
}
</style>