<?php
// إعداد متغيرات الصفحة
$page_title = 'غير مسموح - الكاشف نت';
$page_description = 'ليس لديك صلاحية للوصول إلى هذه الصفحة';
$page_keywords = 'خطأ, 403, غير مسموح';

// تضمين الهيدر
include 'includes/header.php';
?>

<style>
.error-page {
    min-height: 70vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    text-align: center;
}

.error-content {
    max-width: 600px;
    padding: 2rem;
}

.error-code {
    font-size: 8rem;
    font-weight: bold;
    line-height: 1;
    margin-bottom: 1rem;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
}

.error-title {
    font-size: 2rem;
    margin-bottom: 1rem;
    font-weight: 600;
}

.error-description {
    font-size: 1.1rem;
    margin-bottom: 2rem;
    opacity: 0.9;
    line-height: 1.6;
}

.error-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
}

.btn-error {
    padding: 0.75rem 1.5rem;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s ease;
    border: 2px solid rgba(255,255,255,0.3);
    background: rgba(255,255,255,0.1);
    color: white;
}

.btn-error:hover {
    background: rgba(255,255,255,0.2);
    transform: translateY(-2px);
    color: white;
    text-decoration: none;
}

.btn-primary-error {
    background: rgba(255,255,255,0.2);
    border-color: rgba(255,255,255,0.5);
}

.error-icon {
    font-size: 4rem;
    margin-bottom: 1rem;
    opacity: 0.8;
}

@media (max-width: 768px) {
    .error-code {
        font-size: 5rem;
    }
    
    .error-title {
        font-size: 1.5rem;
    }
    
    .error-description {
        font-size: 1rem;
    }
    
    .error-actions {
        flex-direction: column;
        align-items: center;
    }
    
    .btn-error {
        width: 200px;
    }
}
</style>

<div class="error-page">
    <div class="error-content">
        <div class="error-icon">
            <i class="fas fa-ban"></i>
        </div>
        
        <div class="error-code">403</div>
        
        <h1 class="error-title">غير مسموح بالوصول</h1>
        
        <p class="error-description">
            عذراً، ليس لديك صلاحية للوصول إلى هذه الصفحة أو المورد المطلوب.
            <br>
            قد يكون السبب:
        </p>
        
        <div class="text-start mb-4" style="max-width: 400px; margin: 0 auto;">
            <ul class="list-unstyled">
                <li><i class="fas fa-times-circle me-2"></i>عدم تسجيل الدخول</li>
                <li><i class="fas fa-times-circle me-2"></i>عدم وجود صلاحيات كافية</li>
                <li><i class="fas fa-times-circle me-2"></i>انتهاء صلاحية الجلسة</li>
                <li><i class="fas fa-times-circle me-2"></i>محاولة الوصول لمنطقة محظورة</li>
            </ul>
        </div>
        
        <div class="error-actions">
            <a href="index.php" class="btn-error btn-primary-error">
                <i class="fas fa-home me-2"></i>الصفحة الرئيسية
            </a>
            
            <?php if (!isLoggedIn()): ?>
                <a href="login.php" class="btn-error">
                    <i class="fas fa-sign-in-alt me-2"></i>تسجيل الدخول
                </a>
            <?php else: ?>
                <a href="profile.php" class="btn-error">
                    <i class="fas fa-user me-2"></i>الملف الشخصي
                </a>
            <?php endif; ?>
            
            <a href="javascript:history.back()" class="btn-error">
                <i class="fas fa-arrow-right me-2"></i>العودة للخلف
            </a>
        </div>
        
        <div class="mt-4">
            <small class="opacity-75">
                إذا كنت تعتقد أن هذا خطأ، يرجى 
                <a href="contact.php" class="text-white text-decoration-underline">الاتصال بنا</a>
            </small>
        </div>
    </div>
</div>

<?php
// تضمين الفوتر
include 'includes/footer.php';
?>