// Filter pencarian tabel + optional filter dropdown status
function filterTable(inputId, tableId, selectId = null, countId = null, unitLabel = 'data') {
  const keyword = (document.getElementById(inputId)?.value || '').toLowerCase();
  const statusVal = selectId ? (document.getElementById(selectId)?.value || '').toLowerCase() : '';
  const rows = document.querySelectorAll('#' + tableId + ' tbody tr');
  let visible = 0;

  rows.forEach(row => {
    const text = row.textContent.toLowerCase();
    const rowStatus = (row.getAttribute('data-status') || '').toLowerCase();
    const matchKeyword = text.includes(keyword);
    const matchStatus = !statusVal || rowStatus === statusVal;

    if (matchKeyword && matchStatus) {
      row.style.display = '';
      visible++;
    } else {
      row.style.display = 'none';
    }
  });

  if (countId) {
    const el = document.getElementById(countId);
    if (el) el.textContent = visible + ' ' + unitLabel + ' ditampilkan';
  }
}

// Tutup modal saat klik area gelap di luar kotak modal
document.addEventListener('click', function (e) {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('show');
  }
});
