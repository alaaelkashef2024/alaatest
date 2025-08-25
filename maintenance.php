<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الموقع تحت الصيانة - الكاشف نت</title>
    <meta name="description" content="الموقع تحت الصيانة حالياً، سنعود قريباً">
    <meta name="robots" content="noindex, nofollow">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            color: white;
        }
        
        .maintenance-container {
            text-align: center;
            max-width: 600px;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }
        
        .maintenance-icon {
            font-size: 5rem;
            margin-bottom: 2rem;
            color: #ffd700;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        .maintenance-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .maintenance-subtitle {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            opacity: 0.9;
            line-height: 1.6;
        }
        
        .maintenance-message {
            font-size: 1rem;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .contact-info {
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .contact-info a {
            color: #ffd700;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .contact-info a:hover {
            color: #fff;
            text-shadow: 0 0 10px rgba(255, 215, 0, 0.5);
        }
        
        .social-links {
            margin-top: 1.5rem;
        }
        
        .social-links a {
            display: inline-block;
            margin: 0 10px;
            font-size: 1.5rem;
            color: rgba(255, 255, 255, 0.7);
            transition: all 0.3s ease;
        }
        
        .social-links a:hover {
            color: #ffd700;
            transform: translateY(-3px);
        }
        
        .progress-container {
            margin: 2rem 0;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 25px;
            padding: 5px;
        }
        
        .progress-bar {
            height: 10px;
            background: linear-gradient(90deg, #ffd700, #ffed4e);
            border-radius: 20px;
            width: 0%;
            animation: loading 3s ease-in-out infinite;
        }
        
        @keyframes loading {
            0% { width: 0%; }
            50% { width: 70%; }
            100% { width: 0%; }
        }
        
        .admin-login {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.1);
            padding: 10px 15px;
            border-radius: 25px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .admin-login a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .admin-login a:hover {
            color: white;
        }
        
        @media (max-width: 768px) {
            .maintenance-container {
                margin: 1rem;
                padding: 1.5rem;
            }
            
            .maintenance-title {
                font-size: 2rem;
            }
            
            .maintenance-icon {
                font-size: 4rem;
            }
            
            .admin-login {
                position: static;
                margin-top: 2rem;
                text-align: center;
            }
        }
        
        .countdown {
            font-size: 1.1rem;
            font-weight: 600;
            margin: 1rem 0;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }
        
        .countdown-number {
            color: #ffd700;
            font-size: 1.3rem;
        }
    </style>
</head>
<body>
    <div class="maintenance-container">
        <div class="maintenance-icon">
            <i class="fas fa-tools"></i>
        </div>
        
        <h1 class="maintenance-title">الموقع تحت الصيانة</h1>
        
        <p class="maintenance-subtitle">
            نعمل حالياً على تحسين الموقع لتقديم تجربة أفضل لك
        </p>
        
        <div class="maintenance-message">
            <p class="mb-2">
                <i class="fas fa-info-circle me-2"></i>
                نقوم بإجراء صيانة دورية لضمان أفضل أداء للموقع
            </p>
            <p class="mb-0">
                <i class="fas fa-clock me-2"></i>
                سنعود قريباً بمميزات جديدة ومحسنة
            </p>
        </div>
        
        <div class="progress-container">
            <div class="progress-bar"></div>
        </div>
        
        <div class="countdown">
            <i class="fas fa-hourglass-half me-2"></i>
            نتوقع انتهاء الصيانة خلال: 
            <span class="countdown-number">بضع ساعات</span>
        </div>
        
        <div class="contact-info">
            <p class="mb-2">
                <i class="fas fa-envelope me-2"></i>
                للاستفسارات: <a href="mailto:admin@alkashef.net">admin@alkashef.net</a>
            </p>
            
            <!-- رابط دخول المدير في المحتوى الرئيسي أيضاً -->
            <div class="mb-3">
                <a href="login.php" class="btn" style="background: rgba(255, 255, 255, 0.2); color: white; border: 1px solid rgba(255, 255, 255, 0.3); padding: 8px 16px; border-radius: 20px; text-decoration: none; font-size: 0.9rem;">
                    <i class="fas fa-user-shield me-2"></i>دخول المدير
                </a>
            </div>
            
            <div class="social-links">
                <a href="#" title="فيسبوك">
                    <i class="fab fa-facebook-f"></i>
                </a>
                <a href="#" title="تويتر">
                    <i class="fab fa-twitter"></i>
                </a>
                <a href="#" title="إنستغرام">
                    <i class="fab fa-instagram"></i>
                </a>
                <a href="#" title="يوتيوب">
                    <i class="fab fa-youtube"></i>
                </a>
            </div>
        </div>
    </div>
    
    <!-- رابط تسجيل دخول المدير -->
    <div class="admin-login">
        <a href="login.php">
            <i class="fas fa-user-shield me-1"></i>
            دخول المدير
        </a>
    </div>
    
    <!-- تحديث تلقائي للصفحة كل 5 دقائق -->
    <script>
        // تحديث الصفحة كل 5 دقائق للتحقق من انتهاء الصيانة
        setTimeout(function() {
            location.reload();
        }, 300000); // 5 دقائق
        
        // تأثير بصري للتحميل
        document.addEventListener('DOMContentLoaded', function() {
            const progressBar = document.querySelector('.progress-bar');
            
            setInterval(function() {
                progressBar.style.animation = 'none';
                setTimeout(function() {
                    progressBar.style.animation = 'loading 3s ease-in-out infinite';
                }, 100);
            }, 3000);
        });
    </script>
</body>
</html>