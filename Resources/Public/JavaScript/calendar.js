/**
 * Terminkalender im Backend:
 * - Klick auf eine freie Stelle öffnet „Neuer Termin“ mit Datum, Uhrzeit und Ressource
 * - schmale Bildschirme starten in der Tagesansicht
 * - Rückfrage vor dem Absagen
 */
const root = document.querySelector('.tk[data-new-url]');

if (root) {
  if (root.dataset.explicitView === '0' && window.matchMedia('(max-width: 767px)').matches) {
    window.location.replace(root.dataset.dayUrl);
  }

  const minMinute = Number(root.dataset.minMinute);
  const ppm = Number(root.dataset.ppm);
  const interval = Number(root.dataset.interval) || 15;

  root.addEventListener('click', (event) => {
    const lane = event.target.closest('.tk-lane');
    if (!lane || event.target.closest('.tk-booking') || lane.dataset.resource === '0') {
      return;
    }
    const y = event.clientY - lane.getBoundingClientRect().top;
    const minute = Math.floor((minMinute + y / ppm) / interval) * interval;
    const time = String(Math.floor(minute / 60)).padStart(2, '0') + ':' + String(minute % 60).padStart(2, '0');
    const url = new URL(root.dataset.newUrl, window.location.href);
    url.searchParams.set('date', lane.dataset.date);
    url.searchParams.set('time', time);
    url.searchParams.set('resource', lane.dataset.resource);
    window.location.href = url.toString();
  });

  // Vorschau der Uhrzeit beim Überfahren
  root.addEventListener('mousemove', (event) => {
    const lane = event.target.closest('.tk-lane');
    if (!lane || event.target.closest('.tk-booking') || lane.dataset.resource === '0') {
      return;
    }
    const y = event.clientY - lane.getBoundingClientRect().top;
    const minute = Math.floor((minMinute + y / ppm) / interval) * interval;
    lane.title = (root.dataset.newTitle || '%s').replace('%s', Math.floor(minute / 60) + ':' + String(minute % 60).padStart(2, '0'));
  });
}

document.querySelectorAll('[data-tk-confirm]').forEach((button) => {
  button.addEventListener('click', (event) => {
    if (!window.confirm(button.dataset.tkConfirm)) {
      event.preventDefault();
    }
  });
});

// Leistungen: Zeilen für Dauer und Preis hinzufügen und entfernen
const rows = document.querySelector('[data-tk-rows]');
if (rows) {
  let counter = rows.querySelectorAll('[data-tk-row]').length + 100;
  document.querySelector('[data-tk-add-row]')?.addEventListener('click', () => {
    const all = rows.querySelectorAll('[data-tk-row]');
    const row = all[all.length - 1].cloneNode(true);
    counter++;
    row.querySelectorAll('input').forEach((input) => {
      input.name = input.name.replace(/\[variants\]\[\d+\]/, '[variants][' + counter + ']');
      input.value = input.type === 'hidden' ? '0' : '';
    });
    rows.appendChild(row);
    row.querySelector('input[type="number"]').focus();
  });
  rows.addEventListener('click', (event) => {
    const button = event.target.closest('[data-tk-remove-row]');
    if (!button) {
      return;
    }
    const row = button.closest('[data-tk-row]');
    if (rows.querySelectorAll('[data-tk-row]').length > 1) {
      row.remove();
    } else {
      row.querySelectorAll('input:not([type="hidden"])').forEach((input) => { input.value = ''; });
    }
  });
}

// Arbeitszeiten: Tag freigeben, Montag übertragen
document.querySelectorAll('[data-tk-clear-day]').forEach((button) => {
  button.addEventListener('click', () => {
    button.closest('.tk-hours-row').querySelectorAll('input[type="time"]').forEach((input) => { input.value = ''; });
  });
});
document.querySelector('[data-tk-copy-monday]')?.addEventListener('click', () => {
  const days = [...document.querySelectorAll('.tk-hours-row')];
  const monday = [...days[0].querySelectorAll('input[type="time"]')].map((input) => input.value);
  days.slice(1, 6).forEach((day) => {
    day.querySelectorAll('input[type="time"]').forEach((input, i) => { input.value = monday[i]; });
  });
});
