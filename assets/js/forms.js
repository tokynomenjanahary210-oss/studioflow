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

const rateQuoteForm = document.querySelector('[data-rate-quote]');
if (rateQuoteForm) {
    const quoteOutput = document.getElementById('rate-quote');
    const startInput = rateQuoteForm.querySelector('[name="starts_at"]');
    const hoursInput = rateQuoteForm.querySelector('[name="duration_hours"]');
    const quoteRoomInput = rateQuoteForm.querySelector('[name="room_id"]');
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
        try {
            const response = await fetch('/reservations/tarif?' + parameters.toString(), {
                headers: { 'Accept': 'application/json' }
            });
            const quote = await response.json();
            if (requestNumber !== quoteRequestNumber) {
                return;
            }
            if (!response.ok) {
                quoteOutput.textContent = 'Le tarif n’a pas pu être calculé.';
            } else if (!quote.configured) {
                quoteOutput.textContent = 'Aucun tarif n’est configuré pour cette salle à cette date. La réservation pourra tout de même être envoyée.';
            } else {
                const formatAmount = new Intl.NumberFormat('fr-FR').format(quote.total_amount);
                const formatHourlyRate = new Intl.NumberFormat('fr-FR').format(quote.price_per_hour);
                quoteOutput.textContent = formatHourlyRate + ' Ar par heure × ' + quote.hours + ' h = ' + formatAmount + ' Ar';
            }
        } catch (error) {
            if (requestNumber === quoteRequestNumber) {
                quoteOutput.textContent = 'Le tarif n’a pas pu être chargé. La réservation pourra toujours être envoyée.';
            }
        }
    };

    rateQuoteForm.addEventListener('input', updateRateQuote);
    rateQuoteForm.addEventListener('change', updateRateQuote);
}

document.addEventListener('submit', function (event) {
    const form = event.target;
    const button = form.querySelector('button[type="submit"]');

    if (!button) {
        return;
    }

    button.disabled = true;
    button.textContent = 'Envoi en cours…';
    button.setAttribute('aria-live', 'polite');
});
