<?php
// إعداد وضع الصيانة
require_once 'config/config.php';

echo "<h2>إعداد وضع الصيانة</h2>";

$database = new Database();
$db = $database->getConnection();

$fixes = [];
$errors = [];

try {
    // 1. التحقق من وجود إعداد وضع الصيانة
    echo "<h3>1. فحص إعداد وضع الصيانة:</h3>";
    
    $check_query = "SELECT * FROM site_settings WHERE setting_key = 'maintenance_mode'";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() == 0) {
        // إضافة إعداد وضع الصيانة
        $insert_query = "INSERT INTO site_settings (setting_key, setting_value, setting_type, description) 
                         VALUES ('maintenance_mode', '0', 'select', 'تفعيل وضع الصيانة للموقع')";
        $insert_stmt = $db->prepare($insert_query);
        
        if ($insert_stmt->execute()) {
            $fixes[] = "✅ تم إضافة إعداد وضع الصيانة";
        } else {
            $errors[] = "❌ فشل في إضافة إعداد وضع الصيانة";
        }
    } else {
        $maintenance_setting = $check_stmt->fetch(PDO::FETCH_ASSOC);
        $fixes[] = "✅ إعداد وضع الصيانة موجود - الحالة: " . ($maintenance_setting['setting_value'] == '1' ? 'مفعل' : 'معطل');
    }
    
    // 2. فحص صفحة الصيانة
    echo "<h3>2. فحص صفحة الصيانة:</h3>";
    
    if (file_exists('maintenance.php')) {
        $fixes[] = "✅ صفحة الصيانة موجودة";
    } else {
        $errors[] = "❌ صفحة الصيانة غير موجودة";
    }
    
    // 3. اختبار وضع الصيانة
    echo "<h3>3. اختبار وضع الصيانة:</h3>";
    
    // جلب الحالة الحالية
    $current_query = "SELECT setting_value FROM site_settings WHERE setting_key = 'maintenance_mode'";
    $current_stmt = $db->prepare($current_query);
    $current_stmt->execute();
    $current_status = $current_stmt->fetchColumn();
    
    $fixes[] = "✅ الحالة الحالية: " . ($current_status == '1' ? 'مفعل' : 'معطل');
    
    // 4. فحص الاستثناءات
    echo "<h3>4. فحص الاستثناءات:</h3>";
    
    $current_script = basename($_SERVER['SCRIPT_NAME']);
    $current_dir = basename(dirname($_SERVER['SCRIPT_NAME']));
    
    $fixes[] = "✅ الملف الحالي: $current_script";
    $fixes[] = "✅ المجلد الحالي: $current_dir";
    
    // فحص الصلاحيات
    if (isLoggedIn()) {
        $fixes[] = "✅ مسجل الدخول: " . $_SESSION['username'];
        if (isAdmin()) {
            $fixes[] = "✅ صلاحيات مدير - يمكن تجاوز وضع الصيانة";
        } elseif (isModerator()) {
            $fixes[] = "✅ صلاحيات مشرف - يمكن تجاوز وضع الصيانة";
        } else {
            $fixes[] = "⚠️ مستخدم عادي - سيتم توجيهه لصفحة الصيانة";
        }
    } else {
        $fixes[] = "⚠️ غير مسجل الدخول - سيتم توجيهه لصفحة الصيانة";
    }
    
    // 5. إضافة إعدادات إضافية للصيانة
    echo "<h3>5. إعدادات إضافية للصيانة:</h3>";
    
    $additional_settings = [
        'maintenance_message' => [
            'value' => 'نعمل حالياً على تحسين الموقع لتقديم تجربة أفضل لك',
            'type' => 'textarea',
            'description' => 'رسالة الصيانة التي تظهر للزوار'
        ],
        'maintenance_end_time' => [
            'value' => '',
            'type' => 'datetime',
            'description' => 'الوقت المتوقع لانتهاء الصيانة'
        ],
        'maintenance_contact_email' => [
            'value' => 'admin@alkashef.net',
            'type' => 'email',
            'description' => 'بريد إلكتروني للتواصل أثناء الصيانة'
        ]
    ];
    
    foreach ($additional_settings as $key => $setting) {
        $check_additional = "SELECT * FROM site_settings WHERE setting_key = ?";
        $check_additional_stmt = $db->prepare($check_additional);
        $check_additional_stmt->execute([$key]);
        
        if ($check_additional_stmt->rowCount() == 0) {
            $insert_additional = "INSERT INTO site_settings (setting_key, setting_value, setting_type, description) 
                                  VALUES (?, ?, ?, ?)";
            $insert_additional_stmt = $db->prepare($insert_additional);
            
            if ($insert_additional_stmt->execute([$key, $setting['value'], $setting['type'], $setting['description']])) {
                $fixes[] = "✅ تم إضافة إعداد: $key";
            } else {
                $errors[] = "❌ فشل في إضافة إعداد: $key";
            }
        } else {
            $fixes[] = "✅ إعداد موجود: $key";
        }
    }
    
} catch (Exception $e) {
    $errors[] = "❌ خطأ في قاعدة البيانات: " . $e->getMessage();
}

// عرض النتائج
echo "<hr>";
echo "<h3>ملخص الإعداد:</h3>";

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

// أدوات التحكم
echo "<hr>";
echo "<h3>أدوات التحكم:</h3>";

if (isLoggedIn() && (isAdmin() || isModerator())) {
    echo "<div style='margin: 20px 0;'>";
    
    // نموذج تفعيل/إلغاء وضع الصيانة
    $current_status_query = "SELECT setting_value FROM site_settings WHERE setting_key = 'maintenance_mode'";
    $current_status_stmt = $db->prepare($current_status_query);
    $current_status_stmt->execute();
    $current_maintenance = $current_status_stmt->fetchColumn();
    
    echo "<form method='POST' style='display: inline-block; margin-right: 10px;'>";
    echo "<input type='hidden' name='toggle_maintenance' value='1'>";
    if ($current_maintenance == '1') {
        echo "<button type='submit' style='background: #dc3545; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>إلغاء وضع الصيانة</button>";
    } else {
        echo "<button type='submit' style='background: #ffc107; color: black; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>تفعيل وضع الصيانة</button>";
    }
    echo "</form>";
    
    // معالجة تغيير وضع الصيانة
    if (isset($_POST['toggle_maintenance'])) {
        $new_status = $current_maintenance == '1' ? '0' : '1';
        $update_query = "UPDATE site_settings SET setting_value = ? WHERE setting_key = 'maintenance_mode'";
        $update_stmt = $db->prepare($update_query);
        
        if ($update_stmt->execute([$new_status])) {
            echo "<script>alert('تم تغيير وضع الصيانة بنجاح'); location.reload();</script>";
        } else {
            echo "<script>alert('حدث خطأ في تغيير وضع الصيانة');</script>";
        }
    }
    
    echo "<a href='admin/settings.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>إعدادات الموقع</a>";
    echo "<a href='maintenance.php' target='_blank' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>معاينة صفحة الصيانة</a>";
    echo "</div>";
} else {
    echo "<p style='color: #dc3545;'>تحتاج صلاحيات مدير أو مشرف للتحكم في وضع الصيانة</p>";
}

// روابط مفيدة
echo "<hr>";
echo "<h3>روابط مفيدة:</h3>";
echo "<ul>";
echo "<li><a href='index.php'>الصفحة الرئيسية</a></li>";
echo "<li><a href='maintenance.php' target='_blank'>صفحة الصيانة</a></li>";
if (isLoggedIn() && (isAdmin() || isModerator())) {
    echo "<li><a href='admin/settings.php'>إعدادات الموقع</a></li>";
    echo "<li><a href='admin/index.php'>لوحة التحكم</a></li>";
}
echo "</ul>";

echo "<hr>";
echo "<p><strong>ملاحظة:</strong> عند تفعيل وضع الصيانة، سيتم توجيه جميع الزوار (عدا المدراء والمشرفين) إلى صفحة الصيانة.</p>";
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
form {
    margin: 10px 0;
}
button {
    transition: all 0.3s ease;
}
button:hover {
    opacity: 0.8;
}
</style>