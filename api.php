<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/auth.php';
requireAuth();

$config = require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    handleHistory($config);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

handleSearch($config);

function handleSearch(array $config): void
{
    $input = json_decode(file_get_contents('php://input'), true);
    $searchterm = isset($input['searchterm']) ? trim((string) $input['searchterm']) : '';

    if ($searchterm === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'searchterm is required']);
        return;
    }

    $payload = json_encode(['searchterm' => $searchterm]);

    $ch = curl_init($config['webhook_url']);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'X-Webhook-Secret: ' . $config['webhook_secret'],
        ],
        CURLOPT_TIMEOUT => 120,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        http_response_code(502);
        echo json_encode(['success' => false, 'error' => 'Webhook request failed: ' . $curlError]);
        return;
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        http_response_code($httpCode ?: 502);
        echo $response ?: json_encode(['success' => false, 'error' => 'Webhook returned an error']);
        return;
    }

    echo $response;
}

function handleHistory(array $config): void
{
    $from = isset($_GET['from']) ? trim((string) $_GET['from']) : '';
    $to = isset($_GET['to']) ? trim((string) $_GET['to']) : '';

    if ($from === '' || $to === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'from and to date parameters are required (YYYY-MM-DD)']);
        return;
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Dates must be in YYYY-MM-DD format']);
        return;
    }

    if ($from > $to) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'from date must be on or before to date']);
        return;
    }

    $fromTs = $from . 'T00:00:00';
    $toTs = $to . 'T23:59:59.999';

    $query = http_build_query([
        'created' => 'gte.' . $fromTs,
        'order' => 'created.desc',
        'select' => 'id,created,searchterm,result',
    ]);

    $url = rtrim($config['supabase_url'], '/') . '/rest/v1/search_save?' . $query
        . '&created=lte.' . rawurlencode($toTs);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'apikey: ' . $config['supabase_key'],
            'Authorization: Bearer ' . $config['supabase_key'],
        ],
        CURLOPT_TIMEOUT => 30,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        http_response_code(502);
        echo json_encode(['success' => false, 'error' => 'Database request failed: ' . $curlError]);
        return;
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        http_response_code($httpCode ?: 502);
        echo json_encode(['success' => false, 'error' => 'Database returned an error', 'details' => $response]);
        return;
    }

    $rows = json_decode($response, true);
    if (!is_array($rows)) {
        http_response_code(502);
        echo json_encode(['success' => false, 'error' => 'Invalid database response']);
        return;
    }

    $searches = [];
    foreach ($rows as $row) {
        $parsedResult = null;
        if (!empty($row['result']) && is_string($row['result'])) {
            $parsedResult = json_decode($row['result'], true);
        }

        $searches[] = [
            'id' => $row['id'] ?? null,
            'created' => $row['created'] ?? null,
            'searchterm' => $row['searchterm'] ?? '',
            'result' => is_array($parsedResult) ? $parsedResult : null,
        ];
    }

    echo json_encode([
        'success' => true,
        'from' => $from,
        'to' => $to,
        'count' => count($searches),
        'searches' => $searches,
    ]);
}
