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
});
