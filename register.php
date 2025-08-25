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
$page_title = 'إنشاء حساب جديد - ' . ($settings['site_name'] ?? 'الكاشف نت');
$page_description = 'انضم إلى ' . ($settings['site_name'] ?? 'الكاشف نت') . ' وابدأ رحلتك معنا';
$page_keywords = 'تسجيل, حساب جديد, انضمام, ' . ($settings['site_keywords'] ?? '');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = cleanInput($_POST['username'] ?? '');
    $email = cleanInput($_POST['email'] ?? '');
    $full_name = cleanInput($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // التحقق من البيانات
    if (empty($username) || empty($email) || empty($full_name) || empty($password)) {
        $error = 'يرجى ملء جميع الحقول المطلوبة';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'البريد الإلكتروني غير صحيح';
    } elseif (strlen($username) < 3) {
        $error = 'اسم المستخدم يجب أن يكون 3 أحرف على الأقل';
    } elseif (strlen($password) < 6) {
        $error = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
    } elseif ($password !== $confirm_password) {
        $error = 'كلمة المرور وتأكيدها غير متطابقتين';
    } else {
        
        // التحقق من عدم تكرار اسم المستخدم
        $check_username = "SELECT id FROM users WHERE username = ?";
        $stmt = $db->prepare($check_username);
        $stmt->execute([$username]);
        
        if ($stmt->rowCount() > 0) {
            $error = 'اسم المستخدم موجود مسبقاً';
        } else {
            // التحقق من عدم تكرار البريد الإلكتروني
            $check_email = "SELECT id FROM users WHERE email = ?";
            $stmt = $db->prepare($check_email);
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                $error = 'البريد الإلكتروني موجود مسبقاً';
            } else {
                // إنشاء الحساب
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $query = "INSERT INTO users (username, email, full_name, password, role, status) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $db->prepare($query);
                
                if ($stmt->execute([$username, $email, $full_name, $hashed_password, USER_REGULAR, 1])) {
                    $success = 'تم إنشاء الحساب بنجاح! يمكنك الآن تسجيل الدخول';
                } else {
                    $error = 'حدث خطأ أثناء إنشاء الحساب';
                }
            }
        }
    }
}

// تضمين الهيدر
include 'includes/header.php';
?>

<?php include 'register_content.php'; ?>

<?php
// تضمين الفوتر
include 'includes/footer.php';
?>
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px 0;
            position: relative;
        }
        
        .register-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
        }
        
        .register-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .register-body {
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
        
        .btn-register {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: bold;
            transition: all 0.3s;
            width: 100%;
        }
        
        .btn-register:hover {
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
        
        .password-strength {
            margin-top: 5px;
        }
        
        .strength-bar {
            height: 4px;
            border-radius: 2px;
            background: #e9ecef;
            overflow: hidden;
        }
        
        .strength-fill {
            height: 100%;
            transition: all 0.3s;
            width: 0%;
        }
        
        .strength-weak { background: #dc3545; width: 25%; }
        .strength-fair { background: #fd7e14; width: 50%; }
        .strength-good { background: #ffc107; width: 75%; }
        .strength-strong { background: #198754; width: 100%; }
        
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
            
            .register-header {
                padding: 20px;
            }
            
            .register-body {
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
        .register-card {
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
                    <!-- Register Form -->
                    <div class="col-lg-6">
                        <div class="register-card">
                            <div class="register-header">
                                <h2><i class="fas fa-search me-2"></i><?php echo $settings['site_name'] ?? 'الكاشف نت'; ?></h2>
                                <p class="mb-0">انضم إلى مجتمعنا</p>
                            </div>
                            
                            <div class="register-body">
                                <?php if ($success): ?>
                                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                    <div class="text-center">
                                        <a href="login.php" class="btn btn-primary">
                                            <i class="fas fa-sign-in-alt me-2"></i>تسجيل الدخول
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <?php if ($error): ?>
                                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <form method="POST" id="registerForm">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="username" class="form-label">اسم المستخدم *</label>
                                                <div class="input-group">
                                                    <span class="input-group-text">
                                                        <i class="fas fa-user"></i>
                                                    </span>
                                                    <input type="text" class="form-control" id="username" name="username" 
                                                           placeholder="اسم المستخدم" required 
                                                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                                                </div>
                                                <small class="text-muted">3 أحرف على الأقل</small>
                                            </div>
                                            
                                            <div class="col-md-6 mb-3">
                                                <label for="email" class="form-label">البريد الإلكتروني *</label>
                                                <div class="input-group">
                                                    <span class="input-group-text">
                                                        <i class="fas fa-envelope"></i>
                                                    </span>
                                                    <input type="email" class="form-control" id="email" name="email" 
                                                           placeholder="البريد الإلكتروني" required 
                                                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="full_name" class="form-label">الاسم الكامل *</label>
                                            <div class="input-group">
                                                <span class="input-group-text">
                                                    <i class="fas fa-id-card"></i>
                                                </span>
                                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                                       placeholder="الاسم الكامل" required 
                                                       value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="password" class="form-label">كلمة المرور *</label>
                                            <div class="input-group">
                                                <span class="input-group-text">
                                                    <i class="fas fa-lock"></i>
                                                </span>
                                                <input type="password" class="form-control" id="password" name="password" 
                                                       placeholder="كلمة المرور" required>
                                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                            <div class="password-strength">
                                                <div class="strength-bar">
                                                    <div class="strength-fill" id="strengthFill"></div>
                                                </div>
                                                <small id="strengthText" class="text-muted">6 أحرف على الأقل</small>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-4">
                                            <label for="confirm_password" class="form-label">تأكيد كلمة المرور *</label>
                                            <div class="input-group">
                                                <span class="input-group-text">
                                                    <i class="fas fa-lock"></i>
                                                </span>
                                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                                       placeholder="تأكيد كلمة المرور" required>
                                                <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                            <small id="matchText" class="text-muted"></small>
                                        </div>
                                        
                                        <div class="mb-3 form-check">
                                            <input type="checkbox" class="form-check-input" id="terms" required>
                                            <label class="form-check-label" for="terms">
                                                أوافق على <a href="page.php?slug=terms" target="_blank">شروط الاستخدام</a> و <a href="page.php?slug=privacy" target="_blank">سياسة الخصوصية</a>
                                            </label>
                                        </div>
                                        
                                        <button type="submit" class="btn btn-primary btn-register">
                                            <i class="fas fa-user-plus me-2"></i>إنشاء الحساب
                                        </button>
                                    </form>
                                    
                                    <div class="divider">
                                        <span>أو</span>
                                    </div>
                                    
                                    <div class="text-center">
                                        <p class="mb-2">لديك حساب بالفعل؟</p>
                                        <a href="login.php" class="btn btn-outline-primary">
                                            <i class="fas fa-sign-in-alt me-2"></i>تسجيل الدخول
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Features Section -->
                    <div class="col-lg-6 d-none d-lg-block">
                        <div class="features">
                            <h3 class="mb-4">مميزات الانضمام إلينا</h3>
                            
                            <div class="feature-item">
                                <i class="fas fa-newspaper text-warning"></i>
                                <div>
                                    <h6 class="mb-1">محتوى حصري</h6>
                                    <small>اطلع على أحدث المقالات والأخبار قبل الآخرين</small>
                                </div>
                            </div>
                            
                            <div class="feature-item">
                                <i class="fas fa-comments text-info"></i>
                                <div>
                                    <h6 class="mb-1">مجتمع تفاعلي</h6>
                                    <small>شارك في النقاشات وتفاعل مع الكتّاب والقراء</small>
                                </div>
                            </div>
                            
                            <div class="feature-item">
                                <i class="fas fa-bookmark text-success"></i>
                                <div>
                                    <h6 class="mb-1">قائمة المفضلة</h6>
                                    <small>احفظ المقالات المهمة في قائمة خاصة بك</small>
                                </div>
                            </div>
                            
                            <div class="feature-item">
                                <i class="fas fa-bell text-danger"></i>
                                <div>
                                    <h6 class="mb-1">إشعارات ذكية</h6>
                                    <small>احصل على تنبيهات بالمحتوى الذي يهمك</small>
                                </div>
                            </div>
                            
                            <div class="feature-item">
                                <i class="fas fa-shield-alt text-primary"></i>
                                <div>
                                    <h6 class="mb-1">أمان وخصوصية</h6>
                                    <small>بياناتك محمية بأعلى معايير الأمان</small>
                                </div>
                            </div>
                            
                            <div class="feature-item">
                                <i class="fas fa-gift text-warning"></i>
                                <div>
                                    <h6 class="mb-1">مجاني تماماً</h6>
                                    <small>جميع المميزات متاحة مجاناً بدون أي رسوم</small>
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
        
        document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
            const password = document.getElementById('confirm_password');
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
        
        // Password strength checker
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthFill = document.getElementById('strengthFill');
            const strengthText = document.getElementById('strengthText');
            
            let strength = 0;
            let text = '';
            
            if (password.length >= 6) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            strengthFill.className = 'strength-fill';
            
            switch (strength) {
                case 0:
                case 1:
                    strengthFill.classList.add('strength-weak');
                    text = 'ضعيفة';
                    break;
                case 2:
                    strengthFill.classList.add('strength-fair');
                    text = 'متوسطة';
                    break;
                case 3:
                case 4:
                    strengthFill.classList.add('strength-good');
                    text = 'جيدة';
                    break;
                case 5:
                    strengthFill.classList.add('strength-strong');
                    text = 'قوية جداً';
                    break;
            }
            
            strengthText.textContent = password.length > 0 ? text : '6 أحرف على الأقل';
        });
        
        // Password match checker
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            const matchText = document.getElementById('matchText');
            
            if (confirmPassword.length > 0) {
                if (password === confirmPassword) {
                    matchText.textContent = 'كلمات المرور متطابقة ✓';
                    matchText.className = 'text-success';
                } else {
                    matchText.textContent = 'كلمات المرور غير متطابقة ✗';
                    matchText.className = 'text-danger';
                }
            } else {
                matchText.textContent = '';
            }
        });
        
        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const email = document.getElementById('email').value.trim();
            const fullName = document.getElementById('full_name').value.trim();
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const terms = document.getElementById('terms').checked;
            
            if (!username || !email || !fullName || !password || !confirmPassword) {
                e.preventDefault();
                alert('يرجى ملء جميع الحقول المطلوبة');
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
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('كلمة المرور وتأكيدها غير متطابقتين');
                return false;
            }
            
            if (!terms) {
                e.preventDefault();
                alert('يجب الموافقة على شروط الاستخدام');
                return false;
            }
        });
        
        // Auto focus on username field
        document.getElementById('username').focus();
    </script>
</body>
</html>