<?php
require_once __DIR__ . '/character-data.php';
$str = '';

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
$attributeIcons = [
  '火' => 'fire.svg',
  '水' => 'water.svg',
  '風' => 'wind.svg',
  '光' => 'light.svg',
  '闇' => 'dark.svg'
];

$abilityLabels = [3 => '社交性', 4 => '行動力', 5 => '共感力', 6 => '冷静さ', 7 => '誠実さ'];
$abilityAxes = implode(',', $abilityLabels);

foreach (characterLines() as $line) {
  $line = trim($line);
  if ($line === '') {
    continue;
  }

  // 画像名と末尾の固定項目を目印にして、名前や台詞の中の空白を残す。
  if (preg_match('/\A(.+?) ((?:[0-9a-f]{16}|wpj_chara)\.png) (.*?) (\S+) (\S+) (\S+) (\S+) (\S+) (\S+)\z/u', $line, $fields)) {
    $parts = array_slice($fields, 1);
  } else {
    $parts = explode(' ', $line);
  }
  $name = htmlspecialchars($parts[0], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  $photoName = $parts[1] ?? '';
  $catchphrase = htmlspecialchars($parts[2] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  $attribute = htmlspecialchars($parts[8] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

  $abilityValues = [];
  $abilityDetails = [];
  foreach ($abilityLabels as $index => $label) {
    $value = $parts[$index] ?? '';
    $score = in_array($value, CHARACTER_SCORES, true) ? $value : '';
    $abilityValues[] = $score;
    $abilityDetails[] = $label . ' ' . ($score !== '' ? $score . '/5' : '未設定');
  }
  $chartValues = implode(',', $abilityValues);
  $chartDescription = implode('、', $abilityDetails);

  $imageHtml = '';
  $imageSource = characterImageSource($photoName);
  if ($imageSource !== '') {
    $imageHtml = "<img src=\"{$imageSource}\" alt=\"{$name}\" class=\"card-img\">";
  }

  // 属性でカードカラーを変える
  $attributeKey = $parts[8] ?? '';
  $cardClass = $attributeClasses[$attributeKey] ?? '';
  $iconFile = $attributeIcons[$attributeKey] ?? '';
  $iconHtml = '';
  if ($iconFile !== '') {
    $iconHtml = "<span class=\"card-mark\"><img src=\"img/attributes/{$iconFile}\" alt=\"{$attribute}\"></span>";
  }

  $characters[] = <<<HTML
    <article class="card {$cardClass}">
      {$iconHtml}
      <div class="card-header">
        <h2 class="card-name">{$name}</h2>
      </div>
      <div class="card-portrait">
        {$imageHtml}
        <p class="card-lines">{$catchphrase}</p>
      </div>
      <div class="card-body">
        <canvas class="card-radar" width="600" height="404" role="img"
          aria-label="能力値。{$chartDescription}"
          data-labels="{$abilityAxes}" data-values="{$chartValues}" hidden></canvas>
        <p class="card-radar-values">{$chartDescription}</p>
      </div>
    </article>
    HTML;
}

?>

<!DOCTYPE html>
<html lang="ja">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>キャラカードメーカー</title>
  <link rel="stylesheet" href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body>
  <header>
    <h1>キャラカードメーカー</h1>
  </header>
  <div class="wrap">
    <div class="card-list card-list-with-marks">
      <?php if ($characters === []): ?>
        <p class="card-list-empty">まだ登録されてないよ。登録待ってるよ</p>
      <?php else: ?>
        <?php echo implode("\n", array_reverse($characters)); ?>
      <?php endif; ?>
    </div>
    <button type="button" id="open-form" class="floating-add"
      aria-label="キャラクターを登録" aria-haspopup="dialog">
      <i class="fa-solid fa-plus" aria-hidden="true"></i>
    </button>

    <dialog id="character-dialog" aria-labelledby="character-form-title">
      <div class="character-dialog-heading">
        <h2 id="character-form-title">キャラクター情報追加</h2>
        <button type="button" id="close-form" aria-label="閉じる">
          <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
      </div>
      <form class="character-form" action="create.php" enctype="multipart/form-data" method="POST">
        <div class="character-form-row">
          <label for="photo">画像 <small>PNG・2 MB以下</small></label>
          <div>
            <input id="photo" name="photo" type="file" accept="image/png,.png" data-max-bytes="2000000"
              aria-describedby="photo-error" required>
            <span id="photo-error" class="character-form-error" role="status"></span>
          </div>
        </div>
        <div class="character-form-row">
          <label for="character-name">キャラクター名 <small>20文字以内</small></label>
          <input id="character-name" type="text" name="charaName" data-max-length="20" pattern=".{1,20}" required>
        </div>
        <div class="character-form-row">
          <label for="character-catchphrase">決め台詞 <small>40文字以内</small></label>
          <input id="character-catchphrase" type="text" name="catchphrase" data-max-length="40" pattern=".{1,40}" required>
        </div>
        <div class="character-form-row slider-group">
          <label for="ability-usability">社交性</label>
          <div class="character-form-slider">
            <input id="ability-usability" type="range" name="ablUsability"><span class="slider-value"></span>
          </div>
        </div>
        <div class="character-form-row slider-group">
          <label for="ability-proactive">行動力</label>
          <div class="character-form-slider">
            <input id="ability-proactive" type="range" name="ablProactive"><span class="slider-value"></span>
          </div>
        </div>
        <div class="character-form-row slider-group">
          <label for="ability-empathy">共感力</label>
          <div class="character-form-slider">
            <input id="ability-empathy" type="range" name="ablEmpathy"><span class="slider-value"></span>
          </div>
        </div>
        <div class="character-form-row slider-group">
          <label for="ability-calmness">冷静さ</label>
          <div class="character-form-slider">
            <input id="ability-calmness" type="range" name="ablCalmness"><span class="slider-value"></span>
          </div>
        </div>
        <div class="character-form-row slider-group">
          <label for="ability-sincerity">誠実さ</label>
          <div class="character-form-slider">
            <input id="ability-sincerity" type="range" name="ablSincerity"><span class="slider-value"></span>
          </div>
        </div>
        <div class="character-form-row">
          <span id="character-attribute-label">属性</span>
          <div class="character-form-attributes" role="radiogroup" aria-labelledby="character-attribute-label">
            <label><input type="radio" name="attribute" value="火" required>火</label>
            <label><input type="radio" name="attribute" value="水">水</label>
            <label><input type="radio" name="attribute" value="風">風</label>
            <label><input type="radio" name="attribute" value="光">光</label>
            <label><input type="radio" name="attribute" value="闇">闇</label>
          </div>
        </div>
        <button type="submit" class="character-form-submit">登録</button>
      </form>
    </dialog>
  </div>
  <footer>
    <p>© mutsuking feat. G's FUKUOKA 20DEV</p>
  </footer>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="js/form.js?v=<?= filemtime(__DIR__ . '/js/form.js') ?>"></script>
  <script src="js/radar.js?v=<?= filemtime(__DIR__ . '/js/radar.js') ?>"></script>
</body>

</html>
