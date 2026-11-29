const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

function setup() {
    const requests = [];
    const grid = {
        innerHTML: 'initial products', attributes: {}, errors: [],
        setAttribute(key, value) { this.attributes[key] = value; },
        querySelector() { return null; },
        insertAdjacentHTML(_, html) { this.errors.push(html); },
    };
    const pills = ['all', 'dry', 'oily'].map(value => ({
        handler: null, classList: { toggle() {} },
        getAttribute: () => value,
        setAttribute() {},
        addEventListener(_, handler) { this.handler = handler; },
    }));
    vm.runInNewContext(fs.readFileSync(path.resolve(__dirname, '../../wp-content/themes/kleer-theme/assets/js/catalog-filter.js'), 'utf8'), {
        document: {
            getElementById: id => id === 'bento-catalog-grid' ? grid : null,
            querySelectorAll: () => pills,
        },
        window: {
            kleerAjax: { product_count: 100 },
            location: { href: 'http://localhost/', search: '' },
            history: { pushState() {} },
            addEventListener() {},
        },
        URL, URLSearchParams, FormData, AbortController, console,
        fetch: (_, options) => new Promise(resolve => requests.push({ ...options, resolve })),
    });
    return {
        grid, requests,
        click: skin => pills[['all', 'dry', 'oily'].indexOf(skin)].handler(),
        respond: (index, name, ok = true) => requests[index].resolve({
            ok, json: async () => ({ success: ok, data: { products: [{ id: index + 1, name }] } }),
        }),
    };
}
const settle = () => new Promise(setImmediate);

test('a late response cannot replace the latest skin selection', async () => {
    const page = setup();
    page.click('dry');
    page.click('oily');
    assert.equal(page.requests[0].signal.aborted, true);
    page.respond(1, 'Oily skin result');
    await settle();
    page.respond(0, 'Stale dry result');
    await settle();
    assert.match(page.grid.innerHTML, /Oily skin result/);
    assert.doesNotMatch(page.grid.innerHTML, /Stale dry result/);
    assert.equal(page.grid.attributes['aria-busy'], 'false');
});

test('revisiting a loaded filter reuses its result without another request', async () => {
    const page = setup();
    page.click('dry');
    page.respond(0, 'Dry skin result');
    await settle();
    page.click('oily');
    page.respond(1, 'Oily skin result');
    await settle();
    page.click('dry');
    assert.equal(page.requests.length, 2);
    assert.match(page.grid.innerHTML, /Dry skin result/);
});

test('server errors keep existing products and show a retry message', async () => {
    const page = setup();
    page.click('dry');
    page.respond(0, '', false);
    await settle();
    assert.equal(page.grid.innerHTML, 'initial products');
    assert.match(page.grid.errors[0], /role="status"/);
    assert.equal(page.grid.attributes['aria-busy'], 'false');
});
