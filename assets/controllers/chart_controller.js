import { Controller } from '@hotwired/stimulus';
import Chart from 'chart.js/auto';

//const PALETTE = ['#f59e0b', '#3b82f6', '#10b981', '#ef4444', '#8b5cf6', '#14b8a6', '#f97316', '#64748b'];
const PALETTE = ['#2a78d6', '#1baf7a', '#6250d6', '#e87ba4', '#14b8a6', '#64748b', '#0ea5e9', '#8b5cf6'];

export default class extends Controller {
    static values = { type: String, labels: Array, datasets: Array, options: Object };

    connect() {
        const type = this.typeValue;
        const datasets = this.datasetsValue.map((ds, i) => {
            if (ds.backgroundColor) return ds;
            // Anneau : une couleur par part. Autres types : une couleur par série.
            return { ...ds, backgroundColor: type === 'doughnut' ? PALETTE : PALETTE[i % PALETTE.length] };
        });

        this.chart = new Chart(this.element.querySelector('canvas'), {
            type,
            data: { labels: this.labelsValue, datasets },
            options: { responsive: true, maintainAspectRatio: false, ...this.optionsValue },
        });
    }

    disconnect() {
        this.chart?.destroy(); // indispensable avec Turbo, sinon « Canvas is already in use »
    }
}