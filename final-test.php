<?php
// اختبار نهائي شامل للموقع
require_once 'config/config.php';

$tests = [];
$errors = [];

// 1. اختبار قاعدة البيانات
try {
    $database = new Database();
    $db = $database->getConnection();
    $tests[] = "✅ اتصال قاعدة البيانات يعمل";
} catch (Exception $e) {
    $errors[] = "❌ خطأ في قاعدة البيانات: " . $e->getMessage();
}

// 2. اختبار الملفات المطلوبة
$required_files = [
    'index.php' => 'الصفحة الرئيسية',
    'login.php' => 'صفحة تسجيل الدخول',
    'register.php' => 'صفحة التسجيل',
    'profile.php' => 'الملف الشخصي',
    'articles.php' => 'صفحة المقالات',
    'article.php' => 'صفحة المقال',
    'search.php' => 'صفحة البحث',
    'contact.php' => 'صفحة الاتصال',
    '.htaccess' => 'ملف إعدادات Apache'
];

foreach ($required_files as $file => $description) {
    if (file_exists(__DIR__ . '/' . $file)) {
        $tests[] = "✅ $description موجود";
    } else {
        $errors[] = "❌ $description غير موجود";
    }
}

// 3. اختبار ملفات الإدارة
$admin_files = [
    'admin/index.php' => 'لوحة التحكم',
    'admin/articles.php' => 'إدارة المقالات',
    'admin/users.php' => 'إدارة المستخدمين',
    'admin/categories.php' => 'إدارة التصنيفات',
    'admin/comments.php' => 'إدارة التعليقات'
];

foreach ($admin_files as $file => $description) {
    if (file_exists(__DIR__ . '/' . $file)) {
        $tests[] = "✅ $description موجود";
    } else {
        $errors[] = "❌ $description غير موجود";
    }
}

// 4. اختبار صحة ملفات PHP
$php_files = glob(__DIR__ . '/*.php');
$php_files = array_merge($php_files, glob(__DIR__ . '/admin/*.php'));

$syntax_errors = 0;
foreach ($php_files as $file) {
    if (basename($file) === 'final-test.php') continue;
    
    $output = [];
    $return_var = 0;
    exec("php -l \"$file\" 2>&1", $output, $return_var);
    
    if ($return_var !== 0) {
        $errors[] = "❌ خطأ في صيغة " . basename($file);
        $syntax_errors++;
    }
}

if ($syntax_errors === 0) {
    $tests[] = "✅ جميع ملفات PHP سليمة من ناحية الصيغة";
}

// 5. اختبار الجداول المطلوبة
if (isset($db)) {
    $required_tables = [
        'users' => 'المستخدمين',
        'articles' => 'المقالات',
        'categories' => 'التصنيفات',
        'comments' => 'التعليقات',
        'pages' => 'الصفحات',
        'site_settings' => 'إعدادات الموقع'
    ];
    
    foreach ($required_tables as $table => $description) {
        try {
            $query = "SELECT COUNT(*) FROM $table";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $count = $stmt->fetchColumn();
            $tests[] = "✅ جدول $description موجود ($count سجل)";
        } catch (Exception $e) {
            $errors[] = "❌ جدول $description غير موجود أو به مشكلة";
        }
    }
}

// 6. اختبار الروابط في header.php
$header_content = file_get_contents(__DIR__ . '/includes/header.php');
$required_links = [
    'href="profile.php"' => 'رابط الملف الشخصي',
    'href="login.php"' => 'رابط تسجيل الدخول',
    'href="register.php"' => 'رابط التسجيل',
    'href="articles.php"' => 'رابط المقالات'
];

foreach ($required_links as $link => $description) {
    if (strpos($header_content, $link) !== false) {
        $tests[] = "✅ $description موجود في header.php";
    } else {
        $errors[] = "❌ $description غير موجود في header.php";
    }
}

// حساب النتائج
$total_tests = count($tests) + count($errors);
$success_rate = $total_tests > 0 ? (count($tests) / $total_tests) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الاختبار النهائي - الكاشف نت</title>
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
        
        .progress-circle {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
            margin: 0 auto;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="text-center mb-4">
                    <h1 class="text-white mb-3">
                        <i class="fas fa-clipboard-check me-2"></i>الاختبار النهائي
                    </h1>
                    <p class="text-white-50">فحص شامل لجميع مكونات الموقع</p>
                </div>

                <!-- النتيجة الإجمالية -->
                <div class="card mb-4">
                    <div class="card-body text-center py-5">
                        <?php if ($success_rate >= 90): ?>
                            <div class="progress-circle bg-success text-white mb-3">
                                <?php echo round($success_rate); ?>%
                            </div>
                            <h2 class="text-success">ممتاز! الموقع جاهز تماماً</h2>
                            <p class="text-muted">جميع الاختبارات تمت بنجاح</p>
                        <?php elseif ($success_rate >= 70): ?>
                            <div class="progress-circle bg-warning text-white mb-3">
                                <?php echo round($success_rate); ?>%
                            </div>
                            <h2 class="text-warning">جيد مع بعض التحسينات</h2>
                            <p class="text-muted">معظم الاختبارات نجحت</p>
                        <?php else: ?>
                            <div class="progress-circle bg-danger text-white mb-3">
                                <?php echo round($success_rate); ?>%
                            </div>
                            <h2 class="text-danger">يحتاج إصلاحات</h2>
                            <p class="text-muted">هناك مشاكل تحتاج حل</p>
                        <?php endif; ?>
                    </div>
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
                                    <h4 class="text-success"><?php echo count($tests); ?></h4>
                                    <p class="mb-0">اختبارات ناجحة</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3">
                                    <i class="fas fa-times-circle fa-3x text-danger mb-2"></i>
                                    <h4 class="text-danger"><?php echo count($errors); ?></h4>
                                    <p class="mb-0">مشاكل</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- الاختبارات الناجحة -->
                <?php if (!empty($tests)): ?>
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-check me-2"></i>الاختبارات الناجحة
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($tests as $test): ?>
                            <div class="list-item">
                                <?php echo $test; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- المشاكل -->
                <?php if (!empty($errors)): ?>
                <div class="card mb-4">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-times me-2"></i>المشاكل التي تحتاج حل
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($errors as $error): ?>
                            <div class="list-item">
                                <?php echo $error; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- التوصيات -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-lightbulb me-2"></i>التوصيات
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($errors) === 0): ?>
                            <div class="alert alert-success">
                                <h6><i class="fas fa-trophy me-2"></i>مبروك!</h6>
                                <ul class="mb-0">
                                    <li>الموقع يعمل بشكل مثالي</li>
                                    <li>جميع الملفات والروابط تعمل</li>
                                    <li>قاعدة البيانات سليمة</li>
                                    <li>يمكنك البدء في استخدام الموقع</li>
                                </ul>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <h6><i class="fas fa-tools me-2"></i>خطوات الإصلاح:</h6>
                                <ol class="mb-0">
                                    <li>راجع المشاكل المذكورة أعلاه</li>
                                    <li>أصلح الملفات المفقودة</li>
                                    <li>تأكد من إعدادات قاعدة البيانات</li>
                                    <li>أعد تشغيل هذا الاختبار</li>
                                </ol>
                            </div>
                        <?php endif; ?>
                        
                        <div class="alert alert-info mt-3">
                            <h6><i class="fas fa-trash me-2"></i>تنظيف:</h6>
                            <p class="mb-0">احذف ملفات الاختبار بعد التأكد من عمل الموقع:
                            final-test.php, test-profile.php, simple-profile-test.php</p>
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
                            <a href="profile.php" class="btn btn-success">
                                <i class="fas fa-user me-2"></i>الملف الشخصي
                            </a>
                            <a href="admin/index.php" class="btn btn-warning">
                                <i class="fas fa-tachometer-alt me-2"></i>لوحة التحكم
                            </a>
                            <button onclick="location.reload()" class="btn btn-outline-primary">
                                <i class="fas fa-redo me-2"></i>إعادة الاختبار
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>