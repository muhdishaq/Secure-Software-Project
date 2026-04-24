// In a new file: api_sync.php
require '../includes/db_connect.php';

$news = json_decode(file_get_contents('data.json'), true);

foreach ($news as $article) {
    // Check if duplicate is false before adding (Security/Data Integrity)
    if ($article['duplicate'] === false) {
        $stmt = $pdo->prepare("INSERT INTO articles (title, category, content, image, author_id, status) VALUES (?, ?, ?, ?, ?, 'Published')");
        
        // Map JSON keys to your Table columns
        $stmt->execute([
            $article['title'],
            ucfirst($article['category'][0]), // e.g., 'Politics' -> 'Politic'
            $article['ai_summary'],           // Use the AI summary for the feed
            $article['image_url'],
            1 // Default Admin ID
        ]);
    }
}
header("Location: ../dashboard.php?status=sync_complete");