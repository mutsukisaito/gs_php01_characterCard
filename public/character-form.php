<?php
require_once __DIR__ . '/character-rules.php';

function renderCharacterForm(): void
{
    $photoLimitInMb = CHARACTER_PHOTO_MAX_BYTES / 1000000;
    $scoreMin = CHARACTER_SCORES[0];
    $scoreMax = CHARACTER_SCORES[array_key_last(CHARACTER_SCORES)];
    ?>
    <dialog id="character-dialog" aria-labelledby="character-form-title">
      <div class="character-dialog-heading">
        <h2 id="character-form-title">キャラクター情報追加</h2>
        <button type="button" id="close-form" aria-label="閉じる">
          <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
      </div>
      <form class="character-form" action="create.php" enctype="multipart/form-data" method="POST">
        <div class="character-form-row">
          <label for="photo">画像 <small>JPG・PNG・GIF（<?= $photoLimitInMb ?> MB以下）</small></label>
          <div>
            <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/gif,.jpg,.jpeg,.png,.gif" data-max-bytes="<?= CHARACTER_PHOTO_MAX_BYTES ?>"
              aria-describedby="photo-hint photo-error" required>
            <small id="photo-hint">アニメーションGIFは最初の1コマを表示します。</small>
            <span id="photo-error" class="character-form-error" role="status"></span>
          </div>
        </div>
        <div class="character-form-row">
          <label for="character-name">キャラクター名 <small><?= CHARACTER_NAME_LIMIT ?>文字以内</small></label>
          <input id="character-name" type="text" name="charaName" data-max-length="<?= CHARACTER_NAME_LIMIT ?>" pattern=".{1,<?= CHARACTER_NAME_LIMIT ?>}" required>
        </div>
        <div class="character-form-row">
          <label for="character-catchphrase">決め台詞 <small><?= CHARACTER_CATCHPHRASE_LIMIT ?>文字以内</small></label>
          <input id="character-catchphrase" type="text" name="catchphrase" data-max-length="<?= CHARACTER_CATCHPHRASE_LIMIT ?>" pattern=".{1,<?= CHARACTER_CATCHPHRASE_LIMIT ?>}" required>
        </div>

        <?php foreach (CHARACTER_ABILITIES as $field => $label): ?>
          <div class="character-form-row slider-group">
            <label for="<?= $field ?>"><?= $label ?></label>
            <div class="character-form-slider">
              <input id="<?= $field ?>" type="range" name="<?= $field ?>" min="<?= $scoreMin ?>" max="<?= $scoreMax ?>"
                step="1" value="3" list="shared-slider-marks"><span class="slider-value"></span>
            </div>
          </div>
        <?php endforeach; ?>

        <div class="character-form-row">
          <span id="character-attribute-label">属性</span>
          <div class="character-form-attributes" role="radiogroup" aria-labelledby="character-attribute-label">
            <?php foreach (array_keys(CHARACTER_ATTRIBUTES) as $attribute): ?>
              <label><input type="radio" name="attribute" value="<?= $attribute ?>"<?= $attribute === array_key_first(CHARACTER_ATTRIBUTES) ? ' required' : '' ?>><?= $attribute ?></label>
            <?php endforeach; ?>
          </div>
        </div>
        <button type="submit" class="character-form-submit">登録</button>
      </form>
    </dialog>

    <!-- 能力値スライダーは、同じ1〜5の目盛りを共用する。 -->
    <datalist id="shared-slider-marks">
      <?php foreach (CHARACTER_SCORES as $score): ?>
        <option value="<?= $score ?>" label="<?= $score ?>"></option>
      <?php endforeach; ?>
    </datalist>
    <?php
}
