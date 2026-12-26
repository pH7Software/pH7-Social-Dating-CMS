import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { runInNewContext } from 'node:vm';

const script = readFileSync('templates/system/modules/pwa/themes/base/js/sw-register.js', 'utf8');

function page(readyState = 'complete', hasButton = true) {
    const window = new EventTarget();
    const document = new EventTarget();
    const button = new EventTarget();
    const container = { hidden: true, querySelector: () => button };
    document.readyState = readyState;
    document.getElementById = () => hasButton && document.readyState !== 'loading' ? container : null;
    runInNewContext(script, { window, document, navigator: {}, CustomEvent, console });
    return { window, document, container, button };
}

function offer(window, prompt) {
    const event = new Event('beforeinstallprompt', { cancelable: true });
    event.prompt = prompt;
    event.userChoice = Promise.resolve({ outcome: 'dismissed' });
    window.dispatchEvent(event);
    assert.ok(event.defaultPrevented);
}

test('An early offer waits for a click and can only be used once', async () => {
    const { window, document, button, container } = page('loading');
    let prompts = 0;
    offer(window, () => ++prompts);
    document.readyState = 'interactive';
    document.dispatchEvent(new Event('DOMContentLoaded'));
    assert.equal(container.hidden, false);
    assert.equal(prompts, 0);
    button.dispatchEvent(new Event('click'));
    button.dispatchEvent(new Event('click'));
    assert.equal(prompts, 1);
    assert.equal(container.hidden, true);
    assert.equal(await window.pH7Pwa.promptInstall(), null);
});

test('Installation from the browser clears a pending offer', () => {
    const { window, container } = page();
    assert.equal(container.hidden, true);
    offer(window, () => assert.fail('Unexpected prompt'));
    assert.equal(container.hidden, false);
    window.dispatchEvent(new Event('appinstalled'));
    assert.equal(container.hidden, true);
    assert.equal(window.pH7Pwa.isInstallable(), false);
});

test('Custom themes can still request a prompt without the footer button', async () => {
    const { window, document } = page('complete', false);
    let installable = false;
    document.addEventListener('ph7:pwa-installable', () => { installable = true; });
    offer(window, () => {});
    assert.ok(installable);
    assert.equal((await window.pH7Pwa.promptInstall()).outcome, 'dismissed');
    assert.equal(await window.pH7Pwa.promptInstall(), null);
});
