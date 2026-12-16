const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const modules = process.env.SMARTCITY_DOM_MODULES;
const { JSDOM, VirtualConsole } = require(modules ? path.join(modules, 'jsdom') : 'jsdom');
const root = path.resolve(__dirname, '../..');
const directory = process.env.SMARTCITY_AUDIT_DIR;
const pages = [...new Map(fs.readFileSync(path.join(directory, 'pages.jsonl'), 'utf8').trim().split(/\r?\n/).map(line => {
    const page = JSON.parse(line);
    return [page.role + page.url, page];
})).values()];
const source = name => fs.readFileSync(path.join(root, 'public/js', name), 'utf8');
const pause = milliseconds => new Promise(resolve => setTimeout(resolve, milliseconds));

async function open(role, url, options = {}) {
    const page = pages.find(page => page.role === role && page.url === url);
    assert.ok(page, role + ' ' + url);
    const errors = [];
    const console = new VirtualConsole();
    console.on('jsdomError', error => {
        if (!error.message.includes('HTMLCanvasElement.prototype.getContext')) errors.push(error.message);
    });
    const dom = new JSDOM(fs.readFileSync(path.join(directory, page.file), 'utf8'), {
        url: new URL(url, 'http://localhost').href,
        runScripts: 'outside-only',
        pretendToBeVisual: true,
        virtualConsole: console
    });
    const w = dom.window;
    if (options.storageUnavailable) {
        Object.defineProperty(w, 'localStorage', { value: {
            getItem() { throw new Error('Storage unavailable'); },
            setItem() { throw new Error('Storage unavailable'); }
        } });
    }
    w.matchMedia = query => ({ matches: /max-width/.test(query), media: query, addEventListener() {}, removeEventListener() {} });
    w.HTMLElement.prototype.scrollIntoView = function () {};
    w.IntersectionObserver = class { observe() {} disconnect() {} };
    w.confirm = () => true;
    w.fetch = async () => ({ ok: true, json: async () => ({ konsisten: true, cr: 0, ambang_cr: 0.1 }) });
    w.scrollTo = () => {};
    w.HTMLFormElement.prototype.submit = function () {};
    w.HTMLFormElement.prototype.requestSubmit = function (button) {
        this.dispatchEvent(new w.SubmitEvent('submit', { bubbles: true, cancelable: true, submitter: button }));
    };
    w.eval(fs.readFileSync(modules ? path.join(modules, 'bootstrap/dist/js/bootstrap.bundle.js') : require.resolve('bootstrap/dist/js/bootstrap.bundle.js'), 'utf8'));
    for (const script of w.document.querySelectorAll('script')) {
        if (script.type === 'application/json') continue;
        if (script.src) {
            const pathname = new URL(script.src).pathname;
            if (pathname.startsWith('/js/')) w.eval(source(path.basename(pathname)));
        } else if (script.textContent.trim()) {
            w.eval(script.textContent);
        }
    }
    await pause(15);
    return { dom, w, doc: w.document, errors };
}


module.exports = { open, pages, pause, root, modules, directory, JSDOM, VirtualConsole };
