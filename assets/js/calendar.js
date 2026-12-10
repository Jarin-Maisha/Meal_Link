/**
 * MealLink Interactive Meal Calendar
 * Fetches monthly bookings from backend/bookings/get_calendar_events.php
 * and populates day cells and selected-day details.
 */

document.addEventListener('DOMContentLoaded', () => {
    const calendarRoot = document.getElementById('mealCalendarApp');
    if (!calendarRoot) {
        return;
    }

    const basePath = document.body.getAttribute('data-base-path') || '../';
    const gridEl = document.getElementById('calendarGrid');
    const monthTitleEl = document.getElementById('calendarMonthTitle');
    const prevBtn = document.getElementById('prevMonthBtn');
    const nextBtn = document.getElementById('nextMonthBtn');
    const dayPanelDateEl = document.getElementById('selectedDayTitle');
    const dayPanelListEl = document.getElementById('selectedDayList');
    const bookingDateInput = document.getElementById('bookingDateInput');

    const now = new Date();
    let currentYear = now.getFullYear();
    let currentMonth = now.getMonth(); // 0-indexed
    let selectedDateIso = formatIsoDate(now);
    let cachedEvents = [];

    const loadMonth = async () => {
        const monthStr = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}`;
        const labelDate = new Date(currentYear, currentMonth, 1);
        monthTitleEl.textContent = labelDate.toLocaleDateString('en-US', {
            month: 'long',
            year: 'numeric',
        });

        try {
            const resp = await fetch(`${basePath}backend/bookings/get_calendar_events.php?month=${encodeURIComponent(monthStr)}`);
            if (!resp.ok) {
                throw new Error('Failed to load calendar events');
            }
            const payload = await resp.json();
            cachedEvents = Array.isArray(payload.events) ? payload.events : [];
        } catch (_err) {
            cachedEvents = [];
        }

        renderGrid();
        renderDayDetails(selectedDateIso);
    };

    const renderGrid = () => {
        const weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        gridEl.innerHTML = '';

        weekdays.forEach((dayName) => {
            const header = document.createElement('div');
            header.className = 'calendar-weekday';
            header.textContent = dayName;
            gridEl.appendChild(header);
        });

        const firstDay = new Date(currentYear, currentMonth, 1).getDay();
        const totalDays = new Date(currentYear, currentMonth + 1, 0).getDate();
        const todayIso = formatIsoDate(new Date());

        for (let i = 0; i < firstDay; i += 1) {
            const emptyCell = document.createElement('div');
            emptyCell.className = 'calendar-cell is-empty';
            gridEl.appendChild(emptyCell);
        }

        for (let day = 1; day <= totalDays; day += 1) {
            const cellDate = new Date(currentYear, currentMonth, day);
            const dateIso = formatIsoDate(cellDate);
            const dayEvents = cachedEvents.filter((ev) => ev.booking_date === dateIso);

            const cell = document.createElement('button');
            cell.type = 'button';
            cell.className = 'calendar-cell';
            if (dateIso === todayIso) {
                cell.classList.add('is-today');
            }
            if (dateIso === selectedDateIso) {
                cell.classList.add('is-selected');
            }

            const numSpan = document.createElement('span');
            numSpan.className = 'calendar-day-num';
            numSpan.textContent = String(day);
            cell.appendChild(numSpan);

            dayEvents.slice(0, 3).forEach((ev) => {
                const chip = document.createElement('span');
                chip.className = `calendar-event-chip slot-${ev.meal_slot}`;
                chip.textContent = `${capitalize(ev.meal_slot)}: ${ev.item_name}`;
                cell.appendChild(chip);
            });

            if (dayEvents.length > 3) {
                const more = document.createElement('span');
                more.className = 'form-hint';
                more.textContent = `+${dayEvents.length - 3} more`;
                cell.appendChild(more);
            }

            cell.addEventListener('click', () => {
                selectedDateIso = dateIso;
                if (bookingDateInput) {
                    bookingDateInput.value = dateIso;
                }
                renderGrid();
                renderDayDetails(dateIso);
            });

            gridEl.appendChild(cell);
        }
    };

    const renderDayDetails = (dateIso) => {
        dayPanelDateEl.textContent = `Scheduled Meals for ${dateIso}`;
        const items = cachedEvents.filter((ev) => ev.booking_date === dateIso);
        dayPanelListEl.innerHTML = '';

        if (!items.length) {
            const empty = document.createElement('p');
            empty.className = 'text-muted';
            empty.textContent = 'No meals booked for this date yet. Use the booking form to schedule one.';
            dayPanelListEl.appendChild(empty);
            return;
        }

        items.forEach((ev) => {
            const row = document.createElement('div');
            row.className = 'feedback-item';

            const meta = document.createElement('div');
            meta.className = 'feedback-meta';

            const title = document.createElement('strong');
            title.textContent = `${capitalize(ev.meal_slot)} — ${ev.item_name}`;

            const status = document.createElement('span');
            status.className = 'badge badge-info';
            status.textContent = ev.booking_status.replaceAll('_', ' ').toUpperCase();

            meta.appendChild(title);
            meta.appendChild(status);

            const sub = document.createElement('p');
            sub.className = 'text-muted';
            sub.textContent = `${ev.restaurant_name} · Qty: ${ev.quantity} · $${Number(ev.total_price).toFixed(2)}`;

            row.appendChild(meta);
            row.appendChild(sub);
            dayPanelListEl.appendChild(row);
        });
    };

    prevBtn.addEventListener('click', () => {
        currentMonth -= 1;
        if (currentMonth < 0) {
            currentMonth = 11;
            currentYear -= 1;
        }
        loadMonth();
    });

    nextBtn.addEventListener('click', () => {
        currentMonth += 1;
        if (currentMonth > 11) {
            currentMonth = 0;
            currentYear += 1;
        }
        loadMonth();
    });

    loadMonth();
});

function formatIsoDate(date) {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

function capitalize(str) {
    if (!str) {
        return '';
    }
    return str.charAt(0).toUpperCase() + str.slice(1);
}
