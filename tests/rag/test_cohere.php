<?php
// tests/rag/test_cohere.php

// Lire le fichier .env
$envFile = __DIR__ . '/.env';
if (!file_exists($envFile)) {
    die("Erreur : fichier .env introuvable. Créez-le avec COHERE_API_KEY=votre_cle\n");
}

$lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$apiKey = null;
foreach ($lines as $line) {
    if (str_starts_with(trim($line), 'COHERE_API_KEY=')) {
        $apiKey = trim(substr($line, strlen('COHERE_API_KEY=')));
        break;
    }
}

if (!$apiKey) {
    die("Erreur : COHERE_API_KEY non trouvée dans .env\n");
}

// Test : obtenir un embedding
function getEmbedding($text, $apiKey, $inputType = 'search_document') {
    $ch = curl_init('https://api.cohere.com/v1/embed');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $apiKey,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'texts' => [$text],
        'model' => 'embed-multilingual-v3.0',
        'input_type' => $inputType
    ]));
    
    $rawResponse = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    // Debug : afficher ce que Cohere a réellement renvoyé
    echo "HTTP Code : $httpCode\n";
    if ($curlError) {
        echo "Erreur cURL : $curlError\n";
    }
    echo "Réponse brute : $rawResponse\n";
    
    $response = json_decode($rawResponse, true);
    
    if (isset($response['embeddings'][0])) {
        return $response['embeddings'][0];
    }
    
    return null;
}
// Test
$texte = "La procédure de remboursement est de 30 jours.";
$vecteur = getEmbedding($texte, $apiKey);
echo "Dimension du vecteur : " . count($vecteur) . "\n";
print_r(array_slice($vecteur, 0, 5));
