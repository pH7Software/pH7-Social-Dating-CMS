(function () {
    function initializeMarketplaceDiscovery() {
        const panel = document.querySelector('[data-marketplace-discovery]');
        if (!panel) {
            return;
        }

        const key = 'ph7-marketplace-discovery:' + panel.dataset.marketplaceDiscovery;
        try {
            if (localStorage.getItem(key) === 'dismissed') {
                return;
            }
            // Verify persistence is available before displaying an optional invitation.
            localStorage.setItem(key, 'available');
        } catch {
            return;
        }

        panel.classList.remove('hidden');
        panel.querySelector('[data-dismiss-marketplace-discovery]').addEventListener('click', function () {
            panel.classList.add('hidden');
            try {
                localStorage.setItem(key, 'dismissed');
            } catch {
                // Dismissal still works for the current page.
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeMarketplaceDiscovery);
    } else {
        initializeMarketplaceDiscovery();
    }
})();
