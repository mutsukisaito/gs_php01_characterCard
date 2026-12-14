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

  $str .= <<<HTML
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
  <title>一覧画面</title>
  <link rel="stylesheet" href="css/style.css">
</head>

<body>
  <header>
    <h1>キャラクターカード</h1>
    <p><a href="index.php">入力画面</a></p>
  </header>
  <div class="card-list">
    <?php echo $str; ?>
  </div>
   <footer>
    <p>© mutsuking feat. G's FUKUOKA 20DEV</p>
   </footer>
  <script src="js/radar.js"></script>
</body>

</html>
