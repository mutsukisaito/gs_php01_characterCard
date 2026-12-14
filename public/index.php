<?php
$str = '';

// ファイルを開く(read only)
$file = fopen('data/chara.txt', 'r');
// ファイルをロック
flock($file, LOCK_EX);

// 1行につきカード1枚を取り出すための箱
$characters = [];

// 属性でカードカラーを変える
$attributeClasses = [
  '火' => 'cat-fire',
  '水' => 'cat-water',
  '風' => 'cat-wind',
  '光' => 'cat-light',
  '闇' => 'cat-dark'
];

$abilityLabels = [3 => '社交性', 4 => '行動力', 5 => '共感力', 6 => '冷静さ', 7 => '誠実さ'];
$abilityAxes = implode(',', $abilityLabels);

// fgets()で1行ずつ取得し$lineに格納
while ($line = fgets($file)) {
  $line = trim($line);
  if ($line === '') {
    continue;
  }

  $parts = explode(' ', $line);
  $name = htmlspecialchars($parts[0], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  $photoName = $parts[1] ?? '';
  $catchphrase = htmlspecialchars($parts[2] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  $attribute = htmlspecialchars($parts[8] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

  $abilityValues = [];
  $abilityDetails = [];
  foreach ($abilityLabels as $index => $label) {
    $value = $parts[$index] ?? '';
    $score = in_array($value, ['1', '2', '3', '4', '5'], true) ? $value : '';
    $abilityValues[] = $score;
    $abilityDetails[] = $label . ' ' . ($score !== '' ? $score . '/5' : '未設定');
  }
  $chartValues = implode(',', $abilityValues);
  $chartDescription = implode('、', $abilityDetails);

  $imageHtml = '';
  if (preg_match('/\A[0-9a-f]{16}\.png\z/', $photoName)) {
    $imageHtml = "<img src=\"img/uploads/{$photoName}\" alt=\"{$name}\" class=\"card-img\">";
  }

  // 属性でカードカラーを変える
  $attributeKey = $parts[8] ?? '';
  $cardClass = $attributeClasses[$attributeKey] ?? '';

  $characters[] = <<<HTML
    <article class="card {$cardClass}">
      <div class="card-header">
        <h2 class="card-name">{$name}</h2>
        <p class="card-attribute">{$attribute}</p>
      </div>
      <div class="card-portrait">
        {$imageHtml}
        <p class="card-lines">{$catchphrase}</p>
      </div>
      <div class="card-body">
        <canvas class="card-radar" width="600" height="440" role="img"
          aria-label="能力値。{$chartDescription}"
          data-labels="{$abilityAxes}" data-values="{$chartValues}" hidden></canvas>
        <p class="card-radar-values">{$chartDescription}</p>
      </div>
    </article>
    HTML;
}

// ロック解除
flock($file, LOCK_UN);
// ファイルを閉じる
fclose($file);


?>

<!DOCTYPE html>
<html lang="ja">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>textファイル書き込み型todoリスト（入力画面）</title>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body>
  <header>
    <h1>キャラクターカード</h1>
  </header>
  <div class="wrap">
    <div class="card-list">
      <?php echo implode("\n", array_reverse($characters)); ?>
    </div>
    <button type="button" id="open-form" class="floating-add"
      aria-label="キャラクターを登録" aria-haspopup="dialog">
      <i class="fa-solid fa-plus" aria-hidden="true"></i>
    </button>

    <dialog id="character-dialog" aria-labelledby="character-form-title">
      <form action="create.php" enctype="multipart/form-data" method="POST">
        <fieldset>
          <legend id="character-form-title">キャラクター情報追加</legend>
          <div>
            画像: <label for="photo">画像を選択</label>
            <input id="photo" name="photo" type="file" accept="image/*" required>
            <button type="submit">アップロード</button>
          </div>
          <div>
            キャラクター名: <input type="text" name="charaName" required>
          </div>
          <div>
            決め台詞: <input type="text" name="catchphrase" required>
          </div>
          <div class="slider-group">
            <label>社交性: <input type="range" name="ablUsability"><span class="slider-value"></span></label>
          </div>
          <div class="slider-group">
            <label>行動力: <input type="range" name="ablProactive"><span class="slider-value"></span></label>
          </div>
          <div class="slider-group">
            <label>共感力: <input type="range" name="ablEmpathy"><span class="slider-value"></span></label>
          </div>
          <div class="slider-group">
            <label>冷静さ: <input type="range" name="ablCalmness"><span class="slider-value"></span></label>
          </div>
          <div class="slider-group">
            <label>誠実さ: <input type="range" name="ablSincerity"><span class="slider-value"></span></label>
          </div>
          <div>
            <fieldset class="radio-group">
              <legend>属性</legend>
              <label><input type="radio" name="attribute" value="火">火</label>
              <label><input type="radio" name="attribute" value="水">水</label>
              <label><input type="radio" name="attribute" value="風">風</label>
              <label><input type="radio" name="attribute" value="光">光</label>
              <label><input type="radio" name="attribute" value="闇">闇</label>
            </fieldset>
          </div>
          <div>
            <button>submit</button>
          </div>
        </fieldset>
      </form>
      <button type="button" id="close-form">閉じる</button>
    </dialog>
  </div>
  <footer>
    <p>© mutsuking feat. G's FUKUOKA 20DEV</p>
  </footer>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="js/form.js"></script>
  <script src="js/radar.js"></script>
</body>

</html>
