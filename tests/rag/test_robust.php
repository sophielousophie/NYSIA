<?php
require __DIR__ . '/cohere_client.php';

$apiKey = loadApiKey();

echo "=== Test 1 : Embed (cas nominal) ===\n";
$result = embedTexts(["La procédure de remboursement est de 30 jours."], $apiKey);

if ($result['ok']) {
    echo "✅ Succès - dimension : " . count($result['data']['embeddings'][0]) . "\n";
} else {
    echo "❌ Échec - message utilisateur : " . $result['user_message'] . "\n";
    echo "   technique : " . $result['technical'] . "\n";
}

echo "\n=== Test 2 : Chat (cas nominal) ===\n";
$result = chatWithDocuments(
    "Quel est le délai de remboursement ?",
    [['text' => "La procédure de remboursement est de 30 jours."]],
    $apiKey
);

if ($result['ok']) {
    echo "✅ Succès - réponse : " . $result['data']['text'] . "\n";
} else {
    echo "❌ Échec - message utilisateur : " . $result['user_message'] . "\n";
    echo "   technique : " . $result['technical'] . "\n";
}
