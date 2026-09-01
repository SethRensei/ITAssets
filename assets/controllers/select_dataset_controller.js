import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    connect() {
        this.sync();
    }

    sync() {
        const selected = this.element.selectedOptions?.[0];
        if (!selected) return;

        this.apply(selected.dataset);
    }

    change(event) {
        const dataset =
            event.detail?.dataset || event.target.selectedOptions?.[0]?.dataset;

        this.apply(dataset);
    }

    apply(dataset) {
        if (!dataset) return;

        const pairs = this.getPairs();
        if (pairs.length === 0) return;

        for (const { property, targetSelector } of pairs) {
            this.applyOne(dataset, property, targetSelector);
        }
    }

    // 🔁 Construit la liste [{ property, targetSelector }, ...]
    // en supportant l'ancienne syntaxe (une seule paire) ET la nouvelle (plusieurs)
    getPairs() {
        const {
            selectDatasetProperties,
            selectDatasetTargets,
            selectDatasetProperty,
            selectDatasetTarget,
        } = this.element.dataset;

        // Nouvelle syntaxe multi-valeurs (prioritaire si présente)
        if (selectDatasetProperties && selectDatasetTargets) {
            const properties = selectDatasetProperties
                .split(",")
                .map((s) => s.trim());
            const targets = selectDatasetTargets
                .split(",")
                .map((s) => s.trim());

            return properties
                .map((property, i) => ({
                    property,
                    targetSelector: targets[i],
                }))
                .filter((pair) => pair.property && pair.targetSelector);
        }

        // Ancienne syntaxe (une seule paire), gardée pour compatibilité
        if (selectDatasetProperty && selectDatasetTarget) {
            return [
                {
                    property: selectDatasetProperty,
                    targetSelector: selectDatasetTarget,
                },
            ];
        }

        return [];
    }

    applyOne(dataset, property, targetSelector) {
        const value = dataset[property];
        if (!value) return;

        const target = document.querySelector(targetSelector);
        if (!target) return;

        // ✅ éviter boucle inutile
        if (target.value === value) return;

        const uiSelect = target._uiSelect;

        if (uiSelect) {
            uiSelect.setValue(value);
        } else {
            target.value = value;
        }

        // 🔥 clé du chainage multi-niveau
        target.dispatchEvent(new Event("select:change", { bubbles: true }));
    }
}
