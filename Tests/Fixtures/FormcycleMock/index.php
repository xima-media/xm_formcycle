<?php

declare(strict_types=1);

// Entry point of the mock formcycle server, routed by .ddev/nginx/formcycle-mock.conf

require __DIR__ . '/FormcycleMock.php';

use Xima\XmFormcycle\Tests\Fixtures\FormcycleMock\FormcycleMock;

$url = sprintf(
    '%s://%s%s',
    ($_SERVER['HTTPS'] ?? '') === 'on' ? 'https' : 'http',
    $_SERVER['HTTP_HOST'] ?? 'localhost',
    (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH)
);
$response = FormcycleMock::respond($url, $_GET);

http_response_code($response['status']);
header('Content-Type: ' . $response['contentType'] . '; charset=utf-8');
echo $response['body'];
