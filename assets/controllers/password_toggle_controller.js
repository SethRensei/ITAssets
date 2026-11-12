import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["input", "icon"];

    toggle() {
        const isVisible = this.inputTarget.type === "password";
        this.inputTarget.type = isVisible ? "text" : "password";
        this.updateIcon(isVisible);
    }

    updateIcon(isVisible) {
        this.iconTarget.innerHTML = isVisible
            ? '<i class="fas fa-eye"></i>'
            : '<i class="fas fa-eye-slash"></i>';
    }

    connect() {
        this.updateIcon(this.inputTarget.type === "text");
    }
}
