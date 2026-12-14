<?php
require_once __DIR__ . '/character-rules.php';
require_once __DIR__ . '/character-data.php';

// 登録フォームから送信されたPOSTだけを受け付ける。
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('登録フォームから送信してください。');
}

$charaName = $_POST['charaName'] ?? '';
$photo = $_FILES['photo'] ?? null;
$catchphrase = $_POST['catchphrase'] ?? '';

// ブラウザ側の入力制限に加えて、保存前にPHPで全項目を確認する。
if (!isValidCharacterText($charaName, CHARACTER_NAME_LIMIT)) {
    http_response_code(422);
    exit('キャラクター名は1〜' . CHARACTER_NAME_LIMIT . '文字で入力してください。');
}

if (!isValidCharacterText($catchphrase, CHARACTER_CATCHPHRASE_LIMIT)) {
    http_response_code(422);
    exit('決め台詞は1〜' . CHARACTER_CATCHPHRASE_LIMIT . '文字で入力してください。');
}

$uploadError = $photo['error'] ?? UPLOAD_ERR_NO_FILE;
if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE
    || ($photo['size'] ?? 0) > CHARACTER_PHOTO_MAX_BYTES) {
    http_response_code(413);
    exit('画像は' . (CHARACTER_PHOTO_MAX_BYTES / 1000000) . ' MB以下にしてください。');
}

if ($uploadError !== UPLOAD_ERR_OK) {
    http_response_code(422);
    exit('画像を受け取れませんでした。');
}

$attribute = $_POST['attribute'] ?? '';
if (!is_string($attribute) || !isset(CHARACTER_ATTRIBUTES[$attribute])) {
    http_response_code(422);
    exit('属性を火・水・風・光・闇から選んでください。');
}

$scores = [];
foreach (array_keys(CHARACTER_ABILITIES) as $field) {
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

// 画像本体から形式と寸法を取得し、使う読み込み関数を選ぶ。
$imageInfo = @getimagesize($temporaryImage);
$decodeImage = match ($imageInfo[2] ?? null) {
    IMAGETYPE_PNG => 'imagecreatefrompng',
    IMAGETYPE_JPEG => 'imagecreatefromjpeg',
    IMAGETYPE_GIF => 'imagecreatefromgif',
    default => null,
};
if ($decodeImage === null) {
    http_response_code(415);
    exit('JPG（JPEG）、PNG、GIFのいずれかの画像を選んでください。');
}

// ファイル容量とは別に、展開時のメモリ使用量を抑える。
[$width, $height] = $imageInfo;
$dimensionError = '画像は縦横' . CHARACTER_PHOTO_MAX_SIDE . 'ピクセル以下、' . (CHARACTER_PHOTO_MAX_PIXELS / 10000) . '万画素以下にしてください。';
if (!isValidCharacterPhotoDimensions($width, $height)) {
    http_response_code(422);
    exit($dimensionError);
}

if (!function_exists($decodeImage) || !function_exists('imagepng')) {
    http_response_code(500);
    exit('画像を処理するには、サーバーでPHPのGD拡張を有効にしてください。');
}

$image = @$decodeImage($temporaryImage);
if ($image === false) {
    http_response_code(415);
    exit('画像を読み込めませんでした。');
}

// GIFは先頭フレームだけを読み込む。ヘッダーと異なる場合があるので、保存する画像の寸法も確認する。
if (!isValidCharacterPhotoDimensions(imagesx($image), imagesy($image))) {
    http_response_code(422);
    exit($dimensionError);
}

// 読み込めたピクセルから、保存・表示用のPNGを作る。
imagesavealpha($image, true);
ob_start();
$encoded = @imagepng($image);
$png = ob_get_clean();
if (!$encoded || $png === false || $png === '') {
    http_response_code(500);
    exit('画像を保存できませんでした。');
}

try {
    saveCharacter($charaName, $catchphrase, $scores, $attribute, $png);
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    exit('キャラクター情報を保存できませんでした。');
}

// 一覧へGETで戻し、再読み込みで同じ投稿が追加されるのを防ぐ。
header('Location: index.php', true, 303);
