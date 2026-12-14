<?php
require_once __DIR__ . '/character-rules.php';
require_once __DIR__ . '/character-data.php';

function escapeCharacterHtml(string $value): string
{
    // 登録された文字がHTMLタグや属性として解釈されないようにする。
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function characterCards(): array
{
    $cards = [];
    $labels = array_values(CHARACTER_ABILITIES);
    $chartLabels = implode(',', $labels);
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

        $values = [];
        $details = [];
        foreach ($labels as $index => $label) {
            $value = $parts[$index + 3] ?? '';
            $score = in_array($value, CHARACTER_SCORES, true) ? $value : '';
            $values[] = $score;
            $details[] = $label . ' ' . ($score !== '' ? $score . '/5' : '未設定');
        }

        $cards[] = [
            'name' => $parts[0],
            'image' => characterImageSource($parts[1] ?? ''),
            'catchphrase' => $parts[2] ?? '',
            'attribute' => $parts[8] ?? '',
            'chartLabels' => $chartLabels,
            'chartValues' => implode(',', $values),
            'chartDescription' => implode('、', $details),
        ];
    }

    // 保存は末尾に追記するため、表示時に逆順にして最新のカードを先頭にする。
    return array_reverse($cards);
}

function renderCharacterCard(array $card): void
{
    $attributeName = CHARACTER_ATTRIBUTES[$card['attribute']] ?? '';
    $cardClass = $attributeName === '' ? '' : ' cat-' . $attributeName;
    ?>
    <article class="card<?= $cardClass ?>">
      <?php if ($attributeName !== ''): ?>
        <span class="card-mark"><img src="img/attributes/<?= $attributeName ?>.svg" alt="<?= escapeCharacterHtml($card['attribute']) ?>"></span>
      <?php endif; ?>
      <div class="card-header">
        <h2 class="card-name"><?= escapeCharacterHtml($card['name']) ?></h2>
      </div>
      <div class="card-portrait">
        <?php if ($card['image'] !== ''): ?>
          <img src="<?= escapeCharacterHtml($card['image']) ?>" alt="<?= escapeCharacterHtml($card['name']) ?>" class="card-img">
        <?php endif; ?>
        <p class="card-lines"><?= escapeCharacterHtml($card['catchphrase']) ?></p>
      </div>
      <div class="card-body">
        <canvas class="card-radar" width="600" height="404" role="img"
          aria-label="能力値。<?= escapeCharacterHtml($card['chartDescription']) ?>"
          data-labels="<?= escapeCharacterHtml($card['chartLabels']) ?>"
          data-values="<?= escapeCharacterHtml($card['chartValues']) ?>" hidden></canvas>
        <p class="card-radar-values"><?= escapeCharacterHtml($card['chartDescription']) ?></p>
      </div>
    </article>
    <?php
}
