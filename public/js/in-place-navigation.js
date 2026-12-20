(() => {
    const contentSelector = ".main-content .content, .customer-dashboard .dashboard-content";
    let activeRequest = null;

    const currentContent = () => document.querySelector(contentSelector);

    const executeInlineScripts = (root) => {
        root.querySelectorAll("script:not([src])").forEach((oldScript) => {
            const script = document.createElement("script");
            for (const attribute of oldScript.attributes) script.setAttribute(attribute.name, attribute.value);
            script.textContent = oldScript.textContent;
            oldScript.replaceWith(script);
        });
    };

    const updateContent = (html, url, push = false) => {
        const scrollTop = window.scrollY;
        const parsed = new DOMParser().parseFromString(html, "text/html");
        const replacement = parsed.querySelector(contentSelector);
        const target = currentContent();
        if (!replacement || !target) return false;
        target.replaceWith(document.importNode(replacement, true));
        const updated = currentContent();
        executeInlineScripts(updated);
        parsed.querySelectorAll("script:not([src])").forEach((source) => {
            const code = source.textContent || "";
            if (!code.includes("reportRevenueChart") && !code.includes("delete-account-form")) return;
            const script = document.createElement("script");
            script.textContent = code;
            document.body.append(script);
            script.remove();
        });
        if (push) history.pushState({ inPlace: true }, "", url);
        else history.replaceState({ inPlace: true }, "", url);
        document.dispatchEvent(new CustomEvent("mangtv:content-updated", { detail: { url } }));
        window.requestAnimationFrame(() => window.requestAnimationFrame(() => window.scrollTo(0, scrollTop)));
        return true;
    };

    const requestPage = async (url, options = {}, push = false) => {
        activeRequest?.abort();
        activeRequest = new AbortController();
        const response = await fetch(url, {
            ...options,
            signal: activeRequest.signal,
            headers: {
                Accept: "text/html",
                "X-Requested-With": "XMLHttpRequest",
                ...(options.headers || {}),
            },
        });
        const html = await response.text();
        const finalUrl = response.url || url;
        if (new URL(finalUrl).pathname !== location.pathname) {
            location.assign(finalUrl);
            return { navigated: true };
        }
        if (!response.ok) {
            const parsed = new DOMParser().parseFromString(html, "text/html");
            const errors = [...parsed.querySelectorAll(".alert-danger li, .invalid-feedback")]
                .map((node) => node.textContent.trim()).filter(Boolean);
            if (window.Swal) await Swal.fire({ icon: "error", title: "Unable to complete request", text: errors[0] || `The server returned an error (${response.status}).` });
            return { ok: false };
        }
        if (!updateContent(html, finalUrl, push)) location.assign(finalUrl);
        return { ok: true };
    };

    window.MangTvPageRefresh = (url = location.href) => requestPage(url);
    window.MangTvSubmitForm = async (form) => {
        const method = (form.getAttribute("method") || "GET").toUpperCase();
        const url = new URL(form.action || location.href, location.href);
        let options = { method };
        if (method === "GET") {
            new FormData(form).forEach((value, key) => {
                if (typeof value === "string") url.searchParams.set(key, value);
            });
        } else {
            options.body = new FormData(form);
        }
        return requestPage(url.href, options, method === "GET");
    };

    document.addEventListener("submit", (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented || form.target || form.dataset.nativeSubmit === "true") return;
        if (!currentContent()?.contains(form)) return;
        const method = (form.getAttribute("method") || "GET").toUpperCase();
        if (!new Set(["GET", "POST", "PUT", "PATCH", "DELETE"]).has(method)) return;
        event.preventDefault();
        window.MangTvSubmitForm(form).catch((error) => {
            if (error.name !== "AbortError" && window.Swal) Swal.fire({ icon: "error", title: "Connection problem", text: "Your request could not be completed. Please try again." });
        });
    });

    document.addEventListener("click", (event) => {
        const link = event.target.closest("a[href]");
        if (!link || !currentContent()?.contains(link) || link.target || event.defaultPrevented) return;
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin || url.pathname !== location.pathname || url.hash) return;
        if (url.searchParams.has("export") || link.hasAttribute("download")) return;
        if (url.search === location.search && !link.closest(".pagination")) return;
        event.preventDefault();
        requestPage(url.href, {}, true).catch(() => {});
    });

    window.addEventListener("popstate", () => requestPage(location.href).catch(() => {}));
})();
