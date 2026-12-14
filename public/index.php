<?php
require_once __DIR__ . '/character-view.php';
require_once __DIR__ . '/character-form.php';

// 保存済みの投稿を、一覧で使う値に整える。
$cards = characterCards();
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
      <?php if ($cards === []): ?>
        <p class="card-list-empty">まだ登録されてないよ。登録待ってるよ</p>
      <?php else: ?>
        <?php foreach ($cards as $card): ?>
          <?php renderCharacterCard($card); ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <button type="button" id="open-form" class="floating-add"
      aria-label="キャラクターを登録" aria-haspopup="dialog">
      <i class="fa-solid fa-plus" aria-hidden="true"></i>
    </button>

    <?php renderCharacterForm(); ?>
  </div>
  <footer>
    <p>© mutsuking feat. G's FUKUOKA 20DEV</p>
  </footer>
  <!-- 更新時に古いスクリプトが残らないよう、更新時刻をURLに付ける。 -->
  <script src="js/form.js?v=<?= filemtime(__DIR__ . '/js/form.js') ?>"></script>
  <script src="js/radar.js?v=<?= filemtime(__DIR__ . '/js/radar.js') ?>"></script>
</body>

</html>
