/**
 * Registers /sw.js and surfaces updates without ever reloading by itself.
 *
 *   window.addEventListener('mahwi:update-ready', () => { show "Update available" });
 *   window.mahwiApplyUpdate();   // call when the user taps "Update"
 *
 * The reload happens only after the user applies the update, so a cashier is
 * never interrupted mid-sale. Pending offline records live in IndexedDB and
 * are unaffected by service worker updates.
 */
export function registerServiceWorker() {
    if (!('serviceWorker' in navigator)) return;

    let reloading = false;

    window.addEventListener('load', async () => {
        let registration;
        try {
            registration = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
        } catch (error) {
            console.warn('[MahWi] Service worker registration failed', error);
            return;
        }

        const announce = () => {
            window.mahwiApplyUpdate = () => registration.waiting?.postMessage({ type: 'SKIP_WAITING' });
            window.dispatchEvent(new CustomEvent('mahwi:update-ready'));
        };

        if (registration.waiting && navigator.serviceWorker.controller) announce();

        registration.addEventListener('updatefound', () => {
            const worker = registration.installing;
            worker?.addEventListener('statechange', () => {
                if (worker.state === 'installed' && navigator.serviceWorker.controller) announce();
            });
        });

        navigator.serviceWorker.addEventListener('controllerchange', () => {
            if (reloading) return;
            reloading = true;
            window.location.reload();
        });

        // Look for a new version hourly while the app stays open.
        setInterval(() => registration.update().catch(() => {}), 60 * 60 * 1000);
    });
}

/** Call from the logout flow so no cached data survives the session. */
export function clearOfflineCaches() {
    navigator.serviceWorker?.controller?.postMessage({ type: 'CLEAR_CACHES' });
}
