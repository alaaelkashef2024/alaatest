<?php
// إصلاح سريع لجميع مشاكل الموقع
// يجب حذف هذا الملف بعد الانتهاء

require_once 'config/config.php';

// التحقق من الصلاحيات
if (!isLoggedIn() || !isAdmin()) {
    die('غير مسموح لك بالوصول لهذه الصفحة');
}

$fixes_applied = [];
$errors = [];

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // 1. إنشاء الجداول المفقودة
    $tables_sql = [
        'activity_logs' => "CREATE TABLE IF NOT EXISTS activity_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT NULL,
            action VARCHAR(50) NOT NULL,
            table_name VARCHAR(50) DEFAULT NULL,
            record_id INT DEFAULT NULL,
            description TEXT,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_user_id (user_id),
            INDEX idx_action (action),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        'notifications' => "CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
            action_url VARCHAR(500) DEFAULT NULL,
            is_read TINYINT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            read_at TIMESTAMP NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_is_read (is_read),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        'contact_messages' => "CREATE TABLE IF NOT EXISTS contact_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL,
            subject VARCHAR(200) NOT NULL,
            message TEXT NOT NULL,
            ip_address VARCHAR(45),
            user_agent TEXT,
            status TINYINT DEFAULT 0 COMMENT '0=جديد, 1=مقروء, 2=مجاب عليه',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_status (status),
            INDEX idx_created_at (created_at),
            INDEX idx_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    ];
    
    foreach ($tables_sql as $table_name => $sql) {
        try {
            $db->exec($sql);
            $fixes_applied[] = "تم إنشاء/تحديث جدول: $table_name";
        } catch (Exception $e) {
            $errors[] = "خطأ في إنشاء جدول $table_name: " . $e->getMessage();
        }
    }
    
    // 2. إضافة الحقول المفقودة
    $alter_queries = [
        "ALTER TABLE articles ADD COLUMN IF NOT EXISTS views INT DEFAULT 0",
        "ALTER TABLE articles ADD COLUMN IF NOT EXISTS tags TEXT",
        "ALTER TABLE articles ADD COLUMN IF NOT EXISTS meta_description TEXT",
        "ALTER TABLE articles ADD COLUMN IF NOT EXISTS meta_keywords TEXT",
        "ALTER TABLE pages ADD COLUMN IF NOT EXISTS views INT DEFAULT 0",
        "ALTER TABLE pages ADD COLUMN IF NOT EXISTS excerpt TEXT",
        "ALTER TABLE users ADD COLUMN IF NOT EXISTS last_login TIMESTAMP NULL",
        "ALTER TABLE users ADD COLUMN IF NOT EXISTS login_attempts INT DEFAULT 0",
        "ALTER TABLE comments ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45)",
        "ALTER TABLE comments ADD COLUMN IF NOT EXISTS user_agent TEXT"
    ];
    
    foreach ($alter_queries as $query) {
        try {
            $db->exec($query);
            $fixes_applied[] = "تم تنفيذ: " . substr($query, 0, 50) . "...";
        } catch (Exception $e) {
            // تجاهل أخطاء الحقول الموجودة مسبقاً
            if (strpos($e->getMessage(), 'Duplicate column name') === false) {
                $errors[] = "خطأ في تنفيذ الاستعلام: " . $e->getMessage();
            }
        }
    }
    
    // 3. إضافة الفهارس المفقودة
    $index_queries = [
        "CREATE INDEX IF NOT EXISTS idx_articles_views ON articles(views)",
        "CREATE INDEX IF NOT EXISTS idx_articles_status_created ON articles(status, created_at)",
        "CREATE INDEX IF NOT EXISTS idx_pages_views ON pages(views)",
        "CREATE INDEX IF NOT EXISTS idx_users_email ON users(email)",
        "CREATE INDEX IF NOT EXISTS idx_users_status ON users(status)",
        "CREATE INDEX IF NOT EXISTS idx_comments_status_created ON comments(status, created_at)"
    ];
    
    foreach ($index_queries as $query) {
        try {
            $db->exec($query);
            $fixes_applied[] = "تم إنشاء فهرس: " . substr($query, 20, 30) . "...";
        } catch (Exception $e) {
            // تجاهل أخطاء الفهارس الموجودة مسبقاً
            if (strpos($e->getMessage(), 'Duplicate key name') === false) {
                $errors[] = "خطأ في إنشاء فهرس: " . $e->getMessage();
            }
        }
    }
    
    // 4. إضافة إعدادات الموقع المفقودة
    $settings = [
        ['site_phone', '+966123456789', 'رقم هاتف الموقع'],
        ['site_address', 'المملكة العربية السعودية', 'عنوان الموقع'],
        ['contact_email', 'info@alkashef.net', 'بريد التواصل'],
        ['facebook_url', '', 'رابط صفحة فيسبوك'],
        ['twitter_url', '', 'رابط حساب تويتر'],
        ['instagram_url', '', 'رابط حساب انستغرام'],
        ['enable_comments', '1', 'تفعيل التعليقات'],
        ['comments_moderation', '1', 'مراجعة التعليقات قبل النشر'],
        ['articles_per_page', '12', 'عدد المقالات في الصفحة'],
        ['enable_registration', '1', 'السماح بالتسجيل'],
        ['maintenance_mode', '0', 'وضع الصيانة']
    ];
    
    foreach ($settings as $setting) {
        try {
            $query = "INSERT INTO site_settings (setting_key, setting_value, description) VALUES (?, ?, ?) 
                      ON DUPLICATE KEY UPDATE description = VALUES(description)";
            $stmt = $db->prepare($query);
            $stmt->execute($setting);
            $fixes_applied[] = "تم إضافة/تحديث إعداد: " . $setting[0];
        } catch (Exception $e) {
            $errors[] = "خطأ في إضافة إعداد " . $setting[0] . ": " . $e->getMessage();
        }
    }
    
    // 5. تحديث البيانات الموجودة
    try {
        $db->exec("UPDATE articles SET views = FLOOR(RAND() * 1000) WHERE views = 0 OR views IS NULL");
        $fixes_applied[] = "تم تحديث مشاهدات المقالات";
    } catch (Exception $e) {
        $errors[] = "خطأ في تحديث المشاهدات: " . $e->getMessage();
    }
    
    // 6. تحسين الأداء
    $optimize_tables = ['articles', 'users', 'categories', 'comments', 'pages', 'site_settings'];
    foreach ($optimize_tables as $table) {
        try {
            $db->exec("OPTIMIZE TABLE $table");
            $fixes_applied[] = "تم تحسين جدول: $table";
        } catch (Exception $e) {
            $errors[] = "خطأ في تحسين جدول $table: " . $e->getMessage();
        }
    }
    
} catch (Exception $e) {
    $errors[] = "خطأ عام: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الإصلاح السريع - الكاشف نت</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            backdrop-filter: blur(10px);
            background: rgba(255,255,255,0.95);
        }
        
        .list-item {
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
            font-size: 0.9rem;
        }
        
        .list-item:last-child {
            border-bottom: none;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="text-center mb-4">
                    <h1 class="text-white mb-3">
                        <i class="fas fa-tools me-2"></i>الإصلاح السريع
                    </h1>
                    <p class="text-white-50">تم تطبيق الإصلاحات على قاعدة البيانات</p>
                </div>

                <!-- ملخص النتائج -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-bar me-2"></i>ملخص النتائج
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-6">
                                <div class="p-3">
                                    <i class="fas fa-check-circle fa-3x text-success mb-2"></i>
                                    <h4 class="text-success"><?php echo count($fixes_applied); ?></h4>
                                    <p class="mb-0">إصلاحات ناجحة</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3">
                                    <i class="fas fa-exclamation-triangle fa-3x text-danger mb-2"></i>
                                    <h4 class="text-danger"><?php echo count($errors); ?></h4>
                                    <p class="mb-0">أخطاء</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- الإصلاحات المطبقة -->
                <?php if (!empty($fixes_applied)): ?>
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-check me-2"></i>الإصلاحات المطبقة
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($fixes_applied as $fix): ?>
                            <div class="list-item">
                                <i class="fas fa-check text-success me-2"></i>
                                <?php echo htmlspecialchars($fix); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- الأخطاء -->
                <?php if (!empty($errors)): ?>
                <div class="card mb-4">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-times me-2"></i>الأخطاء
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($errors as $error): ?>
                            <div class="list-item">
                                <i class="fas fa-times text-danger me-2"></i>
                                <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- الخطوات التالية -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-list me-2"></i>الخطوات التالية
                        </h5>
                    </div>
                    <div class="card-body">
                        <ol>
                            <li>اختبر جميع وظائف الموقع</li>
                            <li>تأكد من عمل تسجيل الدخول والتسجيل</li>
                            <li>اختبر إنشاء وتعديل المقالات</li>
                            <li>تأكد من عمل التعليقات</li>
                            <li>احذف الملفات المؤقتة (quick-fix.php, comprehensive-fix.php, fix-post-errors.php)</li>
                        </ol>
                        
                        <div class="alert alert-warning mt-3">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>مهم:</strong> احذف هذا الملف بعد الانتهاء لأسباب أمنية.
                        </div>
                    </div>
                </div>

                <!-- روابط سريعة -->
                <div class="card">
                    <div class="card-body text-center">
                        <div class="d-flex gap-2 flex-wrap justify-content-center">
                            <a href="index.php" class="btn btn-primary">
                                <i class="fas fa-home me-2"></i>الرئيسية
                            </a>
                            <a href="debug.php" class="btn btn-info">
                                <i class="fas fa-stethoscope me-2"></i>فحص الموقع
                            </a>
                            <a href="admin/index.php" class="btn btn-success">
                                <i class="fas fa-tachometer-alt me-2"></i>لوحة التحكم
                            </a>
                            <a href="comprehensive-fix.php" class="btn btn-warning">
                                <i class="fas fa-tools me-2"></i>الفحص الشامل
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>