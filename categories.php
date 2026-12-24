<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    http_response_code(405);
    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><error>Method not allowed</error>';
    exit;
}

try {
    $pdo = get_database_connection();
    $rows = $pdo->query(
        'SELECT DISTINCT category FROM products WHERE is_active = 1 ORDER BY category'
    )->fetchAll();

    header('Content-Type: application/xml; charset=UTF-8');
    header('Cache-Control: no-store');
    echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<categories>\n";
    foreach ($rows as $row) {
        $category = htmlspecialchars((string) $row['category'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
        echo "  <category>{$category}</category>\n";
    }
    echo "</categories>";
} catch (Throwable $error) {
    error_log('Beauty Shop categories API error: ' . $error->getMessage());
    http_response_code(503);
    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><error>Categories are unavailable</error>';
}
