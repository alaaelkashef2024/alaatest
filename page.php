<?php
require_once 'config/config.php';

if (!isset($_GET['slug'])) {
    header('Location: index.php');
    exit();
}

$slug = cleanInput($_GET['slug'] ?? '');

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

// جلب الصفحة
$query = "SELECT p.*, u.full_name as author_name 
          FROM pages p 
          LEFT JOIN users u ON p.author_id = u.id 
          WHERE p.slug = ? AND p.status = 1";
$stmt = $db->prepare($query);
$stmt->execute([$slug]);

if ($stmt->rowCount() == 0) {
    header('Location: index.php');
    exit();
}

$page = $stmt->fetch(PDO::FETCH_ASSOC);

// إعداد متغيرات الصفحة
$page_title = htmlspecialchars($page['title']) . ' - ' . ($settings['site_name'] ?? 'الكاشف نت');
$page_description = htmlspecialchars($page['meta_description'] ?? substr(strip_tags($page['content']), 0, 160));
$page_keywords = htmlspecialchars($page['meta_keywords'] ?? '');

// تضمين الهيدر
include 'includes/header.php';
?>

<!-- صفحة ثابتة -->
<div class="static-page">
    <!-- قسم العنوان -->
    <section class="hero-section py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h1 class="display-5 fw-bold mb-4" data-aos="fade-up">
                        <?php echo htmlspecialchars($page['title']); ?>
                    </h1>
                    <?php if (!empty($page['excerpt'])): ?>
                        <p class="lead mb-4" data-aos="fade-up" data-aos-delay="100">
                            <?php echo htmlspecialchars($page['excerpt']); ?>
                        </p>
                    <?php endif; ?>
                    
                    <!-- معلومات الصفحة -->
                    <div class="page-meta d-flex flex-wrap justify-content-center gap-4 mb-4" data-aos="fade-up" data-aos-delay="200">
                        <?php if (!empty($page['author_name'])): ?>
                            <div class="d-flex align-items-center">
                                <i class="fas fa-user text-muted me-2"></i>
                                <span class="text-muted">
                                    بواسطة <strong><?php echo htmlspecialchars($page['author_name']); ?></strong>
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="d-flex align-items-center">
                            <i class="fas fa-calendar text-muted me-2"></i>
                            <span class="text-muted">
                                <?php echo date('d F Y', strtotime($page['created_at'])); ?>
                            </span>
                        </div>
                        
                        <?php if ($page['updated_at'] && $page['updated_at'] != $page['created_at']): ?>
                            <div class="d-flex align-items-center">
                                <i class="fas fa-edit text-muted me-2"></i>
                                <span class="text-muted">
                                    آخر تحديث: <?php echo date('d F Y', strtotime($page['updated_at'])); ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- محتوى الصفحة -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <!-- صورة الصفحة -->
                    <?php if (!empty($page['image'])): ?>
                        <div class="page-image mb-5" data-aos="fade-up">
                            <img src="<?php echo htmlspecialchars($page['image']); ?>" 
                                 class="img-fluid rounded shadow" 
                                 alt="<?php echo htmlspecialchars($page['title']); ?>"
                                 loading="lazy">
                        </div>
                    <?php endif; ?>
                    
                    <!-- محتوى الصفحة -->
                    <div class="page-content" data-aos="fade-up" data-aos-delay="100">
                        <div class="content-wrapper">
                            <?php echo $page['content']; ?>
                        </div>
                    </div>
                    
                    <!-- أزرار المشاركة -->
                    <div class="social-share mt-5 pt-4 border-top" data-aos="fade-up">
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <span class="text-muted fw-bold">شارك هذه الصفحة:</span>
                            <div class="d-flex gap-2">
                                <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(getCurrentUrl()); ?>" 
                                   target="_blank" 
                                   class="btn btn-outline-primary btn-sm">
                                    <i class="fab fa-facebook-f me-1"></i>فيسبوك
                                </a>
                                <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode(getCurrentUrl()); ?>&text=<?php echo urlencode($page['title']); ?>" 
                                   target="_blank" 
                                   class="btn btn-outline-info btn-sm">
                                    <i class="fab fa-twitter me-1"></i>تويتر
                                </a>
                                <a href="https://wa.me/?text=<?php echo urlencode($page['title'] . ' - ' . getCurrentUrl()); ?>" 
                                   target="_blank" 
                                   class="btn btn-outline-success btn-sm">
                                    <i class="fab fa-whatsapp me-1"></i>واتساب
                                </a>
                                <button class="btn btn-outline-secondary btn-sm" onclick="copyToClipboard('<?php echo getCurrentUrl(); ?>')">
                                    <i class="fas fa-link me-1"></i>نسخ الرابط
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- روابط التنقل -->
                    <div class="page-navigation mt-5 pt-4 border-top" data-aos="fade-up">
                        <div class="d-flex justify-content-between align-items-center">
                            <a href="javascript:history.back()" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-right me-2"></i>العودة
                            </a>
                            <a href="index.php" class="btn btn-primary">
                                <i class="fas fa-home me-2"></i>الصفحة الرئيسية
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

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
    const contentImages = document.querySelectorAll('.page-content img');
    contentImages.forEach(img => {
        img.classList.add('img-fluid', 'rounded', 'shadow-sm', 'my-3');
        img.style.maxWidth = '100%';
        img.style.height = 'auto';
    });
    
    // تحسين عرض الجداول
    const tables = document.querySelectorAll('.page-content table');
    tables.forEach(table => {
        table.classList.add('table', 'table-striped', 'table-responsive');
        const wrapper = document.createElement('div');
        wrapper.className = 'table-responsive';
        table.parentNode.insertBefore(wrapper, table);
        wrapper.appendChild(table);
    });
});
</script>

<?php
// تضمين الفوتر
include 'includes/footer.php';
?>
            line-height: 1.8;
        }
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 80px 0;
        }
        .page-content {
            font-size: 1.1rem;
            line-height: 1.8;
        }
        .page-content img {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-search me-2"></i>الكاشف نت
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">الرئيسية</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="articles.php">المقالات</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $slug == 'about' ? 'active' : ''; ?>" href="page.php?slug=about">من نحن</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $slug == 'contact' ? 'active' : ''; ?>" href="page.php?slug=contact">اتصل بنا</a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i><?php echo $_SESSION['username']; ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="profile.php">الملف الشخصي</a></li>
                                <?php if (isModerator()): ?>
                                    <li><a class="dropdown-item" href="admin/">لوحة التحكم</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">تسجيل الخروج</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">تسجيل الدخول</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">إنشاء حساب</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container text-center">
            <h1 class="display-4"><?php echo htmlspecialchars($page['title']); ?></h1>
        </div>
    </section>

    <!-- Page Content -->
    <div class="container my-5">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="page-content">
                    <?php echo $page['content']; ?>
                </div>
                
                <hr class="my-5">
                
                <div class="text-muted">
                    <small>
                        آخر تحديث: <?php echo date('Y-m-d H:i', strtotime($page['updated_at'])); ?>
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container text-center">
            <p>&copy; <?php echo date('Y'); ?> الكاشف نت. جميع الحقوق محفوظة.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>