import { Controller } from '@hotwired/stimulus';

/**
 * Terminal CTF : la touche E quitte le terminal (retour au jeu), sauf pendant une saisie
 * ou quand une boîte de dialogue est ouverte.
 */
export default class extends Controller {
    static values = { exitUrl: String };

    connect() {
        this.onKey = (event) => {
            if (event.key.toLowerCase() !== 'e' || event.ctrlKey || event.metaKey || event.altKey) return;
            if (/^(INPUT|TEXTAREA|SELECT)$/.test(event.target.tagName) || document.querySelector('dialog[open]')) return;
            window.location.assign(this.exitUrlValue);
        };
        document.addEventListener('keydown', this.onKey);
    }

    disconnect() {
        document.removeEventListener('keydown', this.onKey);
    }
}
