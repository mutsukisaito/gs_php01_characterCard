<?php
require_once __DIR__ . '/character-data.php';

// var_dump($_FILES['photo'] ?? null);
// exit();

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

$ablUsability = $_POST['ablUsability'];
$ablProactive = $_POST['ablProactive'];
$ablEmpathy = $_POST['ablEmpathy'];
$ablCalmness = $_POST['ablCalmness'];
$ablSincerity = $_POST['ablSincerity'];
$attribute = $_POST['attribute'];

// 画像を保存
$dataPath = characterDataPath();
$uploadDirectory = __DIR__ . '/img/uploads';
if (!is_dir($uploadDirectory) && !@mkdir($uploadDirectory, 0755) && !is_dir($uploadDirectory)) {
    http_response_code(500);
    exit('画像の保存先を用意できませんでした。');
}

$photoName = bin2hex(random_bytes(8)) . '.png';
$destination = $uploadDirectory . '/' . $photoName;

if (!move_uploaded_file($photo['tmp_name'], $destination)) {
    http_response_code(500);
    exit('画像を保存できませんでした。');
}

// データ1件を1行にまとめ最後に改行
$write_data = "{$charaName} {$photoName} {$catchphrase} {$ablUsability} {$ablProactive} {$ablEmpathy} {$ablCalmness} {$ablSincerity} {$attribute}\n";
// ファイルを開く
$file = fopen($dataPath, 'a');
// ファイルをロック
flock($file, LOCK_EX);
// 指定したファイルに指定したデータを書き込む
fwrite($file, $write_data);
// ファイルのロック解除
flock($file, LOCK_UN);
// ファイルを閉じる
fclose($file);

// データ入力画面に移動
header("Location:index.php");


?>
