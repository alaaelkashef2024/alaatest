<?php
require_once 'config/config.php';
requireLogin();

$database = new Database();
$db = $database->getConnection();

// جلب إعدادات الموقع
$query_settings = "SELECT setting_key, setting_value FROM site_settings";
$stmt_settings = $db->prepare($query_settings);
$stmt_settings->execute();
$settings = [];
while ($row = $stmt_settings->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// إعداد متغيرات الصفحة
$page_title = 'الملف الشخصي - ' . ($settings['site_name'] ?? 'الكاشف نت');
$page_description = 'إدارة الملف الشخصي في ' . ($settings['site_name'] ?? 'الكاشف نت');
$page_keywords = 'ملف شخصي, إعدادات, ' . ($settings['site_keywords'] ?? '');

$success = '';
$error = '';

// معالجة تحديث الملف الشخصي
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = cleanInput($_POST['full_name'] ?? '');
    $email = cleanInput($_POST['email'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($full_name) || empty($email)) {
        $error = 'يرجى ملء جميع الحقول المطلوبة';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'البريد الإلكتروني غير صحيح';
    } else {
        // التحقق من عدم تكرار البريد الإلكتروني
        $query = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$email, $_SESSION['user_id']]);
        
        if ($stmt->rowCount() > 0) {
            $error = 'البريد الإلكتروني مستخدم من قبل مستخدم آخر';
        } else {
            // تحديث البيانات الأساسية
            $update_query = "UPDATE users SET full_name = ?, email = ? WHERE id = ?";
            $update_params = [$full_name, $email, $_SESSION['user_id']];
            
            // إذا تم إدخال كلمة مرور جديدة
            if (!empty($new_password)) {
                if (empty($current_password)) {
                    $error = 'يرجى إدخال كلمة المرور الحالية';
                } elseif ($new_password !== $confirm_password) {
                    $error = 'كلمة المرور الجديدة وتأكيدها غير متطابقين';
                } elseif (strlen($new_password) < 6) {
                    $error = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
                } else {
                    // التحقق من كلمة المرور الحالية
                    $check_query = "SELECT password FROM users WHERE id = ?";
                    $check_stmt = $db->prepare($check_query);
                    $check_stmt->execute([$_SESSION['user_id']]);
                    $current_hash = $check_stmt->fetchColumn();
                    
                    if (!password_verify($current_password, $current_hash)) {
                        $error = 'كلمة المرور الحالية غير صحيحة';
                    } else {
                        // تحديث كلمة المرور
                        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                        $update_query = "UPDATE users SET full_name = ?, email = ?, password = ? WHERE id = ?";
                        $update_params = [$full_name, $email, $new_hash, $_SESSION['user_id']];
                    }
                }
            }
            
            if (empty($error)) {
                $update_stmt = $db->prepare($update_query);
                if ($update_stmt->execute($update_params)) {
                    $success = 'تم تحديث الملف الشخصي بنجاح';
                    $_SESSION['full_name'] = $full_name;
                } else {
                    $error = 'حدث خطأ أثناء تحديث البيانات';
                }
            }
        }
    }
}

// جلب بيانات المستخدم
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: logout.php');
    exit();
}

// جلب إحصائيات المستخدم
$stats = [];

if (isModerator()) {
    // عدد المقالات
    $query = "SELECT COUNT(*) FROM articles WHERE author_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $stats['articles'] = $stmt->fetchColumn();
}

// عدد التعليقات
$query = "SELECT COUNT(*) FROM comments WHERE user_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$stats['comments'] = $stmt->fetchColumn();

$role_names = [
    USER_ADMIN => 'مدير',
    USER_MODERATOR => 'مشرف',
    USER_REGULAR => 'مستخدم عادي'
];

// تضمين الهيدر
include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row">
        <!-- الشريط الجانبي -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="fas fa-user-circle fa-5x text-primary"></i>
                    </div>
                    <h4 class="fw-bold mb-2"><?php echo htmlspecialchars($user['full_name']); ?></h4>
                    <p class="text-muted mb-2">@<?php echo htmlspecialchars($user['username']); ?></p>
                    <span class="badge bg-primary fs-6">
                        <?php echo $role_names[$user['role']] ?? 'غير محدد'; ?>
                    </span>
                    <div class="mt-3">
                        <small class="text-muted">
                            <i class="fas fa-calendar me-1"></i>
                            عضو منذ <?php echo date('F Y', strtotime($user['created_at'])); ?>
                        </small>
                    </div>
                </div>
            </div>
            
            <!-- إحصائيات المستخدم -->
            <div class="card shadow-sm mt-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-chart-bar me-2"></i>الإحصائيات
                    </h6>
                </div>
                <div class="card-body">
                    <?php if (isModerator()): ?>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-newspaper text-primary me-2"></i>
                                <span>المقالات</span>
                            </div>
                            <span class="badge bg-primary"><?php echo $stats['articles']; ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-comments text-success me-2"></i>
                            <span>التعليقات</span>
                        </div>
                        <span class="badge bg-success"><?php echo $stats['comments']; ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- المحتوى الرئيسي -->
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-edit me-2"></i>تحديث الملف الشخصي
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" class="needs-validation" novalidate>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label">الاسم الكامل *</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="full_name" 
                                       name="full_name" 
                                       value="<?php echo htmlspecialchars($user['full_name']); ?>" 
                                       required>
                                <div class="invalid-feedback">
                                    يرجى إدخال الاسم الكامل
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">البريد الإلكتروني *</label>
                                <input type="email" 
                                       class="form-control" 
                                       id="email" 
                                       name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" 
                                       required>
                                <div class="invalid-feedback">
                                    يرجى إدخال بريد إلكتروني صحيح
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">اسم المستخدم</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="username" 
                                       value="<?php echo htmlspecialchars($user['username']); ?>" 
                                       readonly>
                                <small class="form-text text-muted">لا يمكن تغيير اسم المستخدم</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="role" class="form-label">الدور</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="role" 
                                       value="<?php echo $role_names[$user['role']] ?? 'غير محدد'; ?>" 
                                       readonly>
                            </div>
                        </div>
                        
                        <hr class="my-4">
                        
                        <h6 class="mb-3">
                            <i class="fas fa-lock me-2"></i>تغيير كلمة المرور
                        </h6>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="current_password" class="form-label">كلمة المرور الحالية</label>
                                <input type="password" 
                                       class="form-control" 
                                       id="current_password" 
                                       name="current_password">
                                <small class="form-text text-muted">اتركها فارغة إذا لم ترد تغيير كلمة المرور</small>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="new_password" class="form-label">كلمة المرور الجديدة</label>
                                <input type="password" 
                                       class="form-control" 
                                       id="new_password" 
                                       name="new_password" 
                                       minlength="6">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="confirm_password" class="form-label">تأكيد كلمة المرور</label>
                                <input type="password" 
                                       class="form-control" 
                                       id="confirm_password" 
                                       name="confirm_password" 
                                       minlength="6">
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>حفظ التغييرات
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// التحقق من صحة النموذج
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();

// التحقق من تطابق كلمات المرور
document.getElementById('confirm_password').addEventListener('input', function() {
    var newPassword = document.getElementById('new_password').value;
    var confirmPassword = this.value;
    
    if (newPassword !== confirmPassword) {
        this.setCustomValidity('كلمات المرور غير متطابقة');
    } else {
        this.setCustomValidity('');
    }
});
</script>

<?php
// تضمين الفوتر
include 'includes/footer.php';
?>