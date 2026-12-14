const characterDialog = document.getElementById('character-dialog');

if (characterDialog) {
    const openFormButton = document.getElementById('open-form');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let dialogAnimation;

    function positionAtButton() {
        const button = openFormButton.getBoundingClientRect();
        const dialog = characterDialog.getBoundingClientRect();
        const x = button.left + button.width / 2 - (dialog.left + dialog.width / 2);
        const y = button.top + button.height / 2 - (dialog.top + dialog.height / 2);

        return { transform: `translate(${x}px, ${y}px) scale(${button.width / dialog.width})`, opacity: 0 };
    }

    function closeForm() {
        if (characterDialog.hasAttribute('data-closing')) {
            return;
        }

        if (reduceMotion.matches) {
            dialogAnimation?.cancel();
            characterDialog.close();
            return;
        }

        const currentStyle = getComputedStyle(characterDialog);
        const start = { transform: currentStyle.transform, opacity: currentStyle.opacity };
        dialogAnimation?.cancel();
        characterDialog.setAttribute('data-closing', '');
        dialogAnimation = characterDialog.animate([start, positionAtButton()], {
            duration: 240,
            easing: 'ease-in',
            fill: 'forwards'
        });
        dialogAnimation.onfinish = () => {
            characterDialog.close();
            dialogAnimation.cancel();
            characterDialog.removeAttribute('data-closing');
        };
    }

    openFormButton.addEventListener('click', () => {
        characterDialog.showModal();
        if (!reduceMotion.matches) {
            dialogAnimation = characterDialog.animate([
                positionAtButton(),
                { transform: 'none', opacity: 1 }
            ], { duration: 300, easing: 'ease-out' });
        }
    });

    document.getElementById('close-form').addEventListener('click', closeForm);
    characterDialog.addEventListener('cancel', event => {
        event.preventDefault();
        closeForm();
    });
}

$(function () {
    // 共通設定（ここを変えるだけで全スライダーに一括反映される）
    const SLIDER_CONFIG = {
        min: 1,
        max: 5,
        step: 1,
        defaultValue: 3,
        labels: ['低い', 'やや低い', '普通', 'やや高い', '高い']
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
        const slider = $slider[0];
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
            const val = slider.valueAsNumber;
            const min = Number(slider.min);
            const range = Number(slider.max) - min;
            slider.style.setProperty('--slider-progress', range > 0 ? (val - min) / range : 0);

            const labelText = SLIDER_CONFIG.labels[val - SLIDER_CONFIG.min];
            $display.text(labelText ? `${val}（${labelText}）` : val);
        };

        updateDisplay();
        $slider.on('input', updateDisplay);
    });
    // 必須項目と入力上限を満たすときだけ登録できるようにする。
    const $form = $('form[action="create.php"]');
    const photoInput = document.getElementById('photo');
    const photoError = document.getElementById('photo-error');

    $form.find('[data-max-length]').on('input compositionend', function (event) {
        if (event.originalEvent?.isComposing) {
            return;
        }

        const characters = Array.from(this.value);
        const extra = characters.length - Number(this.dataset.maxLength);
        if (extra <= 0) {
            return;
        }

        // 途中に文字を足した場合は、カーソルより後ろにあった文字を残す。
        const cursorIndex = Array.from(this.value.slice(0, this.selectionStart)).length;
        const removeFrom = Math.max(0, cursorIndex - extra);
        characters.splice(removeFrom, extra);
        this.value = characters.join('');
        const cursor = characters.slice(0, removeFrom).join('').length;
        this.setSelectionRange(cursor, cursor);
    });

    function updateSubmitButton() {
        const photo = photoInput.files[0];
        const isTooLarge = photo && photo.size > Number(photoInput.dataset.maxBytes);
        const errorMessage = isTooLarge ? '画像は2 MB以下にしてください。' : '';
        photoInput.setCustomValidity(errorMessage);
        photoError.textContent = errorMessage;

        const hasName = $form.find('[name="charaName"]').val().trim() !== '';
        const hasCatchphrase = $form.find('[name="catchphrase"]').val().trim() !== '';
        $form.find(':submit').prop('disabled', !(hasName && hasCatchphrase && $form[0].checkValidity()));
    }

    $form.on('input change compositionend', updateSubmitButton);
    updateSubmitButton();
});
