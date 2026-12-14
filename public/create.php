<?php
require_once __DIR__ . '/character-data.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('登録フォームから送信してください。');
}

$charaName = $_POST['charaName'] ?? '';
$photo = $_FILES['photo'] ?? null;
$catchphrase = $_POST['catchphrase'] ?? '';

if (!is_string($charaName) || trim($charaName) === '' || !preg_match('/\A.{1,20}\z/u', $charaName)) {
    http_response_code(422);
    exit('キャラクター名は1〜20文字で入力してください。');
}

if (!is_string($catchphrase) || trim($catchphrase) === '' || !preg_match('/\A.{1,40}\z/u', $catchphrase)) {
    http_response_code(422);
    exit('決め台詞は1〜40文字で入力してください。');
}

$uploadError = $photo['error'] ?? UPLOAD_ERR_NO_FILE;
if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE || ($photo['size'] ?? 0) > 2000000) {
    http_response_code(413);
    exit('画像は2 MB以下にしてください。');
}

if ($uploadError !== UPLOAD_ERR_OK) {
    http_response_code(422);
    exit('画像を受け取れませんでした。');
}

$attribute = $_POST['attribute'] ?? '';
if (!in_array($attribute, CHARACTER_ATTRIBUTES, true)) {
    http_response_code(422);
    exit('属性を火・水・風・光・闇から選んでください。');
}

$scores = [];
foreach (['ablUsability', 'ablProactive', 'ablEmpathy', 'ablCalmness', 'ablSincerity'] as $field) {
    $value = $_POST[$field] ?? '';
    if (!in_array($value, CHARACTER_SCORES, true)) {
        http_response_code(422);
        exit('能力値はそれぞれ1〜5で入力してください。');
    }
    $scores[] = $value;
}

$temporaryImage = $photo['tmp_name'] ?? '';
if (!is_string($temporaryImage) || !is_uploaded_file($temporaryImage)) {
    http_response_code(422);
    exit('画像を受け取れませんでした。');
}

$imageInfo = @getimagesize($temporaryImage);
if ($imageInfo === false || $imageInfo[2] !== IMAGETYPE_PNG) {
    http_response_code(415);
    exit('PNG画像を選んでください。');
}

// ファイル容量とは別に、展開時のメモリ使用量を抑える。
[$width, $height] = $imageInfo;
if ($width > 4096 || $height > 4096 || $width * $height > 8000000) {
    http_response_code(422);
    exit('画像は縦横4096ピクセル以下、800万画素以下にしてください。');
}

if (!function_exists('imagecreatefrompng')) {
    http_response_code(500);
    exit('画像を処理するには、サーバーでPHPのGD拡張を有効にしてください。');
}

$image = @imagecreatefrompng($temporaryImage);
if ($image === false) {
    http_response_code(415);
    exit('PNG画像を読み込めませんでした。');
}

// 画像として読み込めたピクセルから、新しいPNGを作る。
imagesavealpha($image, true);
ob_start();
$encoded = @imagepng($image);
$png = ob_get_clean();
if (!$encoded || $png === false || $png === '') {
    http_response_code(500);
    exit('画像を保存できませんでした。');
}

try {
    $dataPath = characterDataPath();
    $uploadDirectory = dirname($dataPath) . '/uploads';
    if (!is_dir($uploadDirectory) && !@mkdir($uploadDirectory, 0750) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('画像の保存先を用意できませんでした。');
    }
    if (realpath($uploadDirectory) !== $uploadDirectory) {
        throw new RuntimeException('画像の保存先が非公開領域内にありません。');
    }

    $photoName = bin2hex(random_bytes(8)) . '.png';
    $destination = $uploadDirectory . '/' . $photoName;
    $imageFile = @fopen($destination, 'xb');
    if ($imageFile === false) {
        throw new RuntimeException('画像の保存先を開けませんでした。');
    }

    try {
        $imageSaved = @fwrite($imageFile, $png) === strlen($png) && @fflush($imageFile);
    } finally {
        fclose($imageFile);
    }

    $record = implode(' ', [$charaName, $photoName, $catchphrase, ...$scores, $attribute]) . "\n";
    if (!$imageSaved || !appendCharacterRecord($dataPath, $record)) {
        @unlink($destination);
        throw new RuntimeException('キャラクター情報を保存できませんでした。');
    }
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    exit('キャラクター情報を保存できませんでした。');
}

header('Location: index.php', true, 303);

function appendCharacterRecord(string $path, string $record): bool
{
    $file = @fopen($path, 'a+b');
    if ($file === false) {
        return false;
    }

    try {
        if (!flock($file, LOCK_EX) || fseek($file, 0, SEEK_END) !== 0) {
            return false;
        }

        $originalSize = ftell($file);
        if ($originalSize === false) {
            return false;
        }

        if ($originalSize > 0 && fseek($file, -1, SEEK_END) === 0 && fgetc($file) !== "\n") {
            $record = "\n" . $record;
        }

        if (@fwrite($file, $record) === strlen($record) && @fflush($file)) {
            return true;
        }

        @ftruncate($file, $originalSize);
        return false;
    } finally {
        fclose($file);
    }
}
