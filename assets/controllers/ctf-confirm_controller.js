import { Controller } from '@hotwired/stimulus';

/** Demande une confirmation avant d'envoyer un formulaire sensible. */
export default class extends Controller {
    static values = { message: String };

    ask(event) {
        if (!window.confirm(this.messageValue)) event.preventDefault();
    }
}
