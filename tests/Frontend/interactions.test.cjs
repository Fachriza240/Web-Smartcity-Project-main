const { test } = require('node:test');
const assert = require('node:assert/strict');
const { open, pages, pause } = require('./helpers.cjs');

function transition(element, eventName, action) {
    return new Promise((resolve, reject) => {
        const timer = setTimeout(() => reject(new Error('Missing Bootstrap event: ' + eventName)), 2000);
        element.addEventListener(eventName, () => {
            clearTimeout(timer);
            resolve();
        }, { once: true });
        action();
    });
}

test('all exported role pages initialize without JavaScript errors', async () => {
    for (const page of pages) {
        const state = await open(page.role, page.url);
        try {
            assert.deepEqual(state.errors, [], page.role + ' ' + page.url);
        } finally {
            state.dom.window.close();
        }
    }
});

test('controls on every exported page open their targets and cancel actions safely', async t => {
    const counts = { pages: 0, disclosures: 0, dropdowns: 0, modals: 0, passwords: 0, canceledForms: 0, invalidForms: 0 };
    for (const page of pages) {
        const { w, doc, errors } = await open(page.role, page.url);
        const context = page.role + ' ' + page.url;
        try {
            counts.pages++;
            for (const button of doc.querySelectorAll('[data-open]')) {
                button.click();
                assert.equal(doc.querySelector(button.dataset.open).hidden, false, context);
                counts.disclosures++;
            }
            for (const button of doc.querySelectorAll('[data-toggle-password]')) {
                const input = doc.getElementById(button.dataset.togglePassword);
                button.click();
                assert.equal(input.type, 'text', context);
                button.click();
                assert.equal(input.type, 'password', context);
                counts.passwords++;
            }
            for (const button of doc.querySelectorAll('[data-bs-toggle="dropdown"]')) {
                button.click();
                assert.equal(button.getAttribute('aria-expanded'), 'true', context);
                button.click();
                assert.equal(button.getAttribute('aria-expanded'), 'false', context);
                counts.dropdowns++;
            }
            for (const button of doc.querySelectorAll('[data-bs-toggle="modal"]')) {
                const modal = doc.querySelector(button.dataset.bsTarget);
                await transition(modal, 'shown.bs.modal', () => button.click());
                assert.equal(modal.classList.contains('show'), true, context);
                await transition(modal, 'hidden.bs.modal', () => modal.querySelector('[data-bs-dismiss="modal"]').click());
                assert.equal(modal.classList.contains('show'), false, context);
                counts.modals++;
            }
            w.confirm = () => false;
            for (const form of doc.querySelectorAll('form[data-confirm]')) {
                const event = new w.SubmitEvent('submit', { bubbles: true, cancelable: true });
                form.dispatchEvent(event);
                assert.equal(event.defaultPrevented, true, context);
                counts.canceledForms++;
            }
            for (const form of doc.querySelectorAll('form[data-validate]')) {
                const input = [...form.querySelectorAll('[data-rules]')].find(input => /(^|\|)required(\||$)/.test(input.dataset.rules) && !input.disabled && !input.closest('[hidden],.hidden') && !['radio', 'checkbox', 'file'].includes(input.type));
                if (!input) continue;
                input.value = '';
                const button = form.querySelector('[type="submit"]');
                const event = new w.SubmitEvent('submit', { bubbles: true, cancelable: true, submitter: button });
                form.dispatchEvent(event);
                assert.equal(event.defaultPrevented, true, context);
                assert.equal(input.getAttribute('aria-invalid'), 'true', context);
                counts.invalidForms++;
            }
            assert.deepEqual(errors, [], context);
        } finally { w.close(); }
    }
    t.diagnostic(JSON.stringify(counts));
});

test('public and dosen menus open and close with Escape', async () => {
    for (const role of ['guest', 'dosen']) {
        const state = await open(role, '/');
        const { w, doc } = state;
        try {
            const button = doc.querySelector('.navbar-toggler');
            button.click();
            await pause(15);
            assert.equal(button.getAttribute('aria-expanded'), 'true');
            assert.equal(doc.querySelector('#navbarNav').classList.contains('show'), true);
            doc.dispatchEvent(new w.KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
            await pause(15);
            assert.equal(button.getAttribute('aria-expanded'), 'false');
            assert.equal(doc.activeElement, button);
        } finally { w.close(); }
    }
});

test('admin creator and ketua sidebar buttons and backdrop work', async () => {
    for (const [role, url] of [['admin', '/beranda-admin'], ['content_creator', '/beranda-creator'], ['ketua', '/ketua/dashboard']]) {
        const { w, doc } = await open(role, url);
        try {
            const toggle = doc.querySelector('#sidebarToggle');
            const close = doc.querySelector('#sidebarClose');
            const backdrop = doc.querySelector('#admBackdrop');
            toggle.click();
            assert.equal(backdrop.hidden, false);
            assert.equal(doc.body.classList.contains('adm-no-scroll'), true);
            close.click();
            assert.equal(backdrop.hidden, true);
            assert.equal(doc.activeElement, toggle);
            toggle.click();
            backdrop.click();
            assert.equal(toggle.getAttribute('aria-expanded'), 'false');
        } finally { w.close(); }
    }
});

test('team tabs switch the selected panel with click and keyboard', async () => {
    const { w, doc } = await open('guest', '/team-user');
    try {
        const buttons = [...doc.querySelectorAll('[data-tab-target]')];
        for (const button of buttons) {
            button.click();
            assert.equal(button.getAttribute('aria-selected'), 'true');
            assert.equal(doc.getElementById(button.dataset.tabTarget).hidden, false);
            assert.equal(buttons.filter(item => item.getAttribute('aria-selected') === 'true').length, 1);
        }
        buttons.at(-1).dispatchEvent(new w.KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true }));
        assert.equal(doc.activeElement, buttons[0]);
    } finally { w.close(); }
});

test('registration role and password visibility controls work', async () => {
    const { w, doc } = await open('guest', '/registrasi');
    try {
        doc.querySelector('[data-role="content_creator"] input').click();
        assert.equal(doc.querySelector('#roleHidden').value, 'content_creator');
        assert.ok([...doc.querySelectorAll('[data-dosen-only]')].every(item => item.classList.contains('hidden')));
        doc.querySelector('[data-role="dosen"] input').click();
        assert.equal(doc.querySelector('#roleHidden').value, 'dosen');
        for (const button of doc.querySelectorAll('[data-toggle-password]')) {
            const input = doc.getElementById(button.dataset.togglePassword);
            button.click();
            assert.equal(input.type, 'text');
            button.click();
            assert.equal(input.type, 'password');
        }
    } finally { w.close(); }
});

test('profile disclosure shows edit fields', async () => {
    const { w, doc } = await open('dosen', '/profil-dosen');
    try {
        const button = doc.querySelector('[data-open]');
        const target = doc.querySelector(button.dataset.open);
        assert.equal(target.hidden, true);
        button.click();
        assert.equal(target.hidden, false);
        assert.equal(button.hidden, true);
    } finally { w.close(); }
});

test('settings and dosen theme buttons persist their state', async () => {
    for (const role of ['admin', 'content_creator']) {
        const { w, doc } = await open(role, '/' + (role === 'admin' ? 'admin' : 'creator') + '/settings');
        try {
            doc.querySelector('#quickDarkToggle').click();
            assert.equal(doc.documentElement.getAttribute('data-theme'), 'dark');
            const accent = doc.querySelector('[data-accent="#7c3aed"]');
            accent.click();
            assert.equal(w.localStorage.getItem('adm-accent'), '#7c3aed');
            assert.equal(doc.documentElement.style.getPropertyValue('--adm-primary'), '#7c3aed');
        } finally { w.close(); }
    }
    const { w, doc } = await open('dosen', '/');
    try {
        doc.querySelector('[data-dosen-theme-toggle]').click();
        assert.equal(w.localStorage.getItem('dsn-theme'), 'dark');
        assert.ok([...doc.querySelectorAll('[data-dosen-theme-toggle]')].every(button => button.getAttribute('aria-pressed') === 'true'));
    } finally { w.close(); }
});

test('admin and creator theme toggles still work when browser storage is unavailable', async () => {
    for (const [role, url] of [['admin', '/admin/settings'], ['content_creator', '/creator/settings']]) {
        const { w, doc } = await open(role, url, { storageUnavailable: true });
        try {
            const button = doc.querySelector('#quickDarkToggle');
            button.click();
            assert.equal(doc.documentElement.getAttribute('data-theme'), 'dark');
            button.click();
            assert.notEqual(doc.documentElement.getAttribute('data-theme'), 'dark');
        } finally { w.close(); }
    }
});

test('DSS classification limits selections and allows deselection', async () => {
    for (const [role, url] of [['admin', '/admin/publications/create'], ['dosen', '/dosen/aktivitas/create']]) {
        const { w, doc } = await open(role, url);
        try {
            for (const group of doc.querySelectorAll('[data-dss-limit]')) {
                const boxes = [...group.querySelectorAll('input[type="checkbox"]')];
                boxes[0].click();
                boxes[1].click();
                assert.ok(boxes.slice(2).every(box => box.disabled));
                boxes[0].click();
                assert.ok(boxes.every(box => !box.disabled));
            }
        } finally { w.close(); }
    }
});

test('member switches expose the correct publication and HKI fields', async () => {
    for (const resource of ['publications', 'hki']) {
        const { w, doc } = await open('admin', '/admin/' + resource + '/create');
        try {
            for (const radio of doc.querySelectorAll('[data-switch]')) {
                radio.click();
                const form = radio.closest('form');
                for (const panel of form.querySelectorAll('[data-switch-panel]')) {
                    assert.equal(panel.hidden, panel.dataset.switchPanel !== radio.value);
                }
            }
        } finally { w.close(); }
    }
});

test('activity types update subtypes and disable inapplicable fields', async () => {
    for (const [role, url] of [['admin', '/admin/aktivitas-dosen/create'], ['dosen', '/dosen/aktivitas/create']]) {
        const { w, doc } = await open(role, url);
        try {
            const select = doc.querySelector('[name="jenis"]');
            for (const option of select.options) {
                select.value = option.value;
                select.dispatchEvent(new w.Event('change', { bubbles: true }));
                for (const wrap of doc.querySelectorAll('[data-show-for]')) {
                    const visible = wrap.dataset.showFor.split(',').includes(option.value);
                    assert.equal(wrap.hidden, !visible);
                    assert.ok([...wrap.querySelectorAll('input, select, textarea')].every(input => input.disabled === !visible));
                }
            }
        } finally { w.close(); }
    }
});

test('AHP calculate disables inconsistent input and allows consistent input', async () => {
    const { w, doc } = await open('admin', '/admin/dss/bobot');
    try {
        const button = doc.querySelector('#btnHitung');
        assert.equal(button.disabled, false);
        w.fetch = async () => ({ ok: true, json: async () => ({ konsisten: false, cr: 0.5, ambang_cr: 0.1, saran: 'Perbaiki matriks.' }) });
        doc.querySelector('.pasangan-select').dispatchEvent(new w.Event('change', { bubbles: true }));
        await pause(5);
        assert.equal(button.disabled, true);
        assert.ok(doc.querySelector('#ahpFeedback').textContent.includes('Tidak konsisten'));
        const event = new w.SubmitEvent('submit', { bubbles: true, cancelable: true, submitter: button });
        doc.querySelector('#formAhp').dispatchEvent(event);
        assert.equal(event.defaultPrevented, true);
    } finally { w.close(); }
});

test('admin table transformations preserve forms and skip AHP matrices', async () => {
    for (const url of ['/admin/publications', '/admin/dss/bobot']) {
        const { w, doc } = await open('admin', url);
        try {
            for (const table of doc.querySelectorAll('.data-table')) {
                assert.equal(table.classList.contains('is-stackable'), !table.hasAttribute('data-scroll-table'));
                for (const button of table.querySelectorAll('button[type="submit"]')) assert.ok(button.form);
            }
        } finally { w.close(); }
    }
});

test('invalid form submissions are blocked before locking the submit button', async () => {
    for (const [role, url] of [['guest', '/registrasi'], ['guest', '/login'], ['admin', '/admin/dosen-accounts/create'], ['dosen', '/dosen/publikasi/create']]) {
        const { w, doc } = await open(role, url);
        try {
            const form = doc.querySelector('form[data-validate]');
            const button = form.querySelector('[type="submit"]');
            const event = new w.SubmitEvent('submit', { bubbles: true, cancelable: true, submitter: button });
            form.dispatchEvent(event);
            await pause(5);
            assert.equal(event.defaultPrevented, true, url);
            assert.equal(button.disabled, false, url);
            assert.ok(form.querySelector('[aria-invalid="true"]'), url);
        } finally { w.close(); }
    }
});

test('canceling destructive confirmation prevents submission', async () => {
    for (const [role, url] of [['guest', '/'], ['admin', '/beranda-admin'], ['content_creator', '/beranda-creator'], ['dosen', '/beranda-dosen'], ['ketua', '/ketua/dashboard']]) {
        const { w, doc } = await open(role, url);
        try {
            const form = doc.querySelector('form[data-confirm]');
            if (!form) continue;
            w.confirm = () => false;
            const event = new w.SubmitEvent('submit', { bubbles: true, cancelable: true });
            form.dispatchEvent(event);
            assert.equal(event.defaultPrevented, true);
        } finally { w.close(); }
    }
});

test('registration rejection modal opens and cancellation closes it', async () => {
    const { w, doc } = await open('admin', '/admin/validasi-registrasi');
    try {
        const button = doc.querySelector('[data-bs-toggle="modal"]');
        assert.ok(button);
        const modal = doc.querySelector(button.dataset.bsTarget);
        button.click();
        await pause(25);
        assert.ok(modal.classList.contains('show'));
        const form = modal.querySelector('form');
        const submit = form.querySelector('[type="submit"]');
        const event = new w.SubmitEvent('submit', { bubbles: true, cancelable: true, submitter: submit });
        form.dispatchEvent(event);
        assert.equal(event.defaultPrevented, true);
        assert.equal(form.querySelector('textarea').getAttribute('aria-invalid'), 'true');
        modal.querySelector('[data-bs-dismiss="modal"]').click();
        await pause(25);
        assert.equal(modal.classList.contains('show'), false);
    } finally { w.close(); }
});

test('successful validation locks duplicate submissions and restores forms on history return', async () => {
    const { w, doc } = await open('guest', '/login');
    try {
        const form = doc.querySelector('form[data-validate]');
        const button = form.querySelector('[type="submit"]');
        form.querySelector('[name="email"]').value = 'audit@example.com';
        form.querySelector('[name="password"]').value = 'password123';
        const event = new w.SubmitEvent('submit', { bubbles: true, cancelable: true, submitter: button });
        form.dispatchEvent(event);
        assert.equal(event.defaultPrevented, false);
        const duplicate = new w.SubmitEvent('submit', { bubbles: true, cancelable: true, submitter: button });
        form.dispatchEvent(duplicate);
        assert.equal(duplicate.defaultPrevented, true);
        await pause(5);
        assert.equal(button.disabled, true);
        w.dispatchEvent(new w.PageTransitionEvent('pageshow', { persisted: true }));
        assert.equal(button.disabled, false);
        assert.equal(form.dataset.submitting, 'false');
    } finally { w.close(); }
});
