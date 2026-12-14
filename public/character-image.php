<?php
require_once __DIR__ . '/character-data.php';

$method = $_SERVER['REQUEST_METHOD'] ?? '';
if ($method !== 'GET' && $method !== 'HEAD') {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}

$name = $_GET['file'] ?? '';
// 画像名として認めるのは、サーバーで生成した名前の形式だけ。
if (!is_string($name) || !isCharacterUploadName($name)) {
    http_response_code(404);
    exit;
}

try {
    $uploadDirectory = characterUploadDirectory();
    $path = realpath($uploadDirectory . '/' . $name);
    if ($path === false || !isWithinDirectory($path, $uploadDirectory) || !is_file($path)) {
        http_response_code(404);
        exit;
    }
    $image = @fopen($path, 'rb');
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    exit;
}

if ($image === false) {
    http_response_code(404);
    exit;
}

// PNGの署名を確認し、保存ファイルはPHPとして読み込まず、画像として返す。
if (fread($image, 8) !== "\x89PNG\r\n\x1a\n") {
    fclose($image);
    http_response_code(404);
    exit;
}

header('Content-Type: image/png');
header('X-Content-Type-Options: nosniff');
if ($method === 'GET') {
    rewind($image);
    fpassthru($image);
}
fclose($image);
