<?php
require_once 'config/config.php';

header('Content-Type: application/json');

if (!isset($_GET['q']) || empty(trim($_GET['q'] ?? ''))) {
    echo json_encode(['success' => false, 'message' => 'لا توجد كلمة بحث']);
    exit;
}

$search_query = cleanInput($_GET['q'] ?? '');
$limit = isset($_GET['limit']) ? min(10, max(1, (int)($_GET['limit'] ?? 0)) : 5;

$database = new Database();
$db = $database->getConnection();

$results = [];

try {
    $search_term = '%' . $search_query . '%';
    
    // البحث في المقالات
    $articles_query = "SELECT 'article' as type, id, title, content, created_at 
                       FROM articles 
                       WHERE status = 1 AND (title LIKE ? OR content LIKE ?)
                       ORDER BY created_at DESC 
                       LIMIT ?";
    
    $stmt = $db->prepare($articles_query);
    $stmt->execute([$search_term, $search_term, $limit]);
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($articles as $article) {
        $results[] = [
            'type' => 'article',
            'title' => htmlspecialchars($article['title']),
            'excerpt' => htmlspecialchars(substr(strip_tags($article['content']), 0, 100)) . '...',
            'url' => 'article.php?id=' . $article['id'],
            'date' => date('Y-m-d', strtotime($article['created_at']))
        ];
    }
    
    // البحث في الصفحات إذا كان هناك مساحة للمزيد
    if (count($results) < $limit) {
        $remaining = $limit - count($results);
        $pages_query = "SELECT 'page' as type, id, title, content, created_at 
                        FROM pages 
                        WHERE status = 1 AND (title LIKE ? OR content LIKE ?)
                        ORDER BY created_at DESC 
                        LIMIT ?";
        
        $stmt = $db->prepare($pages_query);
        $stmt->execute([$search_term, $search_term, $remaining]);
        $pages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($pages as $page) {
            $results[] = [
                'type' => 'page',
                'title' => htmlspecialchars($page['title']),
                'excerpt' => htmlspecialchars(substr(strip_tags($page['content']), 0, 100)) . '...',
                'url' => 'page.php?slug=' . $page['id'],
                'date' => date('Y-m-d', strtotime($page['created_at']))
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'results' => $results,
        'total' => count($results)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'حدث خطأ في البحث'
    ]);
}
?>