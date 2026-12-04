import { Controller } from '@hotwired/stimulus';

/** Copie le texte de la cible « source » dans le presse-papiers. */
export default class extends Controller {
    static targets = ['source'];

    async copier(event) {
        const bouton = event.currentTarget;
        try {
            await navigator.clipboard.writeText(this.sourceTarget.textContent.trim());
            bouton.textContent = 'Copié ✓';
        } catch {
            window.getSelection().selectAllChildren(this.sourceTarget);
            bouton.textContent = 'Sélectionné : Ctrl+C';
        }
    }
}
