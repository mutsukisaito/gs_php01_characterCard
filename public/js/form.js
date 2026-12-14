// ＋ボタンの位置を基準に、登録モーダルを開閉する。
function setupCharacterDialog(characterDialog) {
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
        // Escも閉じるボタンと同じアニメーションを通す。
        event.preventDefault();
        closeForm();
    });
}

// フォームの目盛りに合わせ、現在値のラベルと横棒の色を更新する。
function setupAbilitySliders(form) {
    const scoreLabels = ['低い', 'やや低い', '普通', 'やや高い', '高い'];

    form.querySelectorAll('.slider-group').forEach(group => {
        const slider = group.querySelector('input[type="range"]');
        const display = group.querySelector('.slider-value');

        function updateDisplay() {
            const value = slider.valueAsNumber;
            const min = Number(slider.min);
            const range = Number(slider.max) - min;
            slider.style.setProperty('--slider-progress', range > 0 ? (value - min) / range : 0);

            const label = scoreLabels[value - 1];
            display.textContent = label ? `${value}（${label}）` : value;
        }

        updateDisplay();
        slider.addEventListener('input', updateDisplay);
    });
}

function limitCharacterText(event) {
    // 日本語入力の変換が確定してから文字数を制限する。
    if (event.isComposing) {
        return;
    }

    const input = event.currentTarget;
    const characters = Array.from(input.value);
    const extra = characters.length - Number(input.dataset.maxLength);
    if (extra <= 0) {
        return;
    }

    // 途中に文字を足した場合は、カーソルより後ろにあった文字を残す。
    const cursorIndex = Array.from(input.value.slice(0, input.selectionStart)).length;
    const removeFrom = Math.max(0, cursorIndex - extra);
    characters.splice(removeFrom, extra);
    input.value = characters.join('');
    const cursor = characters.slice(0, removeFrom).join('').length;
    input.setSelectionRange(cursor, cursor);
}

// 必須項目とファイル容量を確認し、その場で登録ボタンの状態を変える。
function setupCharacterForm(form) {
    const photoInput = form.elements.namedItem('photo');
    const photoError = document.getElementById('photo-error');
    const nameInput = form.elements.namedItem('charaName');
    const catchphraseInput = form.elements.namedItem('catchphrase');
    const submitButton = form.querySelector('button[type="submit"]');

    form.querySelectorAll('[data-max-length]').forEach(input => {
        input.addEventListener('input', limitCharacterText);
        input.addEventListener('compositionend', limitCharacterText);
    });

    function updateSubmitButton() {
        const photo = photoInput.files[0];
        const maxBytes = Number(photoInput.dataset.maxBytes);
        const errorMessage = photo && photo.size > maxBytes ? `画像は${maxBytes / 1000000} MB以下にしてください。` : '';
        photoInput.setCustomValidity(errorMessage);
        photoError.textContent = errorMessage;

        const hasText = nameInput.value.trim() !== '' && catchphraseInput.value.trim() !== '';
        submitButton.disabled = !(hasText && form.checkValidity());
    }

    ['input', 'change', 'compositionend'].forEach(event => form.addEventListener(event, updateSubmitButton));
    updateSubmitButton();
}

const characterDialog = document.getElementById('character-dialog');
if (characterDialog) {
    const form = characterDialog.querySelector('form');
    setupCharacterDialog(characterDialog);
    setupAbilitySliders(form);
    setupCharacterForm(form);
}
