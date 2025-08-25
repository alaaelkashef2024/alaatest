<?php
// فحص نهائي شامل لجميع ملفات الموقع
// يجب حذف هذا الملف بعد الانتهاء

set_time_limit(600);
ini_set('memory_limit', '512M');

class FinalChecker {
    private $rootDir;
    private $issues = [];
    private $fixes = [];
    private $warnings = [];
    
    public function __construct($rootDir) {
        $this->rootDir = $rootDir;
    }
    
    public function runFinalCheck() {
        echo "<h3>بدء الفحص النهائي الشامل...</h3>";
        
        $this->checkPHPFiles();
        $this->checkDatabaseConnection();
        $this->checkRequiredFiles();
        $this->checkSecurity();
        $this->checkPerformance();
        $this->generateReport();
        
        return [
            'issues' => $this->issues,
            'fixes' => $this->fixes,
            'warnings' => $this->warnings
        ];
    }
    
    private function checkPHPFiles() {
        echo "<p>فحص ملفات PHP...</p>";
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->rootDir)
        );
        
        $php_files = 0;
        $errors = 0;
        
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $filepath = $file->getPathname();
                
                // تجاهل هذا الملف
                if (basename($filepath) === 'final-check.php') continue;
                
                $php_files++;
                
                // فحص الصيغة
                $output = [];
                $return_var = 0;
                exec("php -l \"$filepath\" 2>&1", $output, $return_var);
                
                if ($return_var !== 0) {
                    $this->issues[] = "خطأ في الصيغة: " . basename($filepath) . " - " . implode(' ', $output);
                    $errors++;
                } else {
                    // فحص المحتوى للمشاكل الشائعة
                    $content = file_get_contents($filepath);
                    
                    // فحص أخطاء array keys
                    if (preg_match('/isset\(\$_(POST|GET|REQUEST)\[.*\]\s*\?\?\s*[\'"]/', $content)) {
                        $this->warnings[] = "نمط isset() خاطئ في: " . basename($filepath);
                    }
                    
                    // فحص استخدام $_POST مباشرة بدون فحص
                    if (preg_match('/\$_(POST|GET|REQUEST)\[[\'"][^\'"]+[\'"]]\s*(?!\?\?)(?!\s*\?\?)/', $content)) {
                        $this->warnings[] = "استخدام متغيرات عامة بدون فحص في: " . basename($filepath);
                    }
                    
                    // فحص وجود session_start() في ملفات config
                    if (strpos($filepath, 'config') !== false && strpos($content, 'session_start()') !== false) {
                        $this->fixes[] = "session_start() موجود في: " . basename($filepath);
                    }
                }
            }
        }
        
        $this->fixes[] = "تم فحص $php_files ملف PHP، وجد $errors خطأ";
    }
    
    private function checkDatabaseConnection() {
        echo "<p>فحص قاعدة البيانات...</p>";
        
        try {
            require_once $this->rootDir . '/config/config.php';
            $database = new Database();
            $db = $database->getConnection();
            
            if ($db) {
                $this->fixes[] = "اتصال قاعدة البيانات يعمل بشكل صحيح";
                
                // فحص الجداول الأساسية
                $required_tables = [
                    'users' => 'جدول المستخدمين',
                    'articles' => 'جدول المقالات',
                    'categories' => 'جدول التصنيفات',
                    'comments' => 'جدول التعليقات',
                    'pages' => 'جدول الصفحات',
                    'site_settings' => 'جدول إعدادات الموقع',
                    'activity_logs' => 'جدول سجل الأنشطة',
                    'notifications' => 'جدول الإشعارات',
                    'contact_messages' => 'جدول رسائل الاتصال'
                ];
                
                foreach ($required_tables as $table => $description) {
                    $query = "SHOW TABLES LIKE '$table'";
                    $stmt = $db->prepare($query);
                    $stmt->execute();
                    
                    if ($stmt->rowCount() > 0) {
                        // فحص عدد السجلات
                        $count_query = "SELECT COUNT(*) FROM $table";
                        $count_stmt = $db->prepare($count_query);
                        $count_stmt->execute();
                        $count = $count_stmt->fetchColumn();
                        
                        $this->fixes[] = "$description موجود ($count سجل)";
                    } else {
                        $this->issues[] = "$description غير موجود";
                    }
                }
                
                // فحص المدير الافتراضي
                $admin_query = "SELECT COUNT(*) FROM users WHERE role = 1";
                $admin_stmt = $db->prepare($admin_query);
                $admin_stmt->execute();
                $admin_count = $admin_stmt->fetchColumn();
                
                if ($admin_count > 0) {
                    $this->fixes[] = "يوجد $admin_count مدير في النظام";
                } else {
                    $this->issues[] = "لا يوجد مدير في النظام - يجب إنشاء حساب مدير";
                }
                
            } else {
                $this->issues[] = "فشل في الاتصال بقاعدة البيانات";
            }
        } catch (Exception $e) {
            $this->issues[] = "خطأ في قاعدة البيانات: " . $e->getMessage();
        }
    }
    
    private function checkRequiredFiles() {
        echo "<p>فحص الملفات المطلوبة...</p>";
        
        $required_files = [
            '.htaccess' => 'ملف إعدادات Apache',
            'config/config.php' => 'ملف الإعدادات الرئيسي',
            'config/database.php' => 'ملف قاعدة البيانات',
            'includes/header.php' => 'ملف الهيدر',
            'includes/footer.php' => 'ملف الفوتر',
            'index.php' => 'الصفحة الرئيسية',
            'login.php' => 'صفحة تسجيل الدخول',
            'register.php' => 'صفحة التسجيل',
            'profile.php' => 'صفحة الملف الشخصي',
            'contact.php' => 'صفحة الاتصال',
            'search.php' => 'صفحة البحث',
            'articles.php' => 'صفحة المقالات',
            'article.php' => 'صفحة المقال',
            'admin/index.php' => 'لوحة التحكم'
        ];
        
        foreach ($required_files as $file => $description) {
            $filepath = $this->rootDir . '/' . $file;
            if (file_exists($filepath)) {
                $size = filesize($filepath);
                $this->fixes[] = "$description موجود (" . number_format($size) . " بايت)";
            } else {
                $this->issues[] = "$description غير موجود: $file";
            }
        }
        
        // فحص المجلدات المطلوبة
        $required_dirs = [
            'config' => 'مجلد الإعدادات',
            'includes' => 'مجلد الملفات المشتركة',
            'admin' => 'مجلد الإدارة',
            'uploads' => 'مجلد الرفع',
            'assets' => 'مجلد الأصول'
        ];
        
        foreach ($required_dirs as $dir => $description) {
            $dirpath = $this->rootDir . '/' . $dir;
            if (is_dir($dirpath)) {
                $files_count = count(glob($dirpath . '/*'));
                $this->fixes[] = "$description موجود ($files_count ملف)";
            } else {
                $this->warnings[] = "$description غير موجود: $dir";
            }
        }
    }
    
    private function checkSecurity() {
        echo "<p>فحص الأمان...</p>";
        
        // فحص ملف .htaccess
        $htaccess_path = $this->rootDir . '/.htaccess';
        if (file_exists($htaccess_path)) {
            $htaccess_content = file_get_contents($htaccess_path);
            
            $security_checks = [
                'RewriteEngine On' => 'إعادة الكتابة مفعلة',
                'X-XSS-Protection' => 'حماية XSS مفعلة',
                'X-Content-Type-Options' => 'حماية MIME مفعلة',
                'X-Frame-Options' => 'حماية Clickjacking مفعلة'
            ];
            
            foreach ($security_checks as $check => $description) {
                if (strpos($htaccess_content, $check) !== false) {
                    $this->fixes[] = $description;
                } else {
                    $this->warnings[] = "$description غير مفعلة";
                }
            }
        } else {
            $this->issues[] = "ملف .htaccess غير موجود";
        }
        
        // فحص إعدادات PHP الأمنية
        $php_settings = [
            'display_errors' => ['Off', 'إخفاء أخطاء PHP'],
            'expose_php' => ['Off', 'إخفاء معلومات PHP'],
            'session.cookie_httponly' => ['1', 'حماية ملفات تعريف الارتباط']
        ];
        
        foreach ($php_settings as $setting => $info) {
            $current_value = ini_get($setting);
            if ($current_value == $info[0]) {
                $this->fixes[] = $info[1] . " مفعل";
            } else {
                $this->warnings[] = $info[1] . " غير مفعل (القيمة الحالية: $current_value)";
            }
        }
    }
    
    private function checkPerformance() {
        echo "<p>فحص الأداء...</p>";
        
        // فحص حجم الملفات
        $large_files = [];
        $total_size = 0;
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->rootDir)
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $size = $file->getSize();
                $total_size += $size;
                
                if ($size > 1024 * 1024) { // أكبر من 1 ميجا
                    $large_files[] = [
                        'file' => $file->getFilename(),
                        'size' => number_format($size / 1024 / 1024, 2) . ' MB'
                    ];
                }
            }
        }
        
        $this->fixes[] = "حجم الموقع الإجمالي: " . number_format($total_size / 1024 / 1024, 2) . " MB";
        
        if (!empty($large_files)) {
            foreach ($large_files as $file) {
                $this->warnings[] = "ملف كبير: {$file['file']} ({$file['size']})";
            }
        }
        
        // فحص إعدادات PHP للأداء
        $memory_limit = ini_get('memory_limit');
        $max_execution_time = ini_get('max_execution_time');
        $upload_max_filesize = ini_get('upload_max_filesize');
        
        $this->fixes[] = "حد الذاكرة: $memory_limit";
        $this->fixes[] = "وقت التنفيذ الأقصى: $max_execution_time ثانية";
        $this->fixes[] = "حد رفع الملفات: $upload_max_filesize";
    }
    
    private function generateReport() {
        echo "<p>إنشاء التقرير النهائي...</p>";
        
        $total_issues = count($this->issues);
        $total_fixes = count($this->fixes);
        $total_warnings = count($this->warnings);
        
        if ($total_issues == 0 && $total_warnings <= 5) {
            $this->fixes[] = "✅ الموقع جاهز للاستخدام!";
        } elseif ($total_issues <= 2) {
            $this->warnings[] = "⚠️ الموقع يحتاج إلى بعض التحسينات";
        } else {
            $this->issues[] = "❌ الموقع يحتاج إلى إصلاحات مهمة";
        }
    }
}

// تشغيل الفحص
$checker = new FinalChecker(__DIR__);
$results = $checker->runFinalCheck();

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الفحص النهائي الشامل - الكاشف نت</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .container {
            padding-top: 2rem;
            padding-bottom: 2rem;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            backdrop-filter: blur(10px);
            background: rgba(255,255,255,0.95);
            margin-bottom: 1.5rem;
        }
        
        .status-card {
            text-align: center;
            padding: 2rem;
        }
        
        .status-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        
        .list-item {
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
            font-size: 0.9rem;
        }
        
        .list-item:last-child {
            border-bottom: none;
        }
        
        .progress-ring {
            width: 120px;
            height: 120px;
            margin: 0 auto 1rem;
        }
        
        .progress-ring circle {
            fill: transparent;
            stroke-width: 8;
            stroke-linecap: round;
        }
        
        .progress-ring .background {
            stroke: #e9ecef;
        }
        
        .progress-ring .progress {
            stroke: #28a745;
            stroke-dasharray: 283;
            stroke-dashoffset: 283;
            transform: rotate(-90deg);
            transform-origin: 50% 50%;
            animation: progress 2s ease-in-out forwards;
        }
        
        @keyframes progress {
            to {
                stroke-dashoffset: <?php 
                    $total = count($results['issues']) + count($results['fixes']) + count($results['warnings']);
                    $success_rate = $total > 0 ? (count($results['fixes']) / $total) : 1;
                    echo 283 - (283 * $success_rate);
                ?>;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <!-- العنوان الرئيسي -->
                <div class="text-center mb-4">
                    <h1 class="text-white mb-3">
                        <i class="fas fa-clipboard-check me-2"></i>
                        الفحص النهائي الشامل
                    </h1>
                    <p class="text-white-50">تقرير شامل عن حالة الموقع وجاهزيته للاستخدام</p>
                </div>

                <!-- حالة الموقع العامة -->
                <div class="card">
                    <div class="card-body status-card">
                        <?php
                        $total_issues = count($results['issues']);
                        $total_fixes = count($results['fixes']);
                        $total_warnings = count($results['warnings']);
                        $total = $total_issues + $total_fixes + $total_warnings;
                        $success_rate = $total > 0 ? ($total_fixes / $total) * 100 : 100;
                        
                        if ($total_issues == 0 && $total_warnings <= 5):
                        ?>
                            <div class="status-icon text-success">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <h2 class="text-success">الموقع جاهز للاستخدام!</h2>
                            <p class="text-muted">جميع الفحوصات تمت بنجاح والموقع يعمل بشكل مثالي</p>
                        <?php elseif ($total_issues <= 2): ?>
                            <div class="status-icon text-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <h2 class="text-warning">الموقع يحتاج تحسينات بسيطة</h2>
                            <p class="text-muted">الموقع يعمل لكن يمكن تحسينه أكثر</p>
                        <?php else: ?>
                            <div class="status-icon text-danger">
                                <i class="fas fa-times-circle"></i>
                            </div>
                            <h2 class="text-danger">الموقع يحتاج إصلاحات مهمة</h2>
                            <p class="text-muted">يجب إصلاح المشاكل قبل تشغيل الموقع</p>
                        <?php endif; ?>
                        
                        <!-- دائرة التقدم -->
                        <svg class="progress-ring">
                            <circle class="background" cx="60" cy="60" r="45"></circle>
                            <circle class="progress" cx="60" cy="60" r="45"></circle>
                        </svg>
                        <h3><?php echo round($success_rate, 1); ?>%</h3>
                        <p class="text-muted">معدل النجاح الإجمالي</p>
                    </div>
                </div>

                <!-- ملخص النتائج -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-bar me-2"></i>ملخص النتائج
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-4">
                                <div class="p-3">
                                    <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                    <h4 class="text-success"><?php echo $total_fixes; ?></h4>
                                    <p class="mb-0">عناصر سليمة</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3">
                                    <i class="fas fa-exclamation-triangle fa-2x text-warning mb-2"></i>
                                    <h4 class="text-warning"><?php echo $total_warnings; ?></h4>
                                    <p class="mb-0">تحذيرات</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3">
                                    <i class="fas fa-times-circle fa-2x text-danger mb-2"></i>
                                    <h4 class="text-danger"><?php echo $total_issues; ?></h4>
                                    <p class="mb-0">مشاكل</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- العناصر السليمة -->
                <?php if (!empty($results['fixes'])): ?>
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-check me-2"></i>العناصر السليمة
                            <span class="badge bg-light text-success ms-2"><?php echo count($results['fixes']); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($results['fixes'] as $fix): ?>
                            <div class="list-item">
                                <i class="fas fa-check text-success me-2"></i>
                                <?php echo htmlspecialchars($fix); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- التحذيرات -->
                <?php if (!empty($results['warnings'])): ?>
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>التحذيرات
                            <span class="badge bg-dark ms-2"><?php echo count($results['warnings']); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($results['warnings'] as $warning): ?>
                            <div class="list-item">
                                <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                                <?php echo htmlspecialchars($warning); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- المشاكل -->
                <?php if (!empty($results['issues'])): ?>
                <div class="card">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-times me-2"></i>المشاكل التي تحتاج إصلاح
                            <span class="badge bg-light text-danger ms-2"><?php echo count($results['issues']); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($results['issues'] as $issue): ?>
                            <div class="list-item">
                                <i class="fas fa-times text-danger me-2"></i>
                                <?php echo htmlspecialchars($issue); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- التوصيات النهائية -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-lightbulb me-2"></i>التوصيات النهائية
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if ($total_issues == 0): ?>
                            <div class="alert alert-success">
                                <h6><i class="fas fa-thumbs-up me-2"></i>ممتاز!</h6>
                                <ul class="mb-0">
                                    <li>الموقع جاهز للاستخدام</li>
                                    <li>يمكنك البدء في إضافة المحتوى</li>
                                    <li>احذف ملفات الاختبار والإصلاح</li>
                                    <li>قم بعمل نسخة احتياطية من قاعدة البيانات</li>
                                </ul>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <h6><i class="fas fa-tools me-2"></i>خطوات الإصلاح:</h6>
                                <ol class="mb-0">
                                    <li>أصلح المشاكل المذكورة أعلاه</li>
                                    <li>شغل quick-fix.php لإصلاح قاعدة البيانات</li>
                                    <li>أعد تشغيل هذا الفحص</li>
                                    <li>اختبر جميع وظائف الموقع</li>
                                </ol>
                            </div>
                        <?php endif; ?>
                        
                        <div class="alert alert-info mt-3">
                            <h6><i class="fas fa-trash me-2"></i>ملفات يجب حذفها:</h6>
                            <ul class="mb-0">
                                <li>final-check.php (هذا الملف)</li>
                                <li>comprehensive-fix.php</li>
                                <li>quick-fix.php</li>
                                <li>fix-post-errors.php</li>
                                <li>debug.php (اختياري)</li>
                                <li>test-navbar.php (اختياري)</li>
                            </ul>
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
                            <a href="admin/index.php" class="btn btn-success">
                                <i class="fas fa-tachometer-alt me-2"></i>لوحة التحكم
                            </a>
                            <a href="quick-fix.php" class="btn btn-warning">
                                <i class="fas fa-tools me-2"></i>الإصلاح السريع
                            </a>
                            <button onclick="location.reload()" class="btn btn-outline-primary">
                                <i class="fas fa-redo me-2"></i>إعادة الفحص
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>