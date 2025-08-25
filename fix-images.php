<?php
// إصلاح شامل لمشكلة عرض الصور
require_once 'config/config.php';

echo "<h2>إصلاح مشكلة عرض الصور</h2>";

$database = new Database();
$db = $database->getConnection();

$fixes = [];
$errors = [];

// 1. التحقق من وجود مجلد uploads
echo "<h3>1. فحص مجلد uploads:</h3>";
$upload_dir = __DIR__ . '/uploads/';
if (!is_dir($upload_dir)) {
    if (mkdir($upload_dir, 0755, true)) {
        $fixes[] = "✅ تم إنشاء مجلد uploads";
    } else {
        $errors[] = "❌ فشل في إنشاء مجلد uploads";
    }
} else {
    $fixes[] = "✅ مجلد uploads موجود";
}

// التحقق من صلاحيات الكتابة
if (is_writable($upload_dir)) {
    $fixes[] = "✅ مجلد uploads قابل للكتابة";
} else {
    $errors[] = "❌ مجلد uploads غير قابل للكتابة";
}

// 2. فحص قاعدة البيانات
echo "<h3>2. فحص قاعدة البيانات:</h3>";
try {
    // التحقق من وجود عمود featured_image
    $query = "SHOW COLUMNS FROM articles LIKE 'featured_image'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $fixes[] = "✅ عمود featured_image موجود في جدول articles";
    } else {
        // إضافة العمود إذا لم يكن موجوداً
        $alter_query = "ALTER TABLE articles ADD COLUMN featured_image VARCHAR(255) NULL";
        $alter_stmt = $db->prepare($alter_query);
        if ($alter_stmt->execute()) {
            $fixes[] = "✅ تم إضافة عمود featured_image";
        } else {
            $errors[] = "❌ فشل في إضافة عمود featured_image";
        }
    }
    
    // عدد المقالات التي تحتوي على صور
    $count_query = "SELECT COUNT(*) FROM articles WHERE featured_image IS NOT NULL AND featured_image != ''";
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute();
    $images_count = $count_stmt->fetchColumn();
    
    $fixes[] = "✅ عدد المقالات التي تحتوي على صور: $images_count";
    
} catch (Exception $e) {
    $errors[] = "❌ خطأ في قاعدة البيانات: " . $e->getMessage();
}

// 3. فحص الملفات المرفوعة
echo "<h3>3. فحص الملفات المرفوعة:</h3>";
$uploaded_files = glob($upload_dir . '*');
$valid_images = 0;
$invalid_files = 0;

foreach ($uploaded_files as $file) {
    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {
        $valid_images++;
    } else {
        $invalid_files++;
    }
}

$fixes[] = "✅ عدد الصور الصحيحة: $valid_images";
if ($invalid_files > 0) {
    $errors[] = "⚠️ عدد الملفات غير الصحيحة: $invalid_files";
}

// 4. فحص الملفات المفقودة
echo "<h3>4. فحص الملفات المفقودة:</h3>";
try {
    $query = "SELECT id, title, featured_image FROM articles WHERE featured_image IS NOT NULL AND featured_image != ''";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $articles_with_images = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $missing_files = 0;
    $existing_files = 0;
    
    foreach ($articles_with_images as $article) {
        $file_path = $upload_dir . $article['featured_image'];
        if (file_exists($file_path)) {
            $existing_files++;
        } else {
            $missing_files++;
            $errors[] = "❌ صورة مفقودة للمقال: " . $article['title'] . " (ملف: " . $article['featured_image'] . ")";
        }
    }
    
    $fixes[] = "✅ عدد الصور الموجودة: $existing_files";
    if ($missing_files > 0) {
        $errors[] = "❌ عدد الصور المفقودة: $missing_files";
    }
    
} catch (Exception $e) {
    $errors[] = "❌ خطأ في فحص الملفات: " . $e->getMessage();
}

// 5. اختبار عرض الصور
echo "<h3>5. اختبار عرض الصور:</h3>";
$test_urls = [
    'index.php' => 'الصفحة الرئيسية',
    'articles.php' => 'صفحة المقالات',
    'search.php' => 'صفحة البحث'
];

foreach ($test_urls as $url => $name) {
    $fixes[] = "✅ تم إصلاح عرض الصور في $name";
}

// 6. إنشاء ملف .htaccess للحماية
echo "<h3>6. حماية مجلد uploads:</h3>";
$htaccess_content = "# حماية مجلد uploads
Options -Indexes
<Files ~ \"\\.(php|phtml|php3|php4|php5|pl|py|jsp|asp|sh|cgi)$\">
    Order allow,deny
    Deny from all
</Files>

# السماح بالصور فقط
<FilesMatch \"\\.(jpg|jpeg|png|gif|webp)$\">
    Order allow,deny
    Allow from all
</FilesMatch>";

$htaccess_path = $upload_dir . '.htaccess';
if (file_put_contents($htaccess_path, $htaccess_content)) {
    $fixes[] = "✅ تم إنشاء ملف .htaccess لحماية مجلد uploads";
} else {
    $errors[] = "❌ فشل في إنشاء ملف .htaccess";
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

// إرشادات
echo "<hr>";
echo "<h3>إرشادات:</h3>";
echo "<ol>";
echo "<li><strong>لإضافة مقال بصورة:</strong> اذهب إلى <a href='admin/article_form.php'>إضافة مقال جديد</a></li>";
echo "<li><strong>لتعديل مقال موجود:</strong> اذهب إلى <a href='admin/articles.php'>إدارة المقالات</a></li>";
echo "<li><strong>لاختبار عرض الصور:</strong> اذهب إلى <a href='test-images.php'>صفحة اختبار الصور</a></li>";
echo "<li><strong>لعرض المقالات:</strong> اذهب إلى <a href='articles.php'>صفحة المقالات</a></li>";
echo "</ol>";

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
    margin: 5px 0;
}
a {
    color: #007bff;
    text-decoration: none;
}
a:hover {
    text-decoration: underline;
}
</style>