// Ask before destructive actions: <button data-confirm="...">
document.addEventListener('click', function (e) {
  const el = e.target.closest('[data-confirm]');
  if (el && !confirm(el.getAttribute('data-confirm'))) e.preventDefault();
});

// Live filter for lists/tables: <input data-filter="#tableId">
document.querySelectorAll('[data-filter]').forEach(function (input) {
  const target = document.querySelector(input.getAttribute('data-filter'));
  if (!target) return;
  input.addEventListener('input', function () {
    const q = input.value.toLowerCase().trim();
    target.querySelectorAll('[data-row]').forEach(function (r) {
      r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
});

// Attendance: mark everyone with one status
document.querySelectorAll('[data-mark-all]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    const v = btn.getAttribute('data-mark-all');
    document.querySelectorAll('.att-choices input[value="' + v + '"]').forEach(function (i) {
      if (i.closest('[data-row]').style.display !== 'none') i.checked = true;
    });
    updateAttCount();
  });
});
function updateAttCount() {
  const out = document.getElementById('att-count');
  if (!out) return;
  const c = { present: 0, late: 0, excused: 0, absent: 0 };
  document.querySelectorAll('.att-choices input:checked').forEach(function (i) { c[i.value]++; });
  out.textContent = 'Baje: ' + c.present + ' · Bakerewe: ' + c.late + ' · Uruhushya: ' + c.excused + ' · Ntibaje: ' + c.absent;
}
document.addEventListener('change', function (e) { if (e.target.closest('.att-choices')) updateAttCount(); });
updateAttCount();

// Chat: keep newest message in view
document.querySelectorAll('.chat').forEach(function (c) { c.scrollTop = c.scrollHeight; });

// Campaign form: show custom share fields only when needed
const shareMode = document.getElementById('share_mode');
if (shareMode) {
  const toggle = function () {
    document.querySelectorAll('[data-share]').forEach(function (el) {
      el.style.display = el.getAttribute('data-share').split(' ').includes(shareMode.value) ? '' : 'none';
    });
  };
  shareMode.addEventListener('change', toggle); toggle();
}
