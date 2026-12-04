import { Controller } from '@hotwired/stimulus';

/**
 * Terminal CTF : la touche E (ou Échap) quitte le terminal, sauf pendant une saisie ou quand
 * une boîte de dialogue est ouverte. Hors jeu : retour à l'accueil. Dans le jeu (page affichée
 * dans une iframe du même site) : on prévient la fenêtre parente, qui ferme la fenêtre.
 */
export default class extends Controller {
    static values = { exitUrl: String };
    static targets = ['exit'];

    connect() {
        this.embedded = window.parent !== window;
        document.documentElement.classList.toggle('ctf-embedded', this.embedded);
        this.onKey = (event) => {
            if (event.ctrlKey || event.metaKey || event.altKey) return;
            const key = event.key.toLowerCase();
            if (key !== 'e' && key !== 'escape') return;
            if (/^(INPUT|TEXTAREA|SELECT)$/.test(event.target.tagName) || document.querySelector('dialog[open]')) return;
            this.quitter();
        };
        document.addEventListener('keydown', this.onKey);
        if (this.embedded) {
            this.exitTargets.forEach((link) => link.addEventListener('click', this.onClick = (event) => {
                event.preventDefault();
                this.quitter();
            }));
        }
    }

    disconnect() {
        document.removeEventListener('keydown', this.onKey);
    }

    quitter() {
        if (this.embedded) {
            window.parent.postMessage({ source: 'ctf-terminal', type: 'exit' }, window.location.origin);
            return;
        }
        window.location.assign(this.exitUrlValue);
    }
}
