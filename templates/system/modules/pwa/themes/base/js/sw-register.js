/*
 * Author:        Pierre-Henry Soria <hello@ph7builder.com>
 * Copyright:     (c) 2018-2019, Pierre-Henry Soria. All Rights Reserved.
 * License:       MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('[$url_root]service-worker.js', {
        scope: '[$url_relative]'
    }).then(function (registration) {
        console.log('Service Worker registered on scope: ' + registration.scope);
    }).catch(function (error) {
        console.log('Service Worker registration has failed: ', error);
    });
}

/*
 * Install-prompt plumbing: the browser's install prompt is captured so themes can
 * offer an "Add to Home Screen" button wherever it fits their design.
 * Usage from any theme/module script:
 *   document.addEventListener('ph7:pwa-installable', function () { ... show your button ... });
 *   pH7Pwa.promptInstall(); // call from the button's click handler
 */
(function () {
    window.pH7Pwa = {
        deferredPrompt: null,

        isInstallable: function () {
            return this.deferredPrompt !== null;
        },

        promptInstall: async function () {
            if (!this.deferredPrompt) {
                return null;
            }

            const promptEvent = this.deferredPrompt;
            this.deferredPrompt = null;

            updateInstallAction();
            await promptEvent.prompt();
            return promptEvent.userChoice;
        }
    };

    function installButton() {
        return document.querySelector('[data-pwa-install] [data-install-button]') ||
            document.querySelector('#pwa-install button');
    }

    function updateInstallAction() {
        const panel = document.querySelector('[data-pwa-install]');
        const footer = document.getElementById('pwa-install');
        const standalone = navigator.standalone || window.matchMedia('(display-mode: standalone)').matches;
        const available = !standalone && window.pH7Pwa.isInstallable();

        if (footer) {
            footer.hidden = !!panel || !available;
        }
        if (panel) {
            const action = panel.querySelector('[data-install-action]');
            const guide = panel.querySelector('[data-install-guide]');
            action.hidden = !available;
            guide.hidden = standalone || navigator.standalone !== false || available;
            panel.hidden = action.hidden && guide.hidden;
        }
    }

    function bindInstallAction() {
        const button = installButton();
        if (button) {
            button.addEventListener('click', function () {
                window.pH7Pwa.promptInstall().catch(function () {
                    // A consumed prompt cannot be retried until the browser offers a new one.
                    updateInstallAction();
                });
            });
            updateInstallAction();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindInstallAction);
    } else {
        bindInstallAction();
    }

    window.addEventListener('beforeinstallprompt', function (event) {
        // Keep the browser's own install UI on pages without an alternative.
        if (installButton()) {
            event.preventDefault();
        }
        window.pH7Pwa.deferredPrompt = event;
        updateInstallAction();
        document.dispatchEvent(new CustomEvent('ph7:pwa-installable'));
    });

    window.addEventListener('appinstalled', function () {
        window.pH7Pwa.deferredPrompt = null;
        updateInstallAction();
        document.dispatchEvent(new CustomEvent('ph7:pwa-installed'));
    });
})();
