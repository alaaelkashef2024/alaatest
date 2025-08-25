<?php
// سكريبت لإصلاح أخطاء $_POST في جميع ملفات PHP
// يجب حذف هذا الملف بعد الانتهاء من الاستخدام

set_time_limit(300); // 5 دقائق

function fixPostErrors($directory) {
    $fixed_files = [];
    $errors = [];
    
    // البحث عن جميع ملفات PHP
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory)
    );
    
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $filepath = $file->getPathname();
            
            // تجاهل هذا الملف نفسه
            if (basename($filepath) === 'fix-post-errors.php') {
                continue;
            }
            
            try {
                $content = file_get_contents($filepath);
                $original_content = $content;
                
                // البحث عن أنماط $_POST بدون فحص
                $patterns = [
                    // $_POST['key'] -> $_POST['key'] ?? ''
                    '/\$_POST\[([\'"][^\'\"]+[\'"])\](?!\s*\?\?)(?!\s*\[)/' => '$_POST[$1] ?? \'\'',
                    
                    // $_GET['key'] -> $_GET['key'] ?? ''
                    '/\$_GET\[([\'"][^\'\"]+[\'"])\](?!\s*\?\?)(?!\s*\[)/' => '$_GET[$1] ?? \'\'',
                    
                    // $_REQUEST['key'] -> $_REQUEST['key'] ?? ''
                    '/\$_REQUEST\[([\'"][^\'\"]+[\'"])\](?!\s*\?\?)(?!\s*\[)/' => '$_REQUEST[$1] ?? \'\'',
                ];
                
                $changes_made = false;
                foreach ($patterns as $pattern => $replacement) {
                    $new_content = preg_replace($pattern, $replacement, $content);
                    if ($new_content !== $content) {
                        $content = $new_content;
                        $changes_made = true;
                    }
                }
                
                // حفظ الملف إذا تم إجراء تغييرات
                if ($changes_made) {
                    if (file_put_contents($filepath, $content)) {
                        $fixed_files[] = $filepath;
                    } else {
                        $errors[] = "فشل في حفظ: $filepath";
                    }
                }
                
            } catch (Exception $e) {
                $errors[] = "خطأ في معالجة $filepath: " . $e->getMessage();
            }
        }
    }
    
    return ['fixed' => $fixed_files, 'errors' => $errors];
}

// تشغيل الإصلاح
$result = fixPostErrors(__DIR__);

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إصلاح أخطاء $_POST</title>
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
        }
        
        .file-list {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .file-item {
            padding: 0.5rem;
            border-bottom: 1px solid #eee;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
        }
        
        .file-item:last-child {
            border-bottom: none;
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
                        <i class="fas fa-tools me-2"></i>
                        إصلاح أخطاء $_POST
                    </h1>
                    <p class="text-white-50">إصلاح أخطاء "Undefined array key" في جميع ملفات PHP</p>
                </div>

                <!-- نتائج الإصلاح -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-check-circle me-2"></i>
                            نتائج الإصلاح
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="alert alert-success">
                                    <h6><i class="fas fa-file-code me-2"></i>الملفات المُصلحة</h6>
                                    <p class="mb-0">تم إصلاح <strong><?php echo count($result['fixed']); ?></strong> ملف</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="alert alert-<?php echo count($result['errors']) > 0 ? 'warning' : 'info'; ?>">
                                    <h6><i class="fas fa-exclamation-triangle me-2"></i>الأخطاء</h6>
                                    <p class="mb-0"><?php echo count($result['errors']); ?> خطأ</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- قائمة الملفات المُصلحة -->
                <?php if (!empty($result['fixed'])): ?>
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-list me-2"></i>
                            الملفات المُصلحة (<?php echo count($result['fixed']); ?>)
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="file-list">
                            <?php foreach ($result['fixed'] as $file): ?>
                                <div class="file-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    <?php echo htmlspecialchars(str_replace(__DIR__ . DIRECTORY_SEPARATOR, '', $file)); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- قائمة الأخطاء -->
                <?php if (!empty($result['errors'])): ?>
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            الأخطاء (<?php echo count($result['errors']); ?>)
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="file-list">
                            <?php foreach ($result['errors'] as $error): ?>
                                <div class="file-item text-danger">
                                    <i class="fas fa-times me-2"></i>
                                    <?php echo htmlspecialchars($error); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- معلومات الإصلاح -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-info-circle me-2"></i>
                            ما تم إصلاحه
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <h6>$_POST</h6>
                                <p class="text-muted small">
                                    <code>$_POST['key']</code><br>
                                    ↓<br>
                                    <code>$_POST['key'] ?? ''</code>
                                </p>
                            </div>
                            <div class="col-md-4">
                                <h6>$_GET</h6>
                                <p class="text-muted small">
                                    <code>$_GET['key']</code><br>
                                    ↓<br>
                                    <code>$_GET['key'] ?? ''</code>
                                </p>
                            </div>
                            <div class="col-md-4">
                                <h6>$_REQUEST</h6>
                                <p class="text-muted small">
                                    <code>$_REQUEST['key']</code><br>
                                    ↓<br>
                                    <code>$_REQUEST['key'] ?? ''</code>
                                </p>
                            </div>
                        </div>
                        
                        <div class="alert alert-warning mt-3">
                            <h6><i class="fas fa-exclamation-triangle me-2"></i>تنبيه مهم</h6>
                            <p class="mb-0">
                                تم إصلاح الأخطاء تلقائياً، لكن يُنصح بمراجعة الملفات المُصلحة للتأكد من صحة التغييرات.
                                احذف هذا الملف (fix-post-errors.php) بعد الانتهاء لأسباب أمنية.
                            </p>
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
                            <a href="debug.php" class="btn btn-info">
                                <i class="fas fa-stethoscope me-2"></i>فحص الموقع
                            </a>
                            <a href="admin/index.php" class="btn btn-success">
                                <i class="fas fa-tachometer-alt me-2"></i>لوحة التحكم
                            </a>
                            <button onclick="location.reload()" class="btn btn-warning">
                                <i class="fas fa-redo me-2"></i>إعادة تشغيل الإصلاح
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