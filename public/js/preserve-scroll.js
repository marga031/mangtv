(() => {
    const storageKey = "mangTv:returnScrollPosition";
    const maxAge = 30000;

    const rememberPosition = () => {
        try {
            sessionStorage.setItem(storageKey, JSON.stringify({
                path: window.location.pathname,
                top: window.scrollY,
                savedAt: Date.now(),
            }));
        } catch {}
    };

    // Save only when the browser is actually leaving. In-place form updates do
    // not navigate, so they retain scroll without a later stale restoration.
    window.addEventListener("pagehide", rememberPosition);
    window.addEventListener("pageshow", () => {
        let saved;
        try {
            saved = JSON.parse(sessionStorage.getItem(storageKey) || "null");
            sessionStorage.removeItem(storageKey);
        } catch {
            return;
        }

        if (!saved || saved.path !== window.location.pathname || Date.now() - saved.savedAt > maxAge) return;
        window.requestAnimationFrame(() => window.scrollTo(0, Number(saved.top) || 0));
    }, { once: true });

    window.setTimeout(() => {
        if (document.visibilityState === "visible") {
            try { sessionStorage.removeItem(storageKey); } catch {}
        }
    }, maxAge);
})();
