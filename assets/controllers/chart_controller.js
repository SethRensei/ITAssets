import { Controller } from '@hotwired/stimulus';
import Chart from 'chart.js/auto';

//const PALETTE = ['#f59e0b', '#3b82f6', '#10b981', '#ef4444', '#8b5cf6', '#14b8a6', '#f97316', '#64748b'];
const PALETTE = ['#2a78d6', '#1baf7a', '#6250d6', '#e87ba4', '#14b8a6', '#64748b', '#0ea5e9', '#8b5cf6'];
const DEFAULTS = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            display: true,
            position: "bottom",
            align: "start", // 'end' pour la mettre en bas à droite
            labels: {
                usePointStyle: true,
                pointStyle: "rectRounded",
                boxWidth: 8,
                boxHeight: 8,
                padding: 14,
                font: { size: 12 } },
        },
    },
};

const isObject = (v) => v && typeof v === "object" && !Array.isArray(v);

    function deepMerge(base, extra) {
        const out = { ...base };
        for (const [key, value] of Object.entries(extra ?? {})) {
            out[key] =
                isObject(value) && isObject(out[key])
                    ? deepMerge(out[key], value)
                    : value;
        }
        return out;
    }


// Écrit le total de chaque barre empilée au-dessus d'elle
// const stackTotals = {
//     id: 'stackTotals',
//     afterDatasetsDraw(chart, _args, opts) {
//         if (!opts?.enabled) return;

//         const { ctx } = chart;
//         const nf = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

//         ctx.save();
//         ctx.font = '600 11px sans-serif';
//         ctx.fillStyle = getComputedStyle(chart.canvas).color; // suit le mode clair ou sombre
//         ctx.textAlign = 'center';
//         ctx.textBaseline = 'bottom';

//         chart.data.labels.forEach((_label, i) => {
//             let total = 0;
//             let tip = null;
//             let x = null;

//             chart.data.datasets.forEach((ds, di) => {
//                 if (!chart.isDatasetVisible(di)) return;
//                 const bar = chart.getDatasetMeta(di).data[i];
//                 if (!bar) return;

//                 x = bar.x;
//                 const value = Number(ds.data[i]) || 0;
//                 if (value > 0) {
//                     total += value;
//                     tip = tip === null ? bar.y : Math.min(tip, bar.y);
//                 }
//             });

//             if (total > 0 && tip !== null) {
//                 ctx.fillText(nf.format(total / opts.divisor), x, tip - 4);
//             }
//         });

//         ctx.restore();
//     },
// };
/**  Écrit le total de chaque pile au-dessus d'elle (une pile par opérateur quand les barres sont groupées).
* Ne s'active que sur demande et uniquement pour les graphiques en barres. 
 */
const stackTotals = {
    id: 'stackTotals',
    afterDatasetsDraw(chart, _args, opts) {
        if (!opts?.enabled || chart.config.type !== 'bar') return;

        const { ctx } = chart;
        const stacks = [...new Set(chart.data.datasets.map((ds) => ds.stack ?? 'default'))];
        const grouped = stacks.length > 1;
        const decimals = grouped ? 1 : 2;   // barres plus étroites : une décimale pour que les totaux ne se chevauchent pas
        const nf = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });

        ctx.save();
        ctx.font = `600 ${grouped ? 10 : 11}px sans-serif`;
        ctx.fillStyle = getComputedStyle(chart.canvas).color || '#374151'; // suit le mode clair ou sombre
        ctx.textAlign = 'center';
        ctx.textBaseline = 'bottom';

        chart.data.labels.forEach((_label, i) => {
            stacks.forEach((stack) => {
                let total = 0;
                let top = null;
                let x = null;

                chart.data.datasets.forEach((ds, di) => {
                    if ((ds.stack ?? 'default') !== stack || !chart.isDatasetVisible(di)) return;

                    const bar = chart.getDatasetMeta(di).data[i];
                    const value = Number(ds.data[i]) || 0;
                    if (!bar || value <= 0) return;

                    x = bar.x;
                    total += value;
                    top = top === null ? bar.y : Math.min(top, bar.y);
                });

                if (total > 0 && top !== null) {
                    ctx.fillText(nf.format(total / opts.divisor), x, top - 4);
                }
            });
        });

        ctx.restore();
    },
};
    Chart.register(stackTotals);

    export default class extends Controller {
        static values = {
            type: String,
            labels: Array,
            datasets: Array,
            options: Object,
            links: Array,                                   // une URL par barre : le clic ouvre la liste
            currency: String,                               // ex. "FCFA" : montants réels en infobulle
            totals: Boolean,                                // total au-dessus des barres empilées
            unit: { type: Number, default: 1000000 },       // axe en millions
     };

    // connect() {
    //     const options = deepMerge(DEFAULTS, this.optionsValue);
    //     const valueAxis = options.indexAxis === 'y' ? 'x' : 'y';

    //     if (this.hasCurrencyValue) {
    //         this.applyCurrency(options, valueAxis);
    //     }
    //     if (this.totalsValue) {
    //         options.plugins.stackTotals = { enabled: true, divisor: this.unitValue };
    //         options.layout = deepMerge({ padding: { top: 18 } }, options.layout);
    //     }
    //     if (this.linksValue.length) {
    //         this.applyLinks(options);
    //     }

    //     const datasets = this.datasetsValue.map((ds, i) => {
    //         if (ds.backgroundColor) return ds;
    //         // Anneau : une couleur par part. Autres types : une couleur par série.
    //         return { ...ds, backgroundColor: this.typeValue === 'doughnut' ? PALETTE : PALETTE[i % PALETTE.length] };
    //     });

    //     this.chart = new Chart(this.element.querySelector('canvas'), {
    //         type: this.typeValue,
    //         data: { labels: this.labelsValue, datasets },
    //         options,
    //     });
    // }

     connect() {
        try {
            this.init();
        } catch (error) {
            // Un graphique en erreur ne doit jamais empêcher les autres de s'afficher
            console.error(`[chart] ${this.typeValue} « ${this.labelsValue.slice(0, 3).join(', ')}… » : ${error.message}`, error);
        }
    }

    init() {
        const canvas = this.element.querySelector('canvas');
        if (!canvas) throw new Error('canvas introuvable');

        const type = this.typeValue;
        const isBar = type === 'bar';
        const options = deepMerge(DEFAULTS, this.optionsValue ?? {});
        const valueAxis = options.indexAxis === 'y' ? 'x' : 'y';

        if (isBar && this.hasCurrencyValue) {
            this.applyCurrency(options, valueAxis);
        }
        if (isBar && this.hasTotalsValue && this.totalsValue) {
            options.plugins ??= {};
            options.plugins.stackTotals = { enabled: true, divisor: this.unitValue };
            options.layout = deepMerge({ padding: { top: 18 } }, options.layout ?? {});
        }
        if (this.hasLinksValue && this.linksValue.length) {
            this.applyLinks(options);
        }

        const datasets = this.datasetsValue.map((ds, i) => {
            if (ds.backgroundColor) return ds;
            // Anneau : une couleur par part. Autres types : une couleur par série.
            return { ...ds, backgroundColor: type === 'doughnut' ? PALETTE : PALETTE[i % PALETTE.length] };
        });

        console.log({
    type,
    labels: this.labelsValue,
    datasets: this.datasetsValue,
    options
});
        this.chart = new Chart(canvas, { type, data: { labels: this.labelsValue, datasets }, options });
    }

    applyCurrency(options, valueAxis) {
        const currency = this.currencyValue;
        const unit = this.unitValue;
        const full = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 0,});
        const short = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 1,});
        const amount = (ctx) => Number(ctx.parsed[valueAxis]) || 0;

        options.scales = options.scales ?? {};
        options.scales[valueAxis] = options.scales[valueAxis] ?? {};
        options.scales[valueAxis].ticks = {
            ...(options.scales[valueAxis].ticks ?? {}),
            callback: (value) => short.format(value / unit),
        };

        // options.plugins.tooltip = {
        //     ...(options.plugins.tooltip ?? {}),
        //     mode: 'index',
        //     intersect: false,
        //     filter: (item) => amount(item) > 0,
        //     callbacks: {
        //         label: (ctx) => `${ctx.dataset.label} : ${full.format(amount(ctx))} ${currency}`,
        //         footer: (items) => items.length > 1
        //             ? `Total : ${full.format(items.reduce((sum, item) => sum + amount(item), 0))} ${currency}`
        //             : '',
        //     },
        // };
    // ========== L’infobulle d’un mois détaille maintenant chaque opérateur, puis le total du mois :
        options.plugins.tooltip = {
            ...(options.plugins.tooltip ?? {}),
            mode: "index",
            intersect: false,
            filter: (item) => amount(item) > 0,
            callbacks: {
                label: (ctx) => `${ctx.dataset.label} : ${full.format(amount(ctx))} ${currency}`,
                footer: (items) => {
                    if (items.length < 2) return "";

                    const byStack = new Map();
                    items.forEach((item) => {
                        const stack = item.dataset.stack ?? "default";
                        byStack.set(
                            stack,
                            (byStack.get(stack) ?? 0) + amount(item),
                        );
                    });

                    const lines = [];
                    if (byStack.size > 1) {
                        byStack.forEach((sum, stack) =>
                            lines.push(
                                `${stack} : ${full.format(sum)} ${currency}`,
                            ),
                        );
                    }
                    lines.push( `Total : ${full.format(items.reduce((sum, item) => sum + amount(item), 0))} ${currency}`, );

                    return lines;
                },
            },
        };
    }

    applyLinks(options) {
        options.onClick = (_event, elements) => {
            const url = elements.length ? this.linksValue[elements[0].index] : null;
            if (!url) return;
            window.Turbo ? window.Turbo.visit(url) : (window.location.href = url);
        };
        options.onHover = (event, elements) => {
            event.native.target.style.cursor = elements.length ? 'pointer' : 'default';
        };
    }
// export default class extends Controller {
//     static values = { type: String, labels: Array, datasets: Array, options: Object };

//     connect() {
//         const type = this.typeValue;
//         const datasets = this.datasetsValue.map((ds, i) => {
//             if (ds.backgroundColor) return ds;
//             // Anneau : une couleur par part. Autres types : une couleur par série.
//             return { ...ds, backgroundColor: type === 'doughnut' ? PALETTE : PALETTE[i % PALETTE.length] };
//         });

//         this.chart = new Chart(this.element.querySelector('canvas'), {
//             type,
//             data: { labels: this.labelsValue, datasets },
//             options: { responsive: true, maintainAspectRatio: false, ...this.optionsValue },
//         });
//     }

    disconnect() {
        this.chart?.destroy(); // indispensable avec Turbo, sinon « Canvas is already in use »
        this.chart = null;
    }
}