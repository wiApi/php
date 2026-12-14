<?php

// Router of the local `php -S` server CurlTransportTest talks to: echoes the request it got.

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($path === '/slow') {
    sleep(3);
    return;
}

$limited = str_starts_with($path, '/limited');
http_response_code($limited ? 429 : 200);
if ($limited) {
    header('Retry-After: 9');
}
header('Content-Type: application/json');
header('X-Total-Count: 5');
echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'],
    'uri' => $_SERVER['REQUEST_URI'],
    'headers' => array_change_key_case(getallheaders(), CASE_LOWER),
    'body' => file_get_contents('php://input'),
]);
