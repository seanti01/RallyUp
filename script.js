// Live search on the venues page
function searchVenues() {
  var q = document.getElementById('venueSearch').value.toLowerCase();
  var cards = document.querySelectorAll('.venue-card');
  for (var i = 0; i < cards.length; i++) {
    cards[i].hidden = cards[i].dataset.name.toLowerCase().indexOf(q) == -1;
  }
}

// Show only the open plays of the chosen skill level
function filterSport(level, btn) {
  var cards = document.querySelectorAll('.play-card');
  for (var i = 0; i < cards.length; i++) {
    cards[i].hidden = !(level == 'all' || cards[i].dataset.sport == level);
  }
  var chips = document.querySelectorAll('.chip');
  for (var j = 0; j < chips.length; j++) { chips[j].classList.remove('active'); }
  btn.classList.add('active');
}

// Fill the join popup with the chosen open play
function openJoin(btn) {
  document.getElementById('joinTitle').textContent = 'Join ' + btn.dataset.title;
  document.getElementById('joinPlay').value = btn.dataset.id;
  var n = document.getElementById('joinSlots');
  n.max = btn.dataset.left;
  n.value = 1;
}

// Booking page: chosen time and live total
function pickTime(key, label) { document.getElementById('picked-' + key).textContent = label; }
function updateTotal(key) {
  var sel = document.getElementById('hours-' + key);
  document.getElementById('total-' + key).textContent = 'P' + (sel.value * sel.dataset.rate);
}

// Open the tab named in the link, like manager.php#tabCourt
if (location.hash) {
  var tabBtn = document.querySelector('[data-bs-target="' + location.hash + '"]');
  if (tabBtn) { new bootstrap.Tab(tabBtn).show(); }
}

// Show a small preview of the chosen avatar photo
function previewAvatar(input) {
  var img = document.getElementById('avatarPreview');
  if (input.files && input.files[0]) {
    img.src = URL.createObjectURL(input.files[0]);
    img.hidden = false;
  }
}
