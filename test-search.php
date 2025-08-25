<?php
require_once 'config/config.php';

// إعداد متغيرات الصفحة
$page_title = 'اختبار البحث - الكاشف نت';
$page_description = 'اختبار وظيفة البحث';
$page_keywords = 'اختبار, بحث';

// تضمين الهيدر
include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-search me-2"></i>اختبار وظيفة البحث
                    </h4>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h5><i class="fas fa-info-circle me-2"></i>اختبار البحث:</h5>
                        <p>استخدم النماذج أدناه لاختبار وظيفة البحث في الموقع</p>
                    </div>

                    <!-- نموذج البحث الرئيسي -->
                    <div class="mb-4">
                        <h6><i class="fas fa-newspaper me-2"></i>البحث في المقالات:</h6>
                        <form method="GET" action="articles.php" class="mb-3">
                            <div class="input-group">
                                <input type="text" 
                                       class="form-control" 
                                       name="search" 
                                       placeholder="ابحث في المقالات..." 
                                       value="">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search me-1"></i>بحث
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- البحث المتقدم -->
                    <div class="mb-4">
                        <h6><i class="fas fa-search-plus me-2"></i>البحث المتقدم:</h6>
                        <form method="GET" action="search.php" class="mb-3">
                            <div class="row">
                                <div class="col-md-8 mb-2">
                                    <input type="text" 
                                           class="form-control" 
                                           name="q" 
                                           placeholder="كلمة البحث..." 
                                           value="">
                                </div>
                                <div class="col-md-4 mb-2">
                                    <select name="type" class="form-select">
                                        <option value="all">الكل</option>
                                        <option value="articles">المقالات فقط</option>
                                        <option value="pages">الصفحات فقط</option>
                                    </select>
                                </div>
                            </div>
                            <button class="btn btn-success" type="submit">
                                <i class="fas fa-search me-1"></i>بحث متقدم
                            </button>
                        </form>
                    </div>

                    <!-- اختبارات سريعة -->
                    <div class="mb-4">
                        <h6><i class="fas fa-bolt me-2"></i>اختبارات سريعة:</h6>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="articles.php?search=الكاشف" class="btn btn-outline-primary btn-sm">
                                البحث عن "الكاشف"
                            </a>
                            <a href="articles.php?search=نت" class="btn btn-outline-primary btn-sm">
                                البحث عن "نت"
                            </a>
                            <a href="articles.php?search=مقال" class="btn btn-outline-primary btn-sm">
                                البحث عن "مقال"
                            </a>
                            <a href="articles.php" class="btn btn-outline-secondary btn-sm">
                                جميع المقالات
                            </a>
                        </div>
                    </div>

                    <!-- حالة قاعدة البيانات -->
                    <div class="alert alert-secondary">
                        <h6><i class="fas fa-database me-2"></i>حالة قاعدة البيانات:</h6>
                        <?php
                        try {
                            $database = new Database();
                            $db = $database->getConnection();
                            
                            // عدد المقالات
                            $articles_query = "SELECT COUNT(*) FROM articles WHERE status = 1";
                            $articles_stmt = $db->prepare($articles_query);
                            $articles_stmt->execute();
                            $articles_count = $articles_stmt->fetchColumn();
                            
                            // عدد التصنيفات
                            $categories_query = "SELECT COUNT(*) FROM categories WHERE status = 1";
                            $categories_stmt = $db->prepare($categories_query);
                            $categories_stmt->execute();
                            $categories_count = $categories_stmt->fetchColumn();
                            
                            echo "<p class='mb-0'>";
                            echo "<strong>المقالات المنشورة:</strong> $articles_count<br>";
                            echo "<strong>التصنيفات النشطة:</strong> $categories_count";
                            echo "</p>";
                            
                        } catch (Exception $e) {
                            echo "<p class='text-danger mb-0'>خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage() . "</p>";
                        }
                        ?>
                    </div>

                    <!-- روابط مفيدة -->
                    <div class="text-center">
                        <div class="d-flex gap-2 flex-wrap justify-content-center">
                            <a href="articles.php" class="btn btn-primary">
                                <i class="fas fa-newspaper me-2"></i>صفحة المقالات
                            </a>
                            <a href="search.php" class="btn btn-success">
                                <i class="fas fa-search me-2"></i>صفحة البحث المتقدم
                            </a>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-home me-2"></i>الرئيسية
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// تضمين الفوتر
include 'includes/footer.php';
?>