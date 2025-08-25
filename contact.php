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
$page_title = 'اتصل بنا - ' . ($settings['site_name'] ?? 'الكاشف نت');
$page_description = 'تواصل معنا في ' . ($settings['site_name'] ?? 'الكاشف نت') . ' - نحن هنا لمساعدتك';
$page_keywords = 'اتصل بنا, تواصل, دعم, ' . ($settings['site_keywords'] ?? '');

$success = '';
$error = '';

// معالجة إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = cleanInput($_POST['name'] ?? '');
    $email = cleanInput($_POST['email'] ?? '');
    $subject = cleanInput($_POST['subject'] ?? '');
    $message = cleanInput($_POST['message'] ?? '');
    
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error = 'يرجى ملء جميع الحقول المطلوبة';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'البريد الإلكتروني غير صحيح';
    } else {
        // حفظ الرسالة في قاعدة البيانات
        $query = "INSERT INTO contact_messages (name, email, subject, message, ip_address, user_agent) 
                  VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        
        if ($stmt->execute([
            $name, 
            $email, 
            $subject, 
            $message, 
            $_SERVER['REMOTE_ADDR'] ?? '', 
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ])) {
            $success = 'تم إرسال رسالتك بنجاح! سنتواصل معك قريباً.';
            // مسح البيانات بعد الإرسال الناجح
            $name = $email = $subject = $message = '';
        } else {
            $error = 'حدث خطأ أثناء إرسال الرسالة. يرجى المحاولة مرة أخرى.';
        }
    }
}

// تضمين الهيدر
include 'includes/header.php';
?>

<!-- صفحة اتصل بنا -->
<div class="contact-page">
    <!-- قسم العنوان -->
    <section class="hero-section py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h1 class="display-5 fw-bold mb-4" data-aos="fade-up">
                        <i class="fas fa-envelope me-3"></i>اتصل بنا
                    </h1>
                    <p class="lead mb-4" data-aos="fade-up" data-aos-delay="100">
                        نحن هنا لمساعدتك! لا تتردد في التواصل معنا لأي استفسار أو اقتراح
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- قسم معلومات الاتصال -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4 col-md-6" data-aos="fade-up">
                    <div class="contact-info-card text-center h-100">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <div class="contact-icon mb-3">
                                    <i class="fas fa-map-marker-alt fa-3x text-primary"></i>
                                </div>
                                <h5 class="fw-bold mb-3">العنوان</h5>
                                <p class="text-muted">
                                    <?php echo htmlspecialchars($settings['site_address'] ?? 'المملكة العربية السعودية'); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="contact-info-card text-center h-100">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <div class="contact-icon mb-3">
                                    <i class="fas fa-phone fa-3x text-success"></i>
                                </div>
                                <h5 class="fw-bold mb-3">الهاتف</h5>
                                <p class="text-muted">
                                    <a href="tel:<?php echo htmlspecialchars($settings['site_phone'] ?? '+966123456789'); ?>" 
                                       class="text-decoration-none">
                                        <?php echo htmlspecialchars($settings['site_phone'] ?? '+966 12 345 6789'); ?>
                                    </a>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="contact-info-card text-center h-100">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <div class="contact-icon mb-3">
                                    <i class="fas fa-envelope fa-3x text-info"></i>
                                </div>
                                <h5 class="fw-bold mb-3">البريد الإلكتروني</h5>
                                <p class="text-muted">
                                    <a href="mailto:<?php echo htmlspecialchars($settings['site_email'] ?? 'info@alkashef.net'); ?>" 
                                       class="text-decoration-none">
                                        <?php echo htmlspecialchars($settings['site_email'] ?? 'info@alkashef.net'); ?>
                                    </a>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- قسم نموذج الاتصال -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="card shadow-sm" data-aos="fade-up">
                        <div class="card-header text-center">
                            <h3 class="fw-bold mb-0">
                                <i class="fas fa-paper-plane me-2"></i>أرسل لنا رسالة
                            </h3>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($success)): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="fas fa-check-circle me-2"></i>
                                    <?php echo htmlspecialchars($success); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($error)): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <?php echo htmlspecialchars($error); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" action="contact.php" class="needs-validation" novalidate>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="name" class="form-label">
                                            <i class="fas fa-user me-2"></i>الاسم الكامل *
                                        </label>
                                        <input type="text" 
                                               class="form-control form-control-lg" 
                                               id="name" 
                                               name="name" 
                                               placeholder="أدخل اسمك الكامل"
                                               value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>"
                                               required>
                                        <div class="invalid-feedback">
                                            يرجى إدخال اسمك الكامل
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="email" class="form-label">
                                            <i class="fas fa-envelope me-2"></i>البريد الإلكتروني *
                                        </label>
                                        <input type="email" 
                                               class="form-control form-control-lg" 
                                               id="email" 
                                               name="email" 
                                               placeholder="أدخل بريدك الإلكتروني"
                                               value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>"
                                               required>
                                        <div class="invalid-feedback">
                                            يرجى إدخال بريد إلكتروني صحيح
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="subject" class="form-label">
                                        <i class="fas fa-tag me-2"></i>الموضوع *
                                    </label>
                                    <select class="form-select form-select-lg" id="subject" name="subject" required>
                                        <option value="">اختر الموضوع</option>
                                        <option value="استفسار عام" <?php echo (isset($subject) && $subject == 'استفسار عام') ? 'selected' : ''; ?>>استفسار عام</option>
                                        <option value="دعم فني" <?php echo (isset($subject) && $subject == 'دعم فني') ? 'selected' : ''; ?>>دعم فني</option>
                                        <option value="اقتراح" <?php echo (isset($subject) && $subject == 'اقتراح') ? 'selected' : ''; ?>>اقتراح</option>
                                        <option value="شكوى" <?php echo (isset($subject) && $subject == 'شكوى') ? 'selected' : ''; ?>>شكوى</option>
                                        <option value="شراكة" <?php echo (isset($subject) && $subject == 'شراكة') ? 'selected' : ''; ?>>شراكة</option>
                                        <option value="أخرى" <?php echo (isset($subject) && $subject == 'أخرى') ? 'selected' : ''; ?>>أخرى</option>
                                    </select>
                                    <div class="invalid-feedback">
                                        يرجى اختيار موضوع الرسالة
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="message" class="form-label">
                                        <i class="fas fa-comment me-2"></i>الرسالة *
                                    </label>
                                    <textarea class="form-control" 
                                              id="message" 
                                              name="message" 
                                              rows="6" 
                                              placeholder="اكتب رسالتك هنا..."
                                              required><?php echo isset($message) ? htmlspecialchars($message) : ''; ?></textarea>
                                    <div class="invalid-feedback">
                                        يرجى كتابة رسالتك
                                    </div>
                                    <div class="form-text">
                                        الحد الأدنى 10 أحرف
                                    </div>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-paper-plane me-2"></i>إرسال الرسالة
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- قسم الأسئلة الشائعة -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <h3 class="text-center mb-5" data-aos="fade-up">
                        <i class="fas fa-question-circle me-2"></i>الأسئلة الشائعة
                    </h3>
                    
                    <div class="accordion" id="faqAccordion" data-aos="fade-up" data-aos-delay="100">
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="faq1">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" 
                                        data-bs-target="#collapse1">
                                    كيف يمكنني إنشاء حساب جديد؟
                                </button>
                            </h2>
                            <div id="collapse1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    يمكنك إنشاء حساب جديد بالنقر على زر "إنشاء حساب" في أعلى الصفحة وملء البيانات المطلوبة.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="faq2">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" 
                                        data-bs-target="#collapse2">
                                    كيف يمكنني نشر مقال؟
                                </button>
                            </h2>
                            <div id="collapse2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    بعد تسجيل الدخول، يمكنك الذهاب إلى لوحة التحكم ونشر مقال جديد من خلال قسم المقالات.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="faq3">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" 
                                        data-bs-target="#collapse3">
                                    كم يستغرق الرد على الرسائل؟
                                </button>
                            </h2>
                            <div id="collapse3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    نحن نسعى للرد على جميع الرسائل خلال 24-48 ساعة من استلامها.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
// التحقق من صحة النموذج
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();

// التحقق من طول الرسالة
document.getElementById('message').addEventListener('input', function() {
    const minLength = 10;
    if (this.value.length < minLength && this.value.length > 0) {
        this.setCustomValidity(`يجب أن تكون الرسالة ${minLength} أحرف على الأقل`);
    } else {
        this.setCustomValidity('');
    }
});
</script>

<?php
// تضمين الفوتر
include 'includes/footer.php';
?>