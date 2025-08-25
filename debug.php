<?php
require_once 'config/config.php';

// التحقق من الاتصال بقاعدة البيانات
try {
    $database = new Database();
    $db = $database->getConnection();
    $db_status = "✅ متصل بقاعدة البيانات";
} catch (Exception $e) {
    $db_status = "❌ خطأ في الاتصال: " . $e->getMessage();
}

// جلب إعدادات الموقع
try {
    $query_settings = "SELECT setting_key, setting_value FROM site_settings";
    $stmt_settings = $db->prepare($query_settings);
    $stmt_settings->execute();
    $settings = [];
    while ($row = $stmt_settings->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    $settings_status = "✅ تم تحميل " . count($settings) . " إعداد";
} catch (Exception $e) {
    $settings_status = "❌ خطأ في تحميل الإعدادات: " . $e->getMessage();
    $settings = [];
}

// التحقق من الجداول
$tables_to_check = ['users', 'articles', 'categories', 'comments', 'pages', 'site_settings'];
$tables_status = [];

foreach ($tables_to_check as $table) {
    try {
        $query = "SELECT COUNT(*) FROM $table";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $count = $stmt->fetchColumn();
        $tables_status[$table] = "✅ $count سجل";
    } catch (Exception $e) {
        $tables_status[$table] = "❌ خطأ: " . $e->getMessage();
    }
}

// التحقق من الملفات المهمة
$files_to_check = [
    'config/config.php' => 'ملف التكوين',
    'includes/header.php' => 'الهيدر',
    'includes/footer.php' => 'الفوتر',
    'assets/css/responsive.css' => 'ملف CSS المتجاوب',
    'assets/js/main.js' => 'ملف JavaScript الرئيسي',
    'manifest.json' => 'ملف PWA',
    'sw.js' => 'Service Worker',
    '.htaccess' => 'ملف Apache'
];

$files_status = [];
foreach ($files_to_check as $file => $description) {
    if (file_exists($file)) {
        $size = filesize($file);
        $files_status[$file] = "✅ موجود (" . number_format($size) . " بايت)";
    } else {
        $files_status[$file] = "❌ غير موجود";
    }
}

// معلومات الخادم
$server_info = [
    'PHP Version' => phpversion(),
    'Server Software' => $_SERVER['SERVER_SOFTWARE'] ?? 'غير محدد',
    'Document Root' => $_SERVER['DOCUMENT_ROOT'] ?? 'غير محدد',
    'HTTP Host' => $_SERVER['HTTP_HOST'] ?? 'غير محدد',
    'Request URI' => $_SERVER['REQUEST_URI'] ?? 'غير محدد',
    'User Agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'غير محدد'
];

// إعداد متغيرات الصفحة
$page_title = 'تشخيص الموقع - ' . ($settings['site_name'] ?? 'الكاشف نت');
$page_description = 'صفحة تشخيص لفحص حالة الموقع والتأكد من عمل جميع المكونات';
$page_keywords = 'تشخيص, اختبار, debug';
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="assets/css/responsive.css" rel="stylesheet">
    <style>
        .debug-section {
            margin-bottom: 2rem;
        }
        .status-ok {
            color: #28a745;
        }
        .status-error {
            color: #dc3545;
        }
        .code-block {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 0.375rem;
            padding: 1rem;
            font-family: 'Courier New', monospace;
            font-size: 0.875rem;
            white-space: pre-wrap;
            word-break: break-all;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row">
            <div class="col-12">
                <div class="text-center mb-5">
                    <h1 class="display-4 fw-bold mb-3">
                        <i class="fas fa-stethoscope me-3"></i>تشخيص الموقع
                    </h1>
                    <p class="lead">فحص شامل لحالة الموقع والتأكد من عمل جميع المكونات</p>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        هذه الصفحة للمطورين فقط - يجب حذفها في الإنتاج
                    </div>
                </div>

                <!-- حالة قاعدة البيانات -->
                <div class="debug-section">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="h5 mb-0">
                                <i class="fas fa-database me-2"></i>قاعدة البيانات
                            </h3>
                        </div>
                        <div class="card-body">
                            <p><strong>حالة الاتصال:</strong> <?php echo $db_status; ?></p>
                            <p><strong>الإعدادات:</strong> <?php echo $settings_status; ?></p>
                            
                            <h6>الجداول:</h6>
                            <div class="row">
                                <?php foreach ($tables_status as $table => $status): ?>
                                    <div class="col-md-4 mb-2">
                                        <strong><?php echo $table; ?>:</strong> <?php echo $status; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- حالة الملفات -->
                <div class="debug-section">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="h5 mb-0">
                                <i class="fas fa-file-code me-2"></i>الملفات المهمة
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($files_status as $file => $status): ?>
                                    <div class="col-md-6 mb-2">
                                        <strong><?php echo $file; ?>:</strong> <?php echo $status; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- معلومات الخادم -->
                <div class="debug-section">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="h5 mb-0">
                                <i class="fas fa-server me-2"></i>معلومات الخادم
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($server_info as $key => $value): ?>
                                    <div class="col-md-6 mb-2">
                                        <strong><?php echo $key; ?>:</strong> 
                                        <span class="text-muted"><?php echo htmlspecialchars($value); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- اختبار الـ Navbar -->
                <div class="debug-section">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="h5 mb-0">
                                <i class="fas fa-bars me-2"></i>اختبار القائمة (Navbar)
                            </h3>
                        </div>
                        <div class="card-body">
                            <p>اختبر القائمة المتجاوبة على أحجام شاشة مختلفة:</p>
                            <div class="d-flex gap-2 flex-wrap">
                                <button class="btn btn-outline-primary btn-sm" onclick="resizeWindow(320, 568)">
                                    <i class="fas fa-mobile-alt me-1"></i>iPhone SE
                                </button>
                                <button class="btn btn-outline-primary btn-sm" onclick="resizeWindow(375, 667)">
                                    <i class="fas fa-mobile-alt me-1"></i>iPhone 8
                                </button>
                                <button class="btn btn-outline-primary btn-sm" onclick="resizeWindow(768, 1024)">
                                    <i class="fas fa-tablet-alt me-1"></i>iPad
                                </button>
                                <button class="btn btn-outline-primary btn-sm" onclick="resizeWindow(1024, 768)">
                                    <i class="fas fa-laptop me-1"></i>Laptop
                                </button>
                                <button class="btn btn-outline-primary btn-sm" onclick="resizeWindow(1920, 1080)">
                                    <i class="fas fa-desktop me-1"></i>Desktop
                                </button>
                            </div>
                            
                            <div class="mt-3">
                                <p><strong>العرض الحالي:</strong> <span id="currentWidth"></span>px</p>
                                <p><strong>حالة القائمة:</strong> <span id="navbarState"></span></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- إعدادات الموقع -->
                <?php if (!empty($settings)): ?>
                <div class="debug-section">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="h5 mb-0">
                                <i class="fas fa-cog me-2"></i>إعدادات الموقع
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="code-block">
<?php foreach ($settings as $key => $value): ?>
<?php echo htmlspecialchars($key); ?>: <?php echo htmlspecialchars($value); ?>
<?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- روابط مفيدة -->
                <div class="debug-section">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="h5 mb-0">
                                <i class="fas fa-link me-2"></i>روابط مفيدة
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="d-flex gap-2 flex-wrap">
                                <a href="index.php" class="btn btn-primary">الرئيسية</a>
                                <a href="test-navbar.php" class="btn btn-info">اختبار القائمة</a>
                                <a href="articles.php" class="btn btn-success">المقالات</a>
                                <a href="search.php" class="btn btn-warning">البحث</a>
                                <a href="contact.php" class="btn btn-secondary">اتصل بنا</a>
                                <a href="sitemap.php" class="btn btn-dark">خريطة الموقع</a>
                                <?php if (isLoggedIn() && isModerator()): ?>
                                    <a href="clear-activities.php" class="btn btn-danger">
                                        <i class="fas fa-trash-alt me-1"></i>حذف الأنشطة
                                    </a>
                                    <a href="admin/activity-manager.php" class="btn btn-outline-danger">
                                        <i class="fas fa-cog me-1"></i>إدارة الأنشطة
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateScreenInfo() {
            const width = window.innerWidth;
            document.getElementById('currentWidth').textContent = width;
            
            const navbarToggler = document.querySelector('.navbar-toggler');
            const isVisible = navbarToggler && window.getComputedStyle(navbarToggler).display !== 'none';
            document.getElementById('navbarState').textContent = isVisible ? 'قائمة محمولة' : 'قائمة سطح المكتب';
        }

        function resizeWindow(width, height) {
            if (window.resizeTo) {
                window.resizeTo(width, height);
                setTimeout(updateScreenInfo, 100);
            } else {
                alert('لا يمكن تغيير حجم النافذة في هذا المتصفح');
            }
        }

        document.addEventListener('DOMContentLoaded', updateScreenInfo);
        window.addEventListener('resize', updateScreenInfo);
    </script>
</body>
</html>