<?php
require_once 'config/config.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = cleanInput($_POST['username'] ?? '');
    $email = cleanInput($_POST['email'] ?? '');
    $full_name = cleanInput($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($email) || empty($full_name) || empty($password)) {
        $error = 'يرجى ملء جميع الحقول';
    } else {
        $database = new Database();
        $db = $database->getConnection();
        
        // التحقق من وجود المستخدم
        $check_query = "SELECT id FROM users WHERE username = ? OR email = ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([$username, $email]);
        
        if ($check_stmt->rowCount() > 0) {
            // تحديث المستخدم الموجود
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $update_query = "UPDATE users SET password = ?, full_name = ?, role = 1 WHERE username = ? OR email = ?";
            $update_stmt = $db->prepare($update_query);
            
            if ($update_stmt->execute([$hashed_password, $full_name, $username, $email])) {
                $message = 'تم تحديث بيانات المدير بنجاح!';
            } else {
                $error = 'حدث خطأ أثناء تحديث البيانات';
            }
        } else {
            // إنشاء مستخدم جديد
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert_query = "INSERT INTO users (username, email, full_name, password, role, status) VALUES (?, ?, ?, ?, 1, 1)";
            $insert_stmt = $db->prepare($insert_query);
            
            if ($insert_stmt->execute([$username, $email, $full_name, $hashed_password])) {
                $message = 'تم إنشاء حساب المدير بنجاح!';
            } else {
                $error = 'حدث خطأ أثناء إنشاء الحساب';
            }
        }
    }
}

// جلب المديرين الحاليين
$database = new Database();
$db = $database->getConnection();
$admins_query = "SELECT username, email, full_name, created_at FROM users WHERE role IN (1, 2) ORDER BY role ASC";
$admins_stmt = $db->prepare($admins_query);
$admins_stmt->execute();
$admins = $admins_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب مدير - الكاشف نت</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px 0;
        }
        
        .admin-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .admin-body {
            padding: 40px;
        }
        
        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            font-size: 1rem;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-create {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: bold;
            color: white;
        }
        
        .btn-create:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            color: white;
        }
        
        .back-link {
            position: absolute;
            top: 20px;
            right: 20px;
            color: white;
            text-decoration: none;
            background: rgba(255,255,255,0.2);
            padding: 10px 15px;
            border-radius: 25px;
            backdrop-filter: blur(10px);
        }
        
        .back-link:hover {
            background: rgba(255,255,255,0.3);
            color: white;
        }
        
        .admin-list {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 30px;
        }
    </style>
</head>
<body>
    <a href="index.php" class="back-link">
        <i class="fas fa-home me-2"></i>العودة للرئيسية
    </a>

    <div class="container">
        <div class="admin-card">
            <div class="admin-header">
                <h2><i class="fas fa-user-shield me-2"></i>إدارة حسابات المديرين</h2>
                <p class="mb-0">إنشاء أو تحديث حساب مدير</p>
            </div>
            
            <div class="admin-body">
                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-lg-6">
                        <h4 class="mb-4">إنشاء/تحديث حساب مدير</h4>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="username" class="form-label">اسم المستخدم</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       placeholder="اسم المستخدم" required>
                                <small class="text-muted">إذا كان موجوداً سيتم تحديث بياناته</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">البريد الإلكتروني</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       placeholder="البريد الإلكتروني" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="full_name" class="form-label">الاسم الكامل</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       placeholder="الاسم الكامل" required>
                            </div>
                            
                            <div class="mb-4">
                                <label for="password" class="form-label">كلمة المرور</label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="كلمة المرور" required>
                                <small class="text-muted">6 أحرف على الأقل</small>
                            </div>
                            
                            <button type="submit" class="btn btn-create">
                                <i class="fas fa-save me-2"></i>حفظ البيانات
                            </button>
                        </form>
                    </div>
                    
                    <div class="col-lg-6">
                        <div class="admin-list">
                            <h5 class="mb-3">المديرين الحاليين</h5>
                            
                            <?php if (!empty($admins)): ?>
                                <?php foreach ($admins as $admin): ?>
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <h6 class="card-title">
                                            <i class="fas fa-user-shield me-2"></i>
                                            <?php echo htmlspecialchars($admin['full_name']); ?>
                                        </h6>
                                        <p class="card-text mb-1">
                                            <strong>اسم المستخدم:</strong> <?php echo htmlspecialchars($admin['username']); ?>
                                        </p>
                                        <p class="card-text mb-1">
                                            <strong>البريد:</strong> <?php echo htmlspecialchars($admin['email']); ?>
                                        </p>
                                        <small class="text-muted">
                                            تاريخ الإنشاء: <?php echo date('Y-m-d', strtotime($admin['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted text-center">لا يوجد مديرين حالياً</p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>معلومات مهمة:</h6>
                            <ul class="mb-0">
                                <li>المدير الافتراضي: admin</li>
                                <li>كلمة المرور الافتراضية: password</li>
                                <li>يمكن تحديث كلمة المرور من هنا</li>
                                <li>بعد إنشاء المدير، احذف هذا الملف</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <a href="login.php" class="btn btn-outline-primary me-2">
                        <i class="fas fa-sign-in-alt me-2"></i>تسجيل الدخول
                    </a>
                    <a href="admin/" class="btn btn-primary">
                        <i class="fas fa-tachometer-alt me-2"></i>لوحة التحكم
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>