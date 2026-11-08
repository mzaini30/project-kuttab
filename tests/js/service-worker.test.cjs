const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function worker() {
    const handlers = {};
    const stores = new Map([
        ['erapot-page-v1', new Map([['https://school.test/m/', { private: true }]])],
        ['another-app', new Map()],
    ]);
    let online = true;
    const key = (r) => typeof r === 'string' ? new URL(r, 'https://school.test').href : r.url;
    const caches = {
        keys: async () => [...stores.keys()],
        delete: async (name) => stores.delete(name),
        open: async (name) => {
            if (!stores.has(name)) stores.set(name, new Map());
            return {
                addAll: async () => {},
                put: async (r, value) => stores.get(name).set(key(r), value),
            };
        },
        match: async (r) => {
            if (key(r).endsWith('/offline.html')) return { offline: true };
            for (const store of stores.values()) if (store.has(key(r))) return store.get(key(r));
        },
    };
    vm.runInNewContext(fs.readFileSync('public/sw.js', 'utf8'), {
        URL, caches,
        self: {
            location: { origin: 'https://school.test' },
            clients: { claim: async () => {} },
            addEventListener: (name, fn) => { handlers[name] = fn; },
        },
        fetch: async () => {
            if (!online) throw new Error('offline');
            return { ok: true, private: true, clone() { return this; } };
        },
    });
    return {
        stores,
        offline() { online = false; },
        async activate() {
            let done;
            handlers.activate({ waitUntil: (p) => { done = p; } });
            await done;
        },
        async request(path, mode = 'navigate') {
            let response;
            handlers.fetch({
                request: { url: `https://school.test${path}`, method: 'GET', mode },
                respondWith: (p) => { response = p; },
            });
            const result = await response;
            await new Promise((resolve) => setImmediate(resolve));
            return result;
        },
    };
}

test('upgrade removes private caches without deleting unrelated application caches', async () => {
    const sw = worker();
    await sw.activate();
    assert.equal(sw.stores.has('erapot-page-v1'), false);
    assert.equal(sw.stores.has('another-app'), true);
});

test('private navigation after logout/offline returns only the offline shell', async () => {
    const sw = worker();
    await sw.activate();
    await sw.request('/m/');
    sw.offline();
    assert.equal((await sw.request('/m/')).offline, true);
    for (const cache of sw.stores.values()) assert.equal(cache.has('https://school.test/m/'), false);
});

test('signed photos and storage images never enter the static asset cache', async () => {
    const sw = worker();
    await sw.activate();
    assert.equal(await sw.request('/storage/attendances/private.jpg', 'cors'), undefined);
    assert.equal(await sw.request('/attachments/attendances/1?signature=secret', 'cors'), undefined);
});
