<?php

function characterDataPath(): string
{
    $path = __DIR__ . '/data/chara.txt';
    $initializationPath = __DIR__ . '/data/.initialized';
    if (is_file($initializationPath) && file_get_contents($initializationPath) === "1\n") {
        return $path;
    }

    $initialization = fopen($initializationPath, 'c+');
    if ($initialization === false) {
        throw new RuntimeException('データの初期化状態を開けませんでした。');
    }

    try {
        if (!flock($initialization, LOCK_EX)) {
            throw new RuntimeException('データの初期化状態をロックできませんでした。');
        }

        // 初回だけサンプルを用意する。以後、データが空でも追加し直さない。
        if (fgets($initialization) !== "1\n") {
            if (!is_file($path) && !copy(__DIR__ . '/data/sample.txt', $path)) {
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

    if (preg_match('/\A[0-9a-f]{16}\.png\z/', $fileName)) {
        return 'img/uploads/' . $fileName;
    }

    return '';
}
