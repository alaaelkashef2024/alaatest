<?php
require_once 'config/config.php';

$database = new Database();
$db = $database->getConnection();

// جلب إعدادات الموقع والتصنيفات
$query_settings = "SELECT setting_key, setting_value FROM site_settings";
$stmt_settings = $db->prepare($query_settings);
$stmt_settings->execute();
$settings = [];
while ($row = $stmt_settings->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$query_categories = "SELECT * FROM categories WHERE status = 1 ORDER BY name";
$stmt_categories = $db->prepare($query_categories);
$stmt_categories->execute();
$categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);

// معاملات البحث والفلترة
$search = isset($_GET['search']) ? cleanInput($_GET['search'] ?? '') : '';
$category_id = isset($_GET['category']) ? (int)($_GET['category'] ?? 0) : 0;
$page = isset($_GET['page']) ? (int)($_GET['page'] ?? 1) : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// بناء استعلام البحث
$where_conditions = ['a.status = 1'];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(a.title LIKE ? OR a.content LIKE ? OR a.excerpt LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if ($category_id > 0) {
    $where_conditions[] = "a.category_id = ?";
    $params[] = $category_id;
}

$where_clause = implode(' AND ', $where_conditions);

// جلب المقالات
$query = "SELECT a.*, u.full_name as author_name, c.name as category_name 
          FROM articles a 
          LEFT JOIN users u ON a.author_id = u.id 
          LEFT JOIN categories c ON a.category_id = c.id 
          WHERE $where_clause 
          ORDER BY a.created_at DESC 
          LIMIT $per_page OFFSET $offset";

$stmt = $db->prepare($query);
$stmt->execute($params);
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// عدد المقالات الإجمالي للصفحات
$count_query = "SELECT COUNT(*) FROM articles a WHERE $where_clause";
$count_stmt = $db->prepare($count_query);
$count_stmt->execute($params);
$total_articles = $count_stmt->fetchColumn();
$total_pages = ceil($total_articles / $per_page);

// إعداد متغيرات الصفحة
$page_title = 'المقالات';
if (!empty($search)) {
    $page_title = 'نتائج البحث عن: ' . htmlspecialchars($search);
}
if ($category_id > 0) {
    $category_name = '';
    foreach ($categories as $cat) {
        if ($cat['id'] == $category_id) {
            $category_name = $cat['name'];
            break;
        }
    }
    if ($category_name) {
        $page_title = 'مقالات تصنيف: ' . $category_name;
    }
}

$page_title .= ' - ' . ($settings['site_name'] ?? 'الكاشف نت');
$page_description = 'تصفح جميع المقالات في ' . ($settings['site_name'] ?? 'الكاشف نت');
$page_keywords = 'مقالات, أخبار, ' . ($settings['site_keywords'] ?? '');

// تضمين الهيدر
include 'includes/header.php';
?>

<style>
.search-section {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 60px 0;
}

.filter-section {
    background: #f8f9fa;
    padding: 20px 0;
    border-bottom: 1px solid #dee2e6;
}

.article-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: none;
    border-radius: 15px;
    overflow: hidden;
    height: 100%;
}

.article-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
}

.card-img-top {
    height: 200px;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.article-card:hover .card-img-top {
    transform: scale(1.05);
}

.card-body {
    padding: 1.5rem;
}

.card-title {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 0.75rem;
    line-height: 1.4;
}

.card-text {
    color: #6c757d;
    font-size: 0.9rem;
    line-height: 1.5;
}

.article-meta {
    font-size: 0.8rem;
    color: #6c757d;
    border-top: 1px solid #f1f3f4;
    padding-top: 0.75rem;
    margin-top: 1rem;
}

.category-badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
    border-radius: 12px;
}

.pagination-wrapper {
    background: white;
    padding: 2rem 0;
}

.no-results {
    text-align: center;
    padding: 4rem 0;
    color: #6c757d;
}

.no-results i {
    font-size: 4rem;
    margin-bottom: 1rem;
    opacity: 0.5;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .search-section {
        padding: 40px 0;
    }
    
    .card-img-top {
        height: 180px;
    }
    
    .filter-section {
        padding: 15px 0;
    }
}

@media (max-width: 576px) {
    .card-img-top {
        height: 160px;
    }
    
    .search-section h1 {
        font-size: 1.75rem;
    }
}
</style>

<!-- قسم البحث -->
<section class="search-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <h1 class="mb-4">
                    <?php if (!empty($search)): ?>
                        <i class="fas fa-search me-2"></i>نتائج البحث
                    <?php elseif ($category_id > 0): ?>
                        <i class="fas fa-folder me-2"></i>
                        <?php 
                        foreach ($categories as $cat) {
                            if ($cat['id'] == $category_id) {
                                echo htmlspecialchars($cat['name']);
                                break;
                            }
                        }
                        ?>
                    <?php else: ?>
                        <i class="fas fa-newspaper me-2"></i>جميع المقالات
                    <?php endif; ?>
                </h1>
                
                <?php if (!empty($search)): ?>
                    <p class="lead mb-4">
                        البحث عن: "<strong><?php echo htmlspecialchars($search); ?></strong>"
                        <br>
                        <small>تم العثور على <?php echo $total_articles; ?> نتيجة</small>
                    </p>
                <?php endif; ?>
                
                <!-- نموذج البحث -->
                <form method="GET" class="search-form">
                    <div class="row justify-content-center">
                        <div class="col-md-8">
                            <div class="input-group input-group-lg">
                                <input type="text" 
                                       class="form-control" 
                                       name="search" 
                                       placeholder="ابحث في المقالات..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                                <?php if ($category_id): ?>
                                    <input type="hidden" name="category" value="<?php echo $category_id; ?>">
                                <?php endif; ?>
                                <button class="btn btn-light" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- قسم الفلترة -->
<section class="filter-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h6 class="mb-0">
                    <i class="fas fa-filter me-2"></i>فلترة حسب التصنيف:
                </h6>
            </div>
            <div class="col-md-6">
                <div class="d-flex flex-wrap gap-2 justify-content-md-end">
                    <a href="articles.php<?php echo !empty($search) ? '?search=' . urlencode($search) : ''; ?>" 
                       class="btn btn-sm <?php echo $category_id == 0 ? 'btn-primary' : 'btn-outline-primary'; ?>">
                        الكل
                    </a>
                    <?php foreach ($categories as $category): ?>
                        <a href="articles.php?category=<?php echo $category['id']; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                           class="btn btn-sm <?php echo $category_id == $category['id'] ? 'btn-primary' : 'btn-outline-primary'; ?>">
                            <?php echo htmlspecialchars($category['name']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- قسم المقالات -->
<section class="py-5">
    <div class="container">
        <?php if (empty($articles)): ?>
            <div class="no-results">
                <i class="fas fa-search"></i>
                <h3>لا توجد مقالات</h3>
                <p>
                    <?php if (!empty($search)): ?>
                        لم يتم العثور على مقالات تحتوي على "<strong><?php echo htmlspecialchars($search); ?></strong>"
                    <?php elseif ($category_id > 0): ?>
                        لا توجد مقالات في هذا التصنيف حالياً
                    <?php else: ?>
                        لا توجد مقالات منشورة حالياً
                    <?php endif; ?>
                </p>
                <a href="articles.php" class="btn btn-primary">
                    <i class="fas fa-arrow-right me-2"></i>عرض جميع المقالات
                </a>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($articles as $article): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card article-card h-100">
                            <?php if ($article['featured_image']): ?>
                                <img src="uploads/<?php echo htmlspecialchars($article['featured_image']); ?>" 
                                     class="card-img-top" 
                                     alt="<?php echo htmlspecialchars($article['title']); ?>">
                            <?php else: ?>
                                <div class="card-img-top bg-light d-flex align-items-center justify-content-center">
                                    <i class="fas fa-image fa-3x text-muted"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title">
                                    <a href="article.php?id=<?php echo $article['id']; ?>" 
                                       class="text-decoration-none text-dark">
                                        <?php echo htmlspecialchars($article['title']); ?>
                                    </a>
                                </h5>
                                
                                <p class="card-text flex-grow-1">
                                    <?php echo htmlspecialchars(substr($article['excerpt'] ?: strip_tags($article['content']), 0, 150)); ?>...
                                </p>
                                
                                <div class="article-meta">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <?php if ($article['category_name']): ?>
                                                <span class="badge bg-primary category-badge">
                                                    <?php echo htmlspecialchars($article['category_name']); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <small class="text-muted">
                                            <i class="fas fa-calendar me-1"></i>
                                            <?php echo date('d/m/Y', strtotime($article['created_at'])); ?>
                                        </small>
                                    </div>
                                    
                                    <?php if ($article['author_name']): ?>
                                        <div class="mt-2">
                                            <small class="text-muted">
                                                <i class="fas fa-user me-1"></i>
                                                <?php echo htmlspecialchars($article['author_name']); ?>
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- الصفحات -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination-wrapper">
                    <nav aria-label="صفحات المقالات">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $category_id ? '&category=' . $category_id : ''; ?>">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $category_id ? '&category=' . $category_id : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo $category_id ? '&category=' . $category_id : ''; ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php
// تضمين الفوتر
include 'includes/footer.php';
?>