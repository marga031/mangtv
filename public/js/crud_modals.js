(() => {
    const formatPrice = (amount) =>
        `₱${Number(amount).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

    const bindPaymentPriceQuote = (form) => {
        const service = form.querySelector('[name="service_id"]');
        const weight = form.querySelector('[name="weight_kg"]');
        const rush = form.querySelector('[name="rush"]');
        const amount = form.querySelector('[name="amount"]');
        const servicePrice = form.querySelector("[data-price-service]");
        const rushPrice = form.querySelector("[data-price-rush]");
        const totalPrice = form.querySelector("[data-price-total]");
        const error = form.querySelector("[data-price-error]");
        if (
            !service ||
            !weight ||
            !amount ||
            !servicePrice ||
            !rushPrice ||
            !totalPrice ||
            !error
        )
            return;

        let requestId = 0;
        let quoteTimer;
        let amountEdited = false;
        amount.addEventListener("input", () => {
            amountEdited = true;
        });

        const restoreSavedPrice = () => {
            const savedTotal = form.dataset.savedTotal;
            if (!savedTotal) {
                servicePrice.textContent = "—";
                rushPrice.textContent = "—";
                totalPrice.textContent = "Choose service and weight";
                return;
            }

            const savedRush = Number(form.dataset.savedRushCharge || 0);
            servicePrice.textContent = form.dataset.savedServicePrice
                ? formatPrice(form.dataset.savedServicePrice)
                : "—";
            rushPrice.textContent = formatPrice(savedRush);
            totalPrice.textContent = formatPrice(savedTotal);
            const balance = Math.max(
                0,
                Number(savedTotal) - Number(form.dataset.paidTotal || 0),
            );
            amount.max = balance.toFixed(2);
            if (!amountEdited)
                amount.value = balance > 0 ? balance.toFixed(2) : "";
        };

        const updateQuote = async () => {
            const currentRequestId = ++requestId;
            if (!service.value || !weight.value) {
                restoreSavedPrice();
                error.textContent = form.dataset.savedTotal
                    ? "The saved reservation price will be used unless both service and weight are entered."
                    : "Choose a service and enter the laundry weight to calculate the price.";
                return;
            }

            error.textContent = "";
            const formData = new FormData(form);
            formData.delete("rush");
            if (rush?.checked) formData.append("rush", "1");

            try {
                const response = await fetch(form.dataset.swalQuoteUrl, {
                    method: "POST",
                    headers: {
                        Accept: "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                    },
                    body: formData,
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) {
                    const firstError = Object.values(
                        result.errors || {},
                    ).flat()[0];
                    throw new Error(
                        firstError ||
                            result.message ||
                            "Price quote is unavailable.",
                    );
                }
                if (currentRequestId !== requestId) return;

                servicePrice.textContent = formatPrice(result.service_price);
                rushPrice.textContent = formatPrice(result.rush_charge);
                totalPrice.textContent = formatPrice(result.total_price);
                if (!amountEdited) {
                    const balance = Math.max(
                        0,
                        Number(result.total_price) -
                            Number(form.dataset.paidTotal || 0),
                    );
                    amount.max = balance.toFixed(2);
                    amount.value = balance > 0 ? balance.toFixed(2) : "";
                }
            } catch (quoteError) {
                if (currentRequestId !== requestId) return;
                restoreSavedPrice();
                error.textContent = quoteError.message;
            }
        };

        service.addEventListener("change", updateQuote);
        weight.addEventListener("input", () => {
            window.clearTimeout(quoteTimer);
            quoteTimer = window.setTimeout(updateQuote, 250);
        });
        rush?.addEventListener("change", updateQuote);

        if (!form.dataset.savedTotal) updateQuote();
    };

    const openForm = async (trigger) => {
        if (!window.Swal) {
            console.error("SweetAlert2 is unavailable; form dialog was not opened.");
            return;
        }

        const template = document.querySelector(trigger.dataset.swalFormTarget);
        if (!template) {
            window.Swal.fire({
                icon: "error",
                title: "Form unavailable",
                text: "Refresh the page and try again.",
            });
            return;
        }

        const formContent = document.createElement("div");
        formContent.append(template.content.cloneNode(true));

        const initialTitle = trigger.dataset.swalTitle || "Edit details";
        let completed = false;
        await window.Swal.fire({
            title: initialTitle,
            html: formContent,
            showCancelButton: true,
            confirmButtonText: trigger.dataset.swalConfirmButton || "Save",
            cancelButtonText: "Cancel",
            confirmButtonColor: trigger.dataset.swalConfirmColor || "#79502b",
            cancelButtonColor: "#6c757d",
            focusConfirm: false,
            didOpen: () => {
                const htmlContainer = window.Swal.getHtmlContainer();
                htmlContainer
                    .querySelector("input:not([type=hidden]), select, textarea")
                    ?.focus();
                const reservationForm = htmlContainer
                    .querySelector("[data-reservation-status]")
                    ?.closest("form");
                if (reservationForm) {
                    const status = reservationForm.querySelector(
                        "[data-reservation-status]",
                    );
                    const reason = reservationForm.querySelector(
                        "[data-cancellation-reason]",
                    );
                    const defaultMessage = reservationForm.dataset.swalConfirm;
                    const defaultButton = trigger.dataset.swalConfirmButton || "Save";
                    const defaultColor = trigger.dataset.swalConfirmColor || "#79502b";
                    const syncCancellationState = () => {
                        const cancelling = status.value === "cancelled";
                        reason.required = cancelling;
                        reservationForm.dataset.swalConfirm = cancelling
                            ? "Confirm cancellation? The customer will be notified by email."
                            : defaultMessage;
                        reservationForm.dataset.swalConfirmButton = cancelling
                            ? "Confirm cancellation"
                            : defaultButton;
                        reservationForm.dataset.swalConfirmColor = cancelling
                            ? "#dc3545"
                            : defaultColor;
                        window.Swal.update({
                            confirmButtonText: cancelling
                                ? "Confirm cancellation"
                                : defaultButton,
                            confirmButtonColor: cancelling
                                ? "#dc3545"
                                : defaultColor,
                        });
                    };
                    status.addEventListener("change", () => {
                        reservationForm.dataset.confirmationAccepted = "false";
                        syncCancellationState();
                    });
                    syncCancellationState();
                }
                const form = htmlContainer.querySelector(
                    "form[data-swal-quote-url]",
                );
                if (form) bindPaymentPriceQuote(form);
            },
            preConfirm: async () => {
                if (completed) {
                    if (window.MangTvPageRefresh) await window.MangTvPageRefresh();
                    else window.location.reload();
                    return false;
                }
                const form =
                    window.Swal.getHtmlContainer().querySelector("form");
                if (!form) {
                    window.Swal.showValidationMessage(
                        "The form could not be loaded. Refresh the page and try again.",
                    );
                    return false;
                }
                if (!form.reportValidity()) return false;
                if (
                    form.dataset.swalConfirm &&
                    form.dataset.confirmationAccepted !== "true"
                ) {
                    form.dataset.confirmationAccepted = "true";
                    window.Swal.update({
                        confirmButtonText:
                            form.dataset.swalConfirmButton || "Confirm",
                        confirmButtonColor:
                            form.dataset.swalConfirmColor || "#79502b",
                    });
                    window.Swal.showValidationMessage(
                        form.dataset.swalConfirm,
                    );
                    return false;
                }
                if (form.dataset.swalAjax === "true") {
                    window.Swal.update({
                        title:
                            form.dataset.swalLoadingTitle || "Sending email…",
                        text: "Recording payment and sending the receipt email. Please wait.",
                        showCancelButton: false,
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                    });
                    window.Swal.showLoading();

                    try {
                        const response = await fetch(form.action, {
                            method: form.getAttribute("method") || "POST",
                            headers: {
                                Accept: "application/json",
                                "X-Requested-With": "XMLHttpRequest",
                            },
                            body: new FormData(form),
                        });
                        const result = await response.json().catch(() => ({}));
                        if (!response.ok) {
                            const firstError = Object.values(
                                result.errors || {},
                            ).flat()[0];
                            throw new Error(
                                firstError ||
                                    result.message ||
                                    `The payment could not be recorded (HTTP ${response.status}).`,
                            );
                        }

                        completed = true;
                        window.Swal.hideLoading();
                        window.Swal.update({
                            icon:
                                result.email_status === "sent"
                                    ? "success"
                                    : "warning",
                            title: result.title || "Payment recorded",
                            html: "",
                            text: [result.message, result.email_message]
                                .filter(Boolean)
                                .join(" "),
                            showCancelButton: false,
                            showConfirmButton: true,
                            confirmButtonText: "Done",
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                        });
                        return false;
                    } catch (submitError) {
                        window.Swal.hideLoading();
                        window.Swal.update({
                            title: initialTitle,
                            text: "",
                            showCancelButton: true,
                            showConfirmButton: true,
                            allowOutsideClick: true,
                            allowEscapeKey: true,
                        });
                        window.Swal.showValidationMessage(submitError.message);
                        return false;
                    }
                }
                if (window.MangTvSubmitForm) {
                    const submitted = await window.MangTvSubmitForm(form);
                    if (!submitted?.ok) return false;
                    return true;
                }
                HTMLFormElement.prototype.submit.call(form);
                return true;
            },
        });
    };

    document.addEventListener("click", (event) => {
        const trigger = event.target.closest("[data-swal-form-target]");
        if (trigger) openForm(trigger);
    });

    const pendingConfirmations = new WeakSet();

    document.addEventListener("submit", (event) => {
        const form = event.target.closest("form[data-swal-confirm]");
        if (!form || event.defaultPrevented || pendingConfirmations.has(form)) return;
        event.preventDefault();

        if (!window.Swal) {
            console.error("SweetAlert2 is unavailable; confirmation was denied.");
            return;
        }

        pendingConfirmations.add(form);
        window.Swal.fire({
            icon: form.dataset.swalIcon || "warning",
            title: form.dataset.swalTitle || "Please confirm",
            text: form.dataset.swalConfirm,
            showCancelButton: true,
            confirmButtonText: form.dataset.swalConfirmButton || "Continue",
            cancelButtonText: "Cancel",
            confirmButtonColor: form.dataset.swalConfirmColor || "#79502b",
            cancelButtonColor: "#6c757d",
            reverseButtons: true,
            focusCancel: true,
            allowOutsideClick: () => !window.Swal.isLoading(),
        }).then((result) => {
            if (result.isConfirmed) {
                form.dataset.confirmed = "true";
                if (window.MangTvSubmitForm) {
                    window.MangTvSubmitForm(form).catch(() => {});
                    return;
                }
                HTMLFormElement.prototype.submit.call(form);
            }
        }).finally(() => {
            pendingConfirmations.delete(form);
        });
    });
})();
