const container = document.querySelector("#authPanel");
const registerBtn = document.querySelector(".register-btn");
const loginBtn = document.querySelector(".login-btn");
const termsDialog = document.querySelector("#termsDialog");
const termsOpenButton = document.querySelector("[data-open-terms-dialog]");
const termsCloseButtons = document.querySelectorAll(
    "[data-close-terms-dialog]",
);
let termsScrollPosition = 0;
let previousBodyPosition = "";
let previousBodyTop = "";
let previousBodyWidth = "";

registerBtn?.addEventListener("click", () =>
    container?.classList.add("active"),
);
loginBtn?.addEventListener("click", () =>
    container?.classList.remove("active"),
);
document.addEventListener("click", (event) => {
    const link = event.target.closest("a[href]");
    if (!link || event.defaultPrevented || event.button !== 0) return;

    const targetUrl = new URL(link.href, window.location.href);
    if (
        targetUrl.origin !== window.location.origin ||
        targetUrl.pathname !== window.location.pathname ||
        targetUrl.search !== window.location.search ||
        !targetUrl.hash
    ) return;

    const section = document.getElementById(decodeURIComponent(targetUrl.hash.slice(1)));
    if (!section) return;

    event.preventDefault();
    window.history.replaceState(null, "", targetUrl.hash);
    section.scrollIntoView({ behavior: "smooth", block: "start" });
});

termsOpenButton?.addEventListener("click", () => {
    if (!termsDialog || termsDialog.open) {
        return;
    }

    termsScrollPosition = window.scrollY;
    previousBodyPosition = document.body.style.position;
    previousBodyTop = document.body.style.top;
    previousBodyWidth = document.body.style.width;

    document.body.style.position = "fixed";
    document.body.style.top = `-${termsScrollPosition}px`;
    document.body.style.width = "100%";
    document.body.classList.add("terms-dialog-open");

    termsDialog.showModal();
    termsDialog.querySelector("[data-close-terms-dialog]")?.focus();
});

termsCloseButtons.forEach((button) => {
    button.addEventListener("click", () => termsDialog?.close());
});

termsDialog?.addEventListener("click", (event) => {
    if (event.target === termsDialog) {
        termsDialog.close();
    }
});

termsDialog?.addEventListener("close", () => {
    document.body.classList.remove("terms-dialog-open");
    document.body.style.position = previousBodyPosition;
    document.body.style.top = previousBodyTop;
    document.body.style.width = previousBodyWidth;
    termsOpenButton?.focus({ preventScroll: true });
    window.scrollTo(0, termsScrollPosition);
});


function showAuthModal(message) {
    let dialog = document.querySelector("#authNotice");

    if (!dialog) {
        dialog = document.createElement("dialog");
        dialog.id = "authNotice";
        dialog.className = "auth-modal";
        dialog.setAttribute("aria-labelledby", "authNoticeMessage");
        dialog.innerHTML =
            '<p id="authNoticeMessage"></p><button type="button">OK</button>';
        document.body.append(dialog);
        dialog
            .querySelector("button")
            .addEventListener("click", () => dialog.close());
        dialog.addEventListener("click", (event) => {
            if (event.target === dialog) dialog.close();
        });
    }

    dialog.querySelector("#authNoticeMessage").textContent = message;
    if (typeof dialog.showModal === "function") {
        if (!dialog.open) dialog.showModal();
    } else {
        window.alert(message);
    }
}

document.querySelectorAll("form[data-auth-ajax]").forEach((form) => {
    let submitting = false;
    const submitButton = form.querySelector('button[type="submit"]');
    const originalButtonText = submitButton?.textContent.trim() || "";
    const isLogin = new URL(
        form.action,
        window.location.href,
    ).pathname.endsWith("/login");

    form.addEventListener("submit", async (event) => {
        event.preventDefault();
        if (submitting) return;

        submitting = true;
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.setAttribute("aria-busy", "true");
            submitButton.textContent = isLogin
                ? "Logging in..."
                : "Registering...";
            const spinner = document.createElement("span");
            spinner.className = "auth-spinner";
            spinner.setAttribute("aria-hidden", "true");
            submitButton.append(spinner);
        }

        try {
            const csrfToken = form.querySelector('input[name="_token"]')?.value;
            const payload = Object.fromEntries(new FormData(form).entries());
            const response = await fetch(form.action, {
                method: "POST",
                body: JSON.stringify(payload),
                credentials: "same-origin",
                headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                    ...(csrfToken ? { "X-CSRF-TOKEN": csrfToken } : {}),
                },
            });
            const result = await response.json().catch(() => ({}));

            if (response.ok && result.redirect) {
                window.location.assign(result.redirect);
                return;
            }

            if (response.status === 422) {
                if (isLogin) {
                    showAuthModal(
                        "Invalid email or password. Please try again.",
                    );
                } else {
                    const firstError = Object.values(
                        result.errors || {},
                    ).flat()[0];
                    showAuthModal(
                        firstError ||
                            result.message ||
                            "Please check the registration information and try again.",
                    );
                }
            } else if (response.status === 419) {
                showAuthModal(
                    "Your session expired. Please try the action again.",
                );
            } else {
                showAuthModal(
                    response.status >= 500
                        ? "Something went wrong. Please try again."
                        : result.message ||
                              "Something went wrong. Please try again.",
                );
            }
        } catch (error) {
            showAuthModal(
                "Unable to connect. Check your connection and try again.",
            );
        } finally {
            submitting = false;
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.textContent = originalButtonText;
                submitButton.removeAttribute("aria-busy");
            }
        }
    });
});

const recoveryDialog = document.querySelector("#passwordRecoveryDialog");
const recoveryLink = document.querySelector("#forgotPasswordLink");
const recoveryMessage = document.querySelector("#recoveryMessage");
const recoveryForms = [
    ...document.querySelectorAll("form[data-recovery-form]"),
];
const recoveryRequestForm = document.querySelector(
    '[data-recovery-form="request"]',
);

function setRecoveryStep(step, message) {
    recoveryForms.forEach((form) => {
        form.hidden = form.dataset.recoveryForm !== step;
    });
    if (recoveryMessage && message) recoveryMessage.textContent = message;
}

recoveryLink?.addEventListener("click", (event) => {
    event.preventDefault();
    setRecoveryStep("request", "Enter the email address for your account.");
    if (!recoveryDialog?.open) recoveryDialog?.showModal();
    recoveryDialog
        ?.querySelector('[data-recovery-form="request"] input[type="email"]')
        ?.focus();
});

recoveryDialog
    ?.querySelector(".recovery-close")
    ?.addEventListener("click", () => recoveryDialog.close());
recoveryDialog?.addEventListener("click", (event) => {
    if (event.target === recoveryDialog) recoveryDialog.close();
});
recoveryDialog
    ?.querySelector("[data-resend-code]")
    ?.addEventListener("click", () => {
        const email = recoveryDialog.querySelector(
            '[data-recovery-form="verify"] input[name="email"]',
        )?.value;
        const emailInput = recoveryRequestForm?.querySelector(
            'input[name="email"]',
        );
        if (emailInput && email) {
            emailInput.value = email;
            recoveryRequestForm.requestSubmit();
        }
    });

recoveryForms.forEach((form) => {
    let submitting = false;
    const submitButton = form.querySelector('button[type="submit"]');
    const originalButtonText = submitButton?.textContent.trim() || "";

    form.addEventListener("submit", async (event) => {
        event.preventDefault();
        if (submitting) return;

        submitting = true;
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.setAttribute("aria-busy", "true");
            const busyText =
                form.dataset.recoveryForm === "request"
                    ? "Sending code..."
                    : form.dataset.recoveryForm === "verify"
                      ? "Verifying code..."
                      : "Updating password...";
            submitButton.textContent = busyText;
            const spinner = document.createElement("span");
            spinner.className = "auth-spinner";
            spinner.setAttribute("aria-hidden", "true");
            submitButton.append(spinner);
        }

        try {
            const payload = Object.fromEntries(new FormData(form).entries());
            const response = await fetch(form.action, {
                method: "POST",
                body: JSON.stringify(payload),
                credentials: "same-origin",
                headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                    "X-CSRF-TOKEN":
                        form.querySelector('input[name="_token"]')?.value || "",
                },
            });
            const result = await response.json().catch(() => ({}));

            if (response.ok && form.dataset.recoveryForm === "request") {
                const email = form.querySelector('input[name="email"]').value;
                recoveryDialog.querySelector(
                    '[data-recovery-form="verify"] input[name="email"]',
                ).value = email;
                setRecoveryStep(
                    "verify",
                    result.message ||
                        "If an account exists for that email, a code has been sent. Enter it below.",
                );
                recoveryDialog
                    .querySelector(
                        '[data-recovery-form="verify"] input[name="otp"]',
                    )
                    .focus();
            } else if (response.ok && form.dataset.recoveryForm === "verify") {
                setRecoveryStep(
                    "password",
                    result.message || "Choose a new password.",
                );
                recoveryDialog
                    .querySelector(
                        '[data-recovery-form="password"] input[name="password"]',
                    )
                    .focus();
            } else if (response.ok && result.redirect) {
                recoveryDialog.close();
                showAuthModal(
                    result.message ||
                        "Your password has been updated. You can now log in.",
                );
            } else if (response.status === 419) {
                recoveryMessage.textContent =
                    "Your session expired. Please start password recovery again.";
            } else if (response.status === 422) {
                const firstError = Object.values(result.errors || {}).flat()[0];
                recoveryMessage.textContent =
                    firstError ||
                    result.message ||
                    "Please check the information and try again.";
            } else {
                recoveryMessage.textContent =
                    response.status >= 500
                        ? "The request could not be completed right now. Please try again later."
                        : result.message ||
                          "The request could not be completed. Please try again.";
            }
        } catch (error) {
            recoveryMessage.textContent =
                "Unable to connect. Check your connection and try again.";
        } finally {
            submitting = false;
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.textContent = originalButtonText;
                submitButton.removeAttribute("aria-busy");
            }
        }
    });
});
