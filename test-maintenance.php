<?php
require_once 'config/config.php';

// إعداد متغيرات الصفحة
$page_title = 'اختبار وضع الصيانة - الكاشف نت';
$page_description = 'اختبار وظيفة وضع الصيانة';
$page_keywords = 'اختبار, صيانة, إدارة';

// تضمين الهيدر
include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow">
                <div class="card-header bg-warning text-dark">
                    <h4 class="mb-0">
                        <i class="fas fa-tools me-2"></i>اختبار وضع الصيانة
                    </h4>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h5><i class="fas fa-info-circle me-2"></i>اختبار وضع الصيانة:</h5>
                        <p>هذه الصفحة تختبر وظيفة وضع الصيانة وتعرض الحالة الحالية</p>
                    </div>

                    <?php
                    try {
                        $database = new Database();
                        $db = $database->getConnection();
                        
                        // جلب إعدادات الصيانة
                        $settings_query = "SELECT setting_key, setting_value FROM site_settings 
                                          WHERE setting_key LIKE 'maintenance%'";
                        $settings_stmt = $db->prepare($settings_query);
                        $settings_stmt->execute();
                        $maintenance_settings = [];
                        while ($row = $settings_stmt->fetch(PDO::FETCH_ASSOC)) {
                            $maintenance_settings[$row['setting_key']] = $row['setting_value'];
                        }
                        
                    } catch (Exception $e) {
                        echo "<div class='alert alert-danger'>خطأ في قاعدة البيانات: " . $e->getMessage() . "</div>";
                        $maintenance_settings = [];
                    }
                    ?>

                    <!-- حالة وضع الصيانة -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card <?php echo ($maintenance_settings['maintenance_mode'] ?? '0') == '1' ? 'bg-warning' : 'bg-success'; ?> text-white">
                                <div class="card-body text-center">
                                    <i class="fas fa-<?php echo ($maintenance_settings['maintenance_mode'] ?? '0') == '1' ? 'tools' : 'check'; ?> fa-2x mb-2"></i>
                                    <h5><?php echo ($maintenance_settings['maintenance_mode'] ?? '0') == '1' ? 'مفعل' : 'معطل'; ?></h5>
                                    <small>وضع الصيانة</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-info text-white">
                                <div class="card-body text-center">
                                    <i class="fas fa-user-shield fa-2x mb-2"></i>
                                    <h5><?php echo isLoggedIn() ? (isAdmin() ? 'مدير' : (isModerator() ? 'مشرف' : 'مستخدم')) : 'زائر'; ?></h5>
                                    <small>نوع المستخدم</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-primary text-white">
                                <div class="card-body text-center">
                                    <i class="fas fa-shield-alt fa-2x mb-2"></i>
                                    <h5><?php echo (isLoggedIn() && (isAdmin() || isModerator())) ? 'يمكن التجاوز' : 'لا يمكن التجاوز'; ?></h5>
                                    <small>صلاحية التجاوز</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- تفاصيل الإعدادات -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-cog me-2"></i>إعدادات الصيانة</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>الإعداد</th>
                                            <th>القيمة</th>
                                            <th>الوصف</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><strong>وضع الصيانة</strong></td>
                                            <td>
                                                <span class="badge <?php echo ($maintenance_settings['maintenance_mode'] ?? '0') == '1' ? 'bg-warning' : 'bg-success'; ?>">
                                                    <?php echo ($maintenance_settings['maintenance_mode'] ?? '0') == '1' ? 'مفعل' : 'معطل'; ?>
                                                </span>
                                            </td>
                                            <td>تفعيل أو إلغاء وضع الصيانة</td>
                                        </tr>
                                        <tr>
                                            <td><strong>رسالة الصيانة</strong></td>
                                            <td><?php echo htmlspecialchars($maintenance_settings['maintenance_message'] ?? 'غير محدد'); ?></td>
                                            <td>الرسالة التي تظهر للزوار</td>
                                        </tr>
                                        <tr>
                                            <td><strong>وقت انتهاء الصيانة</strong></td>
                                            <td><?php echo $maintenance_settings['maintenance_end_time'] ?? 'غير محدد'; ?></td>
                                            <td>الوقت المتوقع لانتهاء الصيانة</td>
                                        </tr>
                                        <tr>
                                            <td><strong>بريد التواصل</strong></td>
                                            <td><?php echo htmlspecialchars($maintenance_settings['maintenance_contact_email'] ?? 'غير محدد'); ?></td>
                                            <td>بريد إلكتروني للتواصل أثناء الصيانة</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- اختبار السيناريوهات -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-flask me-2"></i>اختبار السيناريوهات</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>السيناريو الحالي:</h6>
                                    <?php if (($maintenance_settings['maintenance_mode'] ?? '0') == '1'): ?>
                                        <div class="alert alert-warning">
                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                            <strong>وضع الصيانة مفعل</strong>
                                            <br>
                                            <?php if (isLoggedIn() && (isAdmin() || isModerator())): ?>
                                                أنت مدير/مشرف - يمكنك الوصول للموقع
                                            <?php else: ?>
                                                الزوار العاديون سيتم توجيههم لصفحة الصيانة
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-success">
                                            <i class="fas fa-check me-2"></i>
                                            <strong>وضع الصيانة معطل</strong>
                                            <br>
                                            جميع الزوار يمكنهم الوصول للموقع بشكل طبيعي
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-6">
                                    <h6>اختبارات سريعة:</h6>
                                    <div class="d-grid gap-2">
                                        <a href="maintenance.php" target="_blank" class="btn btn-outline-warning">
                                            <i class="fas fa-tools me-2"></i>معاينة صفحة الصيانة
                                        </a>
                                        <a href="index.php" target="_blank" class="btn btn-outline-primary">
                                            <i class="fas fa-home me-2"></i>اختبار الصفحة الرئيسية
                                        </a>
                                        <a href="articles.php" target="_blank" class="btn btn-outline-info">
                                            <i class="fas fa-newspaper me-2"></i>اختبار صفحة المقالات
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- معلومات تقنية -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-code me-2"></i>معلومات تقنية</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>معلومات الجلسة:</h6>
                                    <ul class="list-unstyled">
                                        <li><strong>مسجل الدخول:</strong> <?php echo isLoggedIn() ? 'نعم' : 'لا'; ?></li>
                                        <?php if (isLoggedIn()): ?>
                                            <li><strong>اسم المستخدم:</strong> <?php echo htmlspecialchars($_SESSION['username']); ?></li>
                                            <li><strong>نوع المستخدم:</strong> <?php echo $_SESSION['user_type']; ?></li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6>معلومات الصفحة:</h6>
                                    <ul class="list-unstyled">
                                        <li><strong>الملف الحالي:</strong> <?php echo basename($_SERVER['SCRIPT_NAME']); ?></li>
                                        <li><strong>المجلد:</strong> <?php echo basename(dirname($_SERVER['SCRIPT_NAME'])); ?></li>
                                        <li><strong>الرابط:</strong> <?php echo $_SERVER['REQUEST_URI']; ?></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- أدوات التحكم -->
                    <?php if (isLoggedIn() && (isAdmin() || isModerator())): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-success text-white">
                            <h6 class="mb-0"><i class="fas fa-tools me-2"></i>أدوات التحكم</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>تغيير وضع الصيانة:</h6>
                                    <form method="POST" class="mb-3">
                                        <input type="hidden" name="toggle_maintenance" value="1">
                                        <?php if (($maintenance_settings['maintenance_mode'] ?? '0') == '1'): ?>
                                            <button type="submit" class="btn btn-success" onclick="return confirm('هل تريد إلغاء وضع الصيانة؟')">
                                                <i class="fas fa-check me-2"></i>إلغاء وضع الصيانة
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" class="btn btn-warning" onclick="return confirm('هل تريد تفعيل وضع الصيانة؟')">
                                                <i class="fas fa-tools me-2"></i>تفعيل وضع الصيانة
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                    
                                    <?php
                                    // معالجة تغيير وضع الصيانة
                                    if (isset($_POST['toggle_maintenance'])) {
                                        try {
                                            $current_status = $maintenance_settings['maintenance_mode'] ?? '0';
                                            $new_status = $current_status == '1' ? '0' : '1';
                                            
                                            $update_query = "UPDATE site_settings SET setting_value = ? WHERE setting_key = 'maintenance_mode'";
                                            $update_stmt = $db->prepare($update_query);
                                            
                                            if ($update_stmt->execute([$new_status])) {
                                                echo "<div class='alert alert-success'>تم تغيير وضع الصيانة بنجاح</div>";
                                                echo "<script>setTimeout(function(){ location.reload(); }, 2000);</script>";
                                            } else {
                                                echo "<div class='alert alert-danger'>حدث خطأ في تغيير وضع الصيانة</div>";
                                            }
                                        } catch (Exception $e) {
                                            echo "<div class='alert alert-danger'>خطأ: " . $e->getMessage() . "</div>";
                                        }
                                    }
                                    ?>
                                </div>
                                <div class="col-md-6">
                                    <h6>روابط الإدارة:</h6>
                                    <div class="d-grid gap-2">
                                        <a href="admin/settings.php" class="btn btn-outline-primary">
                                            <i class="fas fa-cog me-2"></i>إعدادات الموقع
                                        </a>
                                        <a href="setup-maintenance.php" class="btn btn-outline-info">
                                            <i class="fas fa-wrench me-2"></i>إعداد الصيانة
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- روابط مفيدة -->
                    <div class="text-center">
                        <div class="d-flex gap-2 flex-wrap justify-content-center">
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-home me-2"></i>الرئيسية
                            </a>
                            <a href="maintenance.php" target="_blank" class="btn btn-warning">
                                <i class="fas fa-tools me-2"></i>صفحة الصيانة
                            </a>
                            <?php if (isLoggedIn() && (isAdmin() || isModerator())): ?>
                                <a href="admin/index.php" class="btn btn-primary">
                                    <i class="fas fa-tachometer-alt me-2"></i>لوحة التحكم
                                </a>
                            <?php endif; ?>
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