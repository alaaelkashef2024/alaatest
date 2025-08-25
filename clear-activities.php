<?php
// صفحة سريعة لحذف سجلات الأنشطة
// يجب حذف هذا الملف بعد الانتهاء من الاستخدام

require_once 'config/config.php';

// التحقق من تسجيل الدخول والصلاحيات
if (!isLoggedIn() || !isModerator()) {
    header('Location: login.php');
    exit;
}

$message = '';
$message_type = '';

// معالجة الطلبات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action'] ?? '') {
            case 'clear_all':
                if (isset($_POST['confirm']) && ($_POST['confirm'] ?? '') === 'yes') {
                    $deleted = $activityLogger->clearAllActivities();
                    if ($deleted !== false) {
                        $message = "تم حذف جميع سجلات الأنشطة ($deleted سجل)";
                        $message_type = 'success';
                    } else {
                        $message = 'حدث خطأ أثناء حذف السجلات';
                        $message_type = 'error';
                    }
                }
                break;
                
            case 'clear_old':
                $days = (int)($_POST['days'] ?? 30);
                $deleted = $activityLogger->clearOldActivities($days);
                if ($deleted !== false) {
                    $message = "تم حذف السجلات الأقدم من $days يوم ($deleted سجل)";
                    $message_type = 'success';
                } else {
                    $message = 'حدث خطأ أثناء حذف السجلات القديمة';
                    $message_type = 'error';
                }
                break;
        }
    }
}

// جلب إحصائيات الأنشطة
$stats = $activityLogger->getActivityStats();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>حذف سجلات الأنشطة - الكاشف نت</title>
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
        
        .card-header {
            border-radius: 15px 15px 0 0 !important;
            border-bottom: 1px solid rgba(0,0,0,0.1);
        }
        
        .btn {
            border-radius: 10px;
            padding: 0.5rem 1.5rem;
            font-weight: 500;
        }
        
        .stat-box {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            margin-bottom: 1rem;
        }
        
        .danger-zone {
            border: 2px dashed #dc3545;
            border-radius: 10px;
            padding: 1.5rem;
            background: rgba(220, 53, 69, 0.05);
        }
        
        .warning-zone {
            border: 2px dashed #ffc107;
            border-radius: 10px;
            padding: 1.5rem;
            background: rgba(255, 193, 7, 0.05);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- العنوان الرئيسي -->
                <div class="text-center mb-4">
                    <h1 class="text-white mb-3">
                        <i class="fas fa-trash-alt me-2"></i>
                        إدارة سجلات الأنشطة
                    </h1>
                    <p class="text-white-50">حذف وإدارة سجلات أنشطة المستخدمين</p>
                </div>

                <!-- رسائل النظام -->
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
                        <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                        <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- إحصائيات سريعة -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-bar me-2"></i>إحصائيات سجلات الأنشطة
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="stat-box">
                                    <h4><?php echo number_format($stats['total']); ?></h4>
                                    <small>إجمالي السجلات</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-box">
                                    <h4><?php echo number_format($stats['today']); ?></h4>
                                    <small>اليوم</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-box">
                                    <h4><?php echo number_format($stats['week']); ?></h4>
                                    <small>هذا الأسبوع</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-box">
                                    <h4><?php echo number_format($stats['month']); ?></h4>
                                    <small>هذا الشهر</small>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($stats['oldest']): ?>
                            <div class="alert alert-info mt-3 mb-0">
                                <i class="fas fa-calendar me-2"></i>
                                أقدم سجل: <?php echo date('Y-m-d H:i:s', strtotime($stats['oldest'])); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- حذف السجلات القديمة -->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-times me-2"></i>حذف السجلات القديمة
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="warning-zone">
                            <p class="mb-3">
                                <i class="fas fa-info-circle me-2"></i>
                                يُنصح بحذف السجلات القديمة دورياً لتحسين أداء قاعدة البيانات
                            </p>
                            
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="clear_old">
                                <div class="row align-items-end">
                                    <div class="col-md-6">
                                        <label class="form-label">حذف السجلات الأقدم من:</label>
                                        <select name="days" class="form-select">
                                            <option value="7">7 أيام</option>
                                            <option value="30" selected>30 يوم (شهر)</option>
                                            <option value="60">60 يوم (شهرين)</option>
                                            <option value="90">90 يوم (3 أشهر)</option>
                                            <option value="180">180 يوم (6 أشهر)</option>
                                            <option value="365">365 يوم (سنة)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <button type="submit" class="btn btn-warning" onclick="return confirm('هل أنت متأكد من حذف السجلات القديمة؟')">
                                            <i class="fas fa-calendar-times me-2"></i>حذف السجلات القديمة
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- حذف جميع السجلات -->
                <div class="card mb-4">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>منطقة خطر - حذف جميع السجلات
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="danger-zone">
                            <div class="alert alert-danger">
                                <h6><i class="fas fa-exclamation-triangle me-2"></i>تحذير مهم!</h6>
                                <p class="mb-0">هذا الإجراء سيحذف جميع سجلات الأنشطة نهائياً ولا يمكن التراجع عنه!</p>
                            </div>
                            
                            <form method="POST" onsubmit="return confirmDelete()">
                                <input type="hidden" name="action" value="clear_all">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="confirm" value="yes" id="confirmCheck" required>
                                    <label class="form-check-label text-danger fw-bold" for="confirmCheck">
                                        أؤكد أنني أريد حذف جميع سجلات الأنشطة نهائياً
                                    </label>
                                </div>
                                
                                <button type="submit" class="btn btn-danger" id="deleteAllBtn" disabled>
                                    <i class="fas fa-trash-alt me-2"></i>حذف جميع السجلات نهائياً
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- روابط سريعة -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-link me-2"></i>روابط سريعة
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex gap-2 flex-wrap">
                            <a href="admin/activity-manager.php" class="btn btn-primary">
                                <i class="fas fa-cog me-2"></i>إدارة متقدمة
                            </a>
                            <a href="admin/activity-log.php" class="btn btn-info">
                                <i class="fas fa-history me-2"></i>عرض السجلات
                            </a>
                            <a href="admin/index.php" class="btn btn-success">
                                <i class="fas fa-tachometer-alt me-2"></i>لوحة التحكم
                            </a>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-home me-2"></i>الرئيسية
                            </a>
                        </div>
                        
                        <div class="alert alert-warning mt-3 mb-0">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>تذكير:</strong> احذف هذا الملف (clear-activities.php) بعد الانتهاء من استخدامه لأسباب أمنية.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // تفعيل زر الحذف عند تأكيد الاختيار
        document.getElementById('confirmCheck').addEventListener('change', function() {
            document.getElementById('deleteAllBtn').disabled = !this.checked;
        });
        
        // تأكيد الحذف
        function confirmDelete() {
            return confirm('هل أنت متأكد تماماً من حذف جميع سجلات الأنشطة؟\n\nهذا الإجراء لا يمكن التراجع عنه!\n\nاضغط موافق للمتابعة أو إلغاء للتراجع.');
        }
        
        // إخفاء الرسائل تلقائياً بعد 5 ثوان
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert:not(.alert-info):not(.alert-warning)');
            alerts.forEach(alert => {
                if (alert.classList.contains('show')) {
                    alert.classList.remove('show');
                    setTimeout(() => alert.remove(), 150);
                }
            });
        }, 5000);
    </script>
</body>
</html>