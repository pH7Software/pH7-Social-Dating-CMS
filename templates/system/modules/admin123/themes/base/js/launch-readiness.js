document.addEventListener('DOMContentLoaded', function () {
    const panel = document.querySelector('[data-launch-readiness]');
    if (!panel) {
        return;
    }

    panel.querySelectorAll('input[type="checkbox"]').forEach(function (check) {
        const key = 'ph7-launch:' + panel.dataset.launchReadiness + ':' + check.value;
        try {
            check.checked = localStorage.getItem(key) === 'done';
        } catch {
            // The check remains usable when the browser blocks storage.
        }

        check.addEventListener('change', function () {
            try {
                if (check.checked) {
                    localStorage.setItem(key, 'done');
                } else {
                    localStorage.removeItem(key);
                }
            } catch {
                // The checklist still works for the current page session.
            }
        });
    });

    const copy = panel.querySelector('#launch-copy-signup');
    if (copy && navigator.clipboard?.writeText) {
        const field = panel.querySelector('#launch-signup-url');
        const status = panel.querySelector('#launch-signup-status');
        copy.classList.remove('hidden');
        copy.querySelector('button').addEventListener('click', async function () {
            status.textContent = '';
            try {
                await navigator.clipboard.writeText(field.value);
                status.textContent = status.dataset.copied;
            } catch {
                field.focus();
                field.select();
                status.textContent = status.dataset.copyFailed;
            }
        });
    }
});
