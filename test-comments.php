<?php
require_once 'config/config.php';

// إعداد متغيرات الصفحة
$page_title = 'اختبار التعليقات - الكاشف نت';
$page_description = 'اختبار وظائف إدارة التعليقات';
$page_keywords = 'اختبار, تعليقات, إدارة';

// تضمين الهيدر
include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-comments me-2"></i>اختبار وظائف التعليقات
                    </h4>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h5><i class="fas fa-info-circle me-2"></i>اختبار التعليقات:</h5>
                        <p>هذه الصفحة تعرض حالة التعليقات وتختبر وظائف الإدارة</p>
                    </div>

                    <?php
                    try {
                        $database = new Database();
                        $db = $database->getConnection();
                        
                        // إحصائيات التعليقات
                        $stats_query = "SELECT 
                                          COUNT(*) as total,
                                          SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as approved,
                                          SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as pending,
                                          SUM(CASE WHEN status = -1 THEN 1 ELSE 0 END) as rejected
                                        FROM comments";
                        $stats_stmt = $db->prepare($stats_query);
                        $stats_stmt->execute();
                        $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
                        
                        // أحدث التعليقات
                        $comments_query = "SELECT c.*, a.title as article_title 
                                          FROM comments c 
                                          LEFT JOIN articles a ON c.article_id = a.id 
                                          ORDER BY c.created_at DESC 
                                          LIMIT 10";
                        $comments_stmt = $db->prepare($comments_query);
                        $comments_stmt->execute();
                        $recent_comments = $comments_stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                    } catch (Exception $e) {
                        echo "<div class='alert alert-danger'>خطأ في قاعدة البيانات: " . $e->getMessage() . "</div>";
                        $stats = null;
                        $recent_comments = [];
                    }
                    ?>

                    <!-- إحصائيات -->
                    <?php if ($stats): ?>
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body text-center">
                                    <i class="fas fa-comments fa-2x mb-2"></i>
                                    <h4><?php echo $stats['total']; ?></h4>
                                    <small>إجمالي التعليقات</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success text-white">
                                <div class="card-body text-center">
                                    <i class="fas fa-check fa-2x mb-2"></i>
                                    <h4><?php echo $stats['approved']; ?></h4>
                                    <small>معتمدة</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-white">
                                <div class="card-body text-center">
                                    <i class="fas fa-clock fa-2x mb-2"></i>
                                    <h4><?php echo $stats['pending']; ?></h4>
                                    <small>في الانتظار</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-danger text-white">
                                <div class="card-body text-center">
                                    <i class="fas fa-times fa-2x mb-2"></i>
                                    <h4><?php echo $stats['rejected']; ?></h4>
                                    <small>مرفوضة</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- أحدث التعليقات -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-clock me-2"></i>أحدث التعليقات</h6>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recent_comments)): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>المؤلف</th>
                                                <th>التعليق</th>
                                                <th>المقال</th>
                                                <th>الحالة</th>
                                                <th>التاريخ</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recent_comments as $comment): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($comment['author_name']); ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($comment['author_email']); ?></small>
                                                    </td>
                                                    <td>
                                                        <?php echo htmlspecialchars(substr($comment['content'], 0, 100)); ?>
                                                        <?php if (strlen($comment['content']) > 100): ?>...<?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($comment['article_title']): ?>
                                                            <a href="article.php?id=<?php echo $comment['article_id']; ?>" target="_blank">
                                                                <?php echo htmlspecialchars($comment['article_title']); ?>
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="text-muted">مقال محذوف</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        switch ($comment['status']) {
                                                            case 1:
                                                                echo '<span class="badge bg-success">معتمد</span>';
                                                                break;
                                                            case 0:
                                                                echo '<span class="badge bg-warning">في الانتظار</span>';
                                                                break;
                                                            case -1:
                                                                echo '<span class="badge bg-danger">مرفوض</span>';
                                                                break;
                                                        }
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <small><?php echo date('d/m/Y H:i', strtotime($comment['created_at'])); ?></small>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>لا توجد تعليقات حالياً
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- اختبار الصلاحيات -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-shield-alt me-2"></i>اختبار الصلاحيات</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>حالة المستخدم الحالي:</h6>
                                    <?php if (isLoggedIn()): ?>
                                        <p class="mb-1">
                                            <i class="fas fa-user text-success me-2"></i>
                                            <strong>مسجل الدخول:</strong> <?php echo htmlspecialchars($_SESSION['username']); ?>
                                        </p>
                                        <p class="mb-1">
                                            <i class="fas fa-shield text-info me-2"></i>
                                            <strong>الدور:</strong> 
                                            <?php 
                                            if (isAdmin()) echo 'مدير';
                                            elseif (isModerator()) echo 'مشرف';
                                            else echo 'مستخدم عادي';
                                            ?>
                                        </p>
                                        <p class="mb-0">
                                            <i class="fas fa-key text-warning me-2"></i>
                                            <strong>صلاحية إدارة التعليقات:</strong> 
                                            <?php echo (isModerator() || isAdmin()) ? 'متاحة' : 'غير متاحة'; ?>
                                        </p>
                                    <?php else: ?>
                                        <p class="text-muted">
                                            <i class="fas fa-user-times me-2"></i>غير مسجل الدخول
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-6">
                                    <h6>اختبار الوصول:</h6>
                                    <div class="d-grid gap-2">
                                        <a href="admin/comments.php" class="btn btn-outline-primary" target="_blank">
                                            <i class="fas fa-comments me-2"></i>صفحة إدارة التعليقات
                                        </a>
                                        <?php if (!isLoggedIn()): ?>
                                            <a href="login.php" class="btn btn-outline-success">
                                                <i class="fas fa-sign-in-alt me-2"></i>تسجيل الدخول
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- الإصلاحات المطبقة -->
                    <div class="card mb-4">
                        <div class="card-header bg-success text-white">
                            <h6 class="mb-0"><i class="fas fa-check me-2"></i>الإصلاحات المطبقة</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>إصلاحات الأمان:</h6>
                                    <ul class="list-unstyled">
                                        <li><i class="fas fa-check text-success me-2"></i>تم إصلاح ملف .htaccess</li>
                                        <li><i class="fas fa-check text-success me-2"></i>تم إنشاء صفحة 403.php</li>
                                        <li><i class="fas fa-check text-success me-2"></i>تم استثناء مجلد admin من قواعد الأمان</li>
                                        <li><i class="fas fa-check text-success me-2"></i>تم تغيير الحذف من GET إلى POST</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6>تحسينات الوظائف:</h6>
                                    <ul class="list-unstyled">
                                        <li><i class="fas fa-check text-success me-2"></i>حذف آمن للتعليقات</li>
                                        <li><i class="fas fa-check text-success me-2"></i>رسائل خطأ واضحة</li>
                                        <li><i class="fas fa-check text-success me-2"></i>تأكيد قبل الحذف</li>
                                        <li><i class="fas fa-check text-success me-2"></i>حماية من CSRF</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- روابط مفيدة -->
                    <div class="text-center">
                        <div class="d-flex gap-2 flex-wrap justify-content-center">
                            <?php if (isModerator() || isAdmin()): ?>
                                <a href="admin/comments.php" class="btn btn-primary">
                                    <i class="fas fa-comments me-2"></i>إدارة التعليقات
                                </a>
                            <?php endif; ?>
                            <a href="articles.php" class="btn btn-success">
                                <i class="fas fa-newspaper me-2"></i>المقالات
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