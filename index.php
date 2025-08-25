<?php
require_once 'config/config.php';

$database = new Database();
$db = $database->getConnection();

// جلب المقالات المنشورة
$query = "SELECT a.*, u.full_name as author_name, c.name as category_name 
          FROM articles a 
          LEFT JOIN users u ON a.author_id = u.id 
          LEFT JOIN categories c ON a.category_id = c.id 
          WHERE a.status = 1 
          ORDER BY a.created_at DESC 
          LIMIT 10";
$stmt = $db->prepare($query);
$stmt->execute();
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب المقالات المميزة
$query_featured = "SELECT a.*, u.full_name as author_name 
                   FROM articles a 
                   LEFT JOIN users u ON a.author_id = u.id 
                   WHERE a.status = 1 AND a.featured = 1 
                   ORDER BY a.created_at DESC 
                   LIMIT 3";
$stmt_featured = $db->prepare($query_featured);
$stmt_featured->execute();
$featured_articles = $stmt_featured->fetchAll(PDO::FETCH_ASSOC);

// جلب التصنيفات
$query_categories = "SELECT * FROM categories WHERE status = 1 ORDER BY name";
$stmt_categories = $db->prepare($query_categories);
$stmt_categories->execute();
$categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);

// جلب إعدادات الموقع
$query_settings = "SELECT setting_key, setting_value FROM site_settings";
$stmt_settings = $db->prepare($query_settings);
$stmt_settings->execute();
$settings = [];
while ($row = $stmt_settings->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// إعداد متغيرات الصفحة
$page_title = $settings['site_name'] ?? 'الكاشف نت';
$page_description = $settings['site_description'] ?? 'موقعكم الأول للأخبار والمقالات المتنوعة';
$page_keywords = $settings['site_keywords'] ?? 'أخبار, مقالات, الكاشف نت';

// تضمين الهيدر
include 'includes/header.php';
?>

<!-- قسم البطل الرئيسي -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8 mx-auto text-center">
                <h1 class="display-4 fw-bold mb-4" data-aos="fade-up">
                    مرحباً بكم في <?php echo htmlspecialchars($page_title); ?>
                </h1>
                <p class="lead mb-4" data-aos="fade-up" data-aos-delay="100">
                    <?php echo htmlspecialchars($page_description); ?>
                </p>
                <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center" data-aos="fade-up" data-aos-delay="200">
                    <a href="articles.php" class="btn btn-light btn-lg px-4">
                        <i class="fas fa-newspaper me-2"></i>تصفح المقالات
                    </a>
                    <a href="register.php" class="btn btn-outline-light btn-lg px-4">
                        <i class="fas fa-user-plus me-2"></i>انضم إلينا
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- قسم المقالات المميزة -->
<?php if (!empty($featured_articles)): ?>
<section class="py-5">
    <div class="container">
        <h2 class="section-title text-center mb-5" data-aos="fade-up">
            <i class="fas fa-star text-warning me-2"></i>المقالات المميزة
        </h2>
        <div class="row g-4">
            <?php foreach ($featured_articles as $index => $article): ?>
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                    <div class="card h-100 shadow-sm">
                        <?php if (!empty($article['featured_image'])): ?>
                            <img src="uploads/<?php echo htmlspecialchars($article['featured_image']); ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo htmlspecialchars($article['title']); ?>"
                                 loading="lazy">
                        <?php else: ?>
                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center">
                                <i class="fas fa-image fa-3x text-muted"></i>
                            </div>
                        <?php endif; ?>
                        <div class="card-body d-flex flex-column">
                            <div class="mb-2">
                                <span class="featured-badge">
                                    <i class="fas fa-star me-1"></i>مميز
                                </span>
                            </div>
                            <h5 class="card-title">
                                <a href="article.php?id=<?php echo $article['id']; ?>" 
                                   class="text-decoration-none text-dark">
                                    <?php echo htmlspecialchars($article['title']); ?>
                                </a>
                            </h5>
                            <p class="card-text text-muted flex-grow-1">
                                <?php echo htmlspecialchars(substr($article['content'], 0, 150)) . '...'; ?>
                            </p>
                            <div class="article-meta d-flex justify-content-between align-items-center mt-auto">
                                <small class="text-muted">
                                    <i class="fas fa-user me-1"></i>
                                    <?php echo htmlspecialchars($article['author_name'] ?? 'مجهول'); ?>
                                </small>
                                <small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i>
                                    <?php echo date('Y-m-d', strtotime($article['created_at'])); ?>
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

<!-- قسم الإحصائيات -->
<section class="stats-section py-5">
    <div class="container">
        <div class="row g-4 text-center">
            <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="0">
                <div class="stat-card">
                    <div class="stat-icon bg-primary mx-auto mb-3">
                        <i class="fas fa-newspaper"></i>
                    </div>
                    <h3 class="fw-bold text-primary mb-2">
                        <?php 
                        $stmt = $db->prepare("SELECT COUNT(*) FROM articles WHERE status = 1");
                        $stmt->execute();
                        echo number_format($stmt->fetchColumn());
                        ?>
                    </h3>
                    <p class="text-muted mb-0">مقال منشور</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-card">
                    <div class="stat-icon bg-success mx-auto mb-3">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3 class="fw-bold text-success mb-2">
                        <?php 
                        $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE status = 1");
                        $stmt->execute();
                        echo number_format($stmt->fetchColumn());
                        ?>
                    </h3>
                    <p class="text-muted mb-0">عضو مسجل</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-card">
                    <div class="stat-icon bg-info mx-auto mb-3">
                        <i class="fas fa-list"></i>
                    </div>
                    <h3 class="fw-bold text-info mb-2">
                        <?php 
                        $stmt = $db->prepare("SELECT COUNT(*) FROM categories WHERE status = 1");
                        $stmt->execute();
                        echo number_format($stmt->fetchColumn());
                        ?>
                    </h3>
                    <p class="text-muted mb-0">تصنيف متاح</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-card">
                    <div class="stat-icon bg-warning mx-auto mb-3">
                        <i class="fas fa-eye"></i>
                    </div>
                    <h3 class="fw-bold text-warning mb-2">
                        <?php 
                        $stmt = $db->prepare("SELECT SUM(views) FROM articles WHERE status = 1");
                        $stmt->execute();
                        echo number_format($stmt->fetchColumn() ?? 0);
                        ?>
                    </h3>
                    <p class="text-muted mb-0">مشاهدة إجمالية</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- قسم أحدث المقالات -->
<?php if (!empty($articles)): ?>
<section class="py-5">
    <div class="container">
        <h2 class="section-title text-center mb-5" data-aos="fade-up">
            <i class="fas fa-clock me-2"></i>أحدث المقالات
        </h2>
        <div class="row g-4">
            <?php foreach (array_slice($articles, 0, 6) as $index => $article): ?>
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                    <div class="card h-100 shadow-sm">
                        <?php if (!empty($article['featured_image'])): ?>
                            <img src="uploads/<?php echo htmlspecialchars($article['featured_image']); ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo htmlspecialchars($article['title']); ?>"
                                 loading="lazy">
                        <?php else: ?>
                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center">
                                <i class="fas fa-image fa-3x text-muted"></i>
                            </div>
                        <?php endif; ?>
                        <div class="card-body d-flex flex-column">
                            <?php if (!empty($article['category_name'])): ?>
                                <div class="mb-2">
                                    <span class="badge bg-secondary">
                                        <?php echo htmlspecialchars($article['category_name']); ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                            <h5 class="card-title">
                                <a href="article.php?id=<?php echo $article['id']; ?>" 
                                   class="text-decoration-none text-dark">
                                    <?php echo htmlspecialchars($article['title']); ?>
                                </a>
                            </h5>
                            <p class="card-text text-muted flex-grow-1">
                                <?php echo htmlspecialchars(substr($article['content'], 0, 120)) . '...'; ?>
                            </p>
                            <div class="article-meta d-flex justify-content-between align-items-center mt-auto">
                                <small class="text-muted">
                                    <i class="fas fa-user me-1"></i>
                                    <?php echo htmlspecialchars($article['author_name'] ?? 'مجهول'); ?>
                                </small>
                                <small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i>
                                    <?php echo date('Y-m-d', strtotime($article['created_at'])); ?>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-5" data-aos="fade-up">
            <a href="articles.php" class="btn btn-primary btn-lg">
                <i class="fas fa-arrow-left me-2"></i>عرض جميع المقالات
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<?php
// تضمين الفوتر
include 'includes/footer.php';
?>