<?php
require_once 'config/config.php';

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
$page_title = 'اختبار القائمة - ' . ($settings['site_name'] ?? 'الكاشف نت');
$page_description = 'صفحة اختبار للقائمة المتجاوبة';
$page_keywords = 'اختبار, قائمة, navbar';

// تضمين الهيدر
include 'includes/header.php';
?>

<!-- صفحة اختبار القائمة -->
<div class="test-page">
    <section class="py-5" style="margin-top: 80px;">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="text-center mb-5">
                        <h1 class="display-4 fw-bold mb-4">اختبار القائمة المتجاوبة</h1>
                        <p class="lead">هذه صفحة لاختبار عمل القائمة الجانبية (Offcanvas) على الأجهزة المختلفة</p>
                    </div>
                    
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <i class="fas fa-mobile-alt me-2"></i>الأجهزة المحمولة
                                    </h5>
                                    <p class="card-text">
                                        على الأجهزة المحمولة، يجب أن تظهر أيقونة القائمة (☰) في أعلى يمين الشاشة.
                                        عند النقر عليها، يجب أن تنزلق القائمة من اليمين.
                                    </p>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle me-2"></i>
                                        جرب تصغير نافذة المتصفح لأقل من 992px لرؤية القائمة المحمولة
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <i class="fas fa-desktop me-2"></i>الشاشات الكبيرة
                                    </h5>
                                    <p class="card-text">
                                        على الشاشات الكبيرة، يجب أن تظهر روابط المستخدم وحقل البحث مباشرة في شريط التنقل.
                                    </p>
                                    <div class="alert alert-success">
                                        <i class="fas fa-check-circle me-2"></i>
                                        على الشاشات أكبر من 992px تظهر القائمة الكاملة
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mt-5">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-cog me-2"></i>معلومات تقنية
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <strong>عرض الشاشة الحالي:</strong>
                                            <span id="screenWidth" class="badge bg-primary"></span>
                                        </div>
                                        <div class="col-md-4">
                                            <strong>نوع الجهاز:</strong>
                                            <span id="deviceType" class="badge bg-info"></span>
                                        </div>
                                        <div class="col-md-4">
                                            <strong>حالة القائمة:</strong>
                                            <span id="navbarStatus" class="badge bg-success"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center mt-5">
                        <a href="index.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-home me-2"></i>العودة للرئيسية
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
// معلومات الشاشة والجهاز
function updateScreenInfo() {
    const width = window.innerWidth;
    const screenWidthElement = document.getElementById('screenWidth');
    const deviceTypeElement = document.getElementById('deviceType');
    const navbarStatusElement = document.getElementById('navbarStatus');
    
    if (screenWidthElement) {
        screenWidthElement.textContent = width + 'px';
    }
    
    if (deviceTypeElement) {
        let deviceType = '';
        if (width < 576) {
            deviceType = 'هاتف صغير';
        } else if (width < 768) {
            deviceType = 'هاتف كبير';
        } else if (width < 992) {
            deviceType = 'جهاز لوحي';
        } else if (width < 1200) {
            deviceType = 'كمبيوتر محمول';
        } else {
            deviceType = 'شاشة كبيرة';
        }
        deviceTypeElement.textContent = deviceType;
    }
    
    if (navbarStatusElement) {
        const navbarToggler = document.querySelector('.navbar-toggler');
        const isVisible = navbarToggler && window.getComputedStyle(navbarToggler).display !== 'none';
        navbarStatusElement.textContent = isVisible ? 'قائمة محمولة' : 'قائمة سطح المكتب';
        navbarStatusElement.className = isVisible ? 'badge bg-warning' : 'badge bg-success';
    }
}

// تحديث المعلومات عند تحميل الصفحة وتغيير حجم النافذة
document.addEventListener('DOMContentLoaded', updateScreenInfo);
window.addEventListener('resize', updateScreenInfo);

// اختبار الـ offcanvas
document.addEventListener('DOMContentLoaded', function() {
    const offcanvasElement = document.getElementById('offcanvasNavbar');
    if (offcanvasElement) {
        offcanvasElement.addEventListener('show.bs.offcanvas', function() {
            console.log('Offcanvas is opening');
        });
        
        offcanvasElement.addEventListener('shown.bs.offcanvas', function() {
            console.log('Offcanvas is fully opened');
        });
        
        offcanvasElement.addEventListener('hide.bs.offcanvas', function() {
            console.log('Offcanvas is closing');
        });
        
        offcanvasElement.addEventListener('hidden.bs.offcanvas', function() {
            console.log('Offcanvas is fully closed');
        });
    }
});
</script>

<?php
// تضمين الفوتر
include 'includes/footer.php';
?>