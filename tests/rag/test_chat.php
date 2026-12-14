<?php
// tests/rag/test_chat.php

$envFile = __DIR__ . '/.env';
if (!file_exists($envFile)) {
    die("❌ Fichier .env introuvable : $envFile\n");
}

$lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$apiKey = null;
foreach ($lines as $line) {
    $line = trim($line);
    if (str_starts_with($line, 'COHERE_API_KEY=')) {
        $apiKey = substr($line, strlen('COHERE_API_KEY='));
        break;
    }
}

if (!$apiKey) {
    die("❌ COHERE_API_KEY non trouvée dans .env\n");
}

function askLLM($question, $documents, $apiKey) {
    $ch = curl_init('https://api.cohere.com/v1/chat');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $apiKey,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'model' => 'command-r-08-2024',
        'message' => $question,
        'documents' => $documents,
        'temperature' => 0.3
    ]));

    $rawResponse = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    echo "HTTP Code : $httpCode\n";
    if ($curlError) {
        echo "Erreur cURL : $curlError\n";
    }
    if ($httpCode !== 200) {
        echo "Réponse brute : $rawResponse\n";
    }

    return json_decode($rawResponse, true);
}

// Notre "document" de test (le chunk qu'on vient de vectoriser)
$documents = [
    ['text' => "La procédure de remboursement est de 30 jours."],
    ['text' => "Les frais de dossier sont de 50 euros."],
];

// Question posée
$question = "Quel est le délai de remboursement ?";

echo "Question : $question\n\n";

$response = askLLM($question, $documents, $apiKey);

if (isset($response['text'])) {
    echo "✅ Réponse du LLM :\n";
    echo $response['text'] . "\n\n";
    
    if (isset($response['citations'])) {
        echo "📚 Sources citées :\n";
        foreach ($response['citations'] as $citation) {
            echo "  - " . $citation['text'] . "\n";
        }
    }
} else {
    echo "❌ Pas de réponse. Structure complète :\n";
    print_r($response);
}
