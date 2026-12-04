import { Controller } from '@hotwired/stimulus';

/**
 * Graphique en toile (spider chart) : avancement de l'équipe dans chaque catégorie de la CTF.
 * Vide au départ ; chaque défi résolu fait monter sa catégorie (0 à 100 %). Mis à jour sans recharger
 * la page quand l'arène déclenche ctf-arena:progression.
 */
export default class extends Controller {
    static targets = ['svg'];
    static values = { data: Array };

    connect() {
        this.valeurs = this.dataValue.map((d) => d.pct);
        this.dessiner(this.valeurs);
    }

    disconnect() {
        cancelAnimationFrame(this.frame);
    }

    maj(event) {
        const cible = event.detail?.progression;
        if (!Array.isArray(cible) || cible.length !== this.dataValue.length) return;
        this.dataValue = cible;
        const depart = this.valeurs;
        const fin = cible.map((d) => d.pct);
        const debut = performance.now();
        const pas = (now) => {
            const t = Math.min(1, (now - debut) / 700);
            const e = 1 - (1 - t) ** 3;
            this.valeurs = fin.map((v, i) => depart[i] + (v - depart[i]) * e);
            this.dessiner(this.valeurs);
            if (t < 1) this.frame = requestAnimationFrame(pas);
        };
        cancelAnimationFrame(this.frame);
        this.frame = requestAnimationFrame(pas);
    }

    dessiner(valeurs) {
        const ns = 'http://www.w3.org/2000/svg';
        const cx = 120;
        const cy = 100;
        const R = 56;
        const n = this.dataValue.length;
        const angle = (i) => (-90 + (360 / n) * i) * (Math.PI / 180);
        const pt = (i, r) => [cx + r * Math.cos(angle(i)), cy + r * Math.sin(angle(i))];
        const poly = (r) => Array.from({ length: n }, (_, i) => pt(i, r).map((v) => v.toFixed(1)).join(',')).join(' ');
        const el = (tag, attrs, text) => {
            const node = document.createElementNS(ns, tag);
            for (const [k, v] of Object.entries(attrs)) node.setAttribute(k, v);
            if (text !== undefined) node.textContent = text;
            return node;
        };

        const g = el('g', {});
        for (const f of [0.25, 0.5, 0.75, 1]) {
            g.append(el('polygon', { points: poly(R * f), fill: 'none', stroke: '#2fd45a', 'stroke-opacity': f === 1 ? '.75' : '.3' }));
        }
        for (let i = 0; i < n; i++) {
            const [x, y] = pt(i, R);
            g.append(el('line', { x1: cx, y1: cy, x2: x.toFixed(1), y2: y.toFixed(1), stroke: '#2fd45a', 'stroke-opacity': '.3' }));
        }
        const sommets = valeurs.map((v, i) => pt(i, (R * v) / 100));
        g.append(el('polygon', {
            points: sommets.map((p) => p.map((c) => c.toFixed(1)).join(',')).join(' '),
            fill: 'rgba(88,242,141,.28)', stroke: '#58f28d', 'stroke-width': '2', 'stroke-linejoin': 'round',
        }));
        sommets.forEach(([x, y], i) => {
            if (valeurs[i] > 0.5) g.append(el('circle', { cx: x.toFixed(1), cy: y.toFixed(1), r: '3.5', fill: '#c7ffd8' }));
        });
        this.dataValue.forEach((d, i) => {
            const [x, y] = pt(i, R + 14);
            const ancre = Math.abs(x - cx) < 4 ? 'middle' : x > cx ? 'start' : 'end';
            const dy = y > cy + 4 ? 8 : y < cy - 4 ? -2 : 4;
            const t = el('text', { x: x.toFixed(1), y: (y + dy).toFixed(1), 'text-anchor': ancre, fill: d.total ? '#c7ffd8' : '#6f7a8f', 'font-family': 'monospace', 'font-size': '10' });
            t.append(el('tspan', {}, d.label.toUpperCase()));
            t.append(el('tspan', { x: x.toFixed(1), dy: '11', fill: '#58f28d' }, d.total ? `${d.resolus}/${d.total}` : '—'));
            g.append(t);
        });
        this.svgTarget.replaceChildren(g);
    }
}
