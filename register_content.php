<!-- صفحة إنشاء حساب جديد -->
<div class="auth-page">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                <div class="auth-card" data-aos="fade-up">
                    <div class="auth-header text-center">
                        <div class="auth-logo mb-4">
                            <i class="fas fa-user-plus fa-3x text-primary"></i>
                        </div>
                        <h2 class="fw-bold mb-2">إنشاء حساب جديد</h2>
                        <p class="text-muted">انضم إلى <?php echo htmlspecialchars($settings['site_name'] ?? 'الكاشف نت'); ?> وابدأ رحلتك معنا</p>
                    </div>
                    
                    <div class="auth-body">
                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle me-2"></i>
                                <?php echo htmlspecialchars($success); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <div class="text-center">
                                <a href="login.php" class="btn btn-primary btn-lg">
                                    <i class="fas fa-sign-in-alt me-2"></i>تسجيل الدخول الآن
                                </a>
                            </div>
                        <?php else: ?>
                            <?php if (!empty($error)): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <?php echo htmlspecialchars($error); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" action="register.php" class="needs-validation" novalidate>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="full_name" class="form-label">
                                            <i class="fas fa-user me-2"></i>الاسم الكامل *
                                        </label>
                                        <input type="text" 
                                               class="form-control form-control-lg" 
                                               id="full_name" 
                                               name="full_name" 
                                               placeholder="أدخل اسمك الكامل"
                                               value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name'] ?? '') : ''; ?>"
                                               required
                                               autocomplete="name">
                                        <div class="invalid-feedback">
                                            يرجى إدخال الاسم الكامل
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="username" class="form-label">
                                            <i class="fas fa-at me-2"></i>اسم المستخدم *
                                        </label>
                                        <input type="text" 
                                               class="form-control form-control-lg" 
                                               id="username" 
                                               name="username" 
                                               placeholder="اختر اسم مستخدم"
                                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username'] ?? '') : ''; ?>"
                                               required
                                               minlength="3"
                                               pattern="[a-zA-Z0-9_]+"
                                               autocomplete="username">
                                        <div class="invalid-feedback">
                                            اسم المستخدم يجب أن يكون 3 أحرف على الأقل ويحتوي على أحرف وأرقام فقط
                                        </div>
                                        <div class="form-text">
                                            يمكن أن يحتوي على أحرف إنجليزية وأرقام و _ فقط
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">
                                        <i class="fas fa-envelope me-2"></i>البريد الإلكتروني *
                                    </label>
                                    <input type="email" 
                                           class="form-control form-control-lg" 
                                           id="email" 
                                           name="email" 
                                           placeholder="أدخل بريدك الإلكتروني"
                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email'] ?? '') : ''; ?>"
                                           required
                                           autocomplete="email">
                                    <div class="invalid-feedback">
                                        يرجى إدخال بريد إلكتروني صحيح
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="password" class="form-label">
                                            <i class="fas fa-lock me-2"></i>كلمة المرور *
                                        </label>
                                        <div class="input-group">
                                            <input type="password" 
                                                   class="form-control form-control-lg" 
                                                   id="password" 
                                                   name="password" 
                                                   placeholder="أدخل كلمة المرور"
                                                   required
                                                   minlength="6"
                                                   autocomplete="new-password">
                                            <button class="btn btn-outline-secondary" 
                                                    type="button" 
                                                    id="togglePassword"
                                                    aria-label="إظهار/إخفاء كلمة المرور">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <div class="invalid-feedback">
                                            كلمة المرور يجب أن تكون 6 أحرف على الأقل
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="confirm_password" class="form-label">
                                            <i class="fas fa-lock me-2"></i>تأكيد كلمة المرور *
                                        </label>
                                        <div class="input-group">
                                            <input type="password" 
                                                   class="form-control form-control-lg" 
                                                   id="confirm_password" 
                                                   name="confirm_password" 
                                                   placeholder="أعد إدخال كلمة المرور"
                                                   required
                                                   minlength="6"
                                                   autocomplete="new-password">
                                            <button class="btn btn-outline-secondary" 
                                                    type="button" 
                                                    id="toggleConfirmPassword"
                                                    aria-label="إظهار/إخفاء تأكيد كلمة المرور">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <div class="invalid-feedback">
                                            يرجى تأكيد كلمة المرور
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="terms" name="terms" required>
                                    <label class="form-check-label" for="terms">
                                        أوافق على <a href="page.php?slug=terms" target="_blank" class="text-primary">شروط الاستخدام</a> 
                                        و <a href="page.php?slug=privacy" target="_blank" class="text-primary">سياسة الخصوصية</a> *
                                    </label>
                                    <div class="invalid-feedback">
                                        يجب الموافقة على الشروط والأحكام
                                    </div>
                                </div>
                                
                                <div class="d-grid mb-3">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-user-plus me-2"></i>إنشاء الحساب
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                        
                        <div class="text-center">
                            <p class="text-muted">
                                لديك حساب بالفعل؟ 
                                <a href="login.php" class="text-primary text-decoration-none fw-bold">
                                    تسجيل الدخول
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- روابط إضافية -->
                <div class="text-center mt-4">
                    <a href="index.php" class="btn btn-outline-light">
                        <i class="fas fa-home me-2"></i>العودة للرئيسية
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// تبديل إظهار/إخفاء كلمة المرور
document.getElementById('togglePassword').addEventListener('click', function() {
    const password = document.getElementById('password');
    const icon = this.querySelector('i');
    
    if (password.type === 'password') {
        password.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        password.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
});

// تبديل إظهار/إخفاء تأكيد كلمة المرور
document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
    const confirmPassword = document.getElementById('confirm_password');
    const icon = this.querySelector('i');
    
    if (confirmPassword.type === 'password') {
        confirmPassword.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        confirmPassword.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
});

// التحقق من تطابق كلمات المرور
document.getElementById('confirm_password').addEventListener('input', function() {
    const password = document.getElementById('password').value;
    const confirmPassword = this.value;
    
    if (password !== confirmPassword) {
        this.setCustomValidity('كلمة المرور غير متطابقة');
    } else {
        this.setCustomValidity('');
    }
});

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

// التحقق من قوة كلمة المرور
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const strengthIndicator = document.getElementById('password-strength');
    
    if (!strengthIndicator) {
        const indicator = document.createElement('div');
        indicator.id = 'password-strength';
        indicator.className = 'form-text';
        this.parentNode.parentNode.appendChild(indicator);
    }
    
    let strength = 0;
    let message = '';
    
    if (password.length >= 6) strength++;
    if (password.match(/[a-z]/)) strength++;
    if (password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;
    
    switch (strength) {
        case 0:
        case 1:
            message = '<span class="text-danger">ضعيفة جداً</span>';
            break;
        case 2:
            message = '<span class="text-warning">ضعيفة</span>';
            break;
        case 3:
            message = '<span class="text-info">متوسطة</span>';
            break;
        case 4:
            message = '<span class="text-success">قوية</span>';
            break;
        case 5:
            message = '<span class="text-success">قوية جداً</span>';
            break;
    }
    
    document.getElementById('password-strength').innerHTML = 'قوة كلمة المرور: ' + message;
});
</script>