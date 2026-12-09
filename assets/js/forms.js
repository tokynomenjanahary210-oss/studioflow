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
