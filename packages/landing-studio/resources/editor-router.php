<?php

declare(strict_types=1);

use SmileCore\LandingStudio\EditorServer;
use SmileCore\LandingStudio\LandingProject;

$autoload = getenv('LANDING_AUTOLOAD');
$root = getenv('LANDING_ROOT');
$token = getenv('LANDING_TOKEN');

if (!is_string($autoload) || !is_file($autoload) || !is_string($root) || !is_string($token) || $token === '') {
    http_response_code(500);
    echo 'Editor Landing Studio tidak dikonfigurasi. Jalankan lewat: php smile landing:preview --edit';
    return;
}

require $autoload;

$server = new EditorServer(new LandingProject($root), $token);
$headers = function_exists('getallheaders') ? getallheaders() : [];

$result = $server->handle(
    (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
    (string) ($_SERVER['REQUEST_URI'] ?? '/'),
    (string) file_get_contents('php://input'),
    is_array($headers) ? $headers : [],
);

http_response_code($result['status']);

foreach ($result['headers'] as $name => $value) {
    header($name . ': ' . $value);
}

echo $result['body'];
