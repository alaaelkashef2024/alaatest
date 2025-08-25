<?php
require_once 'config/config.php';

// إعادة توجيه إذا كان المستخدم مسجل دخول بالفعل
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

// جلب إعدادات الموقع
$database = new Database();
$db = $database->getConnection();

$query_settings = "SELECT setting_key, setting_value FROM site_settings";
$stmt_settings = $db->prepare($query_settings);
$stmt_settings->execute();
$settings = [];
while ($row = $stmt_settings->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// إعداد متغيرات الصفحة
$page_title = 'تسجيل الدخول - ' . ($settings['site_name'] ?? 'الكاشف نت');
$page_description = 'سجل دخولك إلى ' . ($settings['site_name'] ?? 'الكاشف نت');
$page_keywords = 'تسجيل دخول, دخول, ' . ($settings['site_keywords'] ?? '');

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = cleanInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'يرجى ملء جميع الحقول';
    } else {
        
        $query = "SELECT * FROM users WHERE username = ? AND status = 1";
        $stmt = $db->prepare($query);
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['user_role'] = $user['role'];
            
            // تسجيل محاولة دخول ناجحة
            $attempt_query = "INSERT INTO login_attempts (username, ip_address, success) VALUES (?, ?, 1)";
            $attempt_stmt = $db->prepare($attempt_query);
            $attempt_stmt->execute([$username, $_SERVER['REMOTE_ADDR'] ?? '']);
            
            // تسجيل الجلسة
            $session_query = "INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent) VALUES (?, ?, ?, ?)";
            $session_stmt = $db->prepare($session_query);
            $session_stmt->execute([
                $user['id'],
                session_id(),
                $_SERVER['REMOTE_ADDR'] ?? '',
                $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);
            
            // تسجيل نشاط تسجيل الدخول
            logActivity('login', 'user', $user['id'], 'تسجيل دخول ناجح');
            
            // إعادة توجيه حسب الدور
            if ($user['role'] <= USER_MODERATOR) {
                header('Location: admin/');
            } else {
                header('Location: index.php');
            }
            exit();
        } else {
            // تسجيل محاولة دخول فاشلة
            $attempt_query = "INSERT INTO login_attempts (username, ip_address, success) VALUES (?, ?, 0)";
            $attempt_stmt = $db->prepare($attempt_query);
            $attempt_stmt->execute([$username, $_SERVER['REMOTE_ADDR'] ?? '']);
            
            $error = 'اسم المستخدم أو كلمة المرور غير صحيحة';
        }
    }
}

// تضمين الهيدر
include 'includes/header.php';
?>

<!-- صفحة تسجيل الدخول -->
<div class="auth-page">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-5 col-md-7">
                <div class="auth-card" data-aos="fade-up">
                    <div class="auth-header text-center">
                        <div class="auth-logo mb-4">
                            <i class="fas fa-sign-in-alt fa-3x text-primary"></i>
                        </div>
                        <h2 class="fw-bold mb-2">تسجيل الدخول</h2>
                        <p class="text-muted">مرحباً بك مرة أخرى في <?php echo htmlspecialchars($settings['site_name'] ?? 'الكاشف نت'); ?></p>
                    </div>
                    
                    <div class="auth-body">
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?php echo htmlspecialchars($error); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="login.php" class="needs-validation" novalidate>
                            <div class="mb-3">
                                <label for="username" class="form-label">
                                    <i class="fas fa-user me-2"></i>اسم المستخدم أو البريد الإلكتروني
                                </label>
                                <input type="text" 
                                       class="form-control form-control-lg" 
                                       id="username" 
                                       name="username" 
                                       placeholder="أدخل اسم المستخدم أو البريد الإلكتروني"
                                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                                       required
                                       autocomplete="username">
                                <div class="invalid-feedback">
                                    يرجى إدخال اسم المستخدم أو البريد الإلكتروني
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">
                                    <i class="fas fa-lock me-2"></i>كلمة المرور
                                </label>
                                <div class="input-group">
                                    <input type="password" 
                                           class="form-control form-control-lg" 
                                           id="password" 
                                           name="password" 
                                           placeholder="أدخل كلمة المرور"
                                           required
                                           autocomplete="current-password">
                                    <button class="btn btn-outline-secondary" 
                                            type="button" 
                                            id="togglePassword"
                                            aria-label="إظهار/إخفاء كلمة المرور">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback">
                                    يرجى إدخال كلمة المرور
                                </div>
                            </div>
                            
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                <label class="form-check-label" for="remember">
                                    تذكرني
                                </label>
                            </div>
                            
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-sign-in-alt me-2"></i>تسجيل الدخول
                                </button>
                            </div>
                        </form>
                        
                        <div class="text-center">
                            <p class="mb-2">
                                <a href="forgot-password.php" class="text-decoration-none">
                                    <i class="fas fa-key me-1"></i>نسيت كلمة المرور؟
                                </a>
                            </p>
                            <p class="text-muted">
                                ليس لديك حساب؟ 
                                <a href="register.php" class="text-primary text-decoration-none fw-bold">
                                    إنشاء حساب جديد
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
</script>

<?php
// تضمين الفوتر
include 'includes/footer.php';
?>
            padding: 20px 0;
            position: relative;
        }
        
        .login-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
            width: 100%;
            max-width: 450px;
            margin: 0 auto;
        }
        
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .login-body {
            padding: 40px;
        }
        
        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .input-group-text {
            border-radius: 10px 0 0 10px;
            border: 2px solid #e9ecef;
            border-left: none;
            background: #f8f9fa;
        }
        
        .input-group .form-control {
            border-radius: 0 10px 10px 0;
            border-right: none;
        }
        
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: bold;
            transition: all 0.3s;
            width: 100%;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .back-to-home {
            position: absolute;
            top: 20px;
            right: 20px;
            color: white;
            text-decoration: none;
            background: rgba(255,255,255,0.2);
            padding: 10px 15px;
            border-radius: 25px;
            transition: all 0.3s;
            backdrop-filter: blur(10px);
        }
        
        .back-to-home:hover {
            background: rgba(255,255,255,0.3);
            color: white;
            transform: translateY(-2px);
        }
        
        .divider {
            text-align: center;
            margin: 20px 0;
            position: relative;
        }
        
        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #dee2e6;
        }
        
        .divider span {
            background: white;
            padding: 0 15px;
            color: #6c757d;
        }
        
        .social-login {
            margin-top: 20px;
        }
        
        .social-login .btn {
            border-radius: 10px;
            padding: 10px;
            margin-bottom: 10px;
            width: 100%;
        }
        
        .features {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 30px;
            margin-top: 30px;
            color: white;
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .feature-item i {
            font-size: 1.5rem;
            margin-left: 15px;
            width: 30px;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .container {
                padding: 0 15px;
            }
            
            .features {
                margin-top: 20px;
                padding: 20px;
            }
        }
        
        @media (max-width: 576px) {
            body {
                padding: 10px 0;
            }
            
            .login-header {
                padding: 20px;
            }
            
            .login-body {
                padding: 30px 20px;
            }
            
            .back-to-home {
                top: 10px;
                right: 10px;
                padding: 8px 12px;
                font-size: 0.9rem;
            }
            
            .features {
                display: none;
            }
        }
        
        /* Animation */
        .login-card {
            animation: slideUp 0.6s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <!-- Back to Home Button -->
    <a href="index.php" class="back-to-home">
        <i class="fas fa-home me-2"></i>العودة للرئيسية
    </a>

    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-lg-10">
                <div class="row">
                    <!-- Login Form -->
                    <div class="col-lg-6">
                        <div class="login-card">
                            <div class="login-header">
                                <h2><i class="fas fa-search me-2"></i><?php echo $settings['site_name'] ?? 'الكاشف نت'; ?></h2>
                                <p class="mb-0">مرحباً بعودتك</p>
                            </div>
                            
                            <div class="login-body">
                                <?php if ($error): ?>
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="POST">
                                    <div class="mb-3">
                                        <label for="username" class="form-label">اسم المستخدم</label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="fas fa-user"></i>
                                            </span>
                                            <input type="text" class="form-control" id="username" name="username" 
                                                   placeholder="أدخل اسم المستخدم" required 
                                                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label for="password" class="form-label">كلمة المرور</label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="fas fa-lock"></i>
                                            </span>
                                            <input type="password" class="form-control" id="password" name="password" 
                                                   placeholder="أدخل كلمة المرور" required>
                                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="remember">
                                        <label class="form-check-label" for="remember">
                                            تذكرني
                                        </label>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary btn-login">
                                        <i class="fas fa-sign-in-alt me-2"></i>تسجيل الدخول
                                    </button>
                                </form>
                                
                                <div class="divider">
                                    <span>أو</span>
                                </div>
                                
                                <div class="text-center">
                                    <p class="mb-2">ليس لديك حساب؟</p>
                                    <a href="register.php" class="btn btn-outline-primary">
                                        <i class="fas fa-user-plus me-2"></i>إنشاء حساب جديد
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Features Section -->
                    <div class="col-lg-6 d-none d-lg-block">
                        <div class="features">
                            <h3 class="mb-4">لماذا تنضم إلينا؟</h3>
                            
                            <div class="feature-item">
                                <i class="fas fa-newspaper text-warning"></i>
                                <div>
                                    <h6 class="mb-1">أحدث المقالات</h6>
                                    <small>اطلع على أحدث المقالات والأخبار في مختلف المجالات</small>
                                </div>
                            </div>
                            
                            <div class="feature-item">
                                <i class="fas fa-comments text-info"></i>
                                <div>
                                    <h6 class="mb-1">شارك برأيك</h6>
                                    <small>أضف تعليقاتك وشارك في النقاشات مع المجتمع</small>
                                </div>
                            </div>
                            
                            <div class="feature-item">
                                <i class="fas fa-bookmark text-success"></i>
                                <div>
                                    <h6 class="mb-1">احفظ المفضلة</h6>
                                    <small>احفظ المقالات المفضلة لديك لقراءتها لاحقاً</small>
                                </div>
                            </div>
                            
                            <div class="feature-item">
                                <i class="fas fa-bell text-danger"></i>
                                <div>
                                    <h6 class="mb-1">إشعارات فورية</h6>
                                    <small>احصل على إشعارات بأحدث المقالات والتحديثات</small>
                                </div>
                            </div>
                            
                            <div class="feature-item">
                                <i class="fas fa-mobile-alt text-primary"></i>
                                <div>
                                    <h6 class="mb-1">متوافق مع الجوال</h6>
                                    <small>استمتع بتجربة مثالية على جميع الأجهزة</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Toggle password visibility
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
        
        // Auto focus on username field
        document.getElementById('username').focus();
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            
            if (!username || !password) {
                e.preventDefault();
                alert('يرجى ملء جميع الحقول');
                return false;
            }
            
            if (username.length < 3) {
                e.preventDefault();
                alert('اسم المستخدم يجب أن يكون 3 أحرف على الأقل');
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('كلمة المرور يجب أن تكون 6 أحرف على الأقل');
                return false;
            }
        });
    </script>
</body>
</html>