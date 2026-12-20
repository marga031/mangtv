(() => {
    const sidebar = document.querySelector("#sidebar");
    const toggler = document.querySelector(".toggler-btn");
    if (sidebar && toggler) {
        const dashboard = sidebar.closest(".customer-dashboard");
        const sync = () => {
            const collapsed = sidebar.classList.contains("collapsed");
            dashboard?.classList.toggle("sidebar-collapsed", collapsed);
            toggler.setAttribute("aria-expanded", String(!collapsed));
            toggler.setAttribute(
                "aria-label",
                collapsed
                    ? "Expand navigation sidebar"
                    : "Collapse navigation sidebar",
            );
        };
        sync();
        toggler.addEventListener("click", () => {
            sidebar.classList.toggle("collapsed");
            sync();
        });
    }

    const themeButton = document.querySelector("#theme-toggle");
    let storedTheme = null;
    try {
        storedTheme = localStorage.getItem("customerDashboardTheme");
    } catch {}
    const applyTheme = (theme) => {
        const dark = theme === "dark";
        document.body.classList.toggle("theme-dark", dark);
        document.body.classList.toggle("theme-light", !dark);
        if (themeButton) {
            themeButton.setAttribute("aria-pressed", String(dark));
            themeButton.setAttribute(
                "aria-label",
                `Switch to ${dark ? "light" : "dark"} mode`,
            );
            themeButton.innerHTML = `<i class="bi ${dark ? "bi-sun-fill" : "bi-moon-stars-fill"}" aria-hidden="true"></i>`;
        }
    };
    applyTheme(
        storedTheme ||
            (window.matchMedia?.("(prefers-color-scheme: dark)").matches
                ? "dark"
                : "light"),
    );
    themeButton?.addEventListener("click", () => {
        const next = document.body.classList.contains("theme-dark")
            ? "light"
            : "dark";
        applyTheme(next);
        try {
            localStorage.setItem("customerDashboardTheme", next);
        } catch {}
    });

    const form = document.querySelector("#reservation-form");
    const review = document.querySelector("#reservation-review");
    const reviewDetails = document.querySelector("#review-details");
    const reviewButton = document.querySelector("#review-reservation");
    let currentAvailability = null;
    const dateInput = form?.elements.namedItem("date");
    const availabilityLabel = document.querySelector("#slot-availability");
    const fullNotice = document.querySelector("#slot-full-notice");
    const timeSelect = form?.elements.namedItem("slot_id");
    let availableDates = [];
    let monthPicker = null;
    const loadMonthAvailability = async (date) => {
        if (!form || !window.flatpickr || !date) return;
        const month = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}`;
        try {
            const response = await fetch(`${form.dataset.availabilityUrl}?month=${month}`, { credentials: "same-origin", headers: { Accept: "application/json" } });
            if (!response.ok) throw new Error("Calendar availability failed.");
            const result = await response.json();
            if (result.month !== month) return;
            availableDates = result.availableDates || [];
            monthPicker?.redraw();
        } catch {
            availableDates = [];
            monthPicker?.redraw();
        }
    };
    if (dateInput && window.flatpickr) {
        monthPicker = window.flatpickr(dateInput, {
            dateFormat: "Y-m-d",
            minDate: "today",
            inline: true,
            onReady: (_selected, _value, picker) => loadMonthAvailability(picker.currentYear ? new Date(picker.currentYear, picker.currentMonth, 1) : new Date()),
            onMonthChange: (_selected, _value, picker) => loadMonthAvailability(new Date(picker.currentYear, picker.currentMonth, 1)),
            onYearChange: (_selected, _value, picker) => loadMonthAvailability(new Date(picker.currentYear, picker.currentMonth, 1)),
            onDayCreate: (_selected, _value, _picker, dayElement) => {
                const day = dayElement.dateObj;
                const dateKey = `${day.getFullYear()}-${String(day.getMonth() + 1).padStart(2, "0")}-${String(day.getDate()).padStart(2, "0")}`;
                dayElement.classList.toggle("has-owner-slots", availableDates.includes(dateKey));
            },
            onChange: () => { refreshAvailability(); loadMonthAvailability(monthPicker?.selectedDates[0] || new Date()); },
        });
        dateInput.setAttribute("aria-describedby", "slot-availability");
        window.setInterval(() => loadMonthAvailability(monthPicker?.selectedDates[0] || new Date()), 30000);
        window.addEventListener("focus", () => loadMonthAvailability(monthPicker?.selectedDates[0] || new Date()));
    }
    let availabilityVersion = 0;
    const refreshAvailability = async () => {
        const date = dateInput?.value;
        const selectedSlotId = timeSelect?.value;
        const version = ++availabilityVersion;
        currentAvailability = null;
        if (!date) {
            if (timeSelect) {
                timeSelect.replaceChildren(
                    new Option("Select a date first", ""),
                );
                timeSelect.disabled = true;
            }
            if (availabilityLabel)
                availabilityLabel.textContent =
                    "Choose a date to see available slots.";
            fullNotice?.classList.add("d-none");
            return false;
        }

        if (availabilityLabel)
            availabilityLabel.textContent = "Checking available slots…";
        try {
            const response = await fetch(
                `${form.dataset.availabilityUrl}?date=${encodeURIComponent(date)}`,
                {
                    credentials: "same-origin",
                    headers: {
                        Accept: "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                    },
                },
            );
            if (!response.ok) throw new Error("Availability request failed.");
            const result = await response.json();
            if (version !== availabilityVersion || result.date !== date)
                return false;
            currentAvailability = result;
            if (availabilityLabel) {
                availabilityLabel.textContent = result.full
                    ? result.message
                    : `${result.remaining} of ${result.capacity} reservation slots available for this date.`;
            }
            fullNotice?.classList.toggle("d-none", !result.full);
            if (timeSelect) {
                timeSelect.replaceChildren(
                    new Option(
                        result.timeSlots?.length
                            ? "Select a time"
                            : "No times available",
                        "",
                    ),
                );
                for (const slot of result.timeSlots || []) {
                    const option = new Option(
                        `${slot.label} (${slot.remaining} left)`,
                        String(slot.id),
                    );
                    option.dataset.label = slot.label;
                    option.disabled =
                        result.full || slot.closed || slot.remaining <= 0;
                    timeSelect.add(option);
                }
                timeSelect.disabled = result.timeSlots?.length === 0;
                if (
                    selectedSlotId &&
                    [...timeSelect.options].some(
                        (option) =>
                            option.value === selectedSlotId && !option.disabled,
                    )
                ) {
                    timeSelect.value = selectedSlotId;
                }
            }
            return true;
        } catch {
            if (version !== availabilityVersion) return false;
            currentAvailability = null;
            if (timeSelect) {
                timeSelect.replaceChildren(
                    new Option("Availability could not be loaded", ""),
                );
                timeSelect.disabled = true;
            }
            if (availabilityLabel)
                availabilityLabel.textContent =
                    "Could not check availability. It will be checked again when you submit.";
            return false;
        }
    };
    dateInput?.addEventListener("change", () => {
        timeSelect?.setCustomValidity("");
        refreshAvailability();
    });
    if (dateInput?.value) refreshAvailability();

    form?.querySelectorAll(
        '[name="laundry_type"], [name="service_id"], [name="slot_id"]',
    ).forEach((control) => {
        control.addEventListener("change", () => {
            control.setCustomValidity("");
            review?.classList.add("d-none");
            reviewButton?.classList.remove("d-none");
        });
    });

    form?.addEventListener("submit", async (event) => {
        if (form.dataset.confirmed === "true") return;
        event.preventDefault();
        if (!form.reportValidity()) return;
        if (!(await refreshAvailability())) return;
        const selectedSlotId = timeSelect?.value;
        const selectedSlot = currentAvailability?.timeSlots?.find(
            (slot) => String(slot.id) === selectedSlotId,
        );
        if (
            !selectedSlot ||
            selectedSlot.closed ||
            selectedSlot.remaining <= 0 ||
            currentAvailability.full
        ) {
            if (timeSelect) {
                timeSelect.setCustomValidity(
                    "That time is no longer available. Choose another available time.",
                );
                timeSelect.reportValidity();
            }
            return;
        }
        timeSelect?.setCustomValidity("");

        const fields = new FormData(form);
        const date = new Date(`${fields.get("date")}T00:00:00`);
        const labels = [
            ["Laundry type", fields.get("laundry_type")],
            [
                "Laundry service",
                form.elements
                    .namedItem("service_id")
                    ?.selectedOptions?.[0]?.textContent?.trim(),
            ],
            [
                "Preferred date",
                new Intl.DateTimeFormat("en-PH", { dateStyle: "long" }).format(
                    date,
                ),
            ],
            ["Preferred time", selectedSlot.label],
        ];
        reviewDetails?.replaceChildren(
            ...labels.map(([label, value]) => {
                const cell = document.createElement("div");
                const strong = document.createElement("strong");
                cell.append(document.createTextNode(`${label}: `));
                strong.textContent = value || "—";
                cell.append(strong);
                return cell;
            }),
        );
        review?.classList.remove("d-none");
        reviewButton?.classList.add("d-none");
        review?.scrollIntoView({ behavior: "smooth", block: "nearest" });
    });
    document
        .querySelector('[data-action="edit-reservation"]')
        ?.addEventListener("click", () => {
            review?.classList.add("d-none");
            reviewButton?.classList.remove("d-none");
        });
    document
        .querySelector('[data-action="confirm-reservation"]')
        ?.addEventListener("click", () => {
            if (!form) return;
            form.dataset.confirmed = "true";
            form.requestSubmit();
        });

    document
        .querySelectorAll("#pref-updates, #pref-reminders, #pref-fulfillment")
        .forEach((control) => {
            const key = `customerPreference:${control.id}`;
            try {
                const value = localStorage.getItem(key);
                if (control.type === "checkbox" && value !== null)
                    control.checked = value === "true";
                if (control.tagName === "SELECT" && value)
                    control.value = value;
            } catch {}
            control.addEventListener("change", () => {
                try {
                    localStorage.setItem(
                        key,
                        control.type === "checkbox"
                            ? String(control.checked)
                            : control.value,
                    );
                } catch {}
            });
        });

    document.querySelector("#mark-all-read")?.addEventListener("click", () => {
        document
            .querySelectorAll(".notification-item.unread")
            .forEach((item) => {
                item.classList.remove("unread");
                item.querySelector(".badge")?.remove();
            });
    });

    document.addEventListener("click", (event) => {
        const reservationButton = event.target.closest(
            "[data-reservation-detail]",
        );
        if (reservationButton) {
            const row = reservationButton.closest("[data-reservation-receipt]");
            if (row && window.Swal) {
                const details = document.createElement("dl");
                details.className = "text-start mb-0";
                [
                    ["Reservation number", row.dataset.reference],
                    ["Customer", row.dataset.customer],
                    ["Date and time", row.dataset.date],
                    ["Daily slot number", row.dataset.slotNumber || "—"],
                    ["Type of laundry", row.dataset.laundryType || "—"],
                    ["Laundry service", row.dataset.service || "—"],
                    ["Status", row.dataset.status || "—"],
                ].forEach(([label, value]) => {
                    const line = document.createElement("div");
                    line.className = "d-flex justify-content-between gap-3 py-2 border-bottom";
                    const term = document.createElement("dt");
                    const description = document.createElement("dd");
                    term.className = "mb-0 text-secondary";
                    description.className = "mb-0 text-end fw-semibold";
                    term.textContent = label;
                    description.textContent = value;
                    line.append(term, description);
                    details.append(line);
                });
                window.Swal.fire({
                    title: `${row.dataset.reference} details`,
                    html: details,
                    confirmButtonText: "Close",
                });
            }
        }
    });
})();

(() => {
    const sidebar = document.querySelector("#sidebar");
    if (!sidebar) return;

    const mobileQuery = window.matchMedia?.("(max-width: 991px)");
    const toggle = document.createElement("button");
    toggle.type = "button";
    toggle.className = "mobile-sidebar-toggle";
    toggle.setAttribute("aria-label", "Open navigation menu");
    toggle.setAttribute("aria-controls", "sidebar");
    toggle.setAttribute("aria-expanded", "false");
    toggle.innerHTML = '<i class="bi bi-list" aria-hidden="true"></i>';

    const backdrop = document.createElement("button");
    backdrop.type = "button";
    backdrop.className = "mobile-sidebar-backdrop";
    backdrop.setAttribute("aria-label", "Close navigation menu");

    document.body.append(toggle, backdrop);

    const sync = () => {
        const open = sidebar.classList.contains("mobile-open");
        const isMobile = Boolean(mobileQuery?.matches);
        sidebar.inert = isMobile && !open;
        const mainContent = document.querySelector(".main");
        if (mainContent) mainContent.inert = isMobile && open;
        document.body.classList.toggle("navigation-open", isMobile && open);
        toggle.setAttribute("aria-expanded", String(open));
        toggle.setAttribute(
            "aria-label",
            open ? "Close navigation menu" : "Open navigation menu",
        );
        toggle.innerHTML = `<i class="bi ${open ? "bi-x-lg" : "bi-list"}" aria-hidden="true"></i>`;
        backdrop.classList.toggle(
            "is-visible",
            open && Boolean(mobileQuery?.matches),
        );
    };

    const close = () => {
        sidebar.classList.remove("mobile-open");
        sync();
    };

    toggle.addEventListener("click", () => {
        if (!mobileQuery?.matches) return;
        const opening = !sidebar.classList.contains("mobile-open");
        sidebar.classList.toggle("mobile-open", opening);
        sync();
        if (opening) {
            sidebar.querySelector("a.nav-link")?.focus();
        } else {
            toggle.focus();
        }
    });
    backdrop.addEventListener("click", close);
    sidebar
        .querySelectorAll("a.nav-link, button.sidebar-logout")
        .forEach((link) =>
            link.addEventListener("click", () => {
                if (mobileQuery?.matches) close();
            }),
        );
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && sidebar.classList.contains("mobile-open")) {
            close();
            toggle.focus();
            return;
        }

        if (event.key !== "Tab" || !sidebar.classList.contains("mobile-open")) {
            return;
        }

        const focusable = sidebar.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled])',
        );
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last?.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first?.focus();
        }
    });
    mobileQuery?.addEventListener("change", () => {
        sidebar.classList.remove("mobile-open");
        sync();
    });
    sync();
})();
