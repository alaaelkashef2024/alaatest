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

// جلب المقال
$article_id = isset($_GET['id']) ? (int)($_GET['id'] ?? 0) : 0;
$slug = isset($_GET['slug']) ? cleanInput($_GET['slug'] ?? '') : '';

if (empty($article_id) && empty($slug)) {
    header('Location: articles.php');
    exit();
}

// بناء الاستعلام حسب المعطيات المتاحة
if (!empty($article_id)) {
    $query = "SELECT a.*, u.full_name as author_name, c.name as category_name, c.id as category_id
              FROM articles a 
              LEFT JOIN users u ON a.author_id = u.id 
              LEFT JOIN categories c ON a.category_id = c.id 
              WHERE a.id = ? AND a.status = 1";
    $stmt = $db->prepare($query);
    $stmt->execute([$article_id]);
} else {
    $query = "SELECT a.*, u.full_name as author_name, c.name as category_name, c.id as category_id
              FROM articles a 
              LEFT JOIN users u ON a.author_id = u.id 
              LEFT JOIN categories c ON a.category_id = c.id 
              WHERE a.slug = ? AND a.status = 1";
    $stmt = $db->prepare($query);
    $stmt->execute([$slug]);
}

$article = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$article) {
    header('Location: articles.php');
    exit();
}

// زيادة عدد المشاهدات
$update_views = "UPDATE articles SET views = views + 1 WHERE id = ?";
$update_stmt = $db->prepare($update_views);
$update_stmt->execute([$article['id']]);

// جلب التعليقات المعتمدة
$comments_query = "SELECT c.*, u.full_name as user_name 
                   FROM comments c 
                   LEFT JOIN users u ON c.user_id = u.id 
                   WHERE c.article_id = ? AND c.status = 1 
                   ORDER BY c.created_at DESC";
$comments_stmt = $db->prepare($comments_query);
$comments_stmt->execute([$article['id']]);
$comments = $comments_stmt->fetchAll(PDO::FETCH_ASSOC);

// معالجة إضافة تعليق
$comment_success = '';
$comment_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_comment'])) {
    if (!isLoggedIn()) {
        $comment_error = 'يجب تسجيل الدخول لإضافة تعليق';
    } else {
        $content = cleanInput($_POST['content'] ?? '');
        
        if (empty($content)) {
            $comment_error = 'يرجى كتابة التعليق';
        } else {
            $insert_comment = "INSERT INTO comments (article_id, user_id, content, status) VALUES (?, ?, ?, 0)";
            $insert_stmt = $db->prepare($insert_comment);
            if ($insert_stmt->execute([$article['id'], $_SESSION['user_id'], $content])) {
                $comment_success = 'تم إرسال تعليقك وسيتم مراجعته قريباً';
            } else {
                $comment_error = 'حدث خطأ أثناء إضافة التعليق';
            }
        }
    }
}

// جلب المقالات ذات الصلة
$related_query = "SELECT a.*, u.full_name as author_name 
                  FROM articles a 
                  LEFT JOIN users u ON a.author_id = u.id 
                  WHERE a.category_id = ? AND a.id != ? AND a.status = 1 
                  ORDER BY a.created_at DESC 
                  LIMIT 3";
$related_stmt = $db->prepare($related_query);
$related_stmt->execute([$article['category_id'], $article['id']]);
$related_articles = $related_stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب التصنيفات
$categories_query = "SELECT * FROM categories WHERE status = 1 ORDER BY name";
$categories_stmt = $db->prepare($categories_query);
$categories_stmt->execute();
$categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);

// إعداد متغيرات الصفحة
$page_title = htmlspecialchars($article['title']) . ' - ' . ($settings['site_name'] ?? 'الكاشف نت');
$page_description = htmlspecialchars(substr(strip_tags($article['content']), 0, 160));
$page_keywords = htmlspecialchars($article['title']) . ', ' . htmlspecialchars($article['category_name'] ?? '') . ', ' . ($settings['site_keywords'] ?? '');

// تضمين الهيدر
include 'includes/header.php';
?>

<!-- صفحة المقال -->
<article class="article-page">
    <div class="container">
        <!-- معلومات المقال -->
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <!-- رأس المقال -->
                <header class="article-header mb-5" data-aos="fade-up">
                    <!-- التصنيف -->
                    <?php if (!empty($article['category_name'])): ?>
                        <div class="mb-3">
                            <a href="articles.php?category=<?php echo $article['category_id']; ?>" 
                               class="badge bg-primary fs-6 text-decoration-none">
                                <i class="fas fa-tag me-1"></i>
                                <?php echo htmlspecialchars($article['category_name']); ?>
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <!-- عنوان المقال -->
                    <h1 class="article-title display-5 fw-bold mb-4">
                        <?php echo htmlspecialchars($article['title']); ?>
                    </h1>
                    
                    <!-- معلومات المقال -->
                    <div class="article-meta d-flex flex-wrap align-items-center gap-4 mb-4">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-user text-muted me-2"></i>
                            <span class="text-muted">
                                بواسطة <strong><?php echo htmlspecialchars($article['author_name'] ?? 'مجهول'); ?></strong>
                            </span>
                        </div>
                        
                        <div class="d-flex align-items-center">
                            <i class="fas fa-calendar text-muted me-2"></i>
                            <span class="text-muted">
                                <?php echo date('d F Y', strtotime($article['created_at'])); ?>
                            </span>
                        </div>
                        
                        <div class="d-flex align-items-center">
                            <i class="fas fa-eye text-muted me-2"></i>
                            <span class="text-muted">
                                <?php echo number_format($article['views'] + 1); ?> مشاهدة
                            </span>
                        </div>
                        
                        <?php if ($article['updated_at'] && $article['updated_at'] != $article['created_at']): ?>
                            <div class="d-flex align-items-center">
                                <i class="fas fa-edit text-muted me-2"></i>
                                <span class="text-muted">
                                    آخر تحديث: <?php echo date('d F Y', strtotime($article['updated_at'])); ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- أزرار المشاركة -->
                    <div class="social-share mb-4">
                        <span class="text-muted me-3">شارك المقال:</span>
                        <div class="d-inline-flex gap-2">
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(getCurrentUrl()); ?>" 
                               target="_blank" 
                               class="btn btn-outline-primary btn-sm">
                                <i class="fab fa-facebook-f me-1"></i>فيسبوك
                            </a>
                            <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode(getCurrentUrl()); ?>&text=<?php echo urlencode($article['title']); ?>" 
                               target="_blank" 
                               class="btn btn-outline-info btn-sm">
                                <i class="fab fa-twitter me-1"></i>تويتر
                            </a>
                            <a href="https://wa.me/?text=<?php echo urlencode($article['title'] . ' - ' . getCurrentUrl()); ?>" 
                               target="_blank" 
                               class="btn btn-outline-success btn-sm">
                                <i class="fab fa-whatsapp me-1"></i>واتساب
                            </a>
                            <button class="btn btn-outline-secondary btn-sm" onclick="copyToClipboard('<?php echo getCurrentUrl(); ?>')">
                                <i class="fas fa-link me-1"></i>نسخ الرابط
                            </button>
                        </div>
                    </div>
                </header>
                
                <!-- صورة المقال -->
                <?php if (!empty($article['featured_image'])): ?>
                    <div class="article-image mb-5" data-aos="fade-up" data-aos-delay="100">
                        <img src="uploads/<?php echo htmlspecialchars($article['featured_image']); ?>" 
                             class="img-fluid rounded shadow" 
                             alt="<?php echo htmlspecialchars($article['title']); ?>"
                             loading="lazy">
                    </div>
                <?php endif; ?>
                
                <!-- محتوى المقال -->
                <div class="article-content" data-aos="fade-up" data-aos-delay="200">
                    <?php echo $article['content']; ?>
                </div>
                
                <!-- الكلمات المفتاحية -->
                <?php if (!empty($article['tags'])): ?>
                    <div class="article-tags mt-5 pt-4 border-top" data-aos="fade-up">
                        <h6 class="mb-3">الكلمات المفتاحية:</h6>
                        <div class="d-flex flex-wrap gap-2">
                            <?php 
                            $tags = explode(',', $article['tags']);
                            foreach ($tags as $tag): 
                                $tag = trim($tag);
                                if (!empty($tag)):
                            ?>
                                <span class="badge bg-light text-dark border">
                                    <i class="fas fa-hashtag me-1"></i><?php echo htmlspecialchars($tag); ?>
                                </span>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</article>

<!-- قسم التعليقات -->
<section class="comments-section py-5 bg-light">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <h3 class="mb-4" data-aos="fade-up">
                    <i class="fas fa-comments me-2"></i>
                    التعليقات (<?php echo count($comments); ?>)
                </h3>
                
                <!-- نموذج إضافة تعليق -->
                <?php if (isLoggedIn()): ?>
                    <div class="comment-form mb-5" data-aos="fade-up">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <i class="fas fa-plus-circle me-2"></i>إضافة تعليق
                                </h5>
                                
                                <?php if (!empty($comment_success)): ?>
                                    <div class="alert alert-success">
                                        <i class="fas fa-check-circle me-2"></i>
                                        <?php echo htmlspecialchars($comment_success); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($comment_error)): ?>
                                    <div class="alert alert-danger">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <?php echo htmlspecialchars($comment_error); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label for="content" class="form-label">تعليقك</label>
                                        <textarea class="form-control" 
                                                  id="content" 
                                                  name="content" 
                                                  rows="4" 
                                                  placeholder="اكتب تعليقك هنا..."
                                                  required></textarea>
                                    </div>
                                    <button type="submit" name="add_comment" class="btn btn-primary">
                                        <i class="fas fa-paper-plane me-2"></i>إرسال التعليق
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info mb-5" data-aos="fade-up">
                        <i class="fas fa-info-circle me-2"></i>
                        يجب <a href="login.php" class="alert-link">تسجيل الدخول</a> لإضافة تعليق.
                        ليس لديك حساب؟ <a href="register.php" class="alert-link">إنشاء حساب جديد</a>
                    </div>
                <?php endif; ?>
                
                <!-- عرض التعليقات -->
                <?php if (!empty($comments)): ?>
                    <div class="comments-list">
                        <?php foreach ($comments as $index => $comment): ?>
                            <div class="comment-item mb-4" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div class="d-flex align-items-center">
                                                <div class="comment-avatar me-3">
                                                    <i class="fas fa-user-circle fa-2x text-muted"></i>
                                                </div>
                                                <div>
                                                    <h6 class="mb-1">
                                                        <?php echo htmlspecialchars($comment['user_name'] ?? 'مستخدم'); ?>
                                                    </h6>
                                                    <small class="text-muted">
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?php echo date('d F Y - H:i', strtotime($comment['created_at'])); ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="comment-content">
                                            <?php echo nl2br(htmlspecialchars($comment['content'])); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5" data-aos="fade-up">
                        <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">لا توجد تعليقات بعد</h5>
                        <p class="text-muted">كن أول من يعلق على هذا المقال</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- المقالات ذات الصلة -->
<?php if (!empty($related_articles)): ?>
<section class="related-articles py-5">
    <div class="container">
        <h3 class="text-center mb-5" data-aos="fade-up">
            <i class="fas fa-newspaper me-2"></i>مقالات ذات صلة
        </h3>
        <div class="row g-4">
            <?php foreach ($related_articles as $index => $related): ?>
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                    <div class="card h-100 shadow-sm">
                        <?php if (!empty($related['image'])): ?>
                            <img src="<?php echo htmlspecialchars($related['image']); ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo htmlspecialchars($related['title']); ?>"
                                 loading="lazy">
                        <?php else: ?>
                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center">
                                <i class="fas fa-image fa-3x text-muted"></i>
                            </div>
                        <?php endif; ?>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title">
                                <a href="article.php?id=<?php echo $related['id']; ?>" 
                                   class="text-decoration-none text-dark">
                                    <?php echo htmlspecialchars($related['title']); ?>
                                </a>
                            </h5>
                            <p class="card-text text-muted flex-grow-1">
                                <?php echo htmlspecialchars(substr(strip_tags($related['content']), 0, 120)) . '...'; ?>
                            </p>
                            <div class="article-meta mt-auto">
                                <small class="text-muted">
                                    <i class="fas fa-user me-1"></i>
                                    <?php echo htmlspecialchars($related['author_name'] ?? 'مجهول'); ?>
                                </small>
                                <small class="text-muted ms-3">
                                    <i class="fas fa-calendar me-1"></i>
                                    <?php echo date('Y-m-d', strtotime($related['created_at'])); ?>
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

<script>
// نسخ الرابط إلى الحافظة
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        // إظهار رسالة نجاح
        const toast = document.createElement('div');
        toast.className = 'toast-notification';
        toast.innerHTML = '<i class="fas fa-check me-2"></i>تم نسخ الرابط بنجاح!';
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: #28a745;
            color: white;
            padding: 12px 20px;
            border-radius: 5px;
            z-index: 9999;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        `;
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.remove();
        }, 3000);
    });
}

// تحسين عرض الصور في المحتوى
document.addEventListener('DOMContentLoaded', function() {
    const contentImages = document.querySelectorAll('.article-content img');
    contentImages.forEach(img => {
        img.classList.add('img-fluid', 'rounded', 'shadow-sm', 'my-3');
        img.style.maxWidth = '100%';
        img.style.height = 'auto';
    });
});
</script>

<?php
// تضمين الفوتر
include 'includes/footer.php';
?>
    <title><?php echo $page_title; ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($article['meta_description'] ?: substr(strip_tags($article['content']), 0, 160)); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($article['meta_keywords']); ?>">
    <meta name="author" content="<?php echo htmlspecialchars($article['author_name']); ?>">
    
    <!-- Open Graph Meta Tags -->
    <meta property="og:title" content="<?php echo htmlspecialchars($article['title']); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($article['meta_description'] ?: substr(strip_tags($article['content']), 0, 160)); ?>">
    <meta property="og:type" content="article">
    <meta property="og:url" content="<?php echo 'http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>">
    <?php if ($article['featured_image']): ?>
        <meta property="og:image" content="<?php echo 'http://' . $_SERVER['HTTP_HOST'] . '/uploads/' . $article['featured_image']; ?>">
    <?php endif; ?>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-top: 76px;
            line-height: 1.7;
        }
        
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }
        
        .search-form {
            max-width: 400px;
        }
        
        .offcanvas {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
        }
        
        .offcanvas .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 16px;
            border-radius: 8px;
            margin: 2px 0;
            transition: all 0.3s;
        }
        
        .offcanvas .nav-link:hover,
        .offcanvas .nav-link.active {
            color: white;
            background-color: rgba(255,255,255,0.1);
        }
        
        .article-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 0;
        }
        
        .article-meta {
            font-size: 0.95rem;
            opacity: 0.9;
        }
        
        .article-content {
            font-size: 1.1rem;
            line-height: 1.8;
        }
        
        .article-content img {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .article-content h1, .article-content h2, .article-content h3 {
            margin-top: 30px;
            margin-bottom: 15px;
            color: #2c3e50;
        }
        
        .article-content p {
            margin-bottom: 20px;
        }
        
        .share-buttons {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 30px 0;
        }
        
        .share-buttons a {
            display: inline-block;
            padding: 10px 15px;
            margin: 5px;
            border-radius: 25px;
            color: white;
            text-decoration: none;
            transition: transform 0.3s;
        }
        
        .share-buttons a:hover {
            transform: translateY(-2px);
            color: white;
        }
        
        .comments-section {
            background: #f8f9fa;
            padding: 40px 0;
        }
        
        .comment-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .comment-author {
            font-weight: bold;
            color: #2c3e50;
        }
        
        .comment-date {
            font-size: 0.9rem;
            color: #6c757d;
        }
        
        .related-articles .card {
            transition: transform 0.3s, box-shadow 0.3s;
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            height: 100%;
        }
        
        .related-articles .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .related-articles .card-img-top {
            height: 180px;
            object-fit: cover;
        }
        
        .breadcrumb {
            background: transparent;
            padding: 0;
        }
        
        .breadcrumb-item a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
        }
        
        .breadcrumb-item.active {
            color: white;
        }
        
        footer {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
        }
        
        .social-links a {
            color: rgba(255,255,255,0.7);
            font-size: 1.5rem;
            margin: 0 10px;
            transition: color 0.3s;
        }
        
        .social-links a:hover {
            color: white;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .article-header {
                padding: 40px 0;
            }
            
            .article-content {
                font-size: 1rem;
            }
            
            .share-buttons {
                text-align: center;
            }
            
            .share-buttons a {
                margin: 3px;
                padding: 8px 12px;
                font-size: 0.9rem;
            }
            
            .related-articles .card-img-top {
                height: 160px;
            }
        }
        
        @media (max-width: 576px) {
            .article-header h1 {
                font-size: 1.75rem;
            }
            
            .comments-section {
                padding: 30px 0;
            }
        }
    </style>
    
    <?php if (!empty($settings['custom_css'])): ?>
        <style><?php echo $settings['custom_css']; ?></style>
    <?php endif; ?>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-dark bg-dark fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-search me-2"></i><?php echo $settings['site_name'] ?? 'الكاشف نت'; ?>
            </a>
            
            <!-- Search Form for larger screens -->
            <form class="d-none d-md-flex search-form me-auto" method="GET" action="articles.php">
                <div class="input-group">
                    <input class="form-control" type="search" name="search" placeholder="البحث في المقالات...">
                    <button class="btn btn-outline-light" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>
            
            <!-- User menu for larger screens -->
            <div class="d-none d-lg-flex">
                <?php if (isLoggedIn()): ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?php echo $_SESSION['username']; ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>الملف الشخصي</a></li>
                            <?php if (isModerator()): ?>
                                <li><a class="dropdown-item" href="admin/"><i class="fas fa-cog me-2"></i>لوحة التحكم</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>تسجيل الخروج</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a class="btn btn-outline-light me-2" href="login.php">تسجيل الدخول</a>
                    <a class="btn btn-primary" href="register.php">إنشاء حساب</a>
                <?php endif; ?>
            </div>
            
            <!-- Offcanvas toggle button -->
            <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNavbar">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <!-- Offcanvas -->
            <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasNavbar">
                <div class="offcanvas-header">
                    <h5 class="offcanvas-title">
                        <i class="fas fa-search me-2"></i><?php echo $settings['site_name'] ?? 'الكاشف نت'; ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
                </div>
                <div class="offcanvas-body">
                    <!-- Search form for mobile -->
                    <form class="d-md-none mb-4" method="GET" action="articles.php">
                        <div class="input-group">
                            <input class="form-control" type="search" name="search" placeholder="البحث في المقالات...">
                            <button class="btn btn-primary" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                    
                    <!-- Navigation Links -->
                    <ul class="navbar-nav justify-content-end flex-grow-1 pe-3">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-home me-2"></i>الرئيسية
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="articles.php">
                                <i class="fas fa-newspaper me-2"></i>المقالات
                            </a>
                        </li>
                        <?php if (!empty($categories)): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-list me-2"></i>التصنيفات
                            </a>
                            <ul class="dropdown-menu">
                                <?php foreach ($categories as $category): ?>
                                    <li><a class="dropdown-item" href="articles.php?category=<?php echo $category['id']; ?>">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </a></li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-link" href="page.php?slug=about">
                                <i class="fas fa-info-circle me-2"></i>من نحن
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="page.php?slug=contact">
                                <i class="fas fa-envelope me-2"></i>اتصل بنا
                            </a>
                        </li>
                        
                        <li class="nav-item"><hr class="dropdown-divider"></li>
                        
                        <!-- User Menu -->
                        <?php if (isLoggedIn()): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="profile.php">
                                    <i class="fas fa-user me-2"></i>الملف الشخصي
                                </a>
                            </li>
                            <?php if (isModerator()): ?>
                                <li class="nav-item">
                                    <a class="nav-link" href="admin/">
                                        <i class="fas fa-cog me-2"></i>لوحة التحكم
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li class="nav-item">
                                <a class="nav-link text-danger" href="logout.php">
                                    <i class="fas fa-sign-out-alt me-2"></i>تسجيل الخروج
                                </a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link" href="login.php">
                                    <i class="fas fa-sign-in-alt me-2"></i>تسجيل الدخول
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-primary" href="register.php">
                                    <i class="fas fa-user-plus me-2"></i>إنشاء حساب
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Article Header -->
    <section class="article-header">
        <div class="container">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">الرئيسية</a></li>
                    <li class="breadcrumb-item"><a href="articles.php">المقالات</a></li>
                    <?php if ($article['category_name']): ?>
                        <li class="breadcrumb-item">
                            <a href="articles.php?category=<?php echo $article['category_id']; ?>">
                                <?php echo htmlspecialchars($article['category_name']); ?>
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="breadcrumb-item active"><?php echo htmlspecialchars($article['title']); ?></li>
                </ol>
            </nav>
            
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <?php if ($article['featured']): ?>
                        <span class="badge bg-warning text-dark mb-3 fs-6">مقال مميز</span>
                    <?php endif; ?>
                    
                    <h1 class="display-5 fw-bold mb-4"><?php echo htmlspecialchars($article['title']); ?></h1>
                    
                    <div class="article-meta d-flex flex-wrap justify-content-center align-items-center gap-4">
                        <div>
                            <i class="fas fa-user me-1"></i>
                            <?php echo htmlspecialchars($article['author_name']); ?>
                        </div>
                        <div>
                            <i class="fas fa-calendar me-1"></i>
                            <?php echo date('Y-m-d', strtotime($article['created_at'])); ?>
                        </div>
                        <div>
                            <i class="fas fa-eye me-1"></i>
                            <?php echo $article['views']; ?> مشاهدة
                        </div>
                        <?php if ($article['category_name']): ?>
                            <div>
                                <i class="fas fa-tag me-1"></i>
                                <a href="articles.php?category=<?php echo $article['category_id']; ?>" 
                                   class="text-white text-decoration-none">
                                    <?php echo htmlspecialchars($article['category_name']); ?>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Article Content -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <!-- Featured Image -->
                    <?php if ($article['featured_image']): ?>
                        <div class="text-center mb-5">
                            <img src="uploads/<?php echo $article['featured_image']; ?>" 
                                 class="img-fluid rounded shadow" 
                                 alt="<?php echo htmlspecialchars($article['title']); ?>"
                                 style="max-height: 400px; width: 100%; object-fit: cover;">
                        </div>
                    <?php endif; ?>
                    
                    <!-- Article Excerpt -->
                    <?php if ($article['excerpt']): ?>
                        <div class="alert alert-info mb-4">
                            <h6><i class="fas fa-info-circle me-2"></i>ملخص المقال</h6>
                            <p class="mb-0"><?php echo htmlspecialchars($article['excerpt']); ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Article Content -->
                    <div class="article-content">
                        <?php echo $article['content']; ?>
                    </div>
                    
                    <!-- Share Buttons -->
                    <div class="share-buttons text-center">
                        <h6 class="mb-3"><i class="fas fa-share-alt me-2"></i>شارك هذا المقال</h6>
                        <div class="d-flex flex-wrap justify-content-center">
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                               target="_blank" class="btn" style="background: #3b5998;">
                                <i class="fab fa-facebook-f me-1"></i>فيسبوك
                            </a>
                            <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode($article['title']); ?>" 
                               target="_blank" class="btn" style="background: #1da1f2;">
                                <i class="fab fa-twitter me-1"></i>تويتر
                            </a>
                            <a href="https://wa.me/?text=<?php echo urlencode($article['title'] . ' - ' . 'http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                               target="_blank" class="btn" style="background: #25d366;">
                                <i class="fab fa-whatsapp me-1"></i>واتساب
                            </a>
                            <a href="https://t.me/share/url?url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode($article['title']); ?>" 
                               target="_blank" class="btn" style="background: #0088cc;">
                                <i class="fab fa-telegram me-1"></i>تليجرام
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Related Articles -->
    <?php if (!empty($related_articles)): ?>
    <section class="py-5 bg-light">
        <div class="container">
            <h3 class="text-center mb-5">مقالات ذات صلة</h3>
            <div class="row related-articles">
                <?php foreach ($related_articles as $related): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card">
                        <?php if ($related['featured_image']): ?>
                            <img src="uploads/<?php echo $related['featured_image']; ?>" 
                                 class="card-img-top" alt="<?php echo htmlspecialchars($related['title']); ?>">
                        <?php else: ?>
                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center">
                                <i class="fas fa-image fa-3x text-muted"></i>
                            </div>
                        <?php endif; ?>
                        <div class="card-body">
                            <h6 class="card-title">
                                <a href="article.php?slug=<?php echo $related['slug']; ?>" 
                                   class="text-decoration-none text-dark">
                                    <?php echo htmlspecialchars($related['title']); ?>
                                </a>
                            </h6>
                            <div class="text-muted small">
                                <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($related['author_name']); ?>
                                <i class="fas fa-calendar me-1 ms-3"></i><?php echo date('Y-m-d', strtotime($related['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Comments Section -->
    <?php if ($settings['comments_enabled'] ?? 1): ?>
    <section class="comments-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <h4 class="mb-4">
                        <i class="fas fa-comments me-2"></i>
                        التعليقات (<?php echo count($comments); ?>)
                    </h4>
                    
                    <!-- Add Comment Form -->
                    <?php if (isLoggedIn()): ?>
                        <div class="comment-card mb-4">
                            <h6 class="mb-3">إضافة تعليق</h6>
                            
                            <?php if ($comment_success): ?>
                                <div class="alert alert-success"><?php echo $comment_success; ?></div>
                            <?php endif; ?>
                            
                            <?php if ($comment_error): ?>
                                <div class="alert alert-danger"><?php echo $comment_error; ?></div>
                            <?php endif; ?>
                            
                            <form method="POST">
                                <div class="mb-3">
                                    <textarea class="form-control" name="content" rows="4" 
                                              placeholder="اكتب تعليقك هنا..." required></textarea>
                                </div>
                                <button type="submit" name="add_comment" class="btn btn-primary">
                                    <i class="fas fa-paper-plane me-1"></i>إرسال التعليق
                                </button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="comment-card mb-4 text-center">
                            <p class="mb-3">يجب تسجيل الدخول لإضافة تعليق</p>
                            <a href="login.php" class="btn btn-primary me-2">تسجيل الدخول</a>
                            <a href="register.php" class="btn btn-outline-primary">إنشاء حساب</a>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Comments List -->
                    <?php if (!empty($comments)): ?>
                        <?php foreach ($comments as $comment): ?>
                        <div class="comment-card">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="comment-author"><?php echo htmlspecialchars($comment['user_name']); ?></div>
                                <div class="comment-date"><?php echo date('Y-m-d H:i', strtotime($comment['created_at'])); ?></div>
                            </div>
                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($comment['content'])); ?></p>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                            <p class="text-muted">لا توجد تعليقات بعد. كن أول من يعلق!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Footer -->
    <footer class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5><i class="fas fa-search me-2"></i><?php echo $settings['site_name'] ?? 'الكاشف نت'; ?></h5>
                    <p class="text-light"><?php echo $settings['site_description'] ?? 'موقعكم الأول للأخبار والمقالات المتنوعة'; ?></p>
                    <div class="social-links">
                        <?php if (!empty($settings['facebook_url'])): ?>
                            <a href="<?php echo $settings['facebook_url']; ?>" target="_blank"><i class="fab fa-facebook-f"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($settings['twitter_url'])): ?>
                            <a href="<?php echo $settings['twitter_url']; ?>" target="_blank"><i class="fab fa-twitter"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($settings['instagram_url'])): ?>
                            <a href="<?php echo $settings['instagram_url']; ?>" target="_blank"><i class="fab fa-instagram"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($settings['youtube_url'])): ?>
                            <a href="<?php echo $settings['youtube_url']; ?>" target="_blank"><i class="fab fa-youtube"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h6>روابط سريعة</h6>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-light text-decoration-none">الرئيسية</a></li>
                        <li><a href="articles.php" class="text-light text-decoration-none">المقالات</a></li>
                        <li><a href="page.php?slug=about" class="text-light text-decoration-none">من نحن</a></li>
                        <li><a href="page.php?slug=contact" class="text-light text-decoration-none">اتصل بنا</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h6>التصنيفات</h6>
                    <ul class="list-unstyled">
                        <?php foreach (array_slice($categories, 0, 5) as $category): ?>
                            <li><a href="articles.php?category=<?php echo $category['id']; ?>" 
                                   class="text-light text-decoration-none"><?php echo htmlspecialchars($category['name']); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <div class="col-lg-3 mb-4">
                    <h6>تواصل معنا</h6>
                    <?php if (!empty($settings['contact_email'])): ?>
                        <p class="text-light"><i class="fas fa-envelope me-2"></i><?php echo $settings['contact_email']; ?></p>
                    <?php endif; ?>
                    <p class="text-light"><i class="fas fa-globe me-2"></i>www.alkashef.net</p>
                </div>
            </div>
            
            <hr class="my-4">
            
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="mb-0">&copy; <?php echo date('Y'); ?> <?php echo $settings['site_name'] ?? 'الكاشف نت'; ?>. جميع الحقوق محفوظة.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <small class="text-light">تم التطوير بـ <i class="fas fa-heart text-danger"></i></small>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <?php if (!empty($settings['custom_js'])): ?>
        <script><?php echo $settings['custom_js']; ?></script>
    <?php endif; ?>
    
    <?php if (!empty($settings['google_analytics'])): ?>
        <!-- Google Analytics -->
        <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo $settings['google_analytics']; ?>"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '<?php echo $settings['google_analytics']; ?>');
        </script>
    <?php endif; ?>
</body>
</html>