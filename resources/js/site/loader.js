/* Ends the page loader (components/site/loader.blade.php) once the banner is there. */
const root = document.documentElement;

if (root.classList.contains('is-loading')) {
    const banner = document.querySelector('[data-banner]');
    const finish = () => root.classList.remove('is-loading', 'is-held');

    if (!banner || banner.complete) {
        finish();
    } else {
        banner.addEventListener('load', finish, { once: true });
        banner.addEventListener('error', finish, { once: true });
    }
}
