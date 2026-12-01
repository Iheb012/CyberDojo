import { Controller } from '@hotwired/stimulus';

/** Affiche les points de la catégorie cochée (lus dans data-points de chaque choix). */
export default class extends Controller {
    static targets = ['sortie'];

    connect() {
        this.maj();
    }

    maj() {
        const choisi = this.element.querySelector('input[type=radio]:checked');
        this.sortieTarget.textContent = `${choisi?.dataset.points ?? 50} pts`;
    }
}
