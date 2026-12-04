import { Controller } from '@hotwired/stimulus';

/** Les notifications disparaissent seules après quelques secondes. */
export default class extends Controller {
    connect() {
        this.timer = setTimeout(() => this.element.remove(), 5000);
    }

    disconnect() {
        clearTimeout(this.timer);
    }
}
