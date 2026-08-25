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

        const property = this.element.dataset.selectDatasetProperty;
        const targetSelector = this.element.dataset.selectDatasetTarget;

        if (!property || !targetSelector) return;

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