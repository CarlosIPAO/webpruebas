function getParam(name) {
  const url = new URL(window.location.href);
  return url.searchParams.get(name);
}

// Parámetros
const grupo = getParam('grupo') || 'SIN_GRUPO';
const csvParam = getParam('csv');
const csvFile = csvParam || 'clases_actual.csv';

// Mostrar título
document.addEventListener('DOMContentLoaded', function() {
  document.getElementById('titulo').innerText = 'Calendario de ' + grupo;
  document.getElementById('info').innerText = 'Fuente: ' + csvFile;

  const calendarEl = document.getElementById('calendar');

  const calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: 'dayGridMonth',
    locale: 'es',
    firstDay: 1,
    height: 'auto',
    headerToolbar: {
      left: 'prev,next today',
      center: 'title',
      right: 'dayGridMonth,timeGridWeek'
    }
  });

  Papa.parse(csvFile, {
    download: true,
    header: true,
    complete: function(results) {

      const eventos = results.data
        .filter(row => row.GRUPO === grupo)
        .map(row => ({
          title: `${row.PARTE || ''} - Prof: ${row.PROFESOR || ''}`,
          start: `${row.FECHA}T${row.HORA_INICIO}:00`,
          end: `${row.FECHA}T${row.HORA_FIN}:00`,
          extendedProps: {
            OBSERVACIONES: row.OBSERVACIONES
          }
        }));

      calendar.addEventSource(eventos);
      calendar.render();
    },
    error: function(err) {
      console.error("PapaParse error", err);
    }
  });
});