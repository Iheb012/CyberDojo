import { Controller } from '@hotwired/stimulus';

/** La CTF est terminée : prévient la fenêtre du jeu, qui affiche « Time is Up » puis se ferme. */
export default class extends Controller {
    connect() {
        this.element.dispatchEvent(new CustomEvent('ctf:timeup', { bubbles: true }));
    }
}
