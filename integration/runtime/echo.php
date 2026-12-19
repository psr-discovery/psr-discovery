<?php

declare(strict_types=1);

header('Content-Type: application/json');

echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'],
    'path' => parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH),
    'query' => $_GET,
    'headers' => array_change_key_case(getallheaders()),
    'body' => file_get_contents('php://input'),
]);
