<?php
// سكريپت شامل لفحص وإصلاح جميع مشاكل الموقع
// يجب حذف هذا الملف بعد الانتهاء من الاستخدام

set_time_limit(600); // 10 دقائق
ini_set('memory_limit', '512M');

class ComprehensiveFixer {
    private $rootDir;
    private $issues = [];
    private $fixes = [];
    private $errors = [];
    
    public function __construct($rootDir) {
        $this->rootDir = $rootDir;
    }
    
    public function runAllChecks() {
        echo "<h3>بدء الفحص الشامل...</h3>";
        
        $this->checkPHPSyntax();
        $this->fixArrayKeyIssues();
        $this->checkDatabaseConnection();
        $this->checkRequiredFiles();
        $this->checkPermissions();
        $this->optimizeCode();
        
        return [
            'issues' => $this->issues,
            'fixes' => $this->fixes,
            'errors' => $this->errors
        ];
    }
    
    // فحص صحة PHP Syntax
    private function checkPHPSyntax() {
        echo "<p>فحص صحة PHP Syntax...</p>";
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->rootDir)
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $filepath = $file->getPathname();
                
                // تجاهل هذا الملف
                if (basename($filepath) === 'comprehensive-fix.php') continue;
                
                $output = [];
                $return_var = 0;
                exec("php -l \"$filepath\" 2>&1", $output, $return_var);
                
                if ($return_var !== 0) {
                    $this->issues[] = "خطأ في الصيغة: $filepath - " . implode(' ', $output);
                }
            }
        }
    }
    
    // إصلاح مشاكل array keys
    private function fixArrayKeyIssues() {
        echo "<p>إصلاح مشاكل array keys...</p>";
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->rootDir)
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $filepath = $file->getPathname();
                
                if (basename($filepath) === 'comprehensive-fix.php') continue;
                
                try {
                    $content = file_get_contents($filepath);
                    $original_content = $content;
                    
                    // إصلاح الأنماط الخاطئة
                    $patterns = [
                        // isset($_POST['key']) -> isset($_POST['key'])
                        '/isset\(\$_(POST|GET|REQUEST)\[([\'"][^\'\"]+[\'"])\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\)/' => 'isset($_$1[$2])',
                        
                        // $_POST['key'] ?? '' في value attributes
                        '/value="[^"]*\?\s*htmlspecialchars\(\$_(POST|GET|REQUEST)\[([\'"][^\'\"]+[\'"])\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\)[^"]*"/' => 'value="<?php echo htmlspecialchars($_$1[$2] ?? \'\'); ?>"',
                        
                        // إصلاح isset($_GET['id']) patterns
                        '/isset\(\$_GET\[([\'"][^\'\"]+[\'"])\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\)\s*\?\s*\(int\)\$_GET\[\1\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\s*:\s*0/' => 'isset($_GET[$1]) ? (int)($_GET[$1] ?? 0) : 0',
                    ];
                    
                    $changes_made = false;
                    foreach ($patterns as $pattern => $replacement) {
                        $new_content = preg_replace($pattern, $replacement, $content);
                        if ($new_content !== $content && $new_content !== null) {
                            $content = $new_content;
                            $changes_made = true;
                        }
                    }
                    
                    if ($changes_made) {
                        if (file_put_contents($filepath, $content)) {
                            $this->fixes[] = "تم إصلاح: $filepath";
                        } else {
                            $this->errors[] = "فشل في حفظ: $filepath";
                        }
                    }
                    
                } catch (Exception $e) {
                    $this->errors[] = "خطأ في معالجة $filepath: " . $e->getMessage();
                }
            }
        }
    }
    
    // فحص اتصال قاعدة البيانات
    private function checkDatabaseConnection() {
        echo "<p>فحص اتصال قاعدة البيانات...</p>";
        
        try {
            require_once $this->rootDir . '/config/config.php';
            $database = new Database();
            $db = $database->getConnection();
            
            if ($db) {
                $this->fixes[] = "اتصال قاعدة البيانات يعمل بشكل صحيح";
                
                // فحص الجداول المطلوبة
                $required_tables = [
                    'users', 'articles', 'categories', 'comments', 
                    'pages', 'site_settings', 'activity_logs', 
                    'notifications', 'contact_messages'
                ];
                
                foreach ($required_tables as $table) {
                    $query = "SHOW TABLES LIKE '$table'";
                    $stmt = $db->prepare($query);
                    $stmt->execute();
                    
                    if ($stmt->rowCount() == 0) {
                        $this->issues[] = "الجدول المطلوب غير موجود: $table";
                    }
                }
                
            } else {
                $this->issues[] = "فشل في الاتصال بقاعدة البيانات";
            }
        } catch (Exception $e) {
            $this->issues[] = "خطأ في قاعدة البيانات: " . $e->getMessage();
        }
    }
    
    // فحص الملفات المطلوبة
    private function checkRequiredFiles() {
        echo "<p>فحص الملفات المطلوبة...</p>";
        
        $required_files = [
            'config/config.php',
            'config/database.php',
            'includes/header.php',
            'includes/footer.php',
            'index.php',
            'login.php',
            'register.php',
            '.htaccess'
        ];
        
        foreach ($required_files as $file) {
            $filepath = $this->rootDir . '/' . $file;
            if (!file_exists($filepath)) {
                $this->issues[] = "الملف المطلوب غير موجود: $file";
            } else {
                $this->fixes[] = "الملف موجود: $file";
            }
        }
    }
    
    // فحص الصلاحيات
    private function checkPermissions() {
        echo "<p>فحص صلاحيات الملفات...</p>";
        
        $writable_dirs = ['uploads', 'logs', 'cache'];
        
        foreach ($writable_dirs as $dir) {
            $dirpath = $this->rootDir . '/' . $dir;
            if (!is_dir($dirpath)) {
                if (mkdir($dirpath, 0755, true)) {
                    $this->fixes[] = "تم إنشاء المجلد: $dir";
                } else {
                    $this->issues[] = "فشل في إنشاء المجلد: $dir";
                }
            } elseif (!is_writable($dirpath)) {
                $this->issues[] = "المجلد غير قابل للكتابة: $dir";
            } else {
                $this->fixes[] = "المجلد قابل للكتابة: $dir";
            }
        }
    }
    
    // تحسين الكود
    private function optimizeCode() {
        echo "<p>تحسين الكود...</p>";
        
        // إضافة security headers في .htaccess إذا لم تكن موجودة
        $htaccess_path = $this->rootDir . '/.htaccess';
        if (file_exists($htaccess_path)) {
            $htaccess_content = file_get_contents($htaccess_path);
            
            $security_headers = [
                'Header always set X-Content-Type-Options nosniff',
                'Header always set X-Frame-Options DENY',
                'Header always set X-XSS-Protection "1; mode=block"'
            ];
            
            $added_headers = false;
            foreach ($security_headers as $header) {
                if (strpos($htaccess_content, $header) === false) {
                    $htaccess_content .= "\n" . $header;
                    $added_headers = true;
                }
            }
            
            if ($added_headers) {
                if (file_put_contents($htaccess_path, $htaccess_content)) {
                    $this->fixes[] = "تم تحديث .htaccess بـ security headers";
                }
            }
        }
        
        $this->fixes[] = "تم الانتهاء من تحسين الكود";
    }
}

// تشغيل الفحص
$fixer = new ComprehensiveFixer(__DIR__);
$results = $fixer->runAllChecks();

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الفحص الشامل للموقع</title>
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
        
        .list-group-item {
            border: none;
            border-bottom: 1px solid #eee;
            padding: 0.75rem 1rem;
            font-size: 0.9rem;
        }
        
        .list-group-item:last-child {
            border-bottom: none;
        }
        
        .progress {
            height: 25px;
            border-radius: 15px;
        }
        
        .badge {
            font-size: 0.8rem;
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
                        <i class="fas fa-stethoscope me-2"></i>
                        الفحص الشامل للموقع
                    </h1>
                    <p class="text-white-50">فحص وإصلاح جميع مشاكل الموقع تلقائياً</p>
                </div>

                <!-- ملخص النتائج -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-pie me-2"></i>ملخص النتائج
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-4">
                                <div class="p-3">
                                    <i class="fas fa-check-circle fa-3x text-success mb-2"></i>
                                    <h4 class="text-success"><?php echo count($results['fixes']); ?></h4>
                                    <p class="mb-0">إصلاحات ناجحة</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3">
                                    <i class="fas fa-exclamation-triangle fa-3x text-warning mb-2"></i>
                                    <h4 class="text-warning"><?php echo count($results['issues']); ?></h4>
                                    <p class="mb-0">مشاكل تم اكتشافها</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3">
                                    <i class="fas fa-times-circle fa-3x text-danger mb-2"></i>
                                    <h4 class="text-danger"><?php echo count($results['errors']); ?></h4>
                                    <p class="mb-0">أخطاء</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- شريط التقدم -->
                        <?php 
                        $total = count($results['fixes']) + count($results['issues']) + count($results['errors']);
                        $success_rate = $total > 0 ? (count($results['fixes']) / $total) * 100 : 100;
                        ?>
                        <div class="mt-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span>معدل النجاح</span>
                                <span><?php echo round($success_rate, 1); ?>%</span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar bg-success" style="width: <?php echo $success_rate; ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- الإصلاحات الناجحة -->
                <?php if (!empty($results['fixes'])): ?>
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-check me-2"></i>الإصلاحات الناجحة
                            <span class="badge bg-light text-success ms-2"><?php echo count($results['fixes']); ?></span>
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php foreach ($results['fixes'] as $fix): ?>
                                <div class="list-group-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    <?php echo htmlspecialchars($fix); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- المشاكل المكتشفة -->
                <?php if (!empty($results['issues'])): ?>
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>المشاكل المكتشفة
                            <span class="badge bg-dark ms-2"><?php echo count($results['issues']); ?></span>
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php foreach ($results['issues'] as $issue): ?>
                                <div class="list-group-item">
                                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                                    <?php echo htmlspecialchars($issue); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- الأخطاء -->
                <?php if (!empty($results['errors'])): ?>
                <div class="card">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-times me-2"></i>الأخطاء
                            <span class="badge bg-light text-danger ms-2"><?php echo count($results['errors']); ?></span>
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php foreach ($results['errors'] as $error): ?>
                                <div class="list-group-item">
                                    <i class="fas fa-times text-danger me-2"></i>
                                    <?php echo htmlspecialchars($error); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- التوصيات -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-lightbulb me-2"></i>التوصيات والخطوات التالية
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>إجراءات فورية:</h6>
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-arrow-left text-primary me-2"></i>تشغيل fix-database.php إذا لم يتم بعد</li>
                                    <li><i class="fas fa-arrow-left text-primary me-2"></i>حذف الملفات المؤقتة بعد الانتهاء</li>
                                    <li><i class="fas fa-arrow-left text-primary me-2"></i>اختبار جميع وظائف الموقع</li>
                                    <li><i class="fas fa-arrow-left text-primary me-2"></i>عمل نسخة احتياطية من قاعدة البيانات</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6>صيانة دورية:</h6>
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-arrow-left text-success me-2"></i>تنظيف سجلات الأنشطة القديمة</li>
                                    <li><i class="fas fa-arrow-left text-success me-2"></i>تحديث كلمات المرور بانتظام</li>
                                    <li><i class="fas fa-arrow-left text-success me-2"></i>مراقبة مساحة قاعدة البيانات</li>
                                    <li><i class="fas fa-arrow-left text-success me-2"></i>فحص الأمان دورياً</li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="alert alert-warning mt-3">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>مهم:</strong> احذف هذا الملف (comprehensive-fix.php) بعد الانتهاء لأسباب أمنية.
                        </div>
                    </div>
                </div>

                <!-- روابط سريعة -->
                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-link me-2"></i>روابط سريعة
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex gap-2 flex-wrap">
                            <a href="index.php" class="btn btn-primary">
                                <i class="fas fa-home me-2"></i>الرئيسية
                            </a>
                            <a href="fix-database.php" class="btn btn-warning">
                                <i class="fas fa-database me-2"></i>إصلاح قاعدة البيانات
                            </a>
                            <a href="debug.php" class="btn btn-info">
                                <i class="fas fa-bug me-2"></i>صفحة التشخيص
                            </a>
                            <a href="admin/index.php" class="btn btn-success">
                                <i class="fas fa-tachometer-alt me-2"></i>لوحة التحكم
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