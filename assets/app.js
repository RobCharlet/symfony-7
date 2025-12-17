import './stimulus_bootstrap.js';
/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */
import * as Turbo from '@hotwired/turbo';
import canvasConfetti from 'canvas-confetti';

/*
document.body.addEventListener('click', () => {
    canvasConfetti();
})
*/

import './styles/app.css';

// Debug Turbo Frame clicks
document.addEventListener('turbo:click', (event) => {
    console.log('Turbo click intercepted:', event.detail);
});

document.addEventListener('turbo:before-fetch-request', (event) => {
    console.log('Turbo fetch request:', event.detail.url.href);
});
