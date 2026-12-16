document.querySelectorAll('[data-trend]').forEach(region => {
    const points = JSON.parse(region.querySelector('script').textContent);
    const select = region.querySelector('[data-chart-month]');
    select.value = points.findLastIndex(point => point.weight !== null);

    function update() {
        const selected = Number(select.value);
        region.querySelectorAll('[data-series]').forEach(panel => {
            const values = points.map(point => point[panel.dataset.series]);
            const recorded = values.filter(value => value !== null);
            const canvas = panel.querySelector('canvas');
            panel.querySelector('output').textContent = values[selected] === null ? 'No reading' : Number(values[selected]).toFixed(2) + ' ' + panel.dataset.unit;
            canvas.hidden = recorded.length === 0;
            if (!recorded.length) return;
            const { width, height } = canvas.getBoundingClientRect();
            const ratio = window.devicePixelRatio || 1;
            if (width < 80) return;
            canvas.width = Math.round(width * ratio);
            canvas.height = Math.round(height * ratio);
            const ctx = canvas.getContext('2d');
            ctx.scale(ratio, ratio);
            const low = Math.min(...recorded) - 0.5;
            const high = Math.max(...recorded) + 0.5;
            const x = index => 37 + index * (width - 52) / 11;
            const y = value => 10 + (high - value) * (height - 35) / (high - low);
            ctx.font = '10px system-ui';
            ctx.fillStyle = '#646076';
            ctx.textAlign = 'right';
            for (let row = 0; row < 5; row++) {
                const tick = low + (high - low) * row / 4;
                ctx.fillText(tick.toFixed(1), 32, y(tick) + 4);
                ctx.strokeStyle = '#e8e3f1';
                ctx.beginPath();
                ctx.moveTo(37, y(tick));
                ctx.lineTo(width - 15, y(tick));
                ctx.stroke();
            }
            ctx.textAlign = 'center';
            points.forEach((point, index) => {
                if (index === 11 || (index < 10 && index % (width < 330 ? 3 : 2) === 0)) ctx.fillText(point.label, x(index), height - 7);
            });
            ctx.strokeStyle = '#a49ab9';
            ctx.setLineDash([3, 4]);
            ctx.beginPath(); ctx.moveTo(x(selected), 10); ctx.lineTo(x(selected), height - 25); ctx.stroke();
            ctx.setLineDash([]);
            const color = panel.dataset.series === 'weight' ? '#653be3' : '#0d766e';
            ctx.strokeStyle = color;
            ctx.fillStyle = color;
            ctx.lineWidth = 2;
            values.forEach((value, index) => {
                if (value === null) return;
                if (index > 0 && values[index - 1] !== null) {
                    ctx.beginPath(); ctx.moveTo(x(index - 1), y(values[index - 1])); ctx.lineTo(x(index), y(value)); ctx.stroke();
                }
                ctx.beginPath(); ctx.arc(x(index), y(value), index === selected ? 5 : 3, 0, Math.PI * 2); ctx.fill();
            });
        });
    }

    select.addEventListener('change', update);
    new ResizeObserver(update).observe(region);
    update();
});
