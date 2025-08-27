<?php
// api/submit.php
declare(strict_types=1);
require __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok' => false, 'message' => 'Method Not Allowed']);
  exit;
}

// Поддерживаем JSON и обычную form-data
$payload = [];
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (stripos($contentType, 'application/json') !== false) {
  $raw = file_get_contents('php://input');
  $payload = json_decode($raw, true) ?? [];
} else {
  $payload = $_POST;
}

$name  = trim((string)($payload['name']  ?? ''));
$email = trim((string)($payload['email'] ?? ''));
$phone = trim((string)($payload['phone'] ?? ''));

$errors = [];

// Валидация имени
if ($name === '' || mb_strlen($name) < 2) {
  $errors['name'] = 'Введите имя (минимум 2 символа).';
}

// Валидация email
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  $errors['email'] = 'Введите корректный email.';
}

// Валидация телефона: допускаем +() - пробелы; проверяем количество цифр 7–20
$digits = preg_replace('/\D+/', '', $phone);
if ($phone === '' || $digits === null || strlen($digits) < 7 || strlen($digits) > 20) {
  $errors['phone'] = 'Введите корректный телефон (7–20 цифр).';
}

if (!empty($errors)) {
  echo json_encode(['ok' => false, 'errors' => $errors, 'message' => 'Исправьте ошибки и попробуйте снова.'], JSON_UNESCAPED_UNICODE);
  exit;
}

// Антидубль: та же тройка (name/email/phone) за последние 5 минут
$checkSql = "
  SELECT id FROM leads
  WHERE name = :name AND email = :email AND phone = :phone
    AND created_at >= (NOW() - INTERVAL 5 MINUTE)
  LIMIT 1
";
$stmt = $pdo->prepare($checkSql);
$stmt->execute([':name' => $name, ':email' => $email, ':phone' => $phone]);
$exists = $stmt->fetch();

if ($exists) {
  echo json_encode([
    'ok' => false,
    'message' => 'Заявка уже отправлялась в последние 5 минут. Подождите немного и попробуйте снова.'
  ], JSON_UNESCAPED_UNICODE);
  exit;
}

// Вставка
$insertSql = "INSERT INTO leads (name, email, phone) VALUES (:name, :email, :phone)";
$ins = $pdo->prepare($insertSql);
$ins->execute([':name' => $name, ':email' => $email, ':phone' => $phone]);

echo json_encode([
  'ok' => true,
  'message' => 'Спасибо! Заявка успешно отправлена.'
], JSON_UNESCAPED_UNICODE);
