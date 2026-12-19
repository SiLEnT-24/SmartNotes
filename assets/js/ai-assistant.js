(function () {
  const app = document.getElementById('aiApp'); if (!app) return;
  const $ = id => document.getElementById(id), csrf = app.dataset.csrf, enabled = app.dataset.enabled === '1';
  const src = $('src'); src.addEventListener('input', () => $('cnt').textContent = src.value.length);
  pdfjsLib.GlobalWorkerOptions.workerSrc = app.dataset.worker;

  $('loadNote').onclick = async () => {
    const id = $('noteSel').value; if (!id) return;
    const btn = $('loadNote'); btn.disabled = true; btn.textContent = 'Reading...';
    try {
      const pdf = await pdfjsLib.getDocument(app.dataset.base + '/stream.php?type=note&id=' + id).promise; let text = '';
      for (let p = 1; p <= Math.min(pdf.numPages, 25) && text.length < 12000; p++) {
        const c = await (await pdf.getPage(p)).getTextContent(); text += c.items.map(i => i.str).join(' ') + '\n';
      }
      src.value = text.trim().slice(0, 12000); $('cnt').textContent = src.value.length;
      if (src.value.length < 80) alert('Very little text found – this PDF may be scanned images. Paste text manually instead.');
    } catch (e) { alert('Could not read that PDF.'); }
    btn.disabled = false; btn.textContent = 'Load text';
  };

  async function post(url, data) {
    const fd = new FormData(); fd.append('csrf', csrf); for (const k in data) fd.append(k, data[k]);
    try { return await (await fetch(app.dataset.base + '/api/ai/' + url, { method: 'POST', body: fd })).json(); }
    catch (e) { return { ok: false, error: 'Network problem. Check your connection and try again.' }; }
  }
  function show(el, r) { el.textContent = ''; const d = document.createElement('div'); d.style.whiteSpace = 'pre-wrap'; d.className = r.ok ? '' : 'alert alert-danger'; d.textContent = r.ok ? r.text : r.error; el.appendChild(d); }
  function load(el) { el.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Thinking... (free tier can take a few seconds)'; }

  function renderMcq(el, raw) {
    let qs; try { qs = JSON.parse(raw.replace(/^```(?:json)?|```$/gim, '').trim()); } catch (e) { return show(el, { ok: true, text: raw }); }
    el.textContent = ''; let score = 0, done = 0;
    qs.forEach((q, i) => {
      const box = document.createElement('div'); box.className = 'mb-3'; const h = document.createElement('strong'); h.textContent = (i + 1) + '. ' + q.q; box.appendChild(h);
      const ex = document.createElement('div'); ex.className = 'small text-info mt-1 d-none'; ex.textContent = 'Explanation: ' + (q.explanation || '');
      q.options.forEach((o, j) => {
        const b = document.createElement('button'); b.className = 'btn btn-outline-light btn-sm d-block my-1 text-start'; b.textContent = String.fromCharCode(65 + j) + '. ' + o;
        b.onclick = () => { box.querySelectorAll('button').forEach(x => x.disabled = true); b.className = 'btn btn-sm d-block my-1 text-start ' + (j === q.answer ? 'btn-success' : 'btn-danger');
          if (j === q.answer) score++; else box.querySelectorAll('button')[q.answer].className = 'btn btn-sm btn-success d-block my-1 text-start';
          ex.classList.remove('d-none'); if (++done === qs.length) el.insertAdjacentHTML('beforeend', '<div class="alert alert-info">Score: ' + score + ' / ' + qs.length + '</div>'); };
        box.appendChild(b);
      });
      box.appendChild(ex); el.appendChild(box);
    });
  }

  const map = { summary: 'summarize.php', mcq: 'generate-mcq.php', questions: 'important-questions.php', explain: 'explain.php' };
  document.querySelectorAll('[data-run]').forEach(btn => btn.onclick = async () => {
    const k = btn.dataset.run, out = $('o-' + k); if (!enabled) return show(out, { ok: false, error: 'AI features are unavailable right now.' });
    load(out); btn.disabled = true;
    const data = k === 'explain' ? { topic: $('topic').value, level: $('level').value } : { text: src.value, count: $('mcqN').value };
    const r = await post(map[k], data); btn.disabled = false;
    k === 'mcq' && r.ok ? renderMcq(out, r.text) : show(out, r);
  });

  const box = $('chatBox'); box.scrollTop = box.scrollHeight;
  async function send() {
    const m = $('chatIn').value.trim(); if (!m) return; if (!enabled) return alert('AI features are unavailable right now.');
    $('chatIn').value = ''; const u = document.createElement('div'); u.className = 'text-end mb-1'; u.innerHTML = '<span class="badge bg-primary text-wrap text-start"></span>'; u.firstChild.textContent = m; box.appendChild(u);
    const a = document.createElement('div'); a.className = 'mb-2 small'; a.style.whiteSpace = 'pre-wrap'; a.textContent = 'Thinking...'; box.appendChild(a); box.scrollTop = box.scrollHeight;
    const r = await post('chatbot.php', { message: m }); a.textContent = r.ok ? r.text : r.error; if (!r.ok) a.className += ' text-danger'; box.scrollTop = box.scrollHeight;
  }
  $('chatSend').onclick = send; $('chatIn').addEventListener('keydown', e => { if (e.key === 'Enter') send(); });
  $('chatClear').onclick = async () => { if (confirm('Clear the whole chat?')) { await post('chatbot.php', { action: 'clear' }); box.innerHTML = ''; } };
})();
