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

// معالجة البحث
$search_query = isset($_GET['q']) ? cleanInput($_GET['q'] ?? '') : '';
$search_type = isset($_GET['type']) ? cleanInput($_GET['type'] ?? '') : 'all';
$page = isset($_GET['page']) ? max(1, (int)($_GET['page'] ?? 1)) : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

$results = [];
$total_results = 0;

if (!empty($search_query) && strlen($search_query) >= 2) {
    $search_term = '%' . $search_query . '%';
    
    if ($search_type === 'all' || $search_type === 'articles') {
        // البحث في المقالات
        $articles_query = "SELECT 'article' as type, a.id, a.title, a.content, a.featured_image, a.created_at, 
                                  u.full_name as author_name, c.name as category_name
                           FROM articles a 
                           LEFT JOIN users u ON a.author_id = u.id 
                           LEFT JOIN categories c ON a.category_id = c.id 
                           WHERE a.status = 1 AND (a.title LIKE ? OR a.content LIKE ?)
                           ORDER BY a.created_at DESC";
        
        if ($search_type === 'articles') {
            $articles_query .= " LIMIT $per_page OFFSET $offset";
        }
        
        $stmt = $db->prepare($articles_query);
        $stmt->execute([$search_term, $search_term]);
        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if ($search_type === 'all') {
            $results = array_merge($results, array_slice($articles, 0, 6));
        } else {
            $results = $articles;
        }
        
        // عدد النتائج الكلي للمقالات
        $count_query = "SELECT COUNT(*) FROM articles a WHERE a.status = 1 AND (a.title LIKE ? OR a.content LIKE ?)";
        $count_stmt = $db->prepare($count_query);
        $count_stmt->execute([$search_term, $search_term]);
        $articles_count = $count_stmt->fetchColumn();
        
        if ($search_type === 'articles') {
            $total_results = $articles_count;
        }
    }
    
    if ($search_type === 'all' || $search_type === 'pages') {
        // البحث في الصفحات
        $pages_query = "SELECT 'page' as type, p.id, p.title, p.content, p.image, p.created_at, 
                               u.full_name as author_name, '' as category_name
                        FROM pages p 
                        LEFT JOIN users u ON p.author_id = u.id 
                        WHERE p.status = 1 AND (p.title LIKE ? OR p.content LIKE ?)
                        ORDER BY p.created_at DESC";
        
        if ($search_type === 'pages') {
            $pages_query .= " LIMIT $per_page OFFSET $offset";
        }
        
        $stmt = $db->prepare($pages_query);
        $stmt->execute([$search_term, $search_term]);
        $pages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if ($search_type === 'all') {
            $results = array_merge($results, array_slice($pages, 0, 6));
        } else {
            $results = $pages;
        }
        
        // عدد النتائج الكلي للصفحات
        $count_query = "SELECT COUNT(*) FROM pages p WHERE p.status = 1 AND (p.title LIKE ? OR p.content LIKE ?)";
        $count_stmt = $db->prepare($count_query);
        $count_stmt->execute([$search_term, $search_term]);
        $pages_count = $count_stmt->fetchColumn();
        
        if ($search_type === 'pages') {
            $total_results = $pages_count;
        }
    }
    
    if ($search_type === 'all') {
        $total_results = ($articles_count ?? 0) + ($pages_count ?? 0);
        // ترتيب النتائج حسب التاريخ
        usort($results, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
    }
}

// حساب عدد الصفحات
$total_pages = $search_type !== 'all' ? ceil($total_results / $per_page) : 1;

// إعداد متغيرات الصفحة
$page_title = 'البحث';
if (!empty($search_query)) {
    $page_title = 'نتائج البحث عن "' . htmlspecialchars($search_query) . '"';
}
$page_title .= ' - ' . ($settings['site_name'] ?? 'الكاشف نت');
$page_description = 'ابحث في ' . ($settings['site_name'] ?? 'الكاشف نت') . ' عن المقالات والصفحات';
$page_keywords = 'بحث, ' . htmlspecialchars($search_query) . ', ' . ($settings['site_keywords'] ?? '');

// تضمين الهيدر
include 'includes/header.php';
?>

<!-- صفحة البحث -->
<div class="search-page">
    <!-- قسم البحث -->
    <section class="hero-section py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="text-center mb-5">
                        <h1 class="display-5 fw-bold mb-4" data-aos="fade-up">
                            <i class="fas fa-search me-3"></i>البحث
                        </h1>
                        <?php if (!empty($search_query)): ?>
                            <p class="lead mb-4" data-aos="fade-up" data-aos-delay="100">
                                نتائج البحث عن "<strong><?php echo htmlspecialchars($search_query); ?></strong>"
                            </p>
                        <?php else: ?>
                            <p class="lead mb-4" data-aos="fade-up" data-aos-delay="100">
                                ابحث في المقالات والصفحات
                            </p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- نموذج البحث -->
                    <div class="search-form-container" data-aos="fade-up" data-aos-delay="200">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <form method="GET" action="search.php" class="row g-3">
                                    <div class="col-md-6">
                                        <label for="search_query" class="form-label">كلمة البحث</label>
                                        <input type="text" 
                                               class="form-control form-control-lg" 
                                               id="search_query" 
                                               name="q" 
                                               placeholder="ابحث عن..."
                                               value="<?php echo htmlspecialchars($search_query); ?>"
                                               required
                                               minlength="2">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="search_type" class="form-label">نوع البحث</label>
                                        <select class="form-select form-select-lg" id="search_type" name="type">
                                            <option value="all" <?php echo $search_type === 'all' ? 'selected' : ''; ?>>الكل</option>
                                            <option value="articles" <?php echo $search_type === 'articles' ? 'selected' : ''; ?>>المقالات</option>
                                            <option value="pages" <?php echo $search_type === 'pages' ? 'selected' : ''; ?>>الصفحات</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 d-flex align-items-end">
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

    <!-- نتائج البحث -->
    <?php if (!empty($search_query)): ?>
        <section class="py-5 bg-light">
            <div class="container">
                <!-- معلومات النتائج -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="results-info" data-aos="fade-up">
                            <div class="d-flex flex-wrap justify-content-between align-items-center">
                                <div>
                                    <h5 class="mb-1">
                                        <?php if ($total_results > 0): ?>
                                            تم العثور على <?php echo number_format($total_results); ?> نتيجة
                                        <?php else: ?>
                                            لم يتم العثور على نتائج
                                        <?php endif; ?>
                                    </h5>
                                    <p class="text-muted mb-0">
                                        البحث عن "<?php echo htmlspecialchars($search_query); ?>" في <?php 
                                        echo $search_type === 'all' ? 'جميع المحتويات' : 
                                             ($search_type === 'articles' ? 'المقالات' : 'الصفحات'); 
                                        ?>
                                    </p>
                                </div>
                                <?php if ($total_results > 0 && $search_type !== 'all'): ?>
                                    <div class="text-muted">
                                        الصفحة <?php echo $page; ?> من <?php echo $total_pages; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- عرض النتائج -->
                <?php if (!empty($results)): ?>
                    <div class="row g-4">
                        <?php foreach ($results as $index => $result): ?>
                            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                                <div class="card h-100 shadow-sm search-result-card">
                                    <?php if (!empty($result['featured_image'])): ?>
                                        <img src="uploads/<?php echo htmlspecialchars($result['featured_image']); ?>" 
                                             class="card-img-top" 
                                             alt="<?php echo htmlspecialchars($result['title']); ?>"
                                             loading="lazy">
                                    <?php else: ?>
                                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center">
                                            <i class="fas fa-<?php echo $result['type'] === 'article' ? 'newspaper' : 'file-alt'; ?> fa-3x text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="card-body d-flex flex-column">
                                        <!-- نوع المحتوى -->
                                        <div class="mb-2">
                                            <span class="badge bg-<?php echo $result['type'] === 'article' ? 'primary' : 'secondary'; ?>">
                                                <i class="fas fa-<?php echo $result['type'] === 'article' ? 'newspaper' : 'file-alt'; ?> me-1"></i>
                                                <?php echo $result['type'] === 'article' ? 'مقال' : 'صفحة'; ?>
                                            </span>
                                            <?php if (!empty($result['category_name'])): ?>
                                                <span class="badge bg-light text-dark ms-1">
                                                    <?php echo htmlspecialchars($result['category_name']); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <!-- العنوان -->
                                        <h5 class="card-title">
                                            <a href="<?php echo $result['type'] === 'article' ? 'article.php?id=' : 'page.php?slug='; ?><?php echo $result['id']; ?>" 
                                               class="text-decoration-none text-dark">
                                                <?php echo htmlspecialchars($result['title']); ?>
                                            </a>
                                        </h5>
                                        
                                        <!-- المحتوى -->
                                        <p class="card-text text-muted flex-grow-1">
                                            <?php 
                                            $content = strip_tags($result['content']);
                                            $excerpt = substr($content, 0, 150);
                                            
                                            // تمييز كلمة البحث
                                            $highlighted = str_ireplace(
                                                $search_query, 
                                                '<mark>' . htmlspecialchars($search_query) . '</mark>', 
                                                htmlspecialchars($excerpt)
                                            );
                                            echo $highlighted . '...';
                                            ?>
                                        </p>
                                        
                                        <!-- معلومات إضافية -->
                                        <div class="card-footer bg-transparent border-0 px-0 pb-0 mt-auto">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-muted">
                                                    <i class="fas fa-user me-1"></i>
                                                    <?php echo htmlspecialchars($result['author_name'] ?? 'مجهول'); ?>
                                                </small>
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?php echo date('Y-m-d', strtotime($result['created_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- التنقل بين الصفحات -->
                    <?php if ($search_type !== 'all' && $total_pages > 1): ?>
                        <nav aria-label="تنقل نتائج البحث" class="mt-5">
                            <ul class="pagination justify-content-center">
                                <!-- الصفحة السابقة -->
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" 
                                           href="?q=<?php echo urlencode($search_query); ?>&type=<?php echo $search_type; ?>&page=<?php echo $page - 1; ?>"
                                           aria-label="السابق">
                                            <i class="fas fa-chevron-right"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                
                                <!-- أرقام الصفحات -->
                                <?php
                                $start_page = max(1, $page - 2);
                                $end_page = min($total_pages, $page + 2);
                                
                                for ($i = $start_page; $i <= $end_page; $i++): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" 
                                           href="?q=<?php echo urlencode($search_query); ?>&type=<?php echo $search_type; ?>&page=<?php echo $i; ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                
                                <!-- الصفحة التالية -->
                                <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" 
                                           href="?q=<?php echo urlencode($search_query); ?>&type=<?php echo $search_type; ?>&page=<?php echo $page + 1; ?>"
                                           aria-label="التالي">
                                            <i class="fas fa-chevron-left"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <!-- رسالة عدم وجود نتائج -->
                    <div class="text-center py-5" data-aos="fade-up">
                        <div class="mb-4">
                            <i class="fas fa-search fa-5x text-muted"></i>
                        </div>
                        <h3 class="text-muted mb-3">لم يتم العثور على نتائج</h3>
                        <p class="text-muted mb-4">
                            جرب استخدام كلمات مختلفة أو تحقق من الإملاء
                        </p>
                        <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center">
                            <a href="articles.php" class="btn btn-primary">
                                <i class="fas fa-newspaper me-2"></i>تصفح المقالات
                            </a>
                            <a href="index.php" class="btn btn-outline-primary">
                                <i class="fas fa-home me-2"></i>العودة للرئيسية
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- اقتراحات البحث -->
    <?php if (empty($search_query) || empty($results)): ?>
        <section class="py-5">
            <div class="container">
                <div class="row">
                    <div class="col-lg-8 mx-auto">
                        <h3 class="text-center mb-5" data-aos="fade-up">
                            <i class="fas fa-lightbulb me-2"></i>اقتراحات البحث
                        </h3>
                        
                        <div class="row g-4">
                            <div class="col-md-6" data-aos="fade-up">
                                <div class="card h-100">
                                    <div class="card-body text-center">
                                        <i class="fas fa-newspaper fa-3x text-primary mb-3"></i>
                                        <h5>المقالات الحديثة</h5>
                                        <p class="text-muted">تصفح أحدث المقالات المنشورة</p>
                                        <a href="articles.php" class="btn btn-primary">
                                            <i class="fas fa-arrow-left me-2"></i>تصفح المقالات
                                        </a>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6" data-aos="fade-up" data-aos-delay="100">
                                <div class="card h-100">
                                    <div class="card-body text-center">
                                        <i class="fas fa-tags fa-3x text-success mb-3"></i>
                                        <h5>التصنيفات</h5>
                                        <p class="text-muted">استكشف المحتوى حسب التصنيف</p>
                                        <a href="articles.php" class="btn btn-success">
                                            <i class="fas fa-arrow-left me-2"></i>عرض التصنيفات
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>
</div>

<script>
// تركيز على حقل البحث عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search_query');
    if (searchInput && !searchInput.value) {
        searchInput.focus();
    }
});

// البحث السريع بالضغط على Enter
document.getElementById('search_query').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        this.form.submit();
    }
});
</script>

<?php
// تضمين الفوتر
include 'includes/footer.php';
?>