<?php

const CHARACTER_ATTRIBUTES = ['火', '水', '風', '光', '闇'];
const CHARACTER_SCORES = ['1', '2', '3', '4', '5'];

function isWithinDirectory(string $path, string $directory): bool
{
    return str_starts_with(strtolower(rtrim($path, '/') . '/'), strtolower(rtrim($directory, '/') . '/'));
}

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
