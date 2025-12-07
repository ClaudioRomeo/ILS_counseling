<?php
declare(strict_types=1);

require_once __DIR__ . '/env_loader.php';
loadEnvironment(__DIR__ . '/.env');

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Metodo non consentito']);
    exit;
}

$input = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
$message = isset($input['message']) ? trim((string) $input['message']) : '';
$history = $input['history'] ?? [];

$apiKey = getenv('OPENAI_API_KEY') ?: '';
$model = getenv('MODELLO') ?: '';
$fallbackRedirect = getenv('PAGINA_FINALE') ?: 'https://www.ilsepolcrovuoto.it';
$systemPromptPath = __DIR__ . '/prompt-di-sistema.txt';

if ($message === '') {
    respondWithError(400, 'Il messaggio non può essere vuoto.');
}

if ($apiKey === '' || $model === '') {
    respondWithError(500, 'Configurazione API mancante.');
}

if (!is_file($systemPromptPath)) {
    respondWithError(500, 'Prompt di sistema non trovato.');
}

$systemPrompt = file_get_contents($systemPromptPath);
if ($systemPrompt === false || trim($systemPrompt) === '') {
    respondWithError(500, 'Il prompt di sistema è vuoto o non leggibile.');
}

$messages = [['role' => 'system', 'content' => $systemPrompt]];

if (is_array($history)) {
    foreach ($history as $item) {
        if (!is_array($item)) {
            continue;
        }

        $role = isset($item['role']) && in_array($item['role'], ['user', 'assistant', 'system'], true)
            ? $item['role']
            : 'user';

        $content = isset($item['content']) ? trim((string) $item['content']) : '';
        if ($content !== '') {
            $messages[] = ['role' => $role, 'content' => $content];
        }
    }
}

$messages[] = ['role' => 'user', 'content' => $message];

try {
    $reply = callOpenAI($apiKey, $model, $messages);
    [$cleanReply, $redirect] = extractRedirectInstruction($reply, $fallbackRedirect);

    echo json_encode([
        'reply' => $cleanReply !== '' ? $cleanReply : $reply,
        'redirect' => $redirect,
    ]);
} catch (Throwable $e) {
    respondWithError(502, $e->getMessage());
}

/**
 * @param array<int,array{role:string,content:string}> $messages
 */
function callOpenAI(string $apiKey, string $model, array $messages): string
{
    $payload = [
        'model' => $model,
        'messages' => $messages,
        'temperature' => 0.7,
    ];

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => 30,
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        throw new RuntimeException('Errore di rete: ' . ($curlError ?: 'chiamata fallita'));
    }

    if ($httpCode >= 400) {
        throw new RuntimeException('La richiesta a OpenAI ha restituito stato ' . $httpCode);
    }

    $decoded = json_decode($response, true);
    if (!is_array($decoded) || !isset($decoded['choices'][0]['message']['content'])) {
        throw new RuntimeException('Risposta OpenAI non valida.');
    }

    return trim((string) $decoded['choices'][0]['message']['content']);
}

/**
 * Estrae un eventuale comando di redirect in formato JSON dal testo del modello.
 *
 * Accetta varianti come:
 * {"redirect":true,"url":"..."} oppure {"action":"redirect","target":"..."}
 *
 * @return array{0:string,1:array{url:string}|null}
 */
function extractRedirectInstruction(string $content, string $defaultUrl): array
{
    $redirect = null;

    if (preg_match_all('/\{[^{}]*redirect[^{}]*\}/i', $content, $matches)) {
        foreach ($matches[0] as $candidate) {
            $parsed = json_decode($candidate, true);
            if (!is_array($parsed)) {
                continue;
            }

            $action = $parsed['action'] ?? null;
            $flag = $parsed['redirect'] ?? null;

            if (
                (is_string($action) && strtolower($action) === 'redirect') ||
                $flag === true ||
                $flag === 'true'
            ) {
                $target = $parsed['url'] ?? $parsed['target'] ?? $defaultUrl;
                $redirect = ['url' => (string) $target];
                $content = trim(str_replace($candidate, '', $content));
                break;
            }
        }
    }

    return [$content, $redirect];
}

function respondWithError(int $statusCode, string $message): void
{
    http_response_code($statusCode);
    echo json_encode(['error' => $message]);
    exit;
}
