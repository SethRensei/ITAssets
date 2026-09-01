import { Controller } from "@hotwired/stimulus";

export default class extends Controller {
    static targets = ["input", "icon"];

    toggle() {
        const isPassword = this.inputTarget.type === "password";
        
        // Basculer le type input
        this.inputTarget.type = isPassword ? "text" : "password";
        
        // Basculer les icônes
        this.updateIcon(isPassword);
    }

    updateIcon(isPassword) {
        if (isPassword) {
            // Afficher l'icône "oeil ouvert"
            this.iconTarget.innerHTML = `
                <i class="fas fa-eye"></i>
            `;
        } else {
            // Afficher l'icône "oeil fermé"
            this.iconTarget.innerHTML = `
                <i class="fas fa-eye-slash"></i>
            `;
        }
    }

    connect() {
        // Initialiser avec l'icône "oeil fermé" au chargement
        this.updateIcon(true);
    }
}
