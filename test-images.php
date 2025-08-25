<?php
require_once 'config/config.php';

$database = new Database();
$db = $database->getConnection();

// إعداد متغيرات الصفحة
$page_title = 'اختبار الصور - الكاشف نت';
$page_description = 'اختبار عرض صور المقالات';
$page_keywords = 'اختبار, صور, مقالات';

// تضمين الهيدر
include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-images me-2"></i>اختبار عرض صور المقالات
                    </h4>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h5><i class="fas fa-info-circle me-2"></i>فحص الصور:</h5>
                        <p>هذه الصفحة تعرض جميع المقالات التي تحتوي على صور لاختبار عرضها</p>
                    </div>

                    <?php
                    // جلب المقالات التي تحتوي على صور
                    $query = "SELECT id, title, featured_image, created_at FROM articles WHERE featured_image IS NOT NULL AND featured_image != '' ORDER BY created_at DESC";
                    $stmt = $db->prepare($query);
                    $stmt->execute();
                    $articles_with_images = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    ?>

                    <!-- إحصائيات -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card bg-primary text-white">
                                <div class="card-body text-center">
                                    <i class="fas fa-images fa-2x mb-2"></i>
                                    <h5><?php echo count($articles_with_images); ?></h5>
                                    <small>مقالات بصور</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-success text-white">
                                <div class="card-body text-center">
                                    <i class="fas fa-folder fa-2x mb-2"></i>
                                    <h5><?php echo is_dir('uploads') ? 'موجود' : 'غير موجود'; ?></h5>
                                    <small>مجلد uploads</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-info text-white">
                                <div class="card-body text-center">
                                    <i class="fas fa-file fa-2x mb-2"></i>
                                    <h5><?php echo count(glob('uploads/*')); ?></h5>
                                    <small>ملفات في uploads</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- فحص مجلد uploads -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-folder me-2"></i>محتويات مجلد uploads</h6>
                        </div>
                        <div class="card-body">
                            <?php
                            $upload_files = glob('uploads/*');
                            if (!empty($upload_files)):
                            ?>
                                <div class="row">
                                    <?php foreach ($upload_files as $file): ?>
                                        <div class="col-md-3 mb-3">
                                            <div class="card">
                                                <?php if (in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif'])): ?>
                                                    <img src="<?php echo $file; ?>" class="card-img-top" style="height: 150px; object-fit: cover;" alt="صورة">
                                                <?php else: ?>
                                                    <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 150px;">
                                                        <i class="fas fa-file fa-2x text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="card-body p-2">
                                                    <small class="text-muted"><?php echo basename($file); ?></small>
                                                    <br>
                                                    <small class="text-muted"><?php echo number_format(filesize($file) / 1024, 1); ?> KB</small>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i>لا توجد ملفات في مجلد uploads
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- المقالات مع الصور -->
                    <?php if (!empty($articles_with_images)): ?>
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-newspaper me-2"></i>المقالات التي تحتوي على صور</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <?php foreach ($articles_with_images as $article): ?>
                                        <div class="col-md-6 col-lg-4 mb-4">
                                            <div class="card h-100">
                                                <!-- اختبار عرض الصورة -->
                                                <?php 
                                                $image_path = 'uploads/' . $article['featured_image'];
                                                $image_exists = file_exists($image_path);
                                                ?>
                                                
                                                <?php if ($image_exists): ?>
                                                    <img src="<?php echo $image_path; ?>" 
                                                         class="card-img-top" 
                                                         style="height: 200px; object-fit: cover;" 
                                                         alt="<?php echo htmlspecialchars($article['title']); ?>">
                                                    <div class="position-absolute top-0 end-0 m-2">
                                                        <span class="badge bg-success">✓</span>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="card-img-top bg-danger d-flex align-items-center justify-content-center text-white" style="height: 200px;">
                                                        <div class="text-center">
                                                            <i class="fas fa-times fa-2x mb-2"></i>
                                                            <br>
                                                            <small>الصورة غير موجودة</small>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <div class="card-body">
                                                    <h6 class="card-title">
                                                        <a href="article.php?id=<?php echo $article['id']; ?>" class="text-decoration-none">
                                                            <?php echo htmlspecialchars($article['title']); ?>
                                                        </a>
                                                    </h6>
                                                    <small class="text-muted">
                                                        <i class="fas fa-calendar me-1"></i>
                                                        <?php echo date('d/m/Y', strtotime($article['created_at'])); ?>
                                                    </small>
                                                    <br>
                                                    <small class="text-muted">
                                                        <i class="fas fa-image me-1"></i>
                                                        <?php echo $article['featured_image']; ?>
                                                    </small>
                                                    <br>
                                                    <small class="<?php echo $image_exists ? 'text-success' : 'text-danger'; ?>">
                                                        <i class="fas fa-<?php echo $image_exists ? 'check' : 'times'; ?> me-1"></i>
                                                        <?php echo $image_exists ? 'الصورة موجودة' : 'الصورة مفقودة'; ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>لا توجد مقالات تحتوي على صور
                        </div>
                    <?php endif; ?>

                    <!-- اختبار رفع صورة -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-upload me-2"></i>اختبار رفع صورة</h6>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info">
                                <p class="mb-0">
                                    <strong>لرفع صورة جديدة:</strong><br>
                                    1. اذهب إلى <a href="admin/article_form.php" class="alert-link">إضافة مقال جديد</a><br>
                                    2. أو <a href="admin/articles.php" class="alert-link">تعديل مقال موجود</a><br>
                                    3. ارفع صورة في قسم "الصورة المميزة"
                                </p>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <a href="admin/article_form.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>إضافة مقال جديد
                                </a>
                                <a href="admin/articles.php" class="btn btn-success">
                                    <i class="fas fa-edit me-2"></i>إدارة المقالات
                                </a>
                                <a href="articles.php" class="btn btn-info">
                                    <i class="fas fa-newspaper me-2"></i>عرض المقالات
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- روابط مفيدة -->
                    <div class="text-center mt-4">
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
.card-img-top {
    transition: transform 0.3s ease;
}

.card:hover .card-img-top {
    transform: scale(1.05);
}

.position-absolute {
    z-index: 10;
}
</style>

<?php
// تضمين الفوتر
include 'includes/footer.php';
?>