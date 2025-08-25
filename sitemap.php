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
$page_title = 'خريطة الموقع - ' . ($settings['site_name'] ?? 'الكاشف نت');
$page_description = 'خريطة شاملة لجميع صفحات ومحتويات ' . ($settings['site_name'] ?? 'الكاشف نت');
$page_keywords = 'خريطة الموقع, فهرس, محتويات, ' . ($settings['site_keywords'] ?? '');

// جلب التصنيفات
$categories_query = "SELECT c.*, COUNT(a.id) as articles_count 
                     FROM categories c 
                     LEFT JOIN articles a ON c.id = a.category_id AND a.status = 1
                     WHERE c.status = 1 
                     GROUP BY c.id 
                     ORDER BY c.name";
$categories_stmt = $db->prepare($categories_query);
$categories_stmt->execute();
$categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب المقالات الحديثة
$recent_articles_query = "SELECT a.id, a.title, a.created_at, c.name as category_name
                          FROM articles a 
                          LEFT JOIN categories c ON a.category_id = c.id
                          WHERE a.status = 1 
                          ORDER BY a.created_at DESC 
                          LIMIT 20";
$recent_stmt = $db->prepare($recent_articles_query);
$recent_stmt->execute();
$recent_articles = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب الصفحات الثابتة
$pages_query = "SELECT id, title, slug, created_at FROM pages WHERE status = 1 ORDER BY title";
$pages_stmt = $db->prepare($pages_query);
$pages_stmt->execute();
$pages = $pages_stmt->fetchAll(PDO::FETCH_ASSOC);

// تضمين الهيدر
include 'includes/header.php';
?>

<!-- صفحة خريطة الموقع -->
<div class="sitemap-page">
    <!-- قسم العنوان -->
    <section class="hero-section py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h1 class="display-5 fw-bold mb-4" data-aos="fade-up">
                        <i class="fas fa-sitemap me-3"></i>خريطة الموقع
                    </h1>
                    <p class="lead mb-4" data-aos="fade-up" data-aos-delay="100">
                        دليل شامل لجميع صفحات ومحتويات الموقع
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- محتوى خريطة الموقع -->
    <section class="py-5">
        <div class="container">
            <div class="row g-5">
                <!-- الصفحات الرئيسية -->
                <div class="col-lg-6">
                    <div class="sitemap-section" data-aos="fade-up">
                        <div class="card h-100">
                            <div class="card-header">
                                <h3 class="h5 mb-0">
                                    <i class="fas fa-home me-2 text-primary"></i>الصفحات الرئيسية
                                </h3>
                            </div>
                            <div class="card-body">
                                <ul class="list-unstyled sitemap-list">
                                    <li class="mb-2">
                                        <a href="index.php" class="text-decoration-none">
                                            <i class="fas fa-home me-2"></i>الصفحة الرئيسية
                                        </a>
                                    </li>
                                    <li class="mb-2">
                                        <a href="articles.php" class="text-decoration-none">
                                            <i class="fas fa-newspaper me-2"></i>المقالات
                                        </a>
                                    </li>
                                    <li class="mb-2">
                                        <a href="search.php" class="text-decoration-none">
                                            <i class="fas fa-search me-2"></i>البحث
                                        </a>
                                    </li>
                                    <li class="mb-2">
                                        <a href="contact.php" class="text-decoration-none">
                                            <i class="fas fa-envelope me-2"></i>اتصل بنا
                                        </a>
                                    </li>
                                    <?php if (!isLoggedIn()): ?>
                                        <li class="mb-2">
                                            <a href="login.php" class="text-decoration-none">
                                                <i class="fas fa-sign-in-alt me-2"></i>تسجيل الدخول
                                            </a>
                                        </li>
                                        <li class="mb-2">
                                            <a href="register.php" class="text-decoration-none">
                                                <i class="fas fa-user-plus me-2"></i>إنشاء حساب
                                            </a>
                                        </li>
                                    <?php else: ?>
                                        <li class="mb-2">
                                            <a href="profile.php" class="text-decoration-none">
                                                <i class="fas fa-user me-2"></i>الملف الشخصي
                                            </a>
                                        </li>
                                        <?php if (isModerator()): ?>
                                            <li class="mb-2">
                                                <a href="admin/" class="text-decoration-none">
                                                    <i class="fas fa-cog me-2"></i>لوحة التحكم
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- التصنيفات -->
                <div class="col-lg-6">
                    <div class="sitemap-section" data-aos="fade-up" data-aos-delay="100">
                        <div class="card h-100">
                            <div class="card-header">
                                <h3 class="h5 mb-0">
                                    <i class="fas fa-tags me-2 text-success"></i>التصنيفات
                                </h3>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($categories)): ?>
                                    <ul class="list-unstyled sitemap-list">
                                        <?php foreach ($categories as $category): ?>
                                            <li class="mb-2">
                                                <a href="articles.php?category=<?php echo $category['id']; ?>" 
                                                   class="text-decoration-none d-flex justify-content-between align-items-center">
                                                    <span>
                                                        <i class="fas fa-tag me-2"></i>
                                                        <?php echo htmlspecialchars($category['name']); ?>
                                                    </span>
                                                    <span class="badge bg-secondary">
                                                        <?php echo $category['articles_count']; ?>
                                                    </span>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p class="text-muted">لا توجد تصنيفات متاحة</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- الصفحات الثابتة -->
                <?php if (!empty($pages)): ?>
                    <div class="col-lg-6">
                        <div class="sitemap-section" data-aos="fade-up" data-aos-delay="200">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h3 class="h5 mb-0">
                                        <i class="fas fa-file-alt me-2 text-info"></i>الصفحات الثابتة
                                    </h3>
                                </div>
                                <div class="card-body">
                                    <ul class="list-unstyled sitemap-list">
                                        <?php foreach ($pages as $page): ?>
                                            <li class="mb-2">
                                                <a href="page.php?slug=<?php echo htmlspecialchars($page['slug']); ?>" 
                                                   class="text-decoration-none">
                                                    <i class="fas fa-file-alt me-2"></i>
                                                    <?php echo htmlspecialchars($page['title']); ?>
                                                </a>
                                                <small class="text-muted d-block ms-4">
                                                    <?php echo date('Y-m-d', strtotime($page['created_at'])); ?>
                                                </small>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- المقالات الحديثة -->
                <div class="col-lg-6">
                    <div class="sitemap-section" data-aos="fade-up" data-aos-delay="300">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h3 class="h5 mb-0">
                                    <i class="fas fa-newspaper me-2 text-warning"></i>المقالات الحديثة
                                </h3>
                                <a href="articles.php" class="btn btn-sm btn-outline-primary">
                                    عرض الكل
                                </a>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($recent_articles)): ?>
                                    <ul class="list-unstyled sitemap-list">
                                        <?php foreach ($recent_articles as $article): ?>
                                            <li class="mb-3">
                                                <a href="article.php?id=<?php echo $article['id']; ?>" 
                                                   class="text-decoration-none">
                                                    <i class="fas fa-newspaper me-2"></i>
                                                    <?php echo htmlspecialchars($article['title']); ?>
                                                </a>
                                                <div class="ms-4">
                                                    <?php if (!empty($article['category_name'])): ?>
                                                        <small class="text-muted">
                                                            <i class="fas fa-tag me-1"></i>
                                                            <?php echo htmlspecialchars($article['category_name']); ?>
                                                        </small>
                                                    <?php endif; ?>
                                                    <small class="text-muted ms-2">
                                                        <i class="fas fa-calendar me-1"></i>
                                                        <?php echo date('Y-m-d', strtotime($article['created_at'])); ?>
                                                    </small>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p class="text-muted">لا توجد مقالات متاحة</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- إحصائيات الموقع -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <h3 class="text-center mb-5" data-aos="fade-up">
                        <i class="fas fa-chart-bar me-2"></i>إحصائيات الموقع
                    </h3>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-lg-3 col-md-6" data-aos="fade-up">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-newspaper fa-3x text-primary mb-3"></i>
                            <h4 class="fw-bold">
                                <?php
                                $articles_count_query = "SELECT COUNT(*) FROM articles WHERE status = 1";
                                $articles_count_stmt = $db->prepare($articles_count_query);
                                $articles_count_stmt->execute();
                                echo number_format($articles_count_stmt->fetchColumn());
                                ?>
                            </h4>
                            <p class="text-muted mb-0">مقال</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-tags fa-3x text-success mb-3"></i>
                            <h4 class="fw-bold"><?php echo number_format(count($categories)); ?></h4>
                            <p class="text-muted mb-0">تصنيف</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-file-alt fa-3x text-info mb-3"></i>
                            <h4 class="fw-bold"><?php echo number_format(count($pages)); ?></h4>
                            <p class="text-muted mb-0">صفحة</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="300">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-comments fa-3x text-warning mb-3"></i>
                            <h4 class="fw-bold">
                                <?php
                                $comments_count_query = "SELECT COUNT(*) FROM comments WHERE status = 1";
                                $comments_count_stmt = $db->prepare($comments_count_query);
                                $comments_count_stmt->execute();
                                echo number_format($comments_count_stmt->fetchColumn());
                                ?>
                            </h4>
                            <p class="text-muted mb-0">تعليق</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- روابط مفيدة -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="text-center mb-5" data-aos="fade-up">
                        <h3 class="mb-4">
                            <i class="fas fa-link me-2"></i>روابط مفيدة
                        </h3>
                    </div>
                    
                    <div class="row g-4">
                        <div class="col-md-4" data-aos="fade-up">
                            <div class="card text-center h-100">
                                <div class="card-body">
                                    <i class="fas fa-rss fa-3x text-primary mb-3"></i>
                                    <h5>RSS Feed</h5>
                                    <p class="text-muted">اشترك في تحديثات الموقع</p>
                                    <a href="rss.php" class="btn btn-outline-primary">
                                        <i class="fas fa-rss me-2"></i>RSS
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                            <div class="card text-center h-100">
                                <div class="card-body">
                                    <i class="fas fa-sitemap fa-3x text-success mb-3"></i>
                                    <h5>XML Sitemap</h5>
                                    <p class="text-muted">خريطة الموقع لمحركات البحث</p>
                                    <a href="sitemap.xml" class="btn btn-outline-success">
                                        <i class="fas fa-download me-2"></i>XML
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                            <div class="card text-center h-100">
                                <div class="card-body">
                                    <i class="fas fa-archive fa-3x text-info mb-3"></i>
                                    <h5>الأرشيف</h5>
                                    <p class="text-muted">تصفح المقالات حسب التاريخ</p>
                                    <a href="archive.php" class="btn btn-outline-info">
                                        <i class="fas fa-calendar me-2"></i>الأرشيف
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
.sitemap-list li {
    padding: 8px 0;
    border-bottom: 1px solid #f0f0f0;
}

.sitemap-list li:last-child {
    border-bottom: none;
}

.sitemap-list a {
    color: #333;
    transition: color 0.3s ease;
}

.sitemap-list a:hover {
    color: #007bff;
}

.sitemap-section .card {
    transition: transform 0.3s ease;
}

.sitemap-section .card:hover {
    transform: translateY(-5px);
}

@media (max-width: 768px) {
    .sitemap-list {
        font-size: 0.9rem;
    }
    
    .card-body {
        padding: 1rem;
    }
}
</style>

<?php
// تضمين الفوتر
include 'includes/footer.php';
?>