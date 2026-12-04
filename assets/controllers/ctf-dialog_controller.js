import { Controller } from '@hotwired/stimulus';

/** Boîtes de dialogue natives <dialog> : ouverture par id, fermeture au clic sur le fond. */
export default class extends Controller {
    static values = { auto: String };

    connect() {
        if (this.autoValue) this.show(this.autoValue);
    }

    open(event) {
        this.show(event.params.id);
    }

    close(event) {
        event.target.closest('dialog')?.close();
    }

    backdrop(event) {
        if (event.target === event.currentTarget) event.currentTarget.close();
    }

    show(id) {
        const dialog = this.element.querySelector(`#${CSS.escape(id)}`);
        if (dialog && !dialog.open) dialog.showModal();
    }
}
