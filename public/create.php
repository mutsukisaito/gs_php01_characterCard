<?php
// var_dump($_FILES['photo'] ?? null);
// exit();

$charaName = $_POST['charaName'];
$photo = $_FILES['photo'] ?? null;
$catchphrase = $_POST['catchphrase'];
$ablUsability = $_POST['ablUsability'];
$ablProactive = $_POST['ablProactive'];
$ablEmpathy = $_POST['ablEmpathy'];
$ablCalmness = $_POST['ablCalmness'];
$ablSincerity = $_POST['ablSincerity'];
$attribute = $_POST['attribute'];

// 画像を保存
if (($photo['error'] ?? null) === UPLOAD_ERR_OK) {
    // ここで画像形式を確認して、$photoName を決める
    $photoName = bin2hex(random_bytes(8)).'.png';

    $destination = __DIR__ . '/img/uploads/'.$photoName;

    if (move_uploaded_file($photo['tmp_name'], $destination)) {
        // 画像を保存できたら、$photoName も chara.txt の1行に含める
    } else {
        exit();
    }
}

// データ1件を1行にまとめ最後に改行
$write_data = "{$charaName} {$photoName} {$catchphrase} {$ablUsability} {$ablProactive} {$ablEmpathy} {$ablCalmness} {$ablSincerity} {$attribute}\n";
// ファイルを開く
$file = fopen('data/chara.txt', 'a');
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