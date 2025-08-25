<?php
require_once 'config/config.php';

// إعداد متغيرات الصفحة
$page_title = 'اختبار التنقل - الكاشف نت';
$page_description = 'اختبار روابط التنقل';
$page_keywords = 'اختبار, تنقل, روابط';

// تضمين الهيدر
include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-bars me-2"></i>اختبار روابط التنقل
                    </h4>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h5><i class="fas fa-info-circle me-2"></i>تعليمات الاختبار:</h5>
                        <ol>
                            <li><strong>للشاشات الكبيرة:</strong> انقر على اسم المستخدم في الأعلى لفتح القائمة المنسدلة</li>
                            <li><strong>للهواتف المحمولة:</strong> انقر على زر القائمة (☰) لفتح القائمة الجانبية</li>
                            <li>تحقق من وجود رابط "الملف الشخصي" فوق رابط "تسجيل الخروج"</li>
                        </ol>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <h6><i class="fas fa-desktop me-2"></i>الشاشات الكبيرة:</h6>
                            <div class="border p-3 rounded mb-3">
                                <div class="dropdown">
                                    <button class="btn btn-outline-primary dropdown-toggle" 
                                            type="button" 
                                            data-bs-toggle="dropdown">
                                        <i class="fas fa-user me-1"></i>
                                        <?php echo isLoggedIn() ? htmlspecialchars($_SESSION['username']) : 'مستخدم تجريبي'; ?>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <a class="dropdown-item" href="profile.php">
                                                <i class="fas fa-user me-2"></i>الملف الشخصي
                                            </a>
                                        </li>
                                        <?php if (isLoggedIn() && isModerator()): ?>
                                            <li>
                                                <a class="dropdown-item" href="admin/">
                                                    <i class="fas fa-cog me-2"></i>لوحة التحكم
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                        <?php endif; ?>
                                        <li>
                                            <a class="dropdown-item text-danger" href="logout.php">
                                                <i class="fas fa-sign-out-alt me-2"></i>تسجيل الخروج
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <h6><i class="fas fa-mobile-alt me-2"></i>الهواتف المحمولة:</h6>
                            <div class="border p-3 rounded mb-3">
                                <div class="list-group">
                                    <a href="profile.php" class="list-group-item list-group-item-action">
                                        <i class="fas fa-user me-2"></i>الملف الشخصي
                                    </a>
                                    <?php if (isLoggedIn() && isModerator()): ?>
                                        <a href="admin/" class="list-group-item list-group-item-action">
                                            <i class="fas fa-cog me-2"></i>لوحة التحكم
                                        </a>
                                        <div class="list-group-item p-1">
                                            <hr class="my-1">
                                        </div>
                                    <?php endif; ?>
                                    <a href="logout.php" class="list-group-item list-group-item-action text-danger">
                                        <i class="fas fa-sign-out-alt me-2"></i>تسجيل الخروج
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-success">
                        <h6><i class="fas fa-check me-2"></i>حالة تسجيل الدخول:</h6>
                        <?php if (isLoggedIn()): ?>
                            <p class="mb-0">
                                <strong>مسجل الدخول:</strong> <?php echo htmlspecialchars($_SESSION['username']); ?>
                                <br>
                                <strong>الدور:</strong> 
                                <?php 
                                if (isAdmin()) echo 'مدير';
                                elseif (isModerator()) echo 'مشرف';
                                else echo 'مستخدم عادي';
                                ?>
                            </p>
                        <?php else: ?>
                            <p class="mb-0">
                                <strong>غير مسجل الدخول</strong>
                                <br>
                                <a href="login.php" class="btn btn-sm btn-primary mt-2">تسجيل الدخول</a>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="alert alert-warning">
                        <h6><i class="fas fa-exclamation-triangle me-2"></i>اختبار الروابط:</h6>
                        <div class="d-grid gap-2 d-md-flex">
                            <a href="profile.php" class="btn btn-outline-primary">
                                <i class="fas fa-user me-2"></i>اختبار الملف الشخصي
                            </a>
                            <?php if (isLoggedIn() && isModerator()): ?>
                                <a href="admin/" class="btn btn-outline-success">
                                    <i class="fas fa-cog me-2"></i>اختبار لوحة التحكم
                                </a>
                            <?php endif; ?>
                            <a href="logout.php" class="btn btn-outline-danger" onclick="return confirm('هل تريد تسجيل الخروج؟')">
                                <i class="fas fa-sign-out-alt me-2"></i>اختبار تسجيل الخروج
                            </a>
                        </div>
                    </div>

                    <div class="text-center">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-home me-2"></i>العودة للرئيسية
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.dropdown-menu {
    min-width: 200px;
}

@media (max-width: 768px) {
    .card-body {
        padding: 1rem;
    }
}
</style>

<?php
// تضمين الفوتر
include 'includes/footer.php';
?>