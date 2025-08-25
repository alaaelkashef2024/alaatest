<?php
// إصلاح روابط صفحة الصيانة
require_once 'config/config.php';

echo "<h2>إصلاح روابط صفحة الصيانة</h2>";

$fixes = [];
$errors = [];

// 1. فحص الملفات المطلوبة
echo "<h3>1. فحص الملفات المطلوبة:</h3>";

$required_files = [
    'maintenance.php' => 'صفحة الصيانة',
    'login.php' => 'صفحة تسجيل الدخول',
    'admin/index.php' => 'لوحة التحكم',
    'index.php' => 'الصفحة الرئيسية'
];

foreach ($required_files as $file => $description) {
    $full_path = __DIR__ . '/' . $file;
    if (file_exists($full_path)) {
        if (is_readable($full_path)) {
            $fixes[] = "✅ $description موجود وقابل للقراءة: $file";
        } else {
            $errors[] = "❌ $description موجود لكن غير قابل للقراءة: $file";
        }
    } else {
        $errors[] = "❌ $description غير موجود: $file";
    }
}

// 2. فحص محتوى صفحة الصيانة
echo "<h3>2. فحص محتوى صفحة الصيانة:</h3>";

$maintenance_file = __DIR__ . '/maintenance.php';
if (file_exists($maintenance_file)) {
    $maintenance_content = file_get_contents($maintenance_file);
    
    // فحص وجود رابط دخول المدير
    if (strpos($maintenance_content, 'login.php') !== false) {
        $fixes[] = "✅ رابط دخول المدير موجود ويشير إلى login.php";
    } else {
        $errors[] = "❌ رابط دخول المدير غير موجود أو لا يشير إلى login.php";
    }
    
    // فحص وجود النص
    if (strpos($maintenance_content, 'دخول المدير') !== false) {
        $fixes[] = "✅ نص 'دخول المدير' موجود";
    } else {
        $errors[] = "❌ نص 'دخول المدير' غير موجود";
    }
    
} else {
    $errors[] = "❌ ملف maintenance.php غير موجود";
}

// 3. اختبار الروابط
echo "<h3>3. اختبار الروابط:</h3>";

$links_to_test = [
    'login.php' => 'تسجيل الدخول',
    'index.php' => 'الصفحة الرئيسية',
    'maintenance.php' => 'صفحة الصيانة'
];

foreach ($links_to_test as $link => $name) {
    $full_path = __DIR__ . '/' . $link;
    if (file_exists($full_path)) {
        // محاولة قراءة بداية الملف للتأكد من أنه ملف PHP صحيح
        $file_content = file_get_contents($full_path, false, null, 0, 100);
        if (strpos($file_content, '<?php') === 0) {
            $fixes[] = "✅ رابط $name يعمل: $link";
        } else {
            $errors[] = "❌ رابط $name قد لا يعمل (ليس ملف PHP صحيح): $link";
        }
    } else {
        $errors[] = "❌ رابط $name لا يعمل (الملف غير موجود): $link";
    }
}

// 4. فحص صلاحيات الملفات
echo "<h3>4. فحص صلاحيات الملفات:</h3>";

$files_to_check_permissions = ['maintenance.php', 'login.php', 'index.php'];

foreach ($files_to_check_permissions as $file) {
    $full_path = __DIR__ . '/' . $file;
    if (file_exists($full_path)) {
        $perms = fileperms($full_path);
        $perms_octal = substr(sprintf('%o', $perms), -4);
        
        if (is_readable($full_path)) {
            $fixes[] = "✅ $file قابل للقراءة (صلاحيات: $perms_octal)";
        } else {
            $errors[] = "❌ $file غير قابل للقراءة (صلاحيات: $perms_octal)";
        }
    }
}

// 5. فحص إعدادات الخادم
echo "<h3>5. فحص إعدادات الخادم:</h3>";

// فحص mod_rewrite
if (function_exists('apache_get_modules')) {
    $modules = apache_get_modules();
    if (in_array('mod_rewrite', $modules)) {
        $fixes[] = "✅ mod_rewrite مفعل";
    } else {
        $errors[] = "❌ mod_rewrite غير مفعل";
    }
} else {
    $fixes[] = "ℹ️ لا يمكن فحص mod_rewrite (قد يكون مفعل)";
}

// فحص .htaccess
$htaccess_file = __DIR__ . '/.htaccess';
if (file_exists($htaccess_file)) {
    $htaccess_content = file_get_contents($htaccess_file);
    
    // فحص قواعد إعادة التوجيه
    if (strpos($htaccess_content, 'RewriteEngine On') !== false) {
        $fixes[] = "✅ ملف .htaccess موجود و RewriteEngine مفعل";
    } else {
        $errors[] = "❌ ملف .htaccess موجود لكن RewriteEngine غير مفعل";
    }
    
    // فحص صفحات الخطأ
    if (strpos($htaccess_content, 'ErrorDocument 404') !== false) {
        $fixes[] = "✅ صفحة خطأ 404 محددة في .htaccess";
    } else {
        $errors[] = "❌ صفحة خطأ 404 غير محددة في .htaccess";
    }
} else {
    $errors[] = "❌ ملف .htaccess غير موجود";
}

// 6. اختبار وضع الصيانة
echo "<h3>6. اختبار وضع الصيانة:</h3>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $maintenance_query = "SELECT setting_value FROM site_settings WHERE setting_key = 'maintenance_mode'";
    $maintenance_stmt = $db->prepare($maintenance_query);
    $maintenance_stmt->execute();
    $maintenance_mode = $maintenance_stmt->fetchColumn();
    
    if ($maintenance_mode !== false) {
        $fixes[] = "✅ إعداد وضع الصيانة موجود في قاعدة البيانات - الحالة: " . ($maintenance_mode == '1' ? 'مفعل' : 'معطل');
        
        // اختبار الاستثناءات
        $current_script = basename($_SERVER['SCRIPT_NAME']);
        if ($current_script === 'maintenance.php' || $current_script === 'login.php') {
            $fixes[] = "✅ الملف الحالي ($current_script) مستثنى من فحص وضع الصيانة";
        }
        
    } else {
        $errors[] = "❌ إعداد وضع الصيانة غير موجود في قاعدة البيانات";
    }
    
} catch (Exception $e) {
    $errors[] = "❌ خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage();
}

// عرض النتائج
echo "<hr>";
echo "<h3>ملخص الفحص:</h3>";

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

if (!empty($errors)) {
    echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h4 style='color: #856404;'>إذا كانت الروابط لا تعمل:</h4>";
    echo "<ol>";
    echo "<li><strong>تأكد من المسارات:</strong> تحقق من أن جميع الملفات موجودة في المكان الصحيح</li>";
    echo "<li><strong>فحص الصلاحيات:</strong> تأكد من أن الملفات قابلة للقراءة</li>";
    echo "<li><strong>امسح الكاش:</strong> امسح ذاكرة التخزين المؤقت للمتصفح</li>";
    echo "<li><strong>فحص السجلات:</strong> تحقق من سجلات الخطأ في الخادم</li>";
    echo "<li><strong>اختبار مباشر:</strong> جرب الوصول للملفات مباشرة عبر المتصفح</li>";
    echo "</ol>";
    echo "</div>";
}

// اختبارات سريعة
echo "<hr>";
echo "<h3>اختبارات سريعة:</h3>";

echo "<div style='margin: 20px 0;'>";
echo "<h4>اختبر الروابط الآن:</h4>";

$test_links = [
    'maintenance.php' => ['name' => 'صفحة الصيانة', 'color' => '#ffc107'],
    'login.php' => ['name' => 'تسجيل الدخول', 'color' => '#28a745'],
    'index.php' => ['name' => 'الصفحة الرئيسية', 'color' => '#007bff']
];

foreach ($test_links as $link => $info) {
    echo "<a href='$link' target='_blank' style='display: inline-block; margin: 5px; padding: 10px 15px; background: {$info['color']}; color: white; text-decoration: none; border-radius: 5px;'>";
    echo "<i class='fas fa-external-link-alt' style='margin-left: 5px;'></i>";
    echo $info['name'];
    echo "</a>";
}

echo "</div>";

// معلومات إضافية
echo "<hr>";
echo "<h3>معلومات إضافية:</h3>";

echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
echo "<h4 style='color: #0c5460;'>كيفية اختبار وضع الصيانة:</h4>";
echo "<ol>";
echo "<li>فعل وضع الصيانة من <a href='admin/settings.php' target='_blank'>إعدادات الموقع</a></li>";
echo "<li>افتح نافذة خاصة في المتصفح</li>";
echo "<li>اذهب إلى <a href='index.php' target='_blank'>الصفحة الرئيسية</a></li>";
echo "<li>يجب أن تظهر <a href='maintenance.php' target='_blank'>صفحة الصيانة</a></li>";
echo "<li>انقر على 'دخول المدير' - يجب أن يوجهك إلى <a href='login.php' target='_blank'>صفحة تسجيل الدخول</a></li>";
echo "</ol>";
echo "</div>";

// روابط مفيدة
echo "<hr>";
echo "<h3>روابط مفيدة:</h3>";
echo "<ul>";
echo "<li><a href='test-maintenance-links.php'>اختبار روابط الصيانة</a></li>";
echo "<li><a href='test-maintenance.php'>اختبار وضع الصيانة</a></li>";
echo "<li><a href='setup-maintenance.php'>إعداد الصيانة</a></li>";
if (isLoggedIn() && (isAdmin() || isModerator())) {
    echo "<li><a href='admin/settings.php'>إعدادات الموقع</a></li>";
}
echo "<li><a href='index.php'>الصفحة الرئيسية</a></li>";
echo "</ul>";

echo "<hr>";
echo "<p><strong>ملاحظة:</strong> إذا استمرت المشكلة، تحقق من سجلات الخطأ في الخادم أو اتصل بمدير الخادم.</p>";
?>

<style>
body {
    font-family: Arial, sans-serif;
    margin: 20px;
    direction: rtl;
}
h2, h3, h4 {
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
code {
    background: #f8f9fa;
    padding: 2px 4px;
    border-radius: 3px;
    font-family: monospace;
}
</style>