<?php
    function is_text($text, $min, $max)
    {
        $length = strlen($text);
        return $length >= $min && $length <= $max;
    }

    $data = ['mezua' => ''];
    $errors = [];
    $message = '';
    $erantsuna = '';

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $data['mezua'] = $_POST['mezua'] ?? '';

        $errors['mezua'] = is_text(trim($data['mezua']), 1, 500)
            ? ''
            : 'Mesedez, sartu mezua.';

        $invalid = implode($errors);
        if ($invalid) {
            $message = 'Mesedez, zuzendu ondorengo akatsak.';
        } else {
            $apiKey = getenv('OPENAI_API_KEY') ?: 'TU_API_KEY_AQUI'; // Ordez katu zure gakoarekin

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://api.openai.com/v1/chat/completions');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
            ]);

            $postData = [
                'model' => 'gpt-3.5-turbo',
                'messages' => [
                    ['role' => 'system', 'content' => 'Zu laguntzailea zara. Erantzun laburrak eta argiak eman behar dituzu testu formatuan.'],
                    ['role' => 'user', 'content' => $data['mezua']]
                ],
                'temperature' => 0.7
            ];

            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));

            $response = curl_exec($ch);
            $result = json_decode($response, true);
            
            if (isset($result['choices'][0]['message']['content'])) {
                $erantsuna = $result['choices'][0]['message']['content'];
            } elseif (isset($result['error']['message'])) {
                $erantsuna = "Errorea: " . $result['error']['message'];
            } else {
                $erantsuna = "Errore ezezaguna gertatu da.";
            }

            curl_close($ch);
        }
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Txatbota</title>
    
    <style>
        body {
            font-family: serif;
            background-color: #f0f0f0;
        
        }
        h1 {
            font-size: 2.5em;
            margin-bottom: 20px;
            font-weight: bold;
        }
        table {
            border-collapse: collapse;
            width: 300px;
            border: 5px solid #777;
            background-color: #f0f0f0;
        }
        td {
            border: 5px double #aaa;
            padding: 5px;
            vertical-align: middle;
        }
        .label-cell {
            width: 80px;
            font-weight: bold;
            font-size: 1.2em;
            background-color: #e8e8e8;
        }
        textarea {
            width: 95%;
            height: 50px;
            resize: vertical;
        }
        button {
            padding: 2px 10px;
            font-size: 1em;
            cursor: pointer;
            background-color: #e8e8e8;
            border: 1px solid #777;
            border-radius: 3px;
        }
    </style>
</head>
<body>
    
    <h1>Txatbota</h1>

    <div class="message">
        <?php if ($message): ?>
            <span class="error"><?= $message ?></span><br>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <?php if ($error): ?>
                <span class="error"><?= $error ?></span><br>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <form method="POST">
        <table>
            <tr>
                <td class="label-cell">Mezua</td>
                <td>
                    <textarea name="mezua"></textarea>
                </td>
            </tr>
            <tr>
                <td class="label-cell"></td> 
                <td>
                    <button type="submit">Bidali</button>
                </td>
            </tr>
        </table>
    </form>
    <div class="message">
        <?php if ($erantsuna): ?>
            <p><strong>Zu:</strong> <?= htmlspecialchars($data['mezua']) ?></p>
            <p><strong>Bot:</strong> <?= $erantsuna ?></p>
        <?php endif; ?>
    </div>
    
</body>
</html>