(() => {
  const dlg = document.getElementById('ask');
  document.querySelectorAll('[data-confirm]').forEach(f => f.addEventListener('submit', e => {
    if (f.dataset.ok) return;
    e.preventDefault();
    const btn = e.submitter;
    dlg.querySelector('p').textContent = f.dataset.confirm;
    dlg.querySelectorAll('button').forEach(b => b.onclick = () => { dlg.close(); if (b.value === 'yes') { f.dataset.ok = 1; f.requestSubmit(btn); } });
    dlg.showModal();
  }));
  const file = document.querySelector('.drop input'), img = document.querySelector('[data-preview]');
  if (file) file.onchange = () => { const x = file.files[0]; if (x) { img.src = URL.createObjectURL(x); img.hidden = false; } };
})();
