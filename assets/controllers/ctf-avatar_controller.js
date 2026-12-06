import { Controller } from '@hotwired/stimulus';

/** Profil : l'import d'une photo remplace l'aperçu ; choisir un préréglage vide le champ fichier. */
export default class extends Controller {
    connect() {
        this.file = this.element.querySelector('input[type=file]');
        this.element.addEventListener('change', (event) => {
            if (event.target.type === 'radio' && this.file) this.file.value = '';
        });
    }
}
