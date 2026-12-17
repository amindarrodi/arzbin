'use strict';

(() => {
    const byId = (id) => document.getElementById(id);
    const all = (selector) => [...document.querySelectorAll(selector)];
    const rows = all('[data-currency]');
    const featured = all('[data-feature]');
    const tabs = all('button[data-market]');
    const converter = byId('converter');
    const detail = byId('currency-detail');
    const catalog = new Map(all('#currency-catalog [data-code]').map(({ dataset: { code, name, flag } }) => [code, { name, flag }]));
    catalog.set('IRT', { name: 'تومان', flag: 'ir' });
    const markets = {
        free: { base: 'IRT', url: 'https://www.tgju.org/currency', source: 'شبکه اطلاع‌رسانی طلا و ارز (TGJU)', staleAfter: 24 * 3600 },
        global: { base: 'USD', url: 'https://www.exchangerate-api.com', source: 'ExchangeRate‑API', staleAfter: 48 * 3600 },
    };
    const from = byId('from');
    const to = byId('to');
    const amount = byId('amount');
    const search = byId('currency-search');
    const more = byId('show-more');
    const noRows = byId('no-rows');
    const menu = byId('menu');
    const nav = byId('main-nav');
    const states = new Map();
    const pairs = new Map();
    let market = (converter?.dataset.initialMarket ?? detail?.dataset.initialMarket ?? new URLSearchParams(location.search).get('market')) === 'global' ? 'global' : 'free';
    if (converter?.dataset.initialFrom) pairs.set(market, [converter.dataset.initialFrom, markets[market].base]);
    let request = null;
    let sort = 'none';
    let expanded = false;

    const priceNumber = new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 6 });
    const tinyNumber = new Intl.NumberFormat('fa-IR', { maximumSignificantDigits: 3, notation: 'scientific' });
    const percent = new Intl.NumberFormat('fa-IR', { style: 'percent', signDisplay: 'exceptZero', maximumFractionDigits: 2 });
    const sourceDate = new Intl.DateTimeFormat('fa-IR', { timeZone: 'Asia/Tehran', dateStyle: 'short', timeStyle: 'short' });
    const positive = (number) => Number.isFinite(number) && number > 0;
    const number = (value) => !Number.isFinite(value) ? '—' : value > 0 && value < 0.000001 ? tinyNumber.format(value) : priceNumber.format(value);
    const state = () => states.get(market);
    const quote = (code) => state()?.snapshot?.rates?.[code];
    const price = (code) => code === markets[market].base ? 1 : quote(code)?.price;
    const baseName = () => market === 'free' ? 'تومان' : 'دلار آمریکا';

    function paintChange(el, value) {
        const known = Number.isFinite(value);
        el.textContent = known ? percent.format(value / 100) : '—';
        el.dataset.tone = !known || value === 0 ? 'flat' : value > 0 ? 'up' : 'down';
    }

    function paintStatus() {
        const { snapshot, failed } = state() ?? {};
        const status = byId('data-status');
        const timestamp = byId('source-time');
        const timeText = timestamp.lastElementChild;
        const itemTime = detail ? snapshot?.rates?.[detail.dataset.code]?.timestamp : snapshot?.updatedAt;
        const hasTime = positive(itemTime);
        const stale = hasTime && Date.now() / 1000 - itemTime > markets[market].staleAfter;
        let label = 'دریافت نرخ‌ها…';
        let tone = 'pending';
        if (snapshot && detail && !hasTime) {
            tone = 'warn';
            label = 'نرخ این ارز در منبع موجود نیست.';
        } else if (snapshot) {
            tone = stale || failed || snapshot.cached ? 'warn' : 'ok';
            label = tone === 'warn' ? 'آخرین نرخ موجود' : 'نرخ‌های دریافت‌شده';
        } else if (failed) {
            tone = 'warn';
            label = 'دریافت نرخ ممکن نشد؛ دوباره تلاش کنید.';
        }
        status.dataset.tone = tone;
        if (byId('status-text').textContent !== label) byId('status-text').textContent = label;
        timestamp.hidden = byId('time-divider').hidden = !hasTime;
        if (hasTime) {
            const labelTime = sourceDate.format(new Date(itemTime * 1000)) + ' تهران';
            if (timeText.textContent !== labelTime) timeText.textContent = labelTime;
            timestamp.title = snapshot.cached || failed ? 'زمان ثبت آخرین نرخ موجود در منبع' : 'زمان ثبت آخرین نرخ در منبع';
        }
    }

    function paintPrices() {
        for (const card of featured) {
            const item = quote(card.dataset.feature);
            card.querySelector('[data-price]').textContent = number(item?.price);
            card.querySelector('[data-unit]').textContent = baseName();
            const change = card.querySelector('[data-change]');
            change.hidden = market !== 'free';
            paintChange(change, item?.change);
            const range = card.querySelector('[data-range]');
            const hasRange = market === 'free' && positive(item?.low) && positive(item?.high) && item.low <= item.high;
            range.hidden = !hasRange;
            if (hasRange) {
                const position = item.low === item.high ? 50 : 100 * (item.price - item.low) / (item.high - item.low);
                range.style.setProperty('--position', `${100 - position}%`);
                range.title = `${number(item.low)} تا ${number(item.high)} تومان`;
            }
        }
        for (const row of rows) {
            const item = quote(row.dataset.currency);
            row.querySelector('[data-row-price]').textContent = number(item?.price);
            paintChange(row.querySelector('[data-row-change]'), item?.change);
            row.querySelector('[data-row-range]').textContent = positive(item?.low) && positive(item?.high) && item.low <= item.high
                ? `${number(item.low)} تا ${number(item.high)}` : '—';
        }
        paintRows();
    }

    function normalize(text) {
        return text.trim().toLowerCase().replaceAll('ي', 'ی').replaceAll('ك', 'ک').replace(/[\s\u200c]+/g, ' ');
    }

    function paintRows() {
        const query = normalize(search.value);
        const matched = rows.filter(({ dataset }) => normalize(`${dataset.name} ${dataset.currency}`).includes(query));
        if (sort !== 'none') {
            const sign = sort === 'ascending' ? 1 : -1;
            matched.sort((a, b) => {
                const first = quote(a.dataset.currency)?.price;
                const second = quote(b.dataset.currency)?.price;
                if (!positive(first)) return positive(second) ? 1 : 0;
                return !positive(second) ? -1 : sign * (first - second);
            });
        }
        const visible = new Set(query || expanded ? matched : matched.slice(0, 5));
        for (const row of rows) row.hidden = !visible.has(row);
        const body = byId('market-rows');
        const hidden = rows.filter((row) => !visible.has(row));
        const order = [...matched.filter((row) => visible.has(row)), ...hidden, noRows];
        if (order.some((row, index) => body.children[index] !== row)) body.append(...order);
        const visibleColumns = market === 'global' ? 3 : matchMedia('(max-width: 575.98px)').matches ? 4 : 5;
        noRows.firstElementChild.colSpan = visibleColumns;
        noRows.hidden = matched.length > 0;
        more.hidden = !!query || rows.length <= 5;
        more.setAttribute('aria-expanded', String(expanded));
        more.firstElementChild.textContent = expanded ? 'نمایش کمتر' : 'نمایش همه ارزها';
    }

    function populateConverter() {
        const base = markets[market].base;
        const fromDefault = market === 'free' ? 'USD' : 'EUR';
        const options = [...catalog.keys()].filter((code) => code !== 'IRT' || market === 'free');
        const pair = pairs.get(market) ?? [fromDefault, base];
        for (const [select, wanted, fallback] of [[from, pair[0], fromDefault], [to, pair[1], base]]) {
            if ([...select.options].map(({ value }) => value).join(',') !== options.join(',')) {
                select.replaceChildren(...options.map((code) => new Option(catalog.get(code).name, code)));
            }
            select.value = options.includes(wanted) ? wanted : fallback;
        }
    }

    function parseAmount(raw) {
        const input = raw.trim().replace(/[۰-۹٠-٩]/g, (character) => String(character.charCodeAt(0) & 15)).replace('٫', '.');
        if (!/^(?:\d+|\d{1,3}(?:[,٬]\d{3})+)(?:\.\d*)?$|^\.\d+$/.test(input)) return NaN;
        return Number(input.replace(/[,٬]/g, ''));
    }

    function convert() {
        const fromCode = from.value;
        const toCode = to.value;
        const value = parseAmount(amount.value);
        const valid = Number.isFinite(value);
        const fromPrice = price(fromCode);
        const toPrice = price(toCode);
        const haveRates = state()?.snapshot && positive(fromPrice) && positive(toPrice);
        const ratio = haveRates ? fromPrice / toPrice : NaN;
        const result = value * ratio;
        byId('from-flag').src = `assets/flags/${catalog.get(fromCode).flag}.svg`;
        byId('to-flag').src = `assets/flags/${catalog.get(toCode).flag}.svg`;
        amount.setAttribute('aria-invalid', String(!valid && !!amount.value.trim()));
        byId('amount-error').hidden = valid || !amount.value.trim();
        byId('convert').disabled = !haveRates;
        byId('converted-value').value = number(result);
        byId('converted-unit').textContent = catalog.get(toCode).name;
        byId('conversion-rate').textContent = haveRates ? `۱ ${catalog.get(fromCode).name} = ${number(ratio)} ${catalog.get(toCode).name}` : state()?.snapshot ? 'برای یکی از ارزهای انتخابی نرخ ثبت نشده است.' : state()?.failed ? 'نرخ بازار در دسترس نیست.' : 'منتظر دریافت نرخ بازار';
    }

    function repaint() {
        paintStatus();
        if (search) paintPrices();
        if (converter) { populateConverter(); convert(); }
        if (detail) {
            const item = quote(detail.dataset.code);
            byId('detail-price').textContent = number(item?.price);
            byId('detail-unit').textContent = baseName();
            const change = byId('detail-change');
            change.hidden = market !== 'free' || !Number.isFinite(item?.change);
            paintChange(change, item?.change);
        }
    }

    function applyMarket() {
        const isFree = market === 'free';
        for (const tab of tabs) {
            const selected = tab.dataset.market === market;
            tab.classList.toggle('active', selected);
            tab.setAttribute('aria-pressed', String(selected));
        }
        if (search) {
            byId('market-table').dataset.market = market;
            byId('overview-caption').textContent = isFree ? 'آخرین نرخ ثبت‌شده در بازار آزاد ایران' : 'آخرین نرخ مرجع روزانهٔ جهانی';
            byId('rates-caption').textContent = `قیمت یک واحد از هر ارز به ${baseName()}`;
            byId('price-sort').firstElementChild.textContent = `قیمت (${isFree ? 'تومان' : 'دلار'})`;
            byId('price-heading').setAttribute('aria-sort', 'none');
            for (const link of all('[data-detail]')) link.href = `currency.php?code=${link.dataset.detail}&market=${market}`;
        }
        if (detail) {
            byId('detail-back').href = `./?market=${market}#rates`;
            byId('detail-convert').href = `converter.php?from=${detail.dataset.code}&market=${market}`;
            detail.dispatchEvent(new CustomEvent('marketchange', { detail: market }));
        }
        byId('source-link').href = markets[market].url;
        byId('source-link').textContent = markets[market].source;
        repaint();
    }

    async function refresh() {
        request?.abort();
        const controller = new AbortController();
        const selected = market;
        request = controller;
        byId('refresh').setAttribute('aria-busy', 'true');
        const timeout = window.setTimeout(() => controller.abort('timeout'), 27000);
        try {
            const response = await fetch(`rates.php?market=${selected}`, { cache: 'no-store', signal: controller.signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Rate source unavailable');
            const snapshot = await response.json();
            if (snapshot.market !== selected || snapshot.base !== markets[selected].base || !positive(snapshot.updatedAt) ||
                !positive(snapshot.rates?.USD?.price) || !positive(snapshot.rates?.EUR?.price)) throw new Error('Invalid rate data');
            if (request === controller) states.set(selected, { snapshot, failed: false });
        } catch {
            if (request === controller) states.set(selected, { snapshot: states.get(selected)?.snapshot, failed: true });
        } finally {
            window.clearTimeout(timeout);
            if (request === controller) {
                request = null;
                byId('refresh').setAttribute('aria-busy', 'false');
                repaint();
            }
        }
    }

    function setMenu(open) {
        menu.setAttribute('aria-expanded', String(open));
        menu.setAttribute('aria-label', open ? 'بستن منو' : 'نمایش منو');
        nav.dataset.open = String(open);
    }

    menu.addEventListener('click', () => setMenu(nav.dataset.open !== 'true'));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && nav.dataset.open === 'true') {
            setMenu(false);
            menu.focus();
        }
    });
    for (const link of nav.querySelectorAll('a')) link.addEventListener('click', () => {
        if (nav.dataset.open === 'true') setMenu(false);
    });
    if (!byId('data-status')) return;
    byId('refresh').addEventListener('click', () => {
        refresh();
        detail?.dispatchEvent(new CustomEvent('marketchange', { detail: market }));
    });
    for (const tab of tabs) tab.addEventListener('click', () => {
        if (market === tab.dataset.market) return;
        sort = 'none';
        market = tab.dataset.market;
        applyMarket();
        refresh();
    });
    if (search) {
        search.addEventListener('input', paintRows);
        more.addEventListener('click', () => { expanded = !expanded; paintRows(); });
        matchMedia('(max-width: 575.98px)').addEventListener('change', paintRows);
        byId('price-sort').addEventListener('click', () => {
            sort = sort === 'ascending' ? 'descending' : 'ascending';
            byId('price-heading').setAttribute('aria-sort', sort);
            paintRows();
        });
    }
    if (converter) {
        const rememberPair = () => { pairs.set(market, [from.value, to.value]); convert(); };
        for (const el of [from, to]) el.addEventListener('change', rememberPair);
        amount.addEventListener('input', convert);
        byId('swap').addEventListener('click', () => {
            [from.value, to.value] = [to.value, from.value];
            rememberPair();
        });
        byId('convert-form').addEventListener('submit', (event) => {
            event.preventDefault();
            if (!Number.isFinite(parseAmount(amount.value))) {
                byId('amount-error').hidden = false;
                amount.setAttribute('aria-invalid', 'true');
                amount.focus();
            } else convert();
        });
    }
    if (detail) {
        const detailLink = (path) => `${path}?code=${encodeURIComponent(detail.dataset.code)}&market=${market}`;
        for (const tab of tabs) tab.addEventListener('click', () => history.replaceState(null, '', detailLink('currency.php')));
    }
    applyMarket();
    refresh();
    window.setInterval(() => { if (market === 'free' && !document.hidden && !request) refresh(); }, 60000);
})();
