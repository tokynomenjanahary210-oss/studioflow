const roomSelect = document.querySelector('[data-reservation-room]');
if (roomSelect) {
    const equipmentGroups = document.querySelectorAll('[data-room-equipment]');
    const filterRoomEquipment = function () {
        equipmentGroups.forEach(function (group) {
            const visible = roomSelect.value === '' || group.dataset.roomId === roomSelect.value;
            group.hidden = !visible;
            if (!visible) {
                group.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) {
                    checkbox.checked = false;
                });
            }
        });
    };
    roomSelect.addEventListener('change', filterRoomEquipment);
    filterRoomEquipment();
}

const firstInvalidField = document.querySelector('[aria-invalid="true"]');
if (firstInvalidField) {
    firstInvalidField.focus();
}

document.querySelectorAll('form[data-search-debounce]').forEach(function (form) {
    const searchInput = form.querySelector('input[type="search"]');
    if (!searchInput) {
        return;
    }

    let searchTimer;
    searchInput.addEventListener('input', function () {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(function () {
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        }, 450);
    });
});

const rateQuoteForm = document.querySelector('[data-rate-quote]');
if (rateQuoteForm) {
    const quoteOutput = document.getElementById('rate-quote');
    const startInput = rateQuoteForm.querySelector('[name="starts_at"]');
    const hoursInput = rateQuoteForm.querySelector('[name="duration_hours"]');
    const quoteRoomInput = rateQuoteForm.querySelector('[name="room_id"]');
    const serviceInputs = rateQuoteForm.querySelectorAll('[name="services[]"]');
    let quoteRequestNumber = 0;

    const updateRateQuote = async function () {
        const roomId = rateQuoteForm.dataset.fixedRoomId || (quoteRoomInput ? quoteRoomInput.value : '');
        const date = startInput ? startInput.value.slice(0, 10) : '';
        const hours = hoursInput ? hoursInput.value : '';
        const requestNumber = ++quoteRequestNumber;

        if (!roomId || !date || !hours || Number(hours) < 1 || !Number.isInteger(Number(hours))) {
            quoteOutput.textContent = 'Choisis la salle, la date de début et une durée en heures pour afficher le tarif.';
            return;
        }

        quoteOutput.textContent = 'Calcul du tarif…';
        const parameters = new URLSearchParams({ room_id: roomId, date: date, hours: hours });
        serviceInputs.forEach(function (input) {
            if (input.checked) {
                parameters.append('services[]', input.value);
            }
        });
        try {
            const response = await fetch('/reservations/tarif?' + parameters.toString(), {
                headers: { 'Accept': 'application/json' }
            });
            const quote = await response.json();
            if (requestNumber !== quoteRequestNumber) {
                return;
            }
            if (!response.ok) {
                quoteOutput.textContent = quote.error || 'Le tarif n’a pas pu être calculé.';
            } else {
                const formatAmount = function (amount) {
                    return new Intl.NumberFormat('fr-FR').format(amount) + ' Ar';
                };
                const parts = [];
                if (quote.configured) {
                    parts.push('Salle : ' + formatAmount(quote.price_per_hour) + '/h × ' + quote.hours + ' h = ' + formatAmount(quote.room_total));
                } else {
                    parts.push('Aucun tarif de salle n’est configuré pour cette date.');
                }
                if (quote.services.length > 0) {
                    const serviceSummary = quote.services.map(function (service) {
                        const unit = service.unit === 'heure' ? 'h' : (service.unit === 'jour' ? 'jour' : 'titre');
                        return service.name + ' : ' + service.quantity + ' ' + unit + ' = ' + formatAmount(service.total);
                    });
                    parts.push('Prestations : ' + serviceSummary.join(' · ') + ' (total ' + formatAmount(quote.services_total) + ')');
                }
                if (quote.total_amount !== null) {
                    parts.push('Total estimé : ' + formatAmount(quote.total_amount));
                } else if (quote.services.length > 0) {
                    parts.push('Total des prestations : ' + formatAmount(quote.services_total));
                }
                quoteOutput.textContent = parts.join(' ');
            }
        } catch (error) {
            if (requestNumber === quoteRequestNumber) {
                quoteOutput.textContent = 'Le tarif n’a pas pu être chargé. La réservation pourra toujours être envoyée.';
            }
        }
    };

    rateQuoteForm.addEventListener('input', updateRateQuote);
    rateQuoteForm.addEventListener('change', updateRateQuote);
    updateRateQuote();
}

document.addEventListener('submit', function (event) {
    const form = event.target;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
    }

    const button = form.querySelector('button[type="submit"]');

    if (!button) {
        return;
    }

    button.dataset.originalText = button.textContent;
    button.disabled = true;
    button.textContent = 'Envoi en cours…';
    button.setAttribute('aria-live', 'polite');
});

document.querySelectorAll('form.filter-form input[type="search"]').forEach(function (input) {
    let timer = null;
    input.addEventListener('input', function () {
        window.clearTimeout(timer);
        timer = window.setTimeout(function () {
            input.form.submit();
        }, 300);
    });
});

window.addEventListener('pageshow', function () {
    document.querySelectorAll('button[type="submit"]:disabled').forEach(function (button) {
        button.disabled = false;
        if (button.dataset.originalText) {
            button.textContent = button.dataset.originalText;
        }
    });
});
