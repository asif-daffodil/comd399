<?php

require __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();

$reviewId = filter_var($_POST['review_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$reviewId) {
    set_flash('error', 'Choose a valid review.');
    redirect('admin/reviews.php');
}

$pdo->prepare('DELETE FROM reviews WHERE id = :id')->execute(['id' => $reviewId]);
set_flash('success', 'Review deleted.');
redirect('admin/reviews.php');
