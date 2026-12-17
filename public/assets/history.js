'use strict';

(() => {
    const byId = (id) => document.getElementById(id);
    const detail = byId('currency-detail');
    if (!detail) return;

    const svgNS = 'http://www.w3.org/2000/svg';
    const dayMs = 86400000;
    const dateFormat = new Intl.DateTimeFormat('fa-IR', { dateStyle: 'medium', timeZone: 'UTC' });
    const shortDate = new Intl.DateTimeFormat('fa-IR', { month: 'short', day: 'numeric', timeZone: 'UTC' });
    const priceFormat = new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 6 });
    const scientific = new Intl.NumberFormat('fa-IR', { maximumSignificantDigits: 4, notation: 'scientific' });
    const visual = byId('chart-visual');
    const body = byId('chart-body');
    const slider = byId('chart-cursor');
    const status = byId('history-status');
    const retry = byId('history-retry');
    const buttons = [...detail.querySelectorAll('button[data-days]')];
    const code = detail.dataset.code;
    let market = detail.dataset.initialMarket;
    let days = 30;
    let request;
    let snapshot;
    let points = [];
    let marker;
    let cursor;
    let coordinates = [];

    function parseDate(iso) {
        if (typeof iso !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return NaN;
        const time = Date.parse(`${iso}T00:00:00Z`);
        return Number.isFinite(time) && new Date(time).toISOString().slice(0, 10) === iso ? time : NaN;
    }

    function priceText(value) {
        return (value > 0 && value < 0.000001 ? scientific : priceFormat).format(value);
    }

    function svgNode(name, attributes, parent, content = '') {
        const element = document.createElementNS(svgNS, name);
        for (const [key, value] of Object.entries(attributes)) element.setAttribute(key, String(value));
        if (content) element.textContent = content;
        parent.append(element);
        return element;
    }

    function selectPoint(index) {
        const point = points[index];
        if (!point) return;
        const label = `${dateFormat.format(point.time)}: ${priceText(point.price)} ${market === 'free' ? 'تومان' : 'دلار آمریکا'}`;
        byId('chart-readout').textContent = label;
        slider.setAttribute('aria-valuetext', label);
        if (!coordinates[index]) return;
        const [x, y] = coordinates[index];
        cursor.setAttribute('x1', x);
        cursor.setAttribute('x2', x);
        marker.setAttribute('cx', x);
        marker.setAttribute('cy', y);
    }

    function draw() {
        if (body.hidden || !points.length || visual.clientWidth === 0) return;
        const width = visual.clientWidth;
        const height = width < 520 ? 215 : 280;
        const values = points.map(({ price }) => price);
        const min = Math.min(...values);
        const max = Math.max(...values);
        const padding = (max - min) * 0.08 || max * 0.04;
        const low = Math.max(0, min - padding);
        const high = max + padding;
        const start = snapshot.end - (days - 1) * dayMs;
        const axis = high - low < 0.000004
            ? scientific
            : new Intl.NumberFormat('fa-IR', { maximumFractionDigits: Math.min(6, Math.max(0, Math.ceil(Math.log10(4 / (high - low))))) });
        const ticks = Array.from({ length: 5 }, (_, i) => axis.format(low + (high - low) * (4 - i) / 4));
        const left = width < 400 ? 56 : 76;
        const right = width - (width < 400 ? 16 : 25);
        const top = 14;
        const bottom = height - 32;
        const x = (time) => left + (time - start) * (right - left) / (snapshot.end - start);
        const y = (price) => bottom - (price - low) * (bottom - top) / (high - low);
        coordinates = points.map((point) => [x(point.time), y(point.price)]);

        visual.replaceChildren();
        const svg = svgNode('svg', { width, height, viewBox: `0 0 ${width} ${height}` }, visual);
        for (let i = 0; i < ticks.length; i++) {
            const line = top + i * (bottom - top) / 4;
            svgNode('line', { x1: left, x2: right, y1: line, y2: line, class: 'chart-grid' }, svg);
            svgNode('text', { x: left - 8, y: line, 'text-anchor': 'end', 'dominant-baseline': 'central' }, svg, ticks[i]);
        }
        const dateCount = width < 400 ? 3 : width < 680 ? 5 : 7;
        for (let i = 0; i < dateCount; i++) {
            const time = start + Math.round(i * (days - 1) / (dateCount - 1)) * dayMs;
            svgNode('text', { x: x(time), y: bottom + 22, 'text-anchor': i === dateCount - 1 ? 'end' : i === 0 ? 'start' : 'middle' }, svg, shortDate.format(time));
        }
        if (coordinates.length > 1) {
            const line = coordinates.map(([px, py], i) => `${i === 0 ? 'M' : 'L'}${px.toFixed(2)} ${py.toFixed(2)}`).join(' ');
            svgNode('path', { d: `${line} L${coordinates.at(-1)[0]} ${bottom} H${coordinates[0][0]} Z`, class: 'chart-area' }, svg);
            svgNode('path', { d: line, class: 'chart-line' }, svg);
        }
        cursor = svgNode('line', { y1: top, y2: bottom, class: 'chart-marker-line' }, svg);
        marker = svgNode('circle', { r: 4.5, class: 'chart-marker' }, svg);
        selectPoint(Number(slider.value));
    }

    function showMessage(message, canRetry = false) {
        status.hidden = !message;
        status.textContent = message;
        retry.hidden = !canRetry;
    }

    function render() {
        if (!snapshot) return;
        const start = snapshot.end - (days - 1) * dayMs;
        points = snapshot.points.filter(({ time }) => time >= start);
        body.hidden = !points.length;
        if (!points.length) {
            showMessage('در این بازه داده‌ای ثبت نشده است. بازهٔ طولانی‌تری را انتخاب کنید.');
            return;
        }
        showMessage(snapshot.cached ? 'منبع اکنون در دسترس نیست؛ آخرین تاریخچهٔ ذخیره‌شده نمایش داده می‌شود.' : '');
        const unit = market === 'free' ? 'تومان' : 'دلار آمریکا';
        byId('chart-unit').textContent = `واحد: ${unit} · آخرین داده: ${dateFormat.format(points.at(-1).time)}`;
        byId('history-price-heading').textContent = `قیمت (${unit})`;
        const rows = points.slice().reverse().map((point) => {
            const row = document.createElement('tr');
            const date = row.insertCell().appendChild(document.createElement('time'));
            date.dateTime = point.date;
            date.textContent = dateFormat.format(point.time);
            row.insertCell().textContent = priceText(point.price);
            return row;
        });
        byId('history-rows').replaceChildren(...rows);
        slider.max = String(points.length - 1);
        slider.value = slider.max;
        slider.disabled = points.length === 1;
        draw();
        selectPoint(points.length - 1);
    }

    async function load(selected) {
        market = selected;
        request?.abort();
        const controller = new AbortController();
        request = controller;
        snapshot = null;
        body.hidden = true;
        showMessage('در حال دریافت تاریخچه…');
        const isFree = market === 'free';
        const source = byId('history-source');
        source.href = isFree ? detail.dataset.freeHistory : 'https://frankfurter.dev/';
        source.textContent = isFree ? 'آرشیو TGJU' : 'Frankfurter';
        byId('chart-caption').textContent = isFree ? 'قیمت پایانی ثبت‌شده در هر روز معاملاتی' : code === 'USD'
            ? 'نرخ دلار نسبت به خودش همیشه ۱ است.' : 'نرخ مرجع روزانه؛ منبع نمودار با منبع آخرین نرخ متفاوت است.';
        const timeout = window.setTimeout(() => controller.abort(), 27000);
        try {
            const params = new URLSearchParams({ market: selected, code });
            const response = await fetch(`history.php?${params}`, { cache: 'no-store', signal: controller.signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('History unavailable');
            const data = await response.json();
            const end = parseDate(data.asOf);
            if (data.market !== selected || data.code !== code || data.base !== (isFree ? 'IRT' : 'USD') || !Number.isFinite(end) || !Array.isArray(data.points)) throw new Error('Invalid history');
            if (request !== controller) return;
            const byDate = new Map();
            for (const item of data.points) {
                const time = parseDate(item?.date);
                if (time >= end - 89 * dayMs && time <= end && Number.isFinite(item.price) && item.price > 0) byDate.set(time, { ...item, time });
            }
            snapshot = { ...data, end, points: [...byDate.values()].sort((a, b) => a.time - b.time) };
            render();
        } catch {
            if (request === controller) showMessage('دریافت تاریخچه ممکن نشد.', true);
        } finally {
            window.clearTimeout(timeout);
            if (request === controller) request = null;
        }
    }

    for (const button of buttons) button.addEventListener('click', () => {
        days = Number(button.dataset.days);
        for (const item of buttons) {
            const active = item === button;
            item.classList.toggle('active', active);
            item.setAttribute('aria-pressed', String(active));
        }
        render();
    });
    function pickNearest(event) {
        if (coordinates.length < 2) return;
        const x = event.clientX - visual.getBoundingClientRect().left;
        let nearest = 0;
        for (let i = 1; i < coordinates.length; i++) {
            if (Math.abs(coordinates[i][0] - x) < Math.abs(coordinates[nearest][0] - x)) nearest = i;
        }
        if (Number(slider.value) !== nearest) {
            slider.value = String(nearest);
            selectPoint(nearest);
        }
    }

    slider.addEventListener('input', () => selectPoint(Number(slider.value)));
    visual.addEventListener('pointermove', (event) => { if (event.pointerType === 'mouse') pickNearest(event); });
    visual.addEventListener('pointerdown', pickNearest);
    new ResizeObserver(draw).observe(visual);
    detail.addEventListener('marketchange', (event) => load(event.detail));
    retry.addEventListener('click', () => load(market));
})();
