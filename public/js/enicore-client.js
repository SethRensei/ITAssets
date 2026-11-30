/**
 * EniCore API client for browser pages (Twig/PHP pages, static pages, ...).
 *
 * - Every request is sent with credentials (Windows Authentication) => the API must allow
 *   the page origin through CORS (see the CORS policy in the API Program.cs).
 * - Org units are small (~200 rows): the whole directory is loaded once and cached
 *   (memory + sessionStorage). Users are never loaded in bulk: names are resolved by
 *   batch lookup for the usernames displayed on the current page.
 */

const DOMAIN_PREFIX = /^ENINET\\/i;
const LOOKUP_BATCH_SIZE = 500; // server limit for POST /users/lookup
const USER_SEARCH_PAGE_SIZE = 100; // server maximum for paged user search

/** "ENINET\EXT2068" | "eninet\ext2068" | "EXT2068" -> "ext2068" (comparison key) */
export const usernameKey = (username) =>
    String(username ?? "")
        .trim()
        .replace(DOMAIN_PREFIX, "")
        .toLowerCase();

const orgKey = (code) => String(code ?? "").trim().toUpperCase();

export class ApiError extends Error {
    constructor(status, problem) {
        super(problem?.detail || problem?.title || `HTTP ${status}`);
        this.name = "ApiError";
        this.status = status;
        this.problem = problem; // ProblemDetails / ValidationProblemDetails (or null)
    }
}

const orgCostCenter = (org) => {
    const ownCostCenter = org.costCenter ?? org.cost_center;
    if (typeof ownCostCenter === "string" && ownCostCenter.trim()) {
        return ownCostCenter.trim();
    }

    const parents = org.parentList ?? org.parent_list ?? [];
    for (const parent of parents) {
        const costCenter = parent.costCenter ?? parent.cost_center;
        if (typeof costCenter === "string" && costCenter.trim()) {
            return costCenter.trim();
        }
    }

    return "";
};
const orgOtpCenter = (org) => org.otpCenter ?? org.otp_center ?? org.optCenter ?? "";

/** Formats supported: name, code, name-code, costCenter, otpCenter, name-costCenter, name-otpCenter. */
const formatOrgLabel = (org, format = "name") => {
    const name = org.name ?? org.code;
    const code = org.code ?? "";
    const costCenter = orgCostCenter(org);
    const otpCenter = orgOtpCenter(org);

    switch (format) {
        case "name-code":
            return `${name} - ${code}`;
        case "code":
            return code;
        case "costCenter":
        case "cost_center":
            return costCenter;
        case "otpCenter":
        case "otp_center":
            return otpCenter;
        case "name-costCenter":
        case "name-cost_center":
            return costCenter ? `${name} - ${costCenter}` : name;
        case "name-otpCenter":
        case "name-otp_center":
            return otpCenter ? `${name} - ${otpCenter}` : name;
        default:
            return name;
    }
};

const formatUserLabel = (format, name, username) =>
    format === "name-code" ? `${name} - ${username}` : name;

export function createEniCoreClient({
    baseUrl,
    cacheTtlMs = 10 * 60 * 1000,
    storage = globalThis.sessionStorage,
} = {}) {
    if (!baseUrl) throw new Error("createEniCoreClient: baseUrl is required");
    const root = baseUrl.replace(/\/+$/, "");

    /* ── HTTP ────────────────────────────────────────────────── */
    async function request(path, { method = "GET", query, body, signal } = {}) {
        const url = new URL(root + path, globalThis.location?.origin);
        for (const [key, value] of Object.entries(query ?? {})) {
            if (value === undefined || value === null || value === "") continue;
            // searchParams encodes "\" as %5C (needed for "ENINET\user")
            if (Array.isArray(value)) value.forEach((v) => url.searchParams.append(key, v));
            else url.searchParams.set(key, value);
        }

        const response = await fetch(url, {
            method,
            credentials: "include",
            headers: {
                Accept: "application/json",
                ...(body ? { "Content-Type": "application/json" } : {}),
            },
            body: body ? JSON.stringify(body) : undefined,
            signal,
        });

        if (!response.ok) {
            let problem = null;
            try {
                problem = await response.json();
            } catch {
                /* no JSON body */
            }
            throw new ApiError(response.status, problem);
        }
        return response.status === 204 ? null : response.json();
    }

    /* ── Cache (memory + sessionStorage, TTL, de-duplicated in-flight loads) ── */
    const memory = new Map();
    const inflight = new Map();

    function readCache(key) {
        const hit = memory.get(key);
        if (hit && Date.now() - hit.at < cacheTtlMs) return hit.value;
        try {
            const raw = storage?.getItem(`enicore:${key}`);
            if (raw) {
                const entry = JSON.parse(raw);
                if (Date.now() - entry.at < cacheTtlMs) {
                    memory.set(key, entry);
                    return entry.value;
                }
            }
        } catch {
            /* storage unavailable or corrupted: ignore */
        }
        return null;
    }

    function writeCache(key, value) {
        const entry = { at: Date.now(), value };
        memory.set(key, entry);
        try {
            storage?.setItem(`enicore:${key}`, JSON.stringify(entry));
        } catch {
            /* quota or private mode: memory cache is enough */
        }
    }

    function cached(key, loader) {
        const hit = readCache(key);
        if (hit) return Promise.resolve(hit);
        if (inflight.has(key)) return inflight.get(key);
        const promise = loader()
            .then((value) => {
                writeCache(key, value);
                return value;
            })
            .finally(() => inflight.delete(key));
        inflight.set(key, promise);
        return promise;
    }

    /* ── Org units ───────────────────────────────────────────── */
    /** Whole directory including inherited centers and the full parent chain, cached. */
    const orgDirectory = ({ signal } = {}) =>
        cached("orgs:v3", () => request("/orgunits/lookup", { signal }));

    /** Select options: value = org code, label = "NAME - CODE". */
    async function orgOptions({ activeOnly = true, labelFormat = "name-code", signal } = {}) {
        const all = await orgDirectory({ signal });
        return all
            .filter((o) => !activeOnly || o.status)
            .map((o) => ({
                value: o.code,
                label: formatOrgLabel(o, labelFormat),
                data: o,
                dataset: {
                    costCenter: orgCostCenter(o),
                    otpCenter: orgOtpCenter(o),
                },
            }));
    }

    /** Map keyed by normalized org code -> full lookup record, including center fields. */
    async function orgDetails(codes, { signal } = {}) {
        const wanted = new Set(codes.filter(Boolean).map(orgKey));
        const details = new Map();
        for (const org of await orgDirectory({ signal })) {
            const key = orgKey(org.code);
            if (wanted.has(key)) details.set(key, org);
        }
        return details;
    }

    /** code -> name (Map, keys are upper-cased codes). Unknown codes are absent. */
    async function orgNames(codes, { signal } = {}) {
        const wanted = new Set(codes.filter(Boolean).map(orgKey));
        const names = new Map();
        for (const o of await orgDirectory({ signal })) {
            if (wanted.has(orgKey(o.code))) names.set(orgKey(o.code), o.name);
        }
        return names;
    }

    /** Map keyed by the codes AS REQUESTED -> "NAME - CODE" (inactive org units included). */
    async function orgLabels(codes, { format = "name-code", signal } = {}) {
        const details = await orgDetails(codes, { signal });
        const labels = new Map();
        for (const code of codes) {
            const org = details.get(orgKey(code));
            if (org) labels.set(code, formatOrgLabel(org, format));
        }
        return labels;
    }

    /* ── Users ───────────────────────────────────────────────── */
    const userRefs = new Map(); // usernameKey -> UserRef | null (null = known missing)

    /**
     * Batch lookup: Map(usernameKey -> { id, username, fullName, email, orgCode }).
     * Accepts usernames with or without "ENINET\". Only unknown usernames hit the API.
     */
    async function usersLookup(usernames, { signal } = {}) {
        const keys = [...new Set(usernames.filter(Boolean).map(usernameKey))];
        const missing = keys.filter((k) => !userRefs.has(k));

        for (let i = 0; i < missing.length; i += LOOKUP_BATCH_SIZE) {
            const chunk = missing.slice(i, i + LOOKUP_BATCH_SIZE);
            const found = await request("/users/lookup", {
                method: "POST",
                body: { usernames: chunk },
                signal,
            });
            const foundKeys = new Set();
            for (const user of found) {
                userRefs.set(usernameKey(user.username), user);
                foundKeys.add(usernameKey(user.username));
            }
            chunk.forEach((k) => {
                if (!foundKeys.has(k)) userRefs.set(k, null);
            });
        }

        const result = new Map();
        keys.forEach((k) => {
            const user = userRefs.get(k);
            if (user) result.set(k, user);
        });
        return result;
    }

    /** Map keyed by the usernames AS REQUESTED -> "FULL NAME - username". */
    async function userLabels(usernames, { signal } = {}) {
        const found = await usersLookup(usernames, { signal });
        const labels = new Map();
        for (const username of usernames) {
            const user = found.get(usernameKey(username));
            if (user) labels.set(username, `${user.fullname ?? user.fullName ?? user.username} - ${user.username}`);
        }
        return labels;
    }

    /**
     * Search (POST /users/search): users whose USERNAME or FULL NAME contains the text,
     * case-insensitive. Min 2 characters on the server side. Returns { data, meta }.
     */
    const usersSearch = (text, { page = 1, limit = 20, signal } = {}) =>
        request("/users/search", { method: "POST", body: { text, page, limit }, signal });

    /** Select options for a typeahead: value = username, label = "FULL NAME - username". */
    async function userOptions(text, { limit = USER_SEARCH_PAGE_SIZE, signal } = {}) {
        const queryText = String(text ?? "").trim();

        // On open (empty query), show the first page so users see choices before
        // typing. The API search endpoint requires at least two characters.
        if (!queryText) {
            const result = await request("/users", {
                query: { page: 1, limit },
                signal,
            });
            return (result.data ?? []).map(toUserOption);
        }

        // Avoid sending a request that the API will reject (search min length is 2).
        if (queryText.length < 2) return [];

        // UISelect expects one flat list, so consume every page for this search.
        const users = [];
        let page = 1;
        let totalPages = 1;
        do {
            const result = await usersSearch(queryText, { page, limit, signal });
            users.push(...(result.data ?? []));
            totalPages = Number(result.meta?.totalPages) || 1;
            page += 1;
        } while (page <= totalPages);

        return users.map(toUserOption);
    }

    function toUserOption(user) {
        return {
            value: user.username,
            label: `${user.fullname ?? user.fullName ?? user.lastname ?? user.lastName ?? user.username} - ${user.username}`,
            data: user,
            // becomes data-department / data-email on the option (select-dataset Stimulus controller)
            dataset: { department: user.orgCode ?? "", email: user.email ?? "" },
        };
    }

    /** Exact lookup, with or without "ENINET\". Resolves null when not found. */
    async function userByUsername(username, { signal } = {}) {
        try {
            return await request("/users/by-username", { query: { username }, signal });
        } catch (error) {
            if (error instanceof ApiError && error.status === 404) return null;
            throw error;
        }
    }

    /** Async iterator over ALL users, one page (max 100) at a time. For sync jobs, not for screens. */
    async function* usersPages({ limit = 100, signal } = {}) {
        let page = 1;
        let totalPages = 1;
        do {
            const result = await request("/users", { query: { page, limit }, signal });
            totalPages = result.meta.totalPages;
            yield result.data;
            page += 1;
        } while (page <= totalPages);
    }

    /* ── DOM: replace codes / usernames by names ─────────────── */
    /**
     * <span data-org-code="SEIT">SEIT</span>            -> "Service informatique"
     * <span data-org-code="SEIT" data-format="name-code">   -> "Service informatique - SEIT"
     * <span data-username="ENINET\EXT2068">EXT2068</span>  -> "NGOMA Jean"
     * Never throws: on failure the original text (the code) stays in place.
     */
    async function resolveTexts(rootElement = document) {
        const orgEls = [...rootElement.querySelectorAll("[data-org-code]")];
        const userEls = [...rootElement.querySelectorAll("[data-username]")];
        try {
            const [orgs, users] = await Promise.all([
                orgEls.length ? orgDetails(orgEls.map((e) => e.dataset.orgCode)) : new Map(),
                userEls.length ? usersLookup(userEls.map((e) => e.dataset.username)) : new Map(),
            ]);

            orgEls.forEach((el) => {
                const code = el.dataset.orgCode;
                const org = orgs.get(orgKey(code));
                if (!org) return;
                const label = formatOrgLabel(org, el.dataset.format);
                if (!label) return;
                el.textContent = label;
                el.title = code;
            });
            userEls.forEach((el) => {
                const user = users.get(usernameKey(el.dataset.username));
                if (!user) return;
                el.textContent = formatUserLabel(
                    el.dataset.format,
                    user.fullname ?? user.fullName ?? user.username,
                    user.username,
                );
                el.title = user.username;
            });
        } catch (error) {
            console.warn("[EniCore] could not resolve names:", error);
        }
    }

    return {
        request,
        orgUnits: {
            directory: orgDirectory,
            options: orgOptions,
            names: orgNames,
            labels: orgLabels,
            details: orgDetails,
        },
        users: {
            lookup: usersLookup,
            labels: userLabels,
            search: usersSearch,
            options: userOptions,
            byUsername: userByUsername,
            pages: usersPages,
        },
        resolveTexts,
    };
}

/* ── UISelect helpers ─────────────────────────────────────────── */

/** Options for `new UISelect(el, orgUnitSelectOptions(client))`: load once, filter client-side. */
export const orgUnitSelectOptions = (
    client,
    { activeOnly = true, labelFormat = "name-code" } = {},
) => ({
    loadOptions: (_query, { signal }) =>
        client.orgUnits.options({ activeOnly, labelFormat, signal }),
    remoteSearch: false,
});

/** Options for `new UISelect(el, userSelectOptions(client))`: typeahead (needs data-search="true"). */
export const userSelectOptions = (client, { limit = USER_SEARCH_PAGE_SIZE } = {}) => ({
    loadOptions: (query, { signal }) => client.users.options(query, { limit, signal }),
    remoteSearch: true,
    minChars: 0,
    searchDelay: 300,
});

/**
 * Shows the stored value(s) in a select: fetches the label(s) from the API, then selects them.
 * resolveLabels(values) must return a Map(value -> label), e.g. client.orgUnits.labels.
 * If the API fails, the raw value is displayed instead of leaving the select empty.
 */
export async function setSelectByValues(select, values, resolveLabels) {
    const wanted = (Array.isArray(values) ? values : [values])
        .filter((v) => v !== null && v !== undefined && String(v).trim() !== "")
        .map(String);
    if (!wanted.length) return;

    let labels = new Map();
    try {
        labels = await resolveLabels(wanted);
    } catch (error) {
        console.warn("[EniCore] label lookup failed:", error);
    }
    select.setSelected(
        wanted.map((value) => ({ value, label: labels.get(value) ?? value })),
        { silent: true },
    );
}
