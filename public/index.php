<!DOCTYPE html>
<html lang="ja">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>textファイル書き込み型todoリスト（入力画面）</title>
  <link rel="stylesheet" href="css/style.css">
</head>

<body>
  <header>
    <h1>キャラクターカード</h1>
    <p><a href="read.php">一覧画面</a></p>
  </header>
  <form action="create.php"  enctype="multipart/form-data" method="POST">
    <fieldset>
      <legend>キャラクター情報追加</legend>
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
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="js/form.js"></script>
</body>

</html>