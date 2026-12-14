const characterDialog = document.getElementById('character-dialog');

if (characterDialog) {
    document.getElementById('open-form').addEventListener('click', () => characterDialog.showModal());
    document.getElementById('close-form').addEventListener('click', () => characterDialog.close());
}

$(function () {
    // 共通設定（ここを変えるだけで全スライダーに一括反映される）
    const SLIDER_CONFIG = {
        min: 1,
        max: 5,
        step: 1,
        defaultValue: 3,
        labels: ['皆無', 'ない', '普通', 'ある', 'かなりある']
    };

    // 共通の目盛り（datalist）を1つだけ生成して使い回す
    const sharedListId = 'shared-slider-marks';
    const $sharedDatalist = $('<datalist>', { id: sharedListId });
    for (let i = SLIDER_CONFIG.min; i <= SLIDER_CONFIG.max; i += SLIDER_CONFIG.step) {
        $sharedDatalist.append($('<option>', { value: i, label: i }));
    }
    $('body').append($sharedDatalist);

    // 各スライダーに共通設定を一括適用
    $('.slider-group').each(function () {
        const $group = $(this);
        const $slider = $group.find('input[type="range"]');
        const $display = $group.find('.slider-value');

        // 属性を一括セット（HTML側で個別に指定されていればそちらを優先）
        $slider.attr({
            min: $slider.attr('min') || SLIDER_CONFIG.min,
            max: $slider.attr('max') || SLIDER_CONFIG.max,
            step: $slider.attr('step') || SLIDER_CONFIG.step,
            list: sharedListId
        });

        // 初期値（value属性がHTMLに無ければ共通のdefaultValueを使う）
        if (!$slider.is('[value]')) {
            $slider.val(SLIDER_CONFIG.defaultValue);
        }

        // 表示更新関数
        const updateDisplay = () => {
            const val = Number($slider.val());
            const labelText = SLIDER_CONFIG.labels[val - SLIDER_CONFIG.min];
            $display.text(labelText ? `${val}（${labelText}）` : val);
        };

        updateDisplay();
        $slider.on('input', updateDisplay);
    });
    // 必須要素未入力の場合はボタン非活性
    const $form = $('form[action="create.php"]');

    function updateSubmitButton() {
        const hasPhoto = $form.find('[name="photo"]')[0].files.length > 0;
        const hasName = $form.find('[name="charaName"]').val().trim() !== '';
        const hasAttribute = $form.find('[name="attribute"]:checked').length > 0;

        $form.find(':submit').prop('disabled', !(hasPhoto && hasName && hasAttribute));
    }

    $form.on('input change', updateSubmitButton);
    updateSubmitButton();
});
