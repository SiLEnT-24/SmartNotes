(function () {
  const app = document.getElementById('pdfApp'); if (!app || !window.pdfjsLib) return;
  pdfjsLib.GlobalWorkerOptions.workerSrc = app.dataset.worker;
  const cv = document.getElementById('cv'), ctx = cv.getContext('2d'), msg = document.getElementById('msg');
  let pdf = null, page = 1, scale = 1.2, busy = false, queued = null;
  let saveT;
  function show() { document.getElementById('pg').textContent = page;
    if (app.dataset.csrf) { clearTimeout(saveT); saveT = setTimeout(() => { const fd = new FormData(); fd.append('csrf', app.dataset.csrf); fd.append('note_id', app.dataset.id); fd.append('page', page); fetch(app.dataset.progress, { method: 'POST', body: fd }); }, 800); } }
  function render(n) {
    busy = true;
    pdf.getPage(n).then(p => { const vp = p.getViewport({ scale }); cv.width = vp.width; cv.height = vp.height;
      return p.render({ canvasContext: ctx, viewport: vp }).promise; })
      .then(() => { busy = false; show(); if (queued !== null) { const q = queued; queued = null; render(q); } });
  }
  function go(n) { if (!pdf || n < 1 || n > pdf.numPages) return; page = n; busy ? queued = n : render(n); }
  pdfjsLib.getDocument(app.dataset.src).promise.then(d => {
    pdf = d; document.getElementById('pc').textContent = d.numPages; msg.remove(); cv.classList.remove('d-none');
    d.getPage(1).then(p => { const w = document.getElementById('wrap').clientWidth - 30; scale = Math.min(1.6, Math.max(.6, w / p.getViewport({ scale: 1 }).width)); const st = Math.min(Math.max(1, +app.dataset.start || 1), d.numPages); page = st; render(st); });
  }).catch(() => { msg.innerHTML = '<i class="bi bi-exclamation-triangle"></i> Could not load this PDF.'; });
  document.getElementById('prev').onclick = () => go(page - 1);
  document.getElementById('next').onclick = () => go(page + 1);
  document.getElementById('zin').onclick = () => { scale = Math.min(3, scale + .2); go(page); };
  document.getElementById('zout').onclick = () => { scale = Math.max(.4, scale - .2); go(page); };
  document.getElementById('full').onclick = () => app.requestFullscreen && app.requestFullscreen();
  document.addEventListener('keydown', e => { if (e.key === 'ArrowRight') go(page + 1); if (e.key === 'ArrowLeft') go(page - 1); });
})();
