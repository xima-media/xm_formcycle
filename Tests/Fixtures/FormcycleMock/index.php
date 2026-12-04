<?php

declare(strict_types=1);

// Entry point of the mock formcycle server, routed by .ddev/nginx/formcycle-mock.conf

require __DIR__ . '/FormcycleMock.php';

use Xima\XmFormcycle\Tests\Fixtures\FormcycleMock\FormcycleMock;

$response = FormcycleMock::respond((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), $_GET);

http_response_code($response['status']);
header('Content-Type: ' . $response['contentType'] . '; charset=utf-8');
echo $response['body'];
