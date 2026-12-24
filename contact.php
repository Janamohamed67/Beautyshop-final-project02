<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

require_http_method('POST');
$input = read_json_input();
$name = text_value($input['name'] ?? '');
$email = text_value($input['email'] ?? '');
$message = text_value($input['message'] ?? '');
$errors = [];

if (!preg_match("/^(?=.{2,80}$)[\\p{L}][\\p{L}\\s.'-]+$/u", $name)) {
    $errors['name'] = 'Please enter a valid name.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
}
if (strlen($message) < 10 || strlen($message) > 2000) {
    $errors['message'] = 'Your message must contain 10 to 2000 characters.';
}

if ($errors) {
    json_response(['success' => false, 'message' => 'Please correct the form fields.', 'errors' => $errors], 422);
}

$pdo = database_or_error();
try {
    $statement = $pdo->prepare(
        'INSERT INTO contact_messages (sender_name, sender_email, message_text) VALUES (?, ?, ?)'
    );
    $statement->execute([$name, $email, $message]);
    json_response(['success' => true, 'message' => 'Thank you. Your inquiry has been saved.'], 201);
} catch (Throwable $error) {
    error_log('Beauty Shop contact API error: ' . $error->getMessage());
    json_response(['success' => false, 'message' => 'Your message could not be saved. Please try again.'], 500);
}
