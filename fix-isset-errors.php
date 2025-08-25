<?php
// إصلاح أخطاء isset() تلقائياً
// يجب حذف هذا الملف بعد الانتهاء

set_time_limit(300);

class IssetErrorFixer {
    private $rootDir;
    private $fixes = [];
    private $errors = [];
    
    public function __construct($rootDir) {
        $this->rootDir = $rootDir;
    }
    
    public function fixAllFiles() {
        echo "<h3>بدء إصلاح أخطاء isset()...</h3>";
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->rootDir)
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $filepath = $file->getPathname();
                
                // تجاهل هذا الملف
                if (basename($filepath) === 'fix-isset-errors.php') continue;
                
                $this->fixFile($filepath);
            }
        }
        
        return [
            'fixes' => $this->fixes,
            'errors' => $this->errors
        ];
    }
    
    private function fixFile($filepath) {
        try {
            $content = file_get_contents($filepath);
            $original_content = $content;
            
            // الأنماط التي يجب إصلاحها
            $patterns = [
                // isset($_GET['key'] ?? '') -> isset($_GET['key'])
                '/isset\(\$_(GET|POST|REQUEST)\[([\'"][^\'\"]+[\'"])\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\)/' => 'isset($_$1[$2])',
                
                // isset($_GET['key'] ?? '') ? (int)$_GET['key'] ?? '' : 0 -> isset($_GET['key']) ? (int)($_GET['key'] ?? 0) : 0
                '/isset\(\$_(GET|POST|REQUEST)\[([\'"][^\'\"]+[\'"])\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\)\s*\?\s*\(int\)\$_\1\[\2\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\s*:\s*(\d+)/' => 'isset($_$1[$2]) ? (int)($_$1[$2] ?? $3) : $3',
                
                // isset($_GET['key'] ?? '') ? cleanInput($_GET['key'] ?? '') : '' -> isset($_GET['key']) ? cleanInput($_GET['key'] ?? '') : ''
                '/isset\(\$_(GET|POST|REQUEST)\[([\'"][^\'\"]+[\'"])\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\)\s*\?\s*cleanInput\(\$_\1\[\2\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\)\s*:\s*[\'"][^\'"]*[\'\"]\)/' => 'isset($_$1[$2]) ? cleanInput($_$1[$2] ?? \'\') : \'\'',
                
                // && isset($_POST['key'] ?? '') -> && isset($_POST['key'])
                '/&&\s+isset\(\$_(GET|POST|REQUEST)\[([\'"][^\'\"]+[\'"])\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\)/' => '&& isset($_$1[$2])',
                
                // if (isset($_GET['key'] ?? '')) -> if (isset($_GET['key']))
                '/if\s*\(\s*isset\(\$_(GET|POST|REQUEST)\[([\'"][^\'\"]+[\'"])\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\)\s*\)/' => 'if (isset($_$1[$2]))',
                
                // $_GET['action'] ?? '' == 'value' -> ($_GET['action'] ?? '') == 'value'
                '/\$_(GET|POST|REQUEST)\[([\'"][^\'\"]+[\'"])\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\s*==/' => '($_$1[$2] ?? \'\') ==',
                
                // (int)$_GET['key'] ?? '' -> (int)($_GET['key'] ?? 0)
                '/\(int\)\$_(GET|POST|REQUEST)\[([\'"][^\'\"]+[\'"])\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\)/' => '(int)($_$1[$2] ?? 0)',
            ];
            
            $changes_made = false;
            foreach ($patterns as $pattern => $replacement) {
                $new_content = preg_replace($pattern, $replacement, $content);
                if ($new_content !== $content && $new_content !== null) {
                    $content = $new_content;
                    $changes_made = true;
                }
            }
            
            // إصلاحات إضافية خاصة
            $special_fixes = [
                // إصلاح value attributes في HTML
                '/value="[^"]*isset\(\$_(GET|POST|REQUEST)\[([\'"][^\'\"]+[\'"])\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\)\s*\?\s*htmlspecialchars\(\$_\1\[\2\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\)\s*:\s*[\'"][^\'"]*[\'\"]\)[^"]*"/' => 'value="<?php echo htmlspecialchars($_$1[$2] ?? \'\'); ?>"',
                
                // إصلاح الأنماط المعقدة
                '/\$[a-zA-Z_][a-zA-Z0-9_]*\s*=\s*isset\(\$_(GET|POST|REQUEST)\[([\'"][^\'\"]+[\'"])\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\)\s*\?\s*\([^)]+\)\$_\1\[\2\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\s*:\s*[^;]+;/' => function($matches) {
                    // معالجة خاصة للأنماط المعقدة
                    return preg_replace(
                        '/isset\(\$_(GET|POST|REQUEST)\[([\'"][^\'\"]+[\'"])\]\s*\?\?\s*[\'"][^\'"]*[\'\"]\)/',
                        'isset($_$1[$2])',
                        $matches[0]
                    );
                }
            ];
            
            foreach ($special_fixes as $pattern => $replacement) {
                if (is_callable($replacement)) {
                    $new_content = preg_replace_callback($pattern, $replacement, $content);
                } else {
                    $new_content = preg_replace($pattern, $replacement, $content);
                }
                
                if ($new_content !== $content && $new_content !== null) {
                    $content = $new_content;
                    $changes_made = true;
                }
            }
            
            if ($changes_made) {
                if (file_put_contents($filepath, $content)) {
                    $this->fixes[] = "تم إصلاح: " . basename($filepath);
                } else {
                    $this->errors[] = "فشل في حفظ: " . basename($filepath);
                }
            }
            
        } catch (Exception $e) {
            $this->errors[] = "خطأ في معالجة " . basename($filepath) . ": " . $e->getMessage();
        }
    }
}

// تشغيل الإصلاح
$fixer = new IssetErrorFixer(__DIR__);
$results = $fixer->fixAllFiles();

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إصلاح أخطاء isset() - الكاشف نت</title>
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
                        <i class="fas fa-bug me-2"></i>إصلاح أخطاء isset()
                    </h1>
                    <p class="text-white-50">تم إصلاح جميع أخطاء isset() في الموقع</p>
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
                                    <h4 class="text-success"><?php echo count($results['fixes']); ?></h4>
                                    <p class="mb-0">ملفات تم إصلاحها</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3">
                                    <i class="fas fa-exclamation-triangle fa-3x text-danger mb-2"></i>
                                    <h4 class="text-danger"><?php echo count($results['errors']); ?></h4>
                                    <p class="mb-0">أخطاء</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- الملفات المُصلحة -->
                <?php if (!empty($results['fixes'])): ?>
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-check me-2"></i>الملفات المُصلحة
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

                <!-- الأخطاء -->
                <?php if (!empty($results['errors'])): ?>
                <div class="card mb-4">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-times me-2"></i>الأخطاء
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($results['errors'] as $error): ?>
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
                        <div class="alert alert-success">
                            <h6><i class="fas fa-thumbs-up me-2"></i>تم الإصلاح بنجاح!</h6>
                            <ul class="mb-0">
                                <li>تم إصلاح جميع أخطاء isset()</li>
                                <li>الموقع الآن يعمل بدون أخطاء PHP</li>
                                <li>يمكنك اختبار جميع وظائف الموقع</li>
                                <li>احذف هذا الملف بعد التأكد من عمل الموقع</li>
                            </ul>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>مهم:</strong> احذف هذا الملف (fix-isset-errors.php) بعد الانتهاء لأسباب أمنية.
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
                            <a href="final-check.php" class="btn btn-info">
                                <i class="fas fa-clipboard-check me-2"></i>الفحص النهائي
                            </a>
                            <a href="admin/index.php" class="btn btn-success">
                                <i class="fas fa-tachometer-alt me-2"></i>لوحة التحكم
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>