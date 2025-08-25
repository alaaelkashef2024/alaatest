<?php
require_once 'config/config.php';

// التحقق من أن المستخدم مدير
if (!isLoggedIn() || !isAdmin()) {
    die('غير مسموح لك بالوصول لهذه الصفحة');
}

$database = new Database();
$db = $database->getConnection();

$success_messages = [];
$error_messages = [];

try {
    // إنشاء جدول الصلاحيات
    $query = "CREATE TABLE IF NOT EXISTS permissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) UNIQUE NOT NULL,
        display_name VARCHAR(100) NOT NULL,
        description TEXT,
        category VARCHAR(50) DEFAULT 'general',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $db->exec($query);
    $success_messages[] = "تم إنشاء جدول الصلاحيات";

    // إنشاء جدول صلاحيات المستخدمين
    $query = "CREATE TABLE IF NOT EXISTS user_permissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        permission_id INT NOT NULL,
        granted_by INT NOT NULL,
        granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
        FOREIGN KEY (granted_by) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_user_permission (user_id, permission_id)
    )";
    $db->exec($query);
    $success_messages[] = "تم إنشاء جدول صلاحيات المستخدمين";

    // إنشاء جدول سجل الأنشطة
    $query = "CREATE TABLE IF NOT EXISTS activity_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        action VARCHAR(100) NOT NULL,
        target_type VARCHAR(50),
        target_id INT,
        description TEXT,
        ip_address VARCHAR(45),
        user_agent TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $db->exec($query);
    $success_messages[] = "تم إنشاء جدول سجل الأنشطة";

    // إنشاء جدول الإشعارات
    $query = "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        type VARCHAR(50) DEFAULT 'info',
        is_read TINYINT DEFAULT 0,
        action_url VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $db->exec($query);
    $success_messages[] = "تم إنشاء جدول الإشعارات";

    // إنشاء جدول إحصائيات الموقع
    $query = "CREATE TABLE IF NOT EXISTS site_statistics (
        id INT AUTO_INCREMENT PRIMARY KEY,
        stat_date DATE NOT NULL,
        page_views INT DEFAULT 0,
        unique_visitors INT DEFAULT 0,
        new_users INT DEFAULT 0,
        new_articles INT DEFAULT 0,
        new_comments INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_date (stat_date)
    )";
    $db->exec($query);
    $success_messages[] = "تم إنشاء جدول إحصائيات الموقع";

    // إنشاء جدول جلسات المستخدمين
    $query = "CREATE TABLE IF NOT EXISTS user_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        session_id VARCHAR(255) NOT NULL,
        ip_address VARCHAR(45),
        user_agent TEXT,
        last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_session_id (session_id),
        INDEX idx_user_id (user_id)
    )";
    $db->exec($query);
    $success_messages[] = "تم إنشاء جدول جلسات المستخدمين";

    // إنشاء جدول محاولات تسجيل الدخول
    $query = "CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50),
        ip_address VARCHAR(45) NOT NULL,
        success TINYINT DEFAULT 0,
        attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_ip_address (ip_address),
        INDEX idx_username (username)
    )";
    $db->exec($query);
    $success_messages[] = "تم إنشاء جدول محاولات تسجيل الدخول";

    // إنشاء جدول ملفات المستخدمين الشخصية
    $query = "CREATE TABLE IF NOT EXISTS user_profiles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        bio TEXT,
        phone VARCHAR(20),
        address TEXT,
        birth_date DATE,
        gender ENUM('male', 'female') DEFAULT NULL,
        website VARCHAR(255),
        social_facebook VARCHAR(255),
        social_twitter VARCHAR(255),
        social_linkedin VARCHAR(255),
        preferences JSON,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $db->exec($query);
    $success_messages[] = "تم إنشاء جدول ملفات المستخدمين الشخصية";

    // إدراج الصلاحيات الافتراضية
    $permissions = [
        // صلاحيات المقالات
        ['articles.view', 'عرض المقالات', 'عرض قائمة المقالات', 'articles'],
        ['articles.create', 'إنشاء المقالات', 'إنشاء مقالات جديدة', 'articles'],
        ['articles.edit', 'تعديل المقالات', 'تعديل المقالات الموجودة', 'articles'],
        ['articles.delete', 'حذف المقالات', 'حذف المقالات', 'articles'],
        ['articles.publish', 'نشر المقالات', 'نشر وإلغاء نشر المقالات', 'articles'],
        ['articles.feature', 'تمييز المقالات', 'تمييز المقالات في الصفحة الرئيسية', 'articles'],

        // صلاحيات الصفحات
        ['pages.view', 'عرض الصفحات', 'عرض قائمة الصفحات', 'pages'],
        ['pages.create', 'إنشاء الصفحات', 'إنشاء صفحات جديدة', 'pages'],
        ['pages.edit', 'تعديل الصفحات', 'تعديل الصفحات الموجودة', 'pages'],
        ['pages.delete', 'حذف الصفحات', 'حذف الصفحات', 'pages'],

        // صلاحيات التعليقات
        ['comments.view', 'عرض التعليقات', 'عرض قائمة التعليقات', 'comments'],
        ['comments.moderate', 'إدارة التعليقات', 'الموافقة على التعليقات ورفضها', 'comments'],
        ['comments.delete', 'حذف التعليقات', 'حذف التعليقات', 'comments'],

        // صلاحيات التصنيفات
        ['categories.view', 'عرض التصنيفات', 'عرض قائمة التصنيفات', 'categories'],
        ['categories.create', 'إنشاء التصنيفات', 'إنشاء تصنيفات جديدة', 'categories'],
        ['categories.edit', 'تعديل التصنيفات', 'تعديل التصنيفات الموجودة', 'categories'],
        ['categories.delete', 'حذف التصنيفات', 'حذف التصنيفات', 'categories'],

        // صلاحيات المستخدمين
        ['users.view', 'عرض المستخدمين', 'عرض قائمة المستخدمين', 'users'],
        ['users.create', 'إنشاء المستخدمين', 'إنشاء مستخدمين جدد', 'users'],
        ['users.edit', 'تعديل المستخدمين', 'تعديل بيانات المستخدمين', 'users'],
        ['users.delete', 'حذف المستخدمين', 'حذف المستخدمين', 'users'],
        ['users.permissions', 'إدارة الصلاحيات', 'منح وإلغاء صلاحيات المستخدمين', 'users'],
        ['users.sessions', 'إدارة الجلسات', 'عرض وإنهاء جلسات المستخدمين', 'users'],
        ['users.profiles', 'إدارة الملفات الشخصية', 'عرض وتعديل الملفات الشخصية', 'users'],
        ['users.login_attempts', 'عرض محاولات الدخول', 'مراقبة محاولات تسجيل الدخول', 'users'],
        ['users.bulk_actions', 'العمليات المجمعة', 'تنفيذ عمليات على عدة مستخدمين', 'users'],
        ['users.export', 'تصدير البيانات', 'تصدير بيانات المستخدمين', 'users'],

        // صلاحيات الإعدادات
        ['settings.view', 'عرض الإعدادات', 'عرض إعدادات الموقع', 'settings'],
        ['settings.edit', 'تعديل الإعدادات', 'تعديل إعدادات الموقع', 'settings'],

        // صلاحيات الإحصائيات
        ['statistics.view', 'عرض الإحصائيات', 'عرض إحصائيات الموقع', 'statistics'],

        // صلاحيات النظام
        ['system.backup', 'النسخ الاحتياطي', 'إنشاء نسخ احتياطية', 'system'],
        ['system.maintenance', 'وضع الصيانة', 'تفعيل وإلغاء وضع الصيانة', 'system'],
        ['system.logs', 'عرض السجلات', 'عرض سجلات النظام', 'system']
    ];

    $insert_query = "INSERT IGNORE INTO permissions (name, display_name, description, category) VALUES (?, ?, ?, ?)";
    $stmt = $db->prepare($insert_query);
    
    foreach ($permissions as $permission) {
        $stmt->execute($permission);
    }
    $success_messages[] = "تم إدراج الصلاحيات الافتراضية";

    // منح جميع الصلاحيات للمدير الحالي
    $grant_query = "INSERT IGNORE INTO user_permissions (user_id, permission_id, granted_by)
                    SELECT ?, id, ? FROM permissions";
    $stmt = $db->prepare($grant_query);
    $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
    $success_messages[] = "تم منح جميع الصلاحيات للمدير الحالي";

    // إنشاء إشعار ترحيبي
    $notification_query = "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)";
    $stmt = $db->prepare($notification_query);
    $stmt->execute([
        $_SESSION['user_id'],
        'مرحباً بك في النظام المحدث!',
        'تم تحديث النظام بنجاح وإضافة ميزات جديدة مثل نظام الصلاحيات المتقدم وسجل الأنشطة والإحصائيات.',
        'success'
    ]);
    $success_messages[] = "تم إنشاء إشعار ترحيبي";

} catch (Exception $e) {
    $error_messages[] = "خطأ: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تحديث قاعدة البيانات</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">
                            <i class="fas fa-database me-2"></i>تحديث قاعدة البيانات
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($success_messages)): ?>
                            <div class="alert alert-success">
                                <h5><i class="fas fa-check-circle me-2"></i>تم التحديث بنجاح!</h5>
                                <ul class="mb-0">
                                    <?php foreach ($success_messages as $message): ?>
                                        <li><?php echo $message; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($error_messages)): ?>
                            <div class="alert alert-danger">
                                <h5><i class="fas fa-exclamation-triangle me-2"></i>حدثت أخطاء!</h5>
                                <ul class="mb-0">
                                    <?php foreach ($error_messages as $message): ?>
                                        <li><?php echo $message; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <div class="mt-4">
                            <h5>الميزات الجديدة المضافة:</h5>
                            <ul>
                                <li><strong>نظام الصلاحيات المتقدم:</strong> إدارة دقيقة لصلاحيات المستخدمين</li>
                                <li><strong>سجل الأنشطة:</strong> تتبع جميع العمليات في النظام</li>
                                <li><strong>نظام الإشعارات:</strong> إشعارات فورية للمستخدمين</li>
                                <li><strong>الإحصائيات المتقدمة:</strong> تقارير مفصلة عن أداء الموقع</li>
                                <li><strong>واجهة محسنة:</strong> تصميم أكثر حداثة وسهولة في الاستخدام</li>
                            </ul>
                        </div>

                        <div class="text-center mt-4">
                            <a href="admin/" class="btn btn-primary btn-lg">
                                <i class="fas fa-tachometer-alt me-2"></i>الذهاب إلى لوحة التحكم
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>