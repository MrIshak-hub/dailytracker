// Small progressive enhancements. Every page works without JavaScript.

// Daily board: filter activity cards by state.
document.querySelectorAll('[data-filter-group]').forEach((group) => {
    const cards = document.querySelectorAll('[data-state]');
    const empty = document.querySelector('[data-filter-empty]');
    const active = ['bg-white', 'shadow-sm', 'text-slate-900'];

    group.addEventListener('click', (event) => {
        const button = event.target.closest('[data-filter]');
        if (!button) return;

        group.querySelectorAll('[data-filter]').forEach((b) => {
            b.classList.remove(...active);
            b.classList.add('text-slate-600');
        });
        button.classList.add(...active);
        button.classList.remove('text-slate-600');

        const filter = button.dataset.filter;
        let visible = 0;
        cards.forEach((card) => {
            const show = filter === 'all' || card.dataset.state === filter;
            card.classList.toggle('is-hidden', !show);
            if (show) visible++;
        });
        empty?.classList.toggle('hidden', visible > 0);
    });
});

// Keyboard shortcuts: [ and ] move between days.
document.addEventListener('keydown', (event) => {
    if (event.target.closest('input, textarea, select') || event.metaKey || event.ctrlKey) return;
    const link = event.key === '[' ? document.querySelector('[data-prev]') : event.key === ']' ? document.querySelector('[data-next]') : null;
    if (link) window.location.href = link.href;
});

// Auto-grow remark boxes as the user types.
document.querySelectorAll('[data-autogrow]').forEach((el) => {
    const grow = () => { el.style.height = 'auto'; el.style.height = `${el.scrollHeight + 2}px`; };
    el.addEventListener('input', grow);
});

// Prevent double submission of forms.
document.addEventListener('submit', (event) => {
    if (event.target.method.toLowerCase() !== 'post') return;
    const button = event.target.querySelector('button:not([type="button"])');
    if (button) setTimeout(() => { button.disabled = true; }, 0);
});

// Fade out the flash message after a few seconds.
const flash = document.querySelector('[data-flash]');
if (flash) setTimeout(() => flash.remove(), 6000);
