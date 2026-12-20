(() => {
    const template = document.querySelector("#reservation-modal-template");
    if (!template) return;

    const availabilityFor = async (url, date) => {
        const response = await fetch(
            `${url}?date=${encodeURIComponent(date)}`,
            {
                credentials: "same-origin",
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
            },
        );
        const result = await response.json().catch(() => ({}));
        if (!response.ok) {
            const message =
                Object.values(result.errors || {}).flat()[0] ||
                result.message ||
                "Availability could not be checked.";
            throw new Error(message);
        }
        return result;
    };

    const showBookingDetails = (reservation) => {
        const details = document.createElement("dl");
        details.className = "text-start mb-0";
        [
            ["Reservation number", reservation.code],
            ["Type of laundry", reservation.laundry_type],
            ["Laundry service", reservation.service_name],
            ["Preferred date", reservation.date],
            ["Preferred time", reservation.time],
            ["Status", reservation.status],
        ].forEach(([label, value]) => {
            const row = document.createElement("div");
            row.className = "d-flex justify-content-between gap-3 py-1";
            const term = document.createElement("dt");
            const description = document.createElement("dd");
            term.textContent = label;
            description.className = "mb-0 text-end";
            description.textContent = value || "—";
            row.append(term, description);
            details.append(row);
        });
        return details;
    };

    const openBookingModal = async () => {
        if (!window.Swal) {
            window.alert(
                "The reservation dialog could not load. Refresh the page and try again.",
            );
            return;
        }

        const booking = await window.Swal.fire({
            title: "Add a reservation",
            html: template.innerHTML,
            showCancelButton: true,
            confirmButtonText: "Review reservation",
            cancelButtonText: "Cancel",
            focusConfirm: false,
            didOpen: () => {
                const form = window.Swal.getHtmlContainer().querySelector(
                    "#reservation-modal-form",
                );
                const dateInput = form.elements.namedItem("date");
                const timeSelect = form.elements.namedItem("slot_id");
                const availabilityLabel = form.querySelector(
                    "#modal-slot-availability",
                );
                let requestNumber = 0;
                let availableDates = [];
                let calendar;
                const loadMonthAvailability = async (date) => {
                    const month = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}`;
                    try {
                        const response = await fetch(`${form.dataset.availabilityUrl}?month=${month}`, { credentials: "same-origin", headers: { Accept: "application/json" } });
                        if (!response.ok) throw new Error("Calendar availability failed.");
                        const result = await response.json();
                        if (result.month !== month) return;
                        availableDates = result.availableDates || [];
                    } catch {
                        availableDates = [];
                    }
                    calendar?.redraw();
                };
                if (window.flatpickr) {
                    calendar = window.flatpickr(dateInput, {
                        dateFormat: "Y-m-d",
                        minDate: "today",
                        inline: true,
                        onReady: (_selected, _value, picker) => loadMonthAvailability(new Date(picker.currentYear, picker.currentMonth, 1)),
                        onMonthChange: (_selected, _value, picker) => loadMonthAvailability(new Date(picker.currentYear, picker.currentMonth, 1)),
                        onYearChange: (_selected, _value, picker) => loadMonthAvailability(new Date(picker.currentYear, picker.currentMonth, 1)),
                        onDayCreate: (_selected, _value, _picker, dayElement) => {
                            const day = dayElement.dateObj;
                            const dateKey = `${day.getFullYear()}-${String(day.getMonth() + 1).padStart(2, "0")}-${String(day.getDate()).padStart(2, "0")}`;
                            dayElement.classList.toggle("has-owner-slots", availableDates.includes(dateKey));
                        },
                    });
                }

                const refreshSlots = async () => {
                    const date = dateInput.value;
                    const request = ++requestNumber;
                    timeSelect.replaceChildren(
                        new Option(
                            date
                                ? "Loading available times…"
                                : "Select a date first",
                            "",
                        ),
                    );
                    timeSelect.disabled = true;
                    availabilityLabel.textContent = date
                        ? "Checking available times…"
                        : "Choose a date to see available times.";
                    if (!date) return;

                    try {
                        const result = await availabilityFor(
                            form.dataset.availabilityUrl,
                            date,
                        );
                        if (request !== requestNumber || result.date !== date)
                            return;
                        availabilityLabel.textContent = result.full
                            ? result.message
                            : `${result.remaining} of ${result.capacity} reservation slots available.`;
                        timeSelect.replaceChildren(
                            new Option(
                                result.timeSlots.length
                                    ? "Select a time"
                                    : "No times available",
                                "",
                            ),
                        );
                        result.timeSlots.forEach((slot) => {
                            const option = new Option(
                                `${slot.label} (${slot.remaining} left)`,
                                String(slot.id),
                            );
                            option.disabled =
                                result.full ||
                                slot.closed ||
                                slot.remaining <= 0;
                            option.dataset.label = slot.label;
                            timeSelect.add(option);
                        });
                        timeSelect.disabled = result.timeSlots.length === 0;
                    } catch (error) {
                        if (request !== requestNumber) return;
                        availabilityLabel.textContent = error.message;
                        timeSelect.replaceChildren(
                            new Option("Availability could not be loaded", ""),
                        );
                        timeSelect.disabled = true;
                    }
                };

                dateInput.addEventListener("change", refreshSlots);
                timeSelect.addEventListener("change", () =>
                    timeSelect.setCustomValidity(""),
                );
                dateInput.addEventListener("change", () =>
                    timeSelect.setCustomValidity(""),
                );
            },
            preConfirm: async () => {
                const form = window.Swal.getHtmlContainer().querySelector(
                    "#reservation-modal-form",
                );
                if (!form.reportValidity()) return false;

                const data = new FormData(form);
                try {
                    const result = await availabilityFor(
                        form.dataset.availabilityUrl,
                        data.get("date"),
                    );
                    const slot = result.timeSlots.find(
                        (item) => String(item.id) === data.get("slot_id"),
                    );
                    if (
                        result.full ||
                        !slot ||
                        slot.closed ||
                        slot.remaining <= 0
                    ) {
                        window.Swal.showValidationMessage(
                            "That time is no longer available. Choose another available time.",
                        );
                        return false;
                    }
                    return {
                        laundry_type: data.get("laundry_type"),
                        service_id: data.get("service_id"),
                        service_name: form.elements
                            .namedItem("service_id")
                            ?.selectedOptions?.[0]?.textContent?.trim(),
                        date: data.get("date"),
                        slot_id: data.get("slot_id"),
                        slot_label: slot.label,
                    };
                } catch (error) {
                    window.Swal.showValidationMessage(error.message);
                    return false;
                }
            },
        });

        if (!booking.isConfirmed) return;

        const confirmation = await window.Swal.fire({
            title: "Confirm reservation?",
            html: showBookingDetails({
                code: "Assigned after booking",
                laundry_type: booking.value.laundry_type,
                date: new Intl.DateTimeFormat("en-PH", {
                    dateStyle: "long",
                }).format(new Date(`${booking.value.date}T00:00:00`)),
                time: booking.value.slot_label,
                status: "Will be confirmed if the slot is still available",
            }),
            showCancelButton: true,
            confirmButtonText: "Confirm reservation",
            cancelButtonText: "Go back",
            preConfirm: async () => {
                const form = template.content.querySelector(
                    "#reservation-modal-form",
                );
                const csrfToken = form.querySelector(
                    'input[name="_token"]',
                ).value;
                const payload = new FormData();
                payload.set("_token", csrfToken);
                payload.set("laundry_type", booking.value.laundry_type);
                payload.set("service_id", booking.value.service_id);
                payload.set("date", booking.value.date);
                payload.set("slot_id", booking.value.slot_id);

                try {
                    const response = await fetch(form.action, {
                        method: "POST",
                        body: payload,
                        credentials: "same-origin",
                        headers: {
                            Accept: "application/json",
                            "X-Requested-With": "XMLHttpRequest",
                            "X-CSRF-TOKEN": csrfToken,
                        },
                    });
                    const result = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const message =
                            Object.values(result.errors || {}).flat()[0] ||
                            result.message ||
                            "The reservation could not be saved.";
                        throw new Error(message);
                    }
                    return result.reservation;
                } catch (error) {
                    window.Swal.showValidationMessage(error.message);
                    return false;
                }
            },
        });

        if (!confirmation.isConfirmed) return;

        await window.Swal.fire({
            icon: "success",
            title: "Reservation confirmed",
            html: showBookingDetails(confirmation.value),
            confirmButtonText: "View reservations",
        });
        if (window.MangTvPageRefresh) await window.MangTvPageRefresh();
        else window.location.reload();
    };

    document
        .querySelectorAll("[data-open-reservation-modal]")
        .forEach((button) => {
            button.addEventListener("click", openBookingModal);
        });
})();
