import { Controller } from '@hotwired/stimulus';

/**
 * Arène : onglets, filtre par catégorie, sélection d'un défi, progression (graphique en toile), compte à rebours
 * et soumission de flag via l'API (jeton CSRF dans l'en-tête X-CSRF-Token).
 */
export default class extends Controller {
    static targets = ['tab', 'panneau', 'filtre', 'groupe', 'item', 'detail', 'compte', 'points', 'nbflags', 'barre', 'etat'];
    static values = { csrf: String, remaining: Number, total: Number, count: Number };

    connect() {
        if (this.remainingValue >= 0) {
            this.fin = Date.now() + this.remainingValue * 1000;
            this.tick();
            this.timer = setInterval(() => this.tick(), 1000);
        }
    }

    disconnect() {
        clearInterval(this.timer);
    }

    onglet(event) {
        const nom = event.currentTarget.dataset.name;
        this.tabTargets.forEach((t) => t.classList.toggle('on', t.dataset.name === nom && t.classList.contains('tab')));
        this.panneauTargets.forEach((p) => { p.hidden = p.dataset.name !== nom; });
    }

    filtrer(event) {
        const cat = event.currentTarget.dataset.cat;
        this.filtreTargets.forEach((f) => f.classList.toggle('on', f === event.currentTarget));
        [...this.itemTargets, ...this.groupeTargets].forEach((el) => { el.hidden = cat !== 'all' && el.dataset.cat !== cat; });
    }

    choisir(event) {
        const id = event.currentTarget.dataset.defi;
        this.itemTargets.forEach((i) => i.classList.toggle('on', i.dataset.defi === id));
        this.detailTargets.forEach((d) => { d.hidden = d.dataset.defi !== id; });
    }

    async soumettre(event) {
        event.preventDefault();
        const form = event.currentTarget;
        const id = form.closest('[data-defi]').dataset.defi;
        const msg = this.element.querySelector(`[data-msg-for="${id}"]`);
        const flag = new FormData(form).get('flag')?.toString().trim();
        if (!flag) return this.message(msg, 'Saisissez un flag.', false);

        const bouton = form.querySelector('button');
        bouton.disabled = true;
        try {
            const reponse = await fetch(form.dataset.url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': this.csrfValue },
                body: JSON.stringify({ flag }),
            });
            const data = await reponse.json();
            if (!reponse.ok) {
                this.message(msg, data.error ?? 'Erreur.', false);
                bouton.disabled = false;
                return;
            }
            this.message(msg, data.correct ? `${data.message} +${data.points} pts` : data.message, data.correct);
            if (data.correct) this.valider(id, form, data);
            else bouton.disabled = false;
        } catch {
            this.message(msg, 'Réseau indisponible, réessayez.', false);
            bouton.disabled = false;
        }
    }

    valider(id, form, data) {
        form.querySelector('input').disabled = true;
        form.querySelector('button').textContent = 'FLAG VALIDÉ ✓';
        this.itemTargets.find((i) => i.dataset.defi === id)?.classList.add('done');
        this.element.querySelectorAll(`[data-solves-for="${id}"]`).forEach((s) => { s.textContent = data.resolutions; });
        this.pointsTarget.textContent = data.total;
        const resolus = this.itemTargets.filter((i) => i.classList.contains('done')).length;
        this.nbflagsTarget.textContent = resolus;
        this.barreTarget.style.width = `${Math.round((resolus / this.countValue) * 100)}%`;
        this.etatTarget.textContent = data.termine ? 'TERMINÉE' : 'EN COURSE';
        if (data.progression) this.dispatch('progression', { detail: { progression: data.progression } });
        if (data.termine) {
            this.element.querySelectorAll('form.flagin').forEach((f) => f.querySelectorAll('input,button').forEach((el) => { el.disabled = true; }));
        }
    }

    message(el, texte, ok) {
        el.textContent = texte;
        el.className = `flagmsg ${ok ? 'ok' : 'ko'}`;
    }

    tick() {
        const s = Math.max(0, Math.round((this.fin - Date.now()) / 1000));
        const p = (n) => String(n).padStart(2, '0');
        this.compteTarget.textContent = `${p(Math.floor(s / 3600))}:${p(Math.floor((s % 3600) / 60))}:${p(s % 60)}`;
        if (s === 0) this.tempsEcoule();
    }

    /** La CTF est terminée : plus de soumission, et la fenêtre du jeu affiche « Time is Up » puis se ferme. */
    tempsEcoule() {
        clearInterval(this.timer);
        this.element.querySelectorAll('form.flagin').forEach((f) => f.querySelectorAll('input,button').forEach((el) => { el.disabled = true; }));
        this.element.dispatchEvent(new CustomEvent('ctf:timeup', { bubbles: true }));
    }
}
