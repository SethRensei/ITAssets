/**
 * Boot script for Symfony + Turbo pages.
 *
 *   <html data-enicore-api="https://enicore.enicongo.intranet/api">
 *   <select data-enicore-select="users">     -> typeahead select fed by POST /users/search
 *   <select data-enicore-select="org-units"> -> select fed by GET /orgunits/lookup
 *   <span data-username="ENINET\EXT2068">    -> replaced by the full name
 *   <span data-org-code="SEIT">              -> replaced by the org unit name
 *
 * Runs on first load, after every Turbo navigation, inside Turbo frames (modals)
 * and after Turbo Streams are rendered.
 */
import {
    createEniCoreClient,
    orgUnitSelectOptions,
    setSelectByValues,
    userSelectOptions,
} from "./enicore-client.js";

const baseUrl = document.documentElement.dataset.enicoreApi;
const client = baseUrl ? createEniCoreClient({ baseUrl }) : null;
if (!client) console.warn('[EniCore] <html data-enicore-api="..."> is missing: boot skipped.');

function initSelects(scope) {
    scope.querySelectorAll("select[data-enicore-select]").forEach((el) => {
        if (el.dataset.enicoreReady) return;

        // The bundled UI library exposes its manager as window.uiKit and stores
        // each select instance on the original <select> as _uiSelect.
        window.uiKit?.init(scope);
        const select = el._uiSelect;
        if (!select || typeof select.configure !== "function") {
            console.warn("[EniCore] The UI select instance was not initialized.");
            return;
        }

        const users = el.dataset.enicoreSelect === "users";
        // Values stored in the database and rendered by Symfony as the selected <option>
        const stored = [...el.selectedOptions].map((o) => o.value).filter(Boolean);

        select.configure(
            users
                ? {
                      ...userSelectOptions(client),
                      emptyText: "Aucun utilisateur trouvé",
                      errorText: "Impossible de charger les utilisateurs",
                  }
                : orgUnitSelectOptions(client),
        );
        el.dataset.enicoreReady = "1";

        // Show the NAME of the stored value (silently: no change event, no side effect)
        setSelectByValues(
            select,
            stored,
            users ? client.users.labels : client.orgUnits.labels,
        );
    });
}

function boot(scope = document) {
    if (!client) return;
    initSelects(scope);
    client.resolveTexts(scope);
}

document.addEventListener("turbo:load", () => boot(document));
document.addEventListener("turbo:frame-load", (event) => boot(event.target));
document.addEventListener("turbo:before-stream-render", (event) => {
    const render = event.detail.render;
    event.detail.render = async (stream) => {
        await render(stream);
        boot(document);
    };
});

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => boot(document));
} else {
    boot(document);
}
