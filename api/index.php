<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/phone_validator.php';

$method = $_SERVER['REQUEST_METHOD'];
$uriPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Yardımcı fonksiyon: JSON gövde okuma
function getJsonInput(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        $data = [];
    }
    return $data;
}

if ($uriPath === '/api/phone/validate' && $method === 'POST') {
    $data = getJsonInput();
    $number = $data['number'] ?? '';

    $result = validatePhone((string)$number);

    if (isset($result['error'])) {
        http_response_code(400);
        echo json_encode([
            "error" => $result['error']
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

if ($uriPath === '/api/registration' && $method === 'POST') {
    require_once __DIR__ . '/db.php';

    $data = getJsonInput();
    $name  = trim($data['name']  ?? '');
    $email = trim($data['email'] ?? '');
    $phone = trim($data['phone'] ?? '');

    if ($name === '' || $email === '' || $phone === '') {
        http_response_code(400);
        echo json_encode([
            "status"  => "denied",
            "message" => "Tüm alanlar (name, email, phone) zorunludur.",
            "isValid" => false
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    $validation = validatePhone($phone);

    if (isset($validation['error']) || $validation['isValid'] !== true) {
        http_response_code(422);
        echo json_encode([
            "status"  => "denied",
            "message" => "Geçersiz telefon numarası. Lütfen yeni bir numara deneyin.",
            "isValid" => false
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Aynı telefon numarası var mı?
    $checkStmt = $pdo->prepare('SELECT id FROM registrations WHERE phone = ? LIMIT 1');
    $checkStmt->execute([$phone]);
    if ($checkStmt->fetch()) {
        http_response_code(409);
        echo json_encode([
            "status"  => "denied",
            "message" => "Bu telefon numarası zaten kayıtlı.",
            "isValid" => false
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Kayıt ekle
    $insertStmt = $pdo->prepare('INSERT INTO registrations (name, email, phone) VALUES (?, ?, ?)');
    $insertStmt->execute([$name, $email, $phone]);
    $id = $pdo->lastInsertId();

    http_response_code(201);
    echo json_encode([
        "status"  => "accepted",
        "message" => "Telefon numarası geçerli, kayıt başarıyla oluşturuldu.",
        "data"    => [
            "id"        => (int)$id,
            "name"      => $name,
            "email"     => $email,
            "phone"     => $phone,
            "createdAt" => date('c'),
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

if ($uriPath === '/api/phone/count' && $method === 'GET') {
    $count = countValidPhones();
    echo json_encode([
        "validPhoneCount" => $count
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// Eğer buraya düştüyse eşleşen endpoint yok
http_response_code(404);
echo json_encode([
    "error" => "Bulunamadı"
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

