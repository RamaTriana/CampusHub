(() => {
    const page = document.querySelector('.logout-page');

    if (!page) return;

    const reduceMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    ).matches;

    if (reduceMotion) return;

    document.querySelectorAll('.logout-brand, .logout-cancel').forEach(link => {
        link.addEventListener('click', event => {
            if (
                event.defaultPrevented ||
                event.button !== 0 ||
                event.metaKey ||
                event.ctrlKey ||
                event.shiftKey ||
                event.altKey ||
                link.target === '_blank'
            ) {
                return;
            }

            const destination = new URL(link.href, window.location.href);

            if (destination.origin !== window.location.origin) return;

            event.preventDefault();
            page.classList.add('is-leaving');

            window.setTimeout(() => {
                window.location.assign(destination.href);
            }, 220);
        });
    });
})();
