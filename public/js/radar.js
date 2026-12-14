function drawRadar(canvas) {
    // PHPがカードごとに渡した項目名と能力値を読み取る。
    const labels = canvas.dataset.labels.split(',');
    const values = canvas.dataset.values.split(',').map(Number);
    const maxScore = 5;

    // 値が欠けているカードでは、テキストで能力値を表示する。
    if (values.some(value => !Number.isInteger(value) || value < 1 || value > maxScore)) {
        return;
    }

    const context = canvas.getContext('2d');
    if (!context) {
        return;
    }

    const centerX = 150;
    const centerY = 106;
    const radius = 70;
    const angles = labels.map((_, index) => -Math.PI / 2 + 2 * Math.PI * index / labels.length);

    function pointAt(angle, distance) {
        return [centerX + Math.cos(angle) * distance, centerY + Math.sin(angle) * distance];
    }

    function tracePolygon(distances) {
        const [first, ...rest] = angles.map((angle, index) => pointAt(angle, distances[index]));
        context.beginPath();
        context.moveTo(...first);
        rest.forEach(point => context.lineTo(...point));
        context.closePath();
    }

    const scale = canvas.width / 300;
    context.scale(scale, scale);
    context.strokeStyle = '#c8d0db';

    // 5段階の目盛りと、中心から各項目に伸びる軸を描く。
    for (let score = 1; score <= maxScore; score++) {
        tracePolygon(angles.map(() => radius * score / maxScore));
        context.stroke();
    }

    context.beginPath();
    angles.forEach(angle => {
        context.moveTo(centerX, centerY);
        context.lineTo(...pointAt(angle, radius));
    });
    context.stroke();

    // 値が大きいほど中心から離れた点にして、5つの点を結ぶ。
    const scoreDistances = values.map(score => radius * score / maxScore);
    tracePolygon(scoreDistances);
    context.fillStyle = 'rgba(47, 91, 157, 0.24)';
    context.fill();
    context.strokeStyle = '#2f5b9d';
    context.lineWidth = 2;
    context.stroke();

    context.fillStyle = '#252c36';
    context.font = '14px system-ui, sans-serif';
    context.textAlign = 'center';
    context.textBaseline = 'middle';
    labels.forEach((label, index) => {
        context.fillText(label, ...pointAt(angles[index], radius + 24));
    });

    // 描画が終わったカードだけ、代替テキストからチャート表示に切り替える。
    canvas.hidden = false;
    canvas.nextElementSibling.hidden = true;
}

document.querySelectorAll('.card-radar').forEach(drawRadar);
