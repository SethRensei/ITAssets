import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["frame"];

    connect() {
        this._onKeydown = this.onKeydown.bind(this);
        document.addEventListener("keydown", this._onKeydown);

        // On observe le contenu du turbo-frame : dès qu'il change, on (dés)affiche le modal
        this.observer = new MutationObserver(() => this.toggle());
        this.observer.observe(this.frameTarget, { childList: true });
    }

    disconnect() {
        this.observer.disconnect();
        document.removeEventListener("keydown", this._onKeydown);
    }

    toggle() {
        const hasContent = this.frameTarget.innerHTML.trim().length > 0;
        hasContent ? this.open() : this.close();
    }

    open() {
        this.element.classList.remove("hidden");
        document.body.classList.add("overflow-hidden");
    }

    close() {
        this.element.classList.add("hidden");
        document.body.classList.remove("overflow-hidden");
        // On vide le frame pour repartir propre au prochain chargement
        if (this.frameTarget.innerHTML.trim().length > 0) {
            this.frameTarget.innerHTML = "";
        }
    }

    // Clic sur le fond noir (overlay) => ferme
    closeBackground(event) {
        if (event.target === event.currentTarget) {
            this.close();
        }
    }

    // Bouton "Annuler" / croix dans le formulaire => dispatché en JS pur
    closeAction() {
        this.close();
    }

    onKeydown(event) {
        if (event.key === "Escape") {
            this.close();
        }
    }
}