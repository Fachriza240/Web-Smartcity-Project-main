const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { pages, root, modules, directory, JSDOM, VirtualConsole } = require('./helpers.cjs');
const postcss = require(modules ? path.join(modules, 'postcss') : 'postcss');
const media = require(modules ? path.join(modules, 'css-mediaquery') : 'css-mediaquery');
const { calculate } = require(modules ? path.join(modules, 'specificity') : 'specificity');
const cache = new Map();
const widths = [320, 390, 576, 768, 1024, 1440, 1920];

function cssAtWidth(css, width) {
    const key = width + css;
    if (cache.has(key)) return cache.get(key);
    const sheet = postcss.parse(css);
    sheet.walkAtRules('media', rule => {
        if (media.match(rule.params, { type: 'screen', width: width + 'px', height: '900px', 'prefers-reduced-motion': 'no-preference' })) {
            rule.replaceWith(rule.nodes);
        } else rule.remove();
    });
    const result = sheet.toString();
    cache.set(key, result);
    return result;
}

function render(role, url, width) {
    const page = pages.find(page => page.role === role && page.url === url);
    assert.ok(page, role + ' ' + url);
    const dom = new JSDOM(fs.readFileSync(path.join(directory, page.file), 'utf8'), { virtualConsole: new VirtualConsole() });
    const doc = dom.window.document;
    const css = [...doc.querySelectorAll('link[rel="stylesheet"], style')].map(element => {
        if (element.tagName === 'STYLE') return element.textContent;
        const url = new URL(element.href, 'http://localhost');
        if (url.pathname.startsWith('/css/') || url.pathname === '/vendor/bootstrap/css/bootstrap.min.css') return fs.readFileSync(path.join(root, 'public', url.pathname), 'utf8');
        if (url.href.includes('bootstrap@5.3.3/dist/css/bootstrap.min.css')) {
            return fs.readFileSync(modules ? path.join(modules, 'bootstrap/dist/css/bootstrap.css') : require.resolve('bootstrap/dist/css/bootstrap.css'), 'utf8');
        }
        return '';
    }).join('\n');
    doc.querySelectorAll('style, link[rel="stylesheet"]').forEach(element => element.remove());
    const style = doc.createElement('style');
    style.textContent = cssAtWidth(css, width);
    doc.head.appendChild(style);
    const rules = postcss.parse(style.textContent);
    return { dom, doc, style: selector => {
        const element = doc.querySelector(selector);
        assert.ok(element, role + ' ' + url + ' missing ' + selector);
        const winners = new Map();
        let order = 0;
        rules.walkRules(rule => {
            if (rule.parent.type === 'atrule') return;
            for (const candidate of rule.selectors) {
                let matches = false;
                try { matches = element.matches(candidate); } catch {}
                if (!matches) continue;
                const { A, B, C } = calculate(candidate);
                rule.walkDecls(declaration => {
                    const score = [declaration.important ? 1 : 0, A, B, C, order++];
                    const previous = winners.get(declaration.prop);
                    if (!previous || score.some((value, index) => value !== previous.score[index] && score.slice(0, index).every((item, i) => item === previous.score[i]) && value > previous.score[index])) {
                        winners.set(declaration.prop, { score, value: declaration.value });
                    }
                });
            }
        });
        const computed = dom.window.getComputedStyle(element);
        return new Proxy(computed, { get(target, property) {
            const name = String(property).replace(/[A-Z]/g, letter => '-' + letter.toLowerCase());
            return winners.get(name)?.value ?? target[property];
        } });
    } };
}

test('public and dosen navigation switches correctly at each viewport breakpoint', () => {
    for (const role of ['guest', 'dosen']) {
        for (const width of widths) {
            const { dom, style } = render(role, '/', width);
            try {
                if (width < 1400) {
                    assert.equal(style('#navbarNav').display, 'none', role + ' ' + width);
                    assert.equal(style('.sc-navbar__menu').display, 'grid');
                    assert.equal(style('.sc-navbar__menu').gridTemplateColumns, width < 576 ? 'repeat(2, minmax(0, 1fr))' : 'repeat(3, minmax(0, 1fr))');
                } else {
                    assert.equal(style('.sc-navbar > .container').flexWrap, 'nowrap');
                    assert.equal(style('.sc-navbar__mobile-actions').display, 'none');
                }
            } finally { dom.window.close(); }
        }
    }
});

test('dosen content tabs and tables adapt without clipping titles or actions', () => {
    for (const width of widths) {
        const { dom, style } = render('dosen', '/dosen/publikasi', width);
        try {
            assert.equal(style('.dsn-table td').display, width < 992 ? 'block' : 'table-cell');
            if (width < 576) {
                assert.equal(style('.dsn-tabs').display, 'grid');
                assert.equal(style('.dsn-tabs').gridTemplateColumns, 'repeat(2, minmax(0, 1fr))');
            } else if (width < 992) {
                assert.equal(style('.dsn-tabs').display, 'grid');
                assert.equal(style('.dsn-tabs').gridTemplateColumns, 'repeat(3, minmax(0, 1fr))');
            }
            if (width < 992) assert.equal(style('.dsn-table td').overflowWrap, 'anywhere');
        } finally { dom.window.close(); }
    }
});

test('AHP tables preserve columns inside a horizontally scrollable container', () => {
    for (const width of widths) {
        const { dom, style } = render('admin', '/admin/dss/bobot', width);
        try {
            assert.equal(style('.table-responsive').overflowX, 'auto');
            assert.equal(style('[data-scroll-table]').minWidth, '640px');
            assert.equal(style('.pasangan-select').minWidth, '340px');
        } finally { dom.window.close(); }
    }
});

test('long publication titles do not force short statuses or detail buttons to wrap', () => {
    for (const width of widths) {
        const { dom, doc, style } = render('ketua', '/ketua/data/publikasi', width);
        try {
            assert.equal(style('tbody .data-table__actions .btn').whiteSpace, 'nowrap');
            assert.equal(style('tbody .data-table__actions .btn').wordBreak, 'normal');
            assert.equal(doc.querySelector('tbody .data-table__compact').classList.contains('text-break'), false);
            if (width >= 768) {
                assert.equal(style('tbody .data-table__compact').whiteSpace, 'nowrap');
                assert.equal(style('tbody .data-table__actions').whiteSpace, 'nowrap');
            }
        } finally { dom.window.close(); }
    }
});

test('table badges preserve words and action groups can wrap with long records', () => {
    const cases = [
        ['admin', '/admin/teams', 'td .badge'],
        ['admin', '/admin/hki', 'td .badge'],
        ['content_creator', '/creator/programs', 'td .badge'],
        ['dosen', '/dosen/publikasi', '.dsn-pill'],
        ['dosen', '/dosen/hki', '.dsn-pill'],
        ['dosen', '/dosen/aktivitas', '.dsn-pill'],
    ];
    for (const [role, url, selector] of cases) {
        for (const width of [320, 768, 1024, 1920]) {
            const { dom, style } = render(role, url, width);
            try {
                assert.equal(style(selector).overflowWrap, 'normal', role + ' ' + url + ' ' + width);
                assert.equal(style(selector).wordBreak, 'normal');
            } finally { dom.window.close(); }
        }
    }
    const { dom, style } = render('admin', '/admin/dosen-accounts', 320);
    try {
        assert.equal(style('.action-buttons').flexWrap, 'wrap');
        assert.equal(style('.action-buttons > a').flexShrink, '0');
        assert.equal(style('.action-buttons .btn').whiteSpace, 'nowrap');
    } finally { dom.window.close(); }
});

test('long validation messages remain inside authentication and profile forms', () => {
    for (const [role, url, selector] of [
        ['guest', '/registrasi?audit=long-form', '.auth-error'],
        ['guest', '/lupa-password?audit=long-form', '.auth-error'],
        ['dosen', '/registrasi/perbaikan?audit=long-form', '.auth-error'],
        ['content_creator', '/registrasi/perbaikan?audit=long-form', '.auth-error'],
        ['dosen', '/profil-dosen?audit=long-form', '.field-error'],
        ['admin', '/admin/publications/create?audit=long-form', '.invalid-feedback'],
    ]) {
        for (const width of [320, 768, 1920]) {
            const { dom, doc, style } = render(role, url, width);
            try {
                assert.ok(doc.querySelector(selector).textContent.includes('IdentitasPenelitiKotaCerdas'));
                assert.equal(style(selector).overflowWrap, 'anywhere', role + ' ' + url + ' ' + width);
                assert.equal(style(selector).minWidth, '0');
                assert.equal(style(selector).maxWidth, '100%');
            } finally { dom.window.close(); }
        }
    }
});

test('long article and biography content can shrink inside their grids', () => {
    for (const [role, url, selector] of [
        ['guest', 'http://localhost/publications/1', '.sc-pub__main'],
        ['guest', '/biografi-user/1', '.sc-list__item > div'],
        ['dosen', '/profil-dosen?audit=long-form', '.sc-bio-hero__grid > div:last-child'],
    ]) {
        for (const width of [320, 768, 1440]) {
            const { dom, style } = render(role, url, width);
            try {
                assert.equal(style(selector).minWidth, '0');
                assert.equal(style(selector).overflowWrap, 'anywhere');
            } finally { dom.window.close(); }
        }
    }
});

test('panel headings retain space before content and keep compact card headers aligned', () => {
    for (const width of [320, 768, 1440]) {
        for (const [role, url, selector, margin] of [
            ['admin', '/beranda-admin', '.card-title', '16px'],
            ['ketua', '/ketua/dss', '.card-title', '16px'],
            ['content_creator', '/beranda-creator', '.card-title', '0'],
        ]) {
            const { dom, style } = render(role, url, width);
            try {
                assert.equal(style(selector).marginBottom, margin, role + ' ' + width);
            } finally { dom.window.close(); }
        }
    }
});

test('settings profile and theme controls can shrink and wrap on small screens', () => {
    for (const role of ['admin', 'content_creator']) {
        for (const width of widths) {
            const { dom, style } = render(role, '/' + (role === 'admin' ? 'admin' : 'creator') + '/settings', width);
            try {
                assert.equal(style('.adm-profile-card > div:last-child').minWidth, '0');
                assert.equal(style('.adm-profile-card > div:last-child').overflowWrap, 'anywhere');
                assert.equal(style('.adm-dm-toggle__left').minWidth, '0');
                if (width < 576) {
                    assert.equal(style('.adm-dm-toggle').flexWrap, 'wrap');
                    assert.equal(style('.adm-info-list li').flexDirection, 'column');
                    assert.equal(style('.adm-settings-section').paddingLeft, '16px');
                }
            } finally { dom.window.close(); }
        }
    }
});

test('public cards and filters collapse to a single column on phone widths', () => {
    for (const [url, selector] of [['/program-user', '.prog-list__grid'], ['/project-user', '.proj-list__grid'], ['/about-user', '.about-pillars__grid'], ['/mitra-user', '.sc-partners-grid'], ['/aktivitas', '.activity-public__grid']]) {
        for (const width of [320, 390]) {
            const { dom, style } = render('guest', url, width);
            try {
                assert.match(style(selector).gridTemplateColumns, /^(1fr|minmax\(0, 1fr\))$/, url + ' ' + width);
            } finally { dom.window.close(); }
        }
    }
});
