import { Controller } from '@hotwired/stimulus';

/** Compte à rebours avant le début de la CTF ; à zéro, la fenêtre recharge le poste (événement ctf:start). */
export default class extends Controller {
    static targets = ['compte'];
    static values = { secondes: Number };

    connect() {
        this.fin = Date.now() + this.secondesValue * 1000;
        this.tick();
        this.timer = setInterval(() => this.tick(), 1000);
    }

    disconnect() {
        clearInterval(this.timer);
    }

    tick() {
        const s = Math.max(0, Math.ceil((this.fin - Date.now()) / 1000));
        const p = (n) => String(n).padStart(2, '0');
        const jours = Math.floor(s / 86400);
        const reste = s % 86400;
        this.compteTarget.textContent = `${jours > 0 ? `${jours}j ` : ''}${p(Math.floor(reste / 3600))}:${p(Math.floor((reste % 3600) / 60))}:${p(s % 60)}`;
        if (s === 0) {
            clearInterval(this.timer);
            this.element.dispatchEvent(new CustomEvent('ctf:start', { bubbles: true }));
        }
    }
}
