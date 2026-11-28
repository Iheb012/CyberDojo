import './stimulus_bootstrap.js';

document.addEventListener('turbo:load', () => {
    const toggle = document.querySelector('.cd-nav-toggle');
    const menu = document.getElementById('cd-menu');
    if (toggle && menu) {
        toggle.addEventListener('click', () => {
            const open = menu.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }
});
