const rangePicker = document.getElementById('trend-range');
const customDates = document.getElementById('trend-custom-dates');

function updateDateFields() {
    const custom = rangePicker.value === 'custom';
    customDates.hidden = !custom;
    for (const input of customDates.querySelectorAll('input')) {
        input.disabled = !custom;
        input.required = custom;
    }
}

rangePicker.addEventListener('change', updateDateFields);
updateDateFields();

const chartDate = new Intl.DateTimeFormat(undefined, { month: 'short', day: 'numeric', timeZone: 'UTC' });
const dayMilliseconds = 24 * 60 * 60 * 1000;
const colorScheme = window.matchMedia('(prefers-color-scheme: dark)');

function drawGradeChart(canvas, data, context) {
    const { width, height } = canvas.getBoundingClientRect();
    if (!width || !height) return;

    const density = window.devicePixelRatio || 1;
    canvas.width = Math.round(width * density);
    canvas.height = Math.round(height * density);
    context.setTransform(density, 0, 0, density, 0, 0);

    const palette = getComputedStyle(canvas);
    const accent = palette.getPropertyValue('--accent').trim();
    const muted = palette.getPropertyValue('--muted').trim();
    const border = palette.getPropertyValue('--border').trim();
    const [first, last] = data.dates.map(date => Date.parse(date));
    const top = 12;
    const bottom = height - 22;
    const right = width - 8;

    context.font = '12px system-ui, sans-serif';
    const left = Math.max(...data.grades.map(grade => context.measureText(grade).width)) + 13;
    const y = index => data.grades.length === 1
        ? (top + bottom) / 2
        : bottom - index * (bottom - top) / (data.grades.length - 1);
    const x = date => first === last
        ? (left + right) / 2
        : left + (date - first) * (right - left) / (last - first);
    const tickStep = Math.max(1, Math.ceil((data.grades.length - 1) / 4));

    context.textBaseline = 'middle';
    context.fillStyle = muted;
    context.strokeStyle = border;
    data.grades.forEach((grade, index) => {
        if (index % tickStep && index !== data.grades.length - 1) return;
        context.fillText(grade, 1, y(index));
        context.beginPath();
        context.moveTo(left, y(index));
        context.lineTo(right, y(index));
        context.stroke();
    });

    const ticks = first === last ? [first] : [first, last];
    if (last - first >= 2 * dayMilliseconds && right - left >= 150) {
        ticks.splice(1, 0, first + Math.floor((last - first) / (2 * dayMilliseconds)) * dayMilliseconds);
    }
    for (const date of ticks) {
        const label = chartDate.format(date);
        const labelWidth = context.measureText(label).width;
        const labelX = Math.min(right - labelWidth, Math.max(left, x(date) - labelWidth / 2));
        context.fillText(label, labelX, bottom + 14);
    }

    const gradeIndexes = new Map(data.grades.map((grade, index) => [grade, index]));
    const points = data.points.map(point => [x(Date.parse(point.date)), y(gradeIndexes.get(point.grade))]);
    context.strokeStyle = accent;
    context.lineWidth = 2.5;
    context.beginPath();
    context.moveTo(...points[0]);
    for (let index = 1; index < points.length; index++) {
        const [pointX, pointY] = points[index];
        context.lineTo(pointX, points[index - 1][1]);
        context.lineTo(pointX, pointY);
    }
    context.stroke();
    context.fillStyle = accent;
    for (const [pointX, pointY] of points) {
        context.beginPath();
        context.arc(pointX, pointY, 3, 0, 2 * Math.PI);
        context.fill();
    }
}

for (const canvas of document.querySelectorAll('canvas[data-trend-chart]')) {
    const context = canvas.getContext('2d');
    if (!context) continue;

    const data = JSON.parse(canvas.dataset.trendChart);
    const draw = () => drawGradeChart(canvas, data, context);
    canvas.hidden = false;
    new ResizeObserver(draw).observe(canvas);
    colorScheme.addEventListener('change', draw);
    draw();
}
