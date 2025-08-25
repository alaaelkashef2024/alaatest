-- إنشاء قاعدة البيانات
CREATE DATABASE IF NOT EXISTS alkashef_net CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE alkashef_net;

-- جدول المستخدمين
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role TINYINT DEFAULT 3 COMMENT '1=Admin, 2=Moderator, 3=Regular User',
    status TINYINT DEFAULT 1 COMMENT '1=Active, 0=Inactive',
    avatar VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- جدول الصفحات
CREATE TABLE pages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    content TEXT NOT NULL,
    meta_description TEXT,
    meta_keywords TEXT,
    status TINYINT DEFAULT 1 COMMENT '1=Published, 0=Draft',
    author_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
);

-- جدول المقالات
CREATE TABLE articles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    content TEXT NOT NULL,
    excerpt TEXT,
    featured_image VARCHAR(255),
    meta_description TEXT,
    meta_keywords TEXT,
    status TINYINT DEFAULT 1 COMMENT '1=Published, 0=Draft',
    featured TINYINT DEFAULT 0 COMMENT '1=Featured, 0=Normal',
    views INT DEFAULT 0,
    author_id INT NOT NULL,
    category_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
);

-- جدول التصنيفات
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    status TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- جدول إعدادات الموقع
CREATE TABLE site_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type VARCHAR(50) DEFAULT 'text',
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- جدول التعليقات
CREATE TABLE comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    article_id INT NOT NULL,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    status TINYINT DEFAULT 1 COMMENT '1=Approved, 0=Pending, -1=Rejected',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- إدراج المدير الافتراضي
INSERT INTO users (username, email, password, full_name, role) VALUES 
('admin', 'admin@alkashef.net', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'مدير الموقع', 1);

-- إدراج إعدادات الموقع الافتراضية
INSERT INTO site_settings (setting_key, setting_value, setting_type, description) VALUES
('site_name', 'الكاشف نت', 'text', 'اسم الموقع'),
('site_description', 'موقع الكاشف نت للأخبار والمقالات', 'textarea', 'وصف الموقع'),
('site_keywords', 'أخبار, مقالات, الكاشف نت', 'text', 'كلمات مفتاحية للموقع'),
('contact_email', 'info@alkashef.net', 'email', 'بريد التواصل'),
('articles_per_page', '10', 'number', 'عدد المقالات في الصفحة'),
('site_logo', '', 'file', 'شعار الموقع'),
('facebook_url', '', 'url', 'رابط الفيسبوك'),
('twitter_url', '', 'url', 'رابط تويتر'),
('instagram_url', '', 'url', 'رابط انستغرام'),
('maintenance_mode', '0', 'checkbox', 'وضع الصيانة');

-- إدراج تصنيفات افتراضية
INSERT INTO categories (name, slug, description) VALUES
('عام', 'general', 'مقالات عامة'),
('تقنية', 'technology', 'مقالات تقنية'),
('رياضة', 'sports', 'أخبار رياضية'),
('اقتصاد', 'economy', 'أخبار اقتصادية');

-- جدول الصلاحيات
CREATE TABLE permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    display_name VARCHAR(100) NOT NULL,
    description TEXT,
    category VARCHAR(50) DEFAULT 'general',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- جدول صلاحيات المستخدمين
CREATE TABLE user_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    permission_id INT NOT NULL,
    granted_by INT NOT NULL,
    granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
    FOREIGN KEY (granted_by) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_permission (user_id, permission_id)
);

-- جدول سجل الأنشطة
CREATE TABLE activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    target_type VARCHAR(50),
    target_id INT,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- جدول الإشعارات
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50) DEFAULT 'info',
    is_read TINYINT DEFAULT 0,
    action_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- جدول إحصائيات الموقع
CREATE TABLE site_statistics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    stat_date DATE NOT NULL,
    page_views INT DEFAULT 0,
    unique_visitors INT DEFAULT 0,
    new_users INT DEFAULT 0,
    new_articles INT DEFAULT 0,
    new_comments INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_date (stat_date)
);

-- إدراج الصلاحيات الافتراضية
INSERT INTO permissions (name, display_name, description, category) VALUES
-- صلاحيات المقالات
('articles.view', 'عرض المقالات', 'عرض قائمة المقالات', 'articles'),
('articles.create', 'إنشاء المقالات', 'إنشاء مقالات جديدة', 'articles'),
('articles.edit', 'تعديل المقالات', 'تعديل المقالات الموجودة', 'articles'),
('articles.delete', 'حذف المقالات', 'حذف المقالات', 'articles'),
('articles.publish', 'نشر المقالات', 'نشر وإلغاء نشر المقالات', 'articles'),
('articles.feature', 'تمييز المقالات', 'تمييز المقالات في الصفحة الرئيسية', 'articles'),

-- صلاحيات الصفحات
('pages.view', 'عرض الصفحات', 'عرض قائمة الصفحات', 'pages'),
('pages.create', 'إنشاء الصفحات', 'إنشاء صفحات جديدة', 'pages'),
('pages.edit', 'تعديل الصفحات', 'تعديل الصفحات الموجودة', 'pages'),
('pages.delete', 'حذف الصفحات', 'حذف الصفحات', 'pages'),

-- صلاحيات التعليقات
('comments.view', 'عرض التعليقات', 'عرض قائمة التعليقات', 'comments'),
('comments.moderate', 'إدارة التعليقات', 'الموافقة على التعليقات ورفضها', 'comments'),
('comments.delete', 'حذف التعليقات', 'حذف التعليقات', 'comments'),

-- صلاحيات التصنيفات
('categories.view', 'عرض التصنيفات', 'عرض قائمة التصنيفات', 'categories'),
('categories.create', 'إنشاء التصنيفات', 'إنشاء تصنيفات جديدة', 'categories'),
('categories.edit', 'تعديل التصنيفات', 'تعديل التصنيفات الموجودة', 'categories'),
('categories.delete', 'حذف التصنيفات', 'حذف التصنيفات', 'categories'),

-- صلاحيات المستخدمين
('users.view', 'عرض المستخدمين', 'عرض قائمة المستخدمين', 'users'),
('users.create', 'إنشاء المستخدمين', 'إنشاء مستخدمين جدد', 'users'),
('users.edit', 'تعديل المستخدمين', 'تعديل بيانات المستخدمين', 'users'),
('users.delete', 'حذف المستخدمين', 'حذف المستخدمين', 'users'),
('users.permissions', 'إدارة الصلاحيات', 'منح وإلغاء صلاحيات المستخدمين', 'users'),

-- صلاحيات الإعدادات
('settings.view', 'عرض الإعدادات', 'عرض إعدادات الموقع', 'settings'),
('settings.edit', 'تعديل الإعدادات', 'تعديل إعدادات الموقع', 'settings'),

-- صلاحيات الإحصائيات
('statistics.view', 'عرض الإحصائيات', 'عرض إحصائيات الموقع', 'statistics'),

-- صلاحيات النظام
('system.backup', 'النسخ الاحتياطي', 'إنشاء نسخ احتياطية', 'system'),
('system.maintenance', 'وضع الصيانة', 'تفعيل وإلغاء وضع الصيانة', 'system'),
('system.logs', 'عرض السجلات', 'عرض سجلات النظام', 'system');

-- جدول جلسات المستخدمين
CREATE TABLE user_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_id VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_session_id (session_id),
    INDEX idx_user_id (user_id)
);

-- جدول محاولات تسجيل الدخول
CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50),
    ip_address VARCHAR(45) NOT NULL,
    success TINYINT DEFAULT 0,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_address (ip_address),
    INDEX idx_username (username)
);

-- جدول ملفات المستخدمين الشخصية
CREATE TABLE user_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    bio TEXT,
    phone VARCHAR(20),
    address TEXT,
    birth_date DATE,
    gender ENUM('male', 'female') DEFAULT NULL,
    website VARCHAR(255),
    social_facebook VARCHAR(255),
    social_twitter VARCHAR(255),
    social_linkedin VARCHAR(255),
    preferences JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- إضافة صلاحيات إدارة المستخدمين المتقدمة
INSERT INTO permissions (name, display_name, description, category) VALUES
('users.sessions', 'إدارة الجلسات', 'عرض وإنهاء جلسات المستخدمين', 'users'),
('users.profiles', 'إدارة الملفات الشخصية', 'عرض وتعديل الملفات الشخصية', 'users'),
('users.login_attempts', 'عرض محاولات الدخول', 'مراقبة محاولات تسجيل الدخول', 'users'),
('users.bulk_actions', 'العمليات المجمعة', 'تنفيذ عمليات على عدة مستخدمين', 'users'),
('users.export', 'تصدير البيانات', 'تصدير بيانات المستخدمين', 'users');

-- منح جميع الصلاحيات للمدير الافتراضي
INSERT INTO user_permissions (user_id, permission_id, granted_by)
SELECT 1, id, 1 FROM permissions;

-- إدراج صفحات افتراضية
INSERT INTO pages (title, slug, content, author_id) VALUES
('من نحن', 'about', '<h2>من نحن</h2><p>مرحباً بكم في موقع الكاشف نت، موقعكم الأول للأخبار والمقالات المتنوعة.</p>', 1),
('اتصل بنا', 'contact', '<h2>اتصل بنا</h2><p>يمكنكم التواصل معنا عبر البريد الإلكتروني: info@alkashef.net</p>', 1),
('سياسة الخصوصية', 'privacy', '<h2>سياسة الخصوصية</h2><p>نحن نحترم خصوصيتكم ونحافظ على بياناتكم الشخصية.</p>', 1);