<?php

// 属性の表示名と、CSSクラス・アイコンファイルに共通する名前。
const CHARACTER_ATTRIBUTES = [
    '火' => 'fire',
    '水' => 'water',
    '風' => 'wind',
    '光' => 'light',
    '闇' => 'dark',
];

// フォームと保存データ、チャートで能力値の並び順を揃える。
const CHARACTER_ABILITIES = [
    'ablUsability' => '社交性',
    'ablProactive' => '行動力',
    'ablEmpathy' => '共感力',
    'ablCalmness' => '冷静さ',
    'ablSincerity' => '誠実さ',
];

// フォームとPHPで使う入力上限。能力値はフォームから文字列として届く。
const CHARACTER_SCORES = ['1', '2', '3', '4', '5'];
const CHARACTER_NAME_LIMIT = 20;
const CHARACTER_CATCHPHRASE_LIMIT = 40;
const CHARACTER_PHOTO_MAX_BYTES = 2000000;
const CHARACTER_PHOTO_MAX_SIDE = 4096;
const CHARACTER_PHOTO_MAX_PIXELS = 8000000;

function isValidCharacterPhotoDimensions(int $width, int $height): bool
{
    return $width > 0 && $width <= CHARACTER_PHOTO_MAX_SIDE
        && $height > 0 && $height <= CHARACTER_PHOTO_MAX_SIDE
        && $width * $height <= CHARACTER_PHOTO_MAX_PIXELS;
}

function isValidCharacterText($value, int $limit): bool
{
    // UTF-8の文字数を数え、空欄や改行を含む入力を弾く。
    return is_string($value) && trim($value) !== '' && preg_match('/\A.{1,' . $limit . '}\z/u', $value) === 1;
}
