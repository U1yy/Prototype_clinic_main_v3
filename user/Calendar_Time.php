<?php
// Partial: Calendar and time selection for appointment form
// Expects $time_slots array from including page.
// Each $time_slots item: ['time' => '08:00am', 'value' => '08:00:00', 'booked' => false]
?>

<div class="calendar-section">
  <h2>Choose a Date:</h2>
  <div class="month-nav">
    <button type="button" id="prevMonth">&laquo;</button>
    <div id="monthLabel"></div>
    <button type="button" id="nextMonth">&raquo;</button>
  </div>
  <div id="calendarGrid" class="calendar-grid"></div>

  <h2>Choose a Time:</h2>
  <div class="time-grid" id="timeGrid">
    <?php foreach ($time_slots as $slot): ?>
      <?php
        $timeValue = $slot['value']; // H:i:s
        $timeLabel = $slot['time'];  // h:ia
        $isBooked = $slot['booked'] ?? false;
        $class = "time-slot" . ($isBooked ? " disabled" : "");
      ?>
      <div class="<?= $class ?>" onclick="selectTime(this)" data-time="<?= htmlspecialchars($timeValue) ?>">
          <?= htmlspecialchars($timeLabel) ?>
      </div>
    <?php endforeach; ?>
  </div>

  <input type="hidden" name="date" id="selectedDate">
  <input type="hidden" name="time" id="selectedTime">
</div>

<script>
let cur = new Date();
let curYear = cur.getFullYear();
let curMonth = cur.getMonth();

function renderCalendar(year, month) {
  const grid = document.getElementById('calendarGrid');
  grid.innerHTML = '';

  const first = new Date(year, month, 1);
  const last = new Date(year, month + 1, 0);
  const startDay = first.getDay(); // 0=Sun .. 6=Sat

  // Day headers
  const days = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
  const headerRow = document.createElement('div');
  headerRow.className = 'calendar-row header';
  days.forEach(d => {
    const el = document.createElement('div');
    el.className = 'calendar-cell header-cell';
    el.textContent = d;
    headerRow.appendChild(el);
  });
  grid.appendChild(headerRow);

  let row = document.createElement('div');
  row.className = 'calendar-row';

  // Blank cells before first day
  for (let i = 0; i < startDay; i++) {
    const cell = document.createElement('div');
    cell.className = 'calendar-cell empty';
    row.appendChild(cell);
  }

  for (let d = 1; d <= last.getDate(); d++) {
    const cell = document.createElement('div');
    cell.className = 'calendar-cell date-cell';
    const cellDate = new Date(year, month, d);
    const iso = cellDate.getFullYear() + '-' 
              + String(cellDate.getMonth() + 1).padStart(2, '0') + '-' 
              + String(cellDate.getDate()).padStart(2, '0');
    cell.textContent = d;
    cell.dataset.date = iso;

    // Disable past dates
    const today = new Date();
    today.setHours(0,0,0,0);
    if (cellDate < today) {
      cell.classList.add('disabled');
    } else {
      cell.addEventListener('click', function(){ selectDate(this); });
    }

    row.appendChild(cell);
    if ((startDay + d) % 7 === 0) { 
      grid.appendChild(row); 
      row = document.createElement('div'); 
      row.className='calendar-row'; 
    }
  }

  if (row.children.length) grid.appendChild(row);

  // Update month label
  document.getElementById('monthLabel').textContent = first.toLocaleString(undefined, { month: 'long', year: 'numeric' });
}

// Select a date
function selectDate(el) {
  document.querySelectorAll('.date-cell').forEach(c => c.classList.remove('selected'));
  el.classList.add('selected');
  const date = el.dataset.date;
  document.getElementById('selectedDate').value = date;

  // Fetch unavailable times for selected date
  fetch('check_availability.php', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({date})
  }).then(r => r.json()).then(data => {
    document.querySelectorAll('.time-slot').forEach(slot => {
      const t = slot.dataset.time;
      if (data.unavailable && data.unavailable.includes(t)) {
        slot.classList.add('disabled');
        slot.classList.remove('selected');
      } else {
        slot.classList.remove('disabled');
      }
    });
    // Reset selected time when changing date
    document.getElementById('selectedTime').value = '';
  }).catch(err => console.error(err));
}

// Select a time
function selectTime(el) {
  if (el.classList.contains('disabled')) { 
    alert('This time slot is already booked.'); 
    return; 
  }
  document.querySelectorAll('.time-slot').forEach(s => s.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('selectedTime').value = el.dataset.time;
}

// Month navigation
document.getElementById('prevMonth').addEventListener('click', () => { 
  curMonth--; 
  if (curMonth < 0) { curMonth = 11; curYear--; } 
  renderCalendar(curYear, curMonth); 
});
document.getElementById('nextMonth').addEventListener('click', () => { 
  curMonth++; 
  if (curMonth > 11) { curMonth = 0; curYear++; } 
  renderCalendar(curYear, curMonth); 
});

// Initial render
renderCalendar(curYear, curMonth);
</script>
