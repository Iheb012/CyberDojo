import { Controller } from '@hotwired/stimulus';

/**
 * Soumission des flags CTF. Les textes serveur sont insérés avec textContent
 * (jamais innerHTML) afin d'éviter toute injection depuis une épreuve.
 */
export default class extends Controller {
    static values = {
        base: String,
        csrf: String,
    };

    static targets = ['global'];

    async submit(event) {
        const id = event.params.id;
        const row = this.element.querySelector(`[data-challenge-row="${id}"]`);
        if (!row) return;

        const input = row.querySelector('input[type="text"]');
        const localMessage = row.querySelector('.ctf-js-message');
        const message = localMessage || (this.hasGlobalTarget ? this.globalTarget : null);
        const button = event.currentTarget;
        const flag = input ? input.value.trim() : '';

        if (!flag) {
            this.write(message, 'Saisissez un flag.', 'ctf-ko');
            return;
        }

        button.disabled = true;
        this.write(message, 'Vérification…', '');

        try {
            const response = await fetch(`${this.baseValue}/${id}/flag`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': this.csrfValue,
                },
                body: JSON.stringify({ flag }),
            });
            const data = await response.json();

            if (!response.ok) {
                this.write(message, data.error || 'Erreur du serveur.', 'ctf-ko');
                return;
            }

            if (data.correct) {
                this.write(message, data.message || 'Flag correct !', 'ctf-ok');
                if (input) input.value = '';
                const status = document.createElement('div');
                status.className = 'cd-status-ok';
                status.textContent = '✓ Résolu';
                row.appendChild(status);
                if (button) button.remove();
                if (input) input.remove();

                if (data.ctfTerminee) {
                    this.write(
                        this.hasGlobalTarget ? this.globalTarget : message,
                        `Mission terminée ! Certificat ${data.certificat}.`,
                        'ctf-ok',
                    );
                    setTimeout(() => window.location.reload(), 1200);
                }
            } else {
                this.write(message, data.message || 'Mauvais flag.', 'ctf-ko');
            }
        } catch (error) {
            this.write(message, 'Impossible de contacter le serveur.', 'ctf-ko');
        } finally {
            if (button && button.isConnected) button.disabled = false;
        }
    }

    write(node, text, modifier) {
        if (!node) return;
        node.textContent = text;
        node.className = `ctf-js-message ${modifier || ''}`.trim();
    }
}
