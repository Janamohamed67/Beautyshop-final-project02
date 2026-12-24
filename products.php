<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

require_http_method('GET');
$pdo = database_or_error();

try {
    $statement = $pdo->query(
        'SELECT id, category, brand, name, price, discount, is_featured, image, description
         FROM products WHERE is_active = 1 ORDER BY id'
    );
    $products = [];

    foreach ($statement->fetchAll() as $row) {
        $products[] = [
            'id' => (int) $row['id'],
            'category' => $row['category'],
            'brand' => $row['brand'],
            'name' => $row['name'],
            'price' => (int) $row['price'],
            'discount' => (int) $row['discount'],
            'featured' => (bool) $row['is_featured'],
            'image' => $row['image'],
            'description' => $row['description'],
        ];
    }

    json_response(['success' => true, 'products' => $products]);
} catch (Throwable $error) {
    error_log('Beauty Shop products API error: ' . $error->getMessage());
    json_response(['success' => false, 'message' => 'Could not load products.'], 500);
}
