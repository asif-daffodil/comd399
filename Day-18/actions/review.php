<?php

require __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();

$productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$returnPath = $productId ? 'product.php?id=' . $productId : 'index.php';
require_login($returnPath);

if (!$productId) {
    set_flash('error', 'Choose a valid product to review.');
    redirect('index.php');
}

$exists = $pdo->prepare('SELECT id FROM products WHERE id = :id AND is_active = 1');
$exists->execute(['id' => $productId]);
if (!$exists->fetchColumn()) {
    set_flash('error', 'This product is no longer available.');
    redirect('index.php');
}

$rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
$title = trim((string) ($_POST['title'] ?? ''));
$comment = trim((string) ($_POST['comment'] ?? ''));

if (!$rating || $title === '' || mb_strlen($title) > 120 || $comment === '' || mb_strlen($comment) > 2000) {
    set_flash('error', 'Provide a rating (1–5), a short headline, and your review comment.');
    redirect($returnPath . '#reviews');
}

$statement = $pdo->prepare(
    'INSERT INTO reviews (product_id, user_id, rating, title, comment)
     VALUES (:product_id, :user_id, :rating, :title, :comment)
     ON DUPLICATE KEY UPDATE rating = VALUES(rating), title = VALUES(title), comment = VALUES(comment)'
);
$statement->execute([
    'product_id' => $productId,
    'user_id' => (int) $_SESSION['user']['id'],
    'rating' => $rating,
    'title' => $title,
    'comment' => $comment,
]);

set_flash('success', 'Thank you! Your review has been saved.');
redirect($returnPath . '#reviews');
