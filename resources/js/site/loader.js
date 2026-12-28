/* Ends the page loader (components/site/loader.blade.php) once the banner is there. */
const root = document.documentElement;
const isLoading = () => root.classList.contains('is-loading');

/**
 * Resolves when the loader goes away, just before the page is first drawn:
 * true normally, false if the loader had already given up before this script ran.
 */
export const pageShown = new Promise((resolve) => {
    if (!isLoading()) {
        resolve(false);
        return;
    }
    // Watches the class because the 10-second limit in the Blade file removes it too.
    const observer = new MutationObserver(() => {
        if (isLoading()) return;
        observer.disconnect();
        resolve(true);
    });
    observer.observe(root, { attributeFilter: ['class'] });
});

if (isLoading()) {
    const banner = document.querySelector('[data-banner]');
    const finish = () => root.classList.remove('is-loading', 'is-held');

    if (!banner || banner.complete) {
        finish();
    } else {
        banner.addEventListener('load', finish, { once: true });
        banner.addEventListener('error', finish, { once: true });
    }
}
