import './stimulus_bootstrap.js';
<<<<<<< HEAD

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
=======
/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */
import './styles/app.css';

console.log('This log comes from assets/app.js - welcome to AssetMapper! 🎉');
>>>>>>> origin/feature/challange
