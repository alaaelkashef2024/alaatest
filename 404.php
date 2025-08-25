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
$page_title = 'الصفحة غير موجودة - ' . ($settings['site_name'] ?? 'الكاشف نت');
$page_description = 'الصفحة التي تبحث عنها غير موجودة';
$page_keywords = '404, صفحة غير موجودة, خطأ';

// جلب المقالات الحديثة للاقتراحات
$recent_articles_query = "SELECT id, title, image, created_at FROM articles WHERE status = 1 ORDER BY created_at DESC LIMIT 6";
$recent_stmt = $db->prepare($recent_articles_query);
$recent_stmt->execute();
$recent_articles = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

// تعيين رمز الاستجابة 404
http_response_code(404);

// تضمين الهيدر
include 'includes/header.php';
?>

<!-- صفحة 404 -->
<div class="error-page">
    <!-- قسم الخطأ الرئيسي -->
    <section class="hero-section py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <!-- رقم الخطأ -->
                    <div class="error-number mb-4" data-aos="fade-up">
                        <h1 class="display-1 fw-bold text-primary mb-0" style="font-size: 8rem;">404</h1>
                    </div>
                    
                    <!-- رسالة الخطأ -->
                    <div class="error-message mb-5" data-aos="fade-up" data-aos-delay="100">
                        <h2 class="h3 fw-bold mb-3">الصفحة غير موجودة!</h2>
                        <p class="lead text-muted mb-4">
                            عذراً، الصفحة التي تبحث عنها غير موجودة أو تم نقلها إلى مكان آخر.
                        </p>
                    </div>
                    
                    <!-- أزرار التنقل -->
                    <div class="error-actions mb-5" data-aos="fade-up" data-aos-delay="200">
                        <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center">
                            <a href="index.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-home me-2"></i>العودة للرئيسية
                            </a>
                            <a href="articles.php" class="btn btn-outline-primary btn-lg">
                                <i class="fas fa-newspaper me-2"></i>تصفح المقالات
                            </a>
                            <button class="btn btn-outline-secondary btn-lg" onclick="history.back()">
                                <i class="fas fa-arrow-right me-2"></i>العودة للخلف
                            </button>
                        </div>
                    </div>
                    
                    <!-- نموذج البحث -->
                    <div class="error-search" data-aos="fade-up" data-aos-delay="300">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h5 class="card-title mb-3">
                                    <i class="fas fa-search me-2"></i>ابحث عما تريد
                                </h5>
                                <form method="GET" action="search.php" class="row g-3">
                                    <div class="col-md-8">
                                        <input type="text" 
                                               class="form-control form-control-lg" 
                                               name="q" 
                                               placeholder="ابحث في الموقع..."
                                               required>
                                    </div>
                                    <div class="col-md-4">
                                        <button type="submit" class="btn btn-primary btn-lg w-100">
                                            <i class="fas fa-search me-2"></i>بحث
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- قسم الاقتراحات -->
    <?php if (!empty($recent_articles)): ?>
        <section class="py-5 bg-light">
            <div class="container">
                <div class="row">
                    <div class="col-12">
                        <h3 class="text-center mb-5" data-aos="fade-up">
                            <i class="fas fa-lightbulb me-2"></i>ربما تبحث عن هذا
                        </h3>
                    </div>
                </div>
                
                <div class="row g-4">
                    <?php foreach ($recent_articles as $index => $article): ?>
                        <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                            <div class="card h-100 shadow-sm">
                                <?php if (!empty($article['image'])): ?>
                                    <img src="<?php echo htmlspecialchars($article['image']); ?>" 
                                         class="card-img-top" 
                                         alt="<?php echo htmlspecialchars($article['title']); ?>"
                                         loading="lazy">
                                <?php else: ?>
                                    <div class="card-img-top bg-light d-flex align-items-center justify-content-center">
                                        <i class="fas fa-newspaper fa-3x text-muted"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title">
                                        <a href="article.php?id=<?php echo $article['id']; ?>" 
                                           class="text-decoration-none text-dark">
                                            <?php echo htmlspecialchars($article['title']); ?>
                                        </a>
                                    </h5>
                                    
                                    <div class="card-footer bg-transparent border-0 px-0 pb-0 mt-auto">
                                        <small class="text-muted">
                                            <i class="fas fa-calendar me-1"></i>
                                            <?php echo date('d F Y', strtotime($article['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- قسم المساعدة -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="text-center mb-5" data-aos="fade-up">
                        <h3 class="mb-4">
                            <i class="fas fa-question-circle me-2"></i>هل تحتاج مساعدة؟
                        </h3>
                        <p class="text-muted mb-4">
                            إذا كنت تواجه مشكلة في العثور على ما تبحث عنه، يمكنك التواصل معنا
                        </p>
                    </div>
                    
                    <div class="row g-4">
                        <div class="col-md-4" data-aos="fade-up">
                            <div class="card text-center h-100">
                                <div class="card-body">
                                    <i class="fas fa-envelope fa-3x text-primary mb-3"></i>
                                    <h5>اتصل بنا</h5>
                                    <p class="text-muted">أرسل لنا رسالة وسنساعدك</p>
                                    <a href="contact.php" class="btn btn-outline-primary">
                                        <i class="fas fa-paper-plane me-2"></i>إرسال رسالة
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                            <div class="card text-center h-100">
                                <div class="card-body">
                                    <i class="fas fa-map-marker-alt fa-3x text-success mb-3"></i>
                                    <h5>خريطة الموقع</h5>
                                    <p class="text-muted">تصفح جميع صفحات الموقع</p>
                                    <a href="sitemap.php" class="btn btn-outline-success">
                                        <i class="fas fa-sitemap me-2"></i>عرض الخريطة
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                            <div class="card text-center h-100">
                                <div class="card-body">
                                    <i class="fas fa-tags fa-3x text-info mb-3"></i>
                                    <h5>التصنيفات</h5>
                                    <p class="text-muted">استكشف المحتوى حسب الموضوع</p>
                                    <a href="articles.php" class="btn btn-outline-info">
                                        <i class="fas fa-list me-2"></i>عرض التصنيفات
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<style>
.error-page {
    min-height: 80vh;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.error-number h1 {
    background: linear-gradient(45deg, #007bff, #0056b3);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    text-shadow: 0 4px 8px rgba(0,123,255,0.3);
}

@media (max-width: 768px) {
    .error-number h1 {
        font-size: 5rem !important;
    }
    
    .error-actions .d-flex {
        flex-direction: column;
    }
    
    .error-search .row {
        flex-direction: column;
    }
}
</style>

<script>
// تركيز على حقل البحث
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.querySelector('input[name="q"]');
    if (searchInput) {
        setTimeout(() => {
            searchInput.focus();
        }, 1000);
    }
});

// تتبع الأخطاء 404 (اختياري)
if (typeof gtag !== 'undefined') {
    gtag('event', 'page_view', {
        page_title: '404 Error',
        page_location: window.location.href
    });
}
</script>

<?php
// تضمين الفوتر
include 'includes/footer.php';
?>