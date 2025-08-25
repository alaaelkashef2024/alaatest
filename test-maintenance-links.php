<?php
require_once 'config/config.php';

// إعداد متغيرات الصفحة
$page_title = 'اختبار روابط الصيانة - الكاشف نت';
$page_description = 'اختبار روابط صفحة الصيانة';
$page_keywords = 'اختبار, روابط, صيانة';

// تضمين الهيدر
include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow">
                <div class="card-header bg-info text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-link me-2"></i>اختبار روابط صفحة الصيانة
                    </h4>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h5><i class="fas fa-info-circle me-2"></i>اختبار الروابط:</h5>
                        <p>هذه الصفحة تختبر جميع الروابط المستخدمة في صفحة الصيانة</p>
                    </div>

                    <!-- فحص الملفات -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-file-check me-2"></i>فحص وجود الملفات</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>الملف</th>
                                            <th>المسار</th>
                                            <th>الحالة</th>
                                            <th>اختبار</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $files_to_check = [
                                            'صفحة الصيانة' => 'maintenance.php',
                                            'تسجيل الدخول' => 'login.php',
                                            'لوحة التحكم' => 'admin/index.php',
                                            'الصفحة الرئيسية' => 'index.php',
                                            'إعدادات الموقع' => 'admin/settings.php'
                                        ];
                                        
                                        foreach ($files_to_check as $name => $path) {
                                            $full_path = __DIR__ . '/' . $path;
                                            $exists = file_exists($full_path);
                                            $readable = $exists ? is_readable($full_path) : false;
                                        ?>
                                        <tr>
                                            <td><strong><?php echo $name; ?></strong></td>
                                            <td><code><?php echo $path; ?></code></td>
                                            <td>
                                                <?php if ($exists): ?>
                                                    <span class="badge bg-success">موجود</span>
                                                    <?php if ($readable): ?>
                                                        <span class="badge bg-info">قابل للقراءة</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning">غير قابل للقراءة</span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">غير موجود</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($exists): ?>
                                                    <a href="<?php echo $path; ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-external-link-alt me-1"></i>اختبار
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">غير متاح</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- اختبار الروابط -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-mouse-pointer me-2"></i>اختبار الروابط</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>الروابط الأساسية:</h6>
                                    <div class="d-grid gap-2 mb-3">
                                        <a href="maintenance.php" target="_blank" class="btn btn-outline-warning">
                                            <i class="fas fa-tools me-2"></i>صفحة الصيانة
                                        </a>
                                        <a href="login.php" target="_blank" class="btn btn-outline-success">
                                            <i class="fas fa-sign-in-alt me-2"></i>تسجيل الدخول
                                        </a>
                                        <a href="index.php" target="_blank" class="btn btn-outline-primary">
                                            <i class="fas fa-home me-2"></i>الصفحة الرئيسية
                                        </a>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h6>روابط الإدارة:</h6>
                                    <div class="d-grid gap-2 mb-3">
                                        <?php if (isLoggedIn() && (isAdmin() || isModerator())): ?>
                                            <a href="admin/index.php" target="_blank" class="btn btn-outline-info">
                                                <i class="fas fa-tachometer-alt me-2"></i>لوحة التحكم
                                            </a>
                                            <a href="admin/settings.php" target="_blank" class="btn btn-outline-secondary">
                                                <i class="fas fa-cog me-2"></i>إعدادات الموقع
                                            </a>
                                        <?php else: ?>
                                            <div class="alert alert-warning">
                                                <small>تحتاج صلاحيات مدير/مشرف لاختبار روابط الإدارة</small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- محاكاة صفحة الصيانة -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-desktop me-2"></i>محاكاة صفحة الصيانة</h6>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info">
                                <p class="mb-2"><strong>كيف تبدو صفحة الصيانة:</strong></p>
                                <p class="mb-0">صفحة الصيانة تحتوي على رابط "دخول المدير" في الزاوية السفلية اليمنى</p>
                            </div>
                            
                            <!-- محاكاة الرابط -->
                            <div style="position: relative; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 40px; border-radius: 15px; color: white; text-align: center;">
                                <h5>الموقع تحت الصيانة</h5>
                                <p>نعمل حالياً على تحسين الموقع...</p>
                                
                                <!-- محاكاة رابط دخول المدير -->
                                <div style="position: absolute; bottom: 15px; right: 15px; background: rgba(255, 255, 255, 0.1); padding: 8px 12px; border-radius: 20px; border: 1px solid rgba(255, 255, 255, 0.2);">
                                    <a href="login.php" style="color: rgba(255, 255, 255, 0.8); text-decoration: none; font-size: 0.9rem;">
                                        <i class="fas fa-user-shield me-1"></i>
                                        دخول المدير
                                    </a>
                                </div>
                            </div>
                            
                            <div class="mt-3">
                                <small class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    الرابط في الزاوية السفلية اليمنى يوجه إلى صفحة تسجيل الدخول
                                </small>
                            </div>
                        </div>
                    </div>

                    <!-- اختبار وضع الصيانة -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-flask me-2"></i>اختبار وضع الصيانة</h6>
                        </div>
                        <div class="card-body">
                            <?php
                            try {
                                $database = new Database();
                                $db = $database->getConnection();
                                
                                $maintenance_query = "SELECT setting_value FROM site_settings WHERE setting_key = 'maintenance_mode'";
                                $maintenance_stmt = $db->prepare($maintenance_query);
                                $maintenance_stmt->execute();
                                $maintenance_mode = $maintenance_stmt->fetchColumn();
                                
                            } catch (Exception $e) {
                                $maintenance_mode = '0';
                            }
                            ?>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>الحالة الحالية:</h6>
                                    <div class="alert <?php echo $maintenance_mode == '1' ? 'alert-warning' : 'alert-success'; ?>">
                                        <i class="fas fa-<?php echo $maintenance_mode == '1' ? 'tools' : 'check'; ?> me-2"></i>
                                        وضع الصيانة: <strong><?php echo $maintenance_mode == '1' ? 'مفعل' : 'معطل'; ?></strong>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h6>اختبار التوجيه:</h6>
                                    <?php if ($maintenance_mode == '1'): ?>
                                        <div class="alert alert-info">
                                            <small>
                                                <i class="fas fa-info-circle me-1"></i>
                                                الزوار العاديون سيتم توجيههم لصفحة الصيانة
                                            </small>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-success">
                                            <small>
                                                <i class="fas fa-check me-1"></i>
                                                جميع الزوار يمكنهم الوصول بشكل طبيعي
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- إرشادات الاختبار -->
                    <div class="card mb-4">
                        <div class="card-header bg-success text-white">
                            <h6 class="mb-0"><i class="fas fa-lightbulb me-2"></i>إرشادات الاختبار</h6>
                        </div>
                        <div class="card-body">
                            <h6>لاختبار وضع الصيانة بشكل صحيح:</h6>
                            <ol>
                                <li><strong>فعل وضع الصيانة</strong> من إعدادات الموقع</li>
                                <li><strong>افتح نافذة خاصة</strong> في المتصفح (Incognito/Private)</li>
                                <li><strong>اذهب إلى الصفحة الرئيسية</strong> - يجب أن تظهر صفحة الصيانة</li>
                                <li><strong>انقر على "دخول المدير"</strong> - يجب أن يوجهك لصفحة تسجيل الدخول</li>
                                <li><strong>سجل دخولك كمدير</strong> - يجب أن تتمكن من الوصول بشكل طبيعي</li>
                            </ol>
                            
                            <div class="alert alert-warning mt-3">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>مهم:</strong> استخدم نافذة خاصة للاختبار لتجنب تأثير الجلسة الحالية
                            </div>
                        </div>
                    </div>

                    <!-- روابط سريعة -->
                    <div class="text-center">
                        <div class="d-flex gap-2 flex-wrap justify-content-center">
                            <a href="maintenance.php" target="_blank" class="btn btn-warning">
                                <i class="fas fa-tools me-2"></i>صفحة الصيانة
                            </a>
                            <a href="setup-maintenance.php" class="btn btn-info">
                                <i class="fas fa-wrench me-2"></i>إعداد الصيانة
                            </a>
                            <a href="test-maintenance.php" class="btn btn-primary">
                                <i class="fas fa-flask me-2"></i>اختبار الصيانة
                            </a>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-home me-2"></i>الرئيسية
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// تضمين الفوتر
include 'includes/footer.php';
?>