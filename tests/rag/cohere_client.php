<?php

/**
 * Charge la clé API depuis le fichier .env
 */
function loadApiKey(): string {
    $envFile = __DIR__ . '/.env';
    if (!file_exists($envFile)) {
        throw new RuntimeException("Fichier .env introuvable : $envFile");
    }

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if (str_starts_with($line, 'COHERE_API_KEY=')) {
            return substr($line, strlen('COHERE_API_KEY='));
        }
    }

    throw new RuntimeException("COHERE_API_KEY non trouvée dans .env");
}

/**
 * Appelle l'API Cohere avec gestion d'erreurs complète.
 * Retourne un tableau : ['ok' => bool, 'data' => ..., 'user_message' => ..., 'technical' => ...]
 */
function callCohere(string $endpoint, array $payload, string $apiKey): array {
    $url = 'https://api.cohere.com' . $endpoint;

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $apiKey,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $rawResponse = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    // 1. Erreur réseau / timeout
    if ($curlError) {
        logError($rawResponse, 'cohere');
        return [
            'ok' => false,
            'user_message' => "Le service IA est momentanément indisponible. Veuillez réessayer plus tard.",
            'technical' => $curlError
        ];
    }

    // 2. Quota dépassé
    if ($httpCode === 429) {
        logError($rawResponse, 'cohere');
        return [
            'ok' => false,
            'user_message' => "Vous avez atteint votre quota de requêtes IA. Veuillez réessayer plus tard ou acheter un pack de crédits.",
            'technical' => $rawResponse
        ];
    }

    // 3. Fournisseur indisponible
    if ($httpCode >= 500) {
        logError($rawResponse, 'cohere');
        return [
            'ok' => false,
            'user_message' => "Le service IA rencontre un problème temporaire. Veuillez réessayer dans quelques instants.",
            'technical' => $rawResponse
        ];
    }

    // 4. Réponse invalide
    $response = json_decode($rawResponse, true);
    if ($response === null) {
        logError($rawResponse, 'cohere');
        return [
            'ok' => false,
            'user_message' => "Une erreur inattendue est survenue. Veuillez réessayer.",
            'technical' => $rawResponse
        ];
    }

    // 5. Autre erreur HTTP
    if ($httpCode !== 200) {
        logError($rawResponse, 'cohere');
        return [
            'ok' => false,
            'user_message' => "Une erreur est survenue lors de la communication avec le service IA.",
            'technical' => $rawResponse
        ];
    }

    // Succès
    logError($rawResponse, 'cohere');
    return [
        'ok' => true,
        'data' => $response
    ];
}

/**
 * Vectorise un texte (ou plusieurs) via l'API Embed.
 */
function embedTexts(array $texts, string $apiKey, string $inputType = 'search_document'): array {
    $payload = [
        'texts' => $texts,
        'model' => 'embed-multilingual-v3.0',
        'input_type' => $inputType
    ];
    return callCohere('/v1/embed', $payload, $apiKey);
}

/**
 * Pose une question au LLM avec des documents en contexte.
 */
function chatWithDocuments(string $question, array $documents, string $apiKey): array {
    $payload = [
        'model' => 'command-r-08-2024',
        'message' => $question,
        'documents' => $documents,
        'temperature' => 0.3
    ];
    return callCohere('/v1/chat', $payload, $apiKey);
}

//Pour vérifier que les erreurs techniques sont tracées que pour l'admin
function logError(string $technical, string $context = 'cohere'): void {
    $logDir = __DIR__ . '/logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }
    $logFile = $logDir . '/errors.log';
    $line = date('Y-m-d H:i:s') . " [$context] $technical\n";
    file_put_contents($logFile, $line, FILE_APPEND);
}
