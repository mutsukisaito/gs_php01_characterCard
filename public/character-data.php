<?php

// パスの区切りまで比較し、名前の先頭が同じだけの別フォルダを区別する。
function isWithinDirectory(string $path, string $directory): bool
{
    return str_starts_with(strtolower(rtrim($path, '/') . '/'), strtolower(rtrim($directory, '/') . '/'));
}

// 投稿ファイルはURLで配信される範囲の外に置く。
function characterStorageDirectory(): string
{
    static $storage;
    if ($storage !== null) {
        return $storage;
    }

    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $webRoot = $documentRoot !== '' ? realpath($documentRoot) : false;
    $path = getenv('CHARACTER_STORAGE_DIR');
    if ($path === false || $path === '') {
        // 設定がなければ課題フォルダの storage を使い、公開ルート内なら外側の保存先を選ぶ。
        $path = dirname(__DIR__) . '/storage';
        if ($webRoot !== false && isWithinDirectory($path, $webRoot)) {
            $path = dirname($webRoot) . '/private/chara-card-maker-' . substr(hash('sha256', __DIR__), 0, 12);
        }
    }

    if (!str_starts_with($path, '/') || preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $path)) {
        throw new RuntimeException('保存先には非公開フォルダの絶対パスを指定してください。');
    }

    // 作成前に、存在する親フォルダの実パスで公開範囲を判定する。
    $existing = $path;
    while (($resolvedParent = @realpath($existing)) === false) {
        $parent = dirname($existing);
        if ($parent === $existing) {
            throw new RuntimeException('非公開の保存先を確認できませんでした。');
        }
        $existing = $parent;
    }
    $suffix = ltrim(substr($path, strlen($existing)), '/');
    $path = $suffix === '' ? $resolvedParent : rtrim($resolvedParent, '/') . '/' . $suffix;

    if (isWithinDirectory($path, __DIR__) || ($webRoot !== false && isWithinDirectory($path, $webRoot))) {
        throw new RuntimeException('保存先を公開フォルダの外に設定してください。');
    }

    if (!is_dir($path) && !@mkdir($path, 0750, true) && !is_dir($path)) {
        throw new RuntimeException('非公開の保存先を用意できませんでした。');
    }

    $resolved = realpath($path);
    if ($resolved === false || isWithinDirectory($resolved, __DIR__)
        || ($webRoot !== false && isWithinDirectory($resolved, $webRoot))) {
        throw new RuntimeException('保存先を公開フォルダの外に設定してください。');
    }

    return $storage = $resolved;
}

// 初期化の済んだ投稿ファイルのパスを返す。
function characterDataPath(): string
{
    $storage = characterStorageDirectory();
    $path = $storage . '/chara.txt';
    $initializationPath = $storage . '/.initialized';
    if (is_file($initializationPath) && file_get_contents($initializationPath) === "1\n") {
        return $path;
    }

    $initialization = @fopen($initializationPath, 'c+');
    if ($initialization === false) {
        throw new RuntimeException('データの初期化状態を開けませんでした。');
    }

    try {
        if (!flock($initialization, LOCK_EX)) {
            throw new RuntimeException('データの初期化状態をロックできませんでした。');
        }

        // 初回だけサンプルを用意する。以後、データが空でも追加し直さない。
        if (fgets($initialization) !== "1\n") {
            if (!is_file($path) && !@copy(__DIR__ . '/data/sample.txt', $path)) {
                throw new RuntimeException('サンプルデータを用意できませんでした。');
            }

            rewind($initialization);
            if (fwrite($initialization, "1\n") !== 2) {
                throw new RuntimeException('データの初期化状態を記録できませんでした。');
            }
            fflush($initialization);
        }
    } finally {
        fclose($initialization);
    }

    return $path;
}

// 書き込み途中の行を読まないよう、読み込み中は共有ロックを取る。
function characterLines(): Generator
{
    $path = characterDataPath();
    $file = @fopen($path, 'r');
    if ($file === false) {
        if (!is_file($path)) {
            return;
        }
        throw new RuntimeException('キャラクターデータを開けませんでした。');
    }

    try {
        if (!flock($file, LOCK_SH)) {
            throw new RuntimeException('キャラクターデータをロックできませんでした。');
        }
        while (($line = fgets($file)) !== false) {
            yield $line;
        }
    } finally {
        fclose($file);
    }
}

// サンプルは同梱画像、投稿画像はPNGを返す専用URLを使う。
function characterImageSource(string $fileName): string
{
    if ($fileName === 'wpj_chara.png') {
        return 'img/samples/wpj_chara.png';
    }

    if (isCharacterUploadName($fileName)) {
        return 'character-image.php?file=' . $fileName;
    }

    return '';
}

function isCharacterUploadName(string $fileName): bool
{
    return preg_match('/\A[0-9a-f]{16}\.png\z/', $fileName) === 1;
}

function characterUploadDirectory(): string
{
    return characterStorageDirectory() . '/uploads';
}

function saveCharacter(string $name, string $catchphrase, array $scores, string $attribute, string $png): void
{
    $dataPath = characterDataPath();
    $uploadDirectory = characterUploadDirectory();
    if (!is_dir($uploadDirectory) && !@mkdir($uploadDirectory, 0750) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('画像の保存先を用意できませんでした。');
    }
    if (realpath($uploadDirectory) !== $uploadDirectory) {
        throw new RuntimeException('画像の保存先が非公開領域内にありません。');
    }

    // ランダムなファイル名を作り、同名のファイルがあれば保存を止める。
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

    // 画像を保存してから1行追記する。追記できなければ今回の画像を取り除く。
    $record = implode(' ', [$name, $photoName, $catchphrase, ...$scores, $attribute]) . "\n";
    if (!$imageSaved || !appendCharacterRecord($dataPath, $record)) {
        @unlink($destination);
        throw new RuntimeException('キャラクター情報を保存できませんでした。');
    }
}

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

        // 前の行に改行がなければ補い、新しい投稿がつながるのを防ぐ。
        if ($originalSize > 0 && fseek($file, -1, SEEK_END) === 0 && fgetc($file) !== "\n") {
            $record = "\n" . $record;
        }

        if (@fwrite($file, $record) === strlen($record) && @fflush($file)) {
            return true;
        }

        // 書き込みが途中で失敗したときは、ロック中に追記前の長さに戻す。
        @ftruncate($file, $originalSize);
        return false;
    } finally {
        fclose($file);
    }
}
