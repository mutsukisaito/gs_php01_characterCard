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
  $ablUsability = htmlspecialchars($parts[3] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  $ablProactive = htmlspecialchars($parts[4] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  $ablEmpathy = htmlspecialchars($parts[5] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  $ablCalmness = htmlspecialchars($parts[6] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  $ablSincerity = htmlspecialchars($parts[7] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  $attribute = htmlspecialchars($parts[8] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

  $imageHtml = '';
  if (preg_match('/\A[0-9a-f]{16}\.png\z/', $photoName)) {
    $imageHtml = "<img src=\"img/uploads/{$photoName}\" alt=\"{$name}\" class=\"card-img\">";
  }

  // 属性でカードカラーを変える
  $attributeKey = $parts[8] ?? '';
  $cardClass = $attributeClasses[$attributeKey] ?? '';

  $str .= <<<HTML
    <article class="card {$cardClass}">
      <p class="card-attribute">{$attribute}</p>
      {$imageHtml}
      <div class="card-body">
        <h2 class="card-name">{$name}</h2>
        <p class="card-lines">{$catchphrase}</p>
        <ul>
          <li>社交性 {$ablUsability}</li>
          <li>行動力 {$ablProactive}</li>
          <li>共感力 {$ablEmpathy}</li>
          <li>冷静さ {$ablCalmness}</li>
          <li>誠実さ {$ablSincerity}</li>
        </ul>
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
    <!-- <article class="card">
      <img src="img/charactor_name.jpg" alt="キャラクター名" class="card-img">
      <div class="card-body">
        <p class="card-attribute">火</p>
        <h2 class="card-name">キャラクター名</h2>
        <p class="card-lines">決め台詞</p>
        <ul>
          <li>社交性 ■■■</li>
          <li>行動力 ■■■</li>
          <li>共感力 ■■■</li>
          <li>冷静さ ■■■</li>
          <li>誠実さ ■■■</li>
          <li>独自性 ■■■</li>
        </ul>
      </div>
    </article> -->
  </div>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="js/form.js"></script>
</body>

</html>