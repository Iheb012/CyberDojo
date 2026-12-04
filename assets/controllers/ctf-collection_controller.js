import { Controller } from '@hotwired/stimulus';

/**
 * Collection Symfony dynamique : ajoute des défis à partir du prototype et les renumérote.
 * Le serveur reste maître : tout est revalidé à l'envoi.
 */
export default class extends Controller {
    static targets = ['liste', 'item', 'numero', 'ajout'];
    static values = { index: Number, max: { type: Number, default: 12 } };

    connect() {
        this.numeroter();
    }

    ajouter() {
        if (this.itemTargets.length >= this.maxValue) return;
        const html = this.listeTarget.dataset.prototype.replace(/__name__/g, this.indexValue++);
        this.listeTarget.insertAdjacentHTML('beforeend', html);
    }

    retirer(event) {
        if (this.itemTargets.length <= 1) return; // une mission contient au moins un défi
        event.currentTarget.closest('[data-ctf-collection-target="item"]').remove();
    }

    itemTargetConnected() {
        this.numeroter();
    }

    itemTargetDisconnected() {
        this.numeroter();
    }

    numeroter() {
        this.numeroTargets.forEach((el, i) => { el.textContent = `Défi #${i + 1}`; });
        if (this.hasAjoutTarget) this.ajoutTarget.disabled = this.itemTargets.length >= this.maxValue;
    }
}
