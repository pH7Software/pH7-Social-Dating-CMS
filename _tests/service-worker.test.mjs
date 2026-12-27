import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { runInNewContext } from 'node:vm';

const worker = readFileSync(new URL('../service-worker.js', import.meta.url), 'utf8');
const origin = 'https://community.example';
const navigation = { method: 'GET', mode: 'navigate', url: origin + '/members/' };
const photo = { method: 'GET', destination: 'image', url: origin + '/photo.jpg' };

function dispatch(request, { caches, fetch, preloadResponse } = {}) {
    const listeners = {};
    const pending = [];
    let response;
    const self = { addEventListener: (name, handler) => listeners[name] = handler };
    runInNewContext(worker, { self, caches, fetch, location: { origin }, URL, Response });
    listeners.fetch({
        request,
        preloadResponse,
        respondWith: result => response = result,
        waitUntil: task => pending.push(task)
    });

    return { response, pending };
}

const unavailable = async () => {
    throw new TypeError('Unavailable');
};

test('a form submission stays with the browser even when the site is offline', () => {
    const { response } = dispatch({ ...navigation, method: 'POST' }, { fetch: unavailable });
    assert.equal(response, undefined);
});

test('a preloaded page needs no second request', async () => {
    const page = new Response('Members');
    const { response } = dispatch(navigation, { preloadResponse: Promise.resolve(page) });
    assert.equal(await response, page);
});

test('a failed navigation shows the cached site instructions', async () => {
    const page = new Response('Offline instructions');
    const { response } = dispatch(navigation, { fetch: unavailable, caches: { match: async () => page } });
    assert.equal(await response, page);
});

test('a phone without cache access can still display an offline retry page', async () => {
    const { response } = dispatch(navigation, { fetch: unavailable, caches: { match: unavailable } });
    const page = await response;
    assert.equal(page.status, 503);
    assert.match(await page.text(), /Retry/);
});

const manifest = { method: 'GET', destination: 'manifest', url: origin + '/pwa/main/manifest' };

test('a published design replaces the old app identity, including for the next offline visit', async () => {
    const saved = new Map([[manifest, new Response('{"name":"Old community"}')]]);
    const caches = {
        match: async request => saved.get(request),
        open: async () => ({ put: async (request, response) => saved.set(request, response) })
    };
    const design = { name: 'Sunday walks', theme_color: '#38125d', icons: [{ src: '/new.png' }] };
    const { response, pending } = dispatch(manifest, { caches, fetch: async () => Response.json(design) });
    assert.deepEqual(await (await response).json(), design);
    await Promise.all(pending);

    const offline = dispatch(manifest, { caches, fetch: unavailable });
    assert.deepEqual(await (await offline.response).json(), design);
});

test('an offline manifest request without a cached copy keeps the network failure', async () => {
    const caches = { match: async () => undefined };
    const { response } = dispatch(manifest, { caches, fetch: unavailable });
    await assert.rejects(response, TypeError);
});

test('a full cache does not hide a newly published manifest', async () => {
    const previous = new Response('Previous design');
    const caches = { match: async () => previous, open: async () => ({ put: unavailable }) };
    const current = new Response('New design');
    const { response, pending } = dispatch(manifest, { caches, fetch: async () => current });
    assert.equal(await response, current);
    await Promise.all(pending);
});

test('a missing manifest stays missing even when an old copy exists', async () => {
    const caches = { match: async () => new Response('Previous design') };
    const missing = new Response(null, { status: 404 });
    const failed = dispatch(manifest, { caches, fetch: async () => missing });
    assert.equal(await failed.response, missing);
    assert.equal(failed.pending.length, 0);
});

test('a cached image is still available offline', async () => {
    const image = new Response('Cached photo');
    const { response } = dispatch(photo, { fetch: unavailable, caches: { match: async () => image } });
    assert.equal(await response, image);
});

test('a failed cache read leaves the network available', async () => {
    const image = new Response('Photo');
    const { response } = dispatch(photo, { fetch: async () => image, caches: { match: unavailable, open: unavailable } });
    assert.equal(await response, image);
});

test('a full cache cannot hide a downloaded photo', async () => {
    const image = new Response('Photo');
    const caches = { match: async () => undefined, open: async () => ({ put: unavailable }) };
    const { response, pending } = dispatch(photo, { fetch: async () => image, caches });
    assert.equal(await response, image);
    await Promise.all(pending);
});

test('a new image is saved for offline use without consuming the original response', async () => {
    const saved = new Map();
    const cache = {
        put: async (request, response) => saved.set(request, response),
        keys: async () => [...saved.keys()]
    };
    const caches = { match: async request => saved.get(request), open: async () => cache };
    const { response, pending } = dispatch(photo, { fetch: async () => new Response('Photo'), caches });
    assert.equal(await (await response).text(), 'Photo');
    await Promise.all(pending);
    assert.equal(await saved.get(photo).text(), 'Photo');
});

test('third-party images and background API requests stay outside the asset cache', () => {
    assert.equal(dispatch({ ...photo, url: 'https://other.example/photo.jpg' }).response, undefined);
    assert.equal(dispatch({ ...photo, destination: '' }).response, undefined);
});
