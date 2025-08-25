<?php
// صفحة إصلاح قاعدة البيانات
// يجب حذف هذا الملف بعد الانتهاء من الإصلاح

require_once 'config/config.php';

// التحقق من وجود معامل التأكيد
if (!isset($_GET['confirm']) || ($_GET['confirm'] ?? '') !== 'yes') {
    ?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>إصلاح قاعدة البيانات</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    </head>
    <body>
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-warning text-dark">
                            <h3 class="mb-0">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                إصلاح قاعدة البيانات
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info">
                                <h5><i class="fas fa-info-circle me-2"></i>ما سيتم عمله:</h5>
                                <ul>
                                    <li>إنشاء الجداول المفقودة (activity_logs, notifications, contact_messages, user_sessions)</li>
                                    <li>إضافة الحقول المفقودة للجداول الموجودة</li>
                                    <li>إنشاء الفهارس لتحسين الأداء</li>
                                    <li>إضافة إعدادات الموقع الافتراضية</li>
                                    <li>إضافة تصنيفات تجريبية</li>
                                    <li>تحديث البيانات الموجودة</li>
                                </ul>
                            </div>
                            
                            <div class="alert alert-warning">
                                <h5><i class="fas fa-exclamation-triangle me-2"></i>تحذير:</h5>
                                <p>تأكد من عمل نسخة احتياطية من قاعدة البيانات قبل المتابعة.</p>
                            </div>
                            
                            <div class="text-center">
                                <a href="?confirm=yes" class="btn btn-warning btn-lg me-3">
                                    <i class="fas fa-tools me-2"></i>تشغيل الإصلاح
                                </a>
                                <a href="index.php" class="btn btn-secondary btn-lg">
                                    <i class="fas fa-times me-2"></i>إلغاء
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// تشغيل الإصلاح
try {
    $database = new Database();
    $db = $database->getConnection();
    
    // قراءة ملف SQL
    $sql_file = 'sql/fix_database.sql';
    if (!file_exists($sql_file)) {
        throw new Exception('ملف SQL غير موجود');
    }
    
    $sql_content = file_get_contents($sql_file);
    $statements = explode(';', $sql_content);
    
    $executed = 0;
    $errors = [];
    
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if (empty($statement) || strpos($statement, '--') === 0) {
            continue;
        }
        
        try {
            $db->exec($statement);
            $executed++;
        } catch (Exception $e) {
            $errors[] = "خطأ في تنفيذ: " . substr($statement, 0, 50) . "... - " . $e->getMessage();
        }
    }
    
    ?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>نتائج الإصلاح</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    </head>
    <body>
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-success text-white">
                            <h3 class="mb-0">
                                <i class="fas fa-check-circle me-2"></i>
                                نتائج الإصلاح
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-success">
                                <h5><i class="fas fa-check me-2"></i>تم بنجاح!</h5>
                                <p>تم تنفيذ <?php echo $executed; ?> استعلام بنجاح.</p>
                            </div>
                            
                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-warning">
                                    <h5><i class="fas fa-exclamation-triangle me-2"></i>تحذيرات:</h5>
                                    <ul class="mb-0">
                                        <?php foreach ($errors as $error): ?>
                                            <li><?php echo htmlspecialchars($error); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            
                            <div class="alert alert-info">
                                <h5><i class="fas fa-info-circle me-2"></i>الخطوات التالية:</h5>
                                <ol>
                                    <li>احذف هذا الملف (fix-database.php) لأسباب أمنية</li>
                                    <li>احذف ملف debug.php إذا لم تعد تحتاجه</li>
                                    <li>احذف ملف test-navbar.php بعد الانتهاء من الاختبار</li>
                                    <li>تأكد من عمل الموقع بشكل صحيح</li>
                                </ol>
                            </div>
                            
                            <div class="text-center">
                                <a href="index.php" class="btn btn-primary btn-lg me-3">
                                    <i class="fas fa-home me-2"></i>الذهاب للرئيسية
                                </a>
                                <a href="debug.php" class="btn btn-info btn-lg">
                                    <i class="fas fa-stethoscope me-2"></i>فحص الموقع
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    
} catch (Exception $e) {
    ?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>خطأ في الإصلاح</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    </head>
    <body>
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-danger text-white">
                            <h3 class="mb-0">
                                <i class="fas fa-times-circle me-2"></i>
                                خطأ في الإصلاح
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-danger">
                                <h5><i class="fas fa-exclamation-triangle me-2"></i>حدث خطأ:</h5>
                                <p><?php echo htmlspecialchars($e->getMessage()); ?></p>
                            </div>
                            
                            <div class="text-center">
                                <a href="debug.php" class="btn btn-info btn-lg me-3">
                                    <i class="fas fa-stethoscope me-2"></i>فحص الموقع
                                </a>
                                <a href="index.php" class="btn btn-secondary btn-lg">
                                    <i class="fas fa-home me-2"></i>الرئيسية
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
}
?>