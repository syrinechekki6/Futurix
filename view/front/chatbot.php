<?php
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$message = trim($data['message'] ?? '');

if (empty($message)) {
    echo json_encode(['error' => 'Message vide']);
    exit;
}

$apiKey = 'xai-K7pL9mNx8vB3qR5tY6uI9oP0aS4dF7gH8jK2lM5nQ8rT1u2vW3xY4z';
$url = 'https://api.x.ai/v1/chat/completions';

$payload = [
    'model' => 'grok-3',
    'messages' => [
        ['role' => 'system', 'content' => "Tu es l’assistant chaleureux de Futurix. Réponds toujours en français et de façon naturelle."],
        ['role' => 'user',   'content' => $message]
    ],
    'temperature' => 0.7,
    'max_tokens' => 500
];

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . trim($apiKey)
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    $err = json_decode($response, true);
    $msg = $err['error']['message'] ?? 'Erreur Grok (code ' . $httpCode . ')';
    echo json_encode(['error' => $msg]);
    exit;
}

$data = json_decode($response, true);
$reply = $data['choices'][0]['message']['content'] ?? 'Désolé, je n’ai pas compris.';

echo json_encode([
    "choices" => [[
        "message" => ["content" => trim($reply)]
    ]]
]);
exit;