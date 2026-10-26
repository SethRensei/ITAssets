import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['body', 'row', 'sort', 'more'];
    static values = { rows: Array, limit: { type: Number, default: 5 }, max: { type: Number, default: 10 } };

    connect() {
        this.expanded = false;
        this.render();
    }

    toggle() {
        this.expanded = !this.expanded;
        this.render();
    }

    render() {
        const key = this.hasSortTarget && this.sortTarget.value === 'total' ? 'total' : 'extra';
        const size = this.expanded ? this.maxValue : this.limitValue;
        const rows = [...this.rowsValue].sort((a, b) => b[key] - a[key]).slice(0, size);
        const nf = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });

        this.bodyTarget.replaceChildren(...rows.map((r, i) => this.buildRow(r, i + 1, nf)));
        this.moreTarget.textContent = this.expanded ? `Voir le top ${this.limitValue}` : `Voir les ${this.maxValue}`;
    }

    buildRow(r, rank, nf) {
        const tr = this.rowTarget.content.firstElementChild.cloneNode(true);
        const set = (field, value) => { tr.querySelector(`[data-f="${field}"]`).textContent = value; };
        const share = r.total > 0 ? Math.round((r.extra / r.total) * 100) : 0;

        set('rank', rank);
        set('phone', r.phone);
        set('offer', r.offer ?? '');
        set('user', r.user);
        set('department', r.department);
        set('supplier', r.supplier);
        set('extra', nf.format(r.extra));
        set('share', share);
        set('total', nf.format(r.total));

        tr.querySelector('[data-f="dot"]').style.background = r.color;
        tr.querySelector('[data-f="bar"]').style.width = `${share}%`;

        const delta = tr.querySelector('[data-f="delta"]');
        if (r.delta === null) {
            delta.textContent = '—';
        } else if (r.delta === 0) {
            delta.textContent = '= 0 %';
        } else {
            delta.textContent = `${r.delta > 0 ? '▲' : '▼'} ${Math.abs(Math.round(r.delta))} %`;
            delta.classList.add(r.delta > 0 ? 'text-red-600' : 'text-green-600');
        }

        return tr;
    }
}