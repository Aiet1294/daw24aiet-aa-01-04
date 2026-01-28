<?php
session_start();
header('Content-Type: application/json');

// Obtener el cuerpo de la petición JSON
$input = json_decode(file_get_contents('php://input'), true);
$message = $input['message'] ?? '';

if (!trim($message)) {
    echo json_encode(['success' => false, 'error' => 'Mezua hutsik dago.']);
    exit;
}

if (!isset($_SESSION['txataren_mezuak'])) {
    $_SESSION['txataren_mezuak'] = [];
}

// Añadir mensaje del usuario al historial
$_SESSION['txataren_mezuak'][] = ['role' => 'user', 'content' => $message];

$apiKey = getenv('OPENAI_API_KEY') ?: 'TU_API_KEY_AQUI';

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://api.openai.com/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $apiKey,
]);

// Mensaje de sistema
$systemMessage = ['role' => 'system', 'content' => 'Zu laguntzailea zara. Erantzun laburrak eta argiak eman behar dituzu testu formatuan.'];
$messages = array_merge([$systemMessage], $_SESSION['txataren_mezuak']);

$postData = [
    'model' => 'gpt-3.5-turbo',
    'messages' => $messages,
    'temperature' => 0.7
];

curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));

$response = curl_exec($ch);

if (curl_errno($ch)) {
    echo json_encode(['success' => false, 'error' => curl_error($ch)]);
    curl_close($ch);
    exit;
}

$result = json_decode($response, true);
curl_close($ch);

if (isset($result['choices'][0]['message']['content'])) {
    $botReply = $result['choices'][0]['message']['content'];
    $_SESSION['txataren_mezuak'][] = ['role' => 'assistant', 'content' => $botReply];
    echo json_encode(['success' => true, 'reply' => $botReply]);
} elseif (isset($result['error']['message'])) {
    echo json_encode(['success' => false, 'error' => $result['error']['message']]);
} else {
    echo json_encode(['success' => false, 'error' => 'Errore ezezaguna gertatu da.']);
}
?>