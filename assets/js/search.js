(function () {
  const inp = document.getElementById('searchBox'); if (!inp) return; const dl = document.getElementById('sugg'); let t;
  inp.addEventListener('input', () => { clearTimeout(t); t = setTimeout(async () => {
    if (inp.value.length < 2) return;
    try { const r = await (await fetch(inp.dataset.api + '?q=' + encodeURIComponent(inp.value))).json(); dl.innerHTML = ''; r.forEach(s => { const o = document.createElement('option'); o.value = s; dl.appendChild(o); }); } catch (e) {}
  }, 250); });
  const mic = document.getElementById('micBtn'), SR = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (!SR) { mic.style.display = 'none'; return; }
  mic.onclick = () => { const r = new SR(); r.lang = 'en-IN'; r.onresult = e => { inp.value = e.results[0][0].transcript; inp.form.submit(); }; r.onerror = () => alert('Voice search failed. Check microphone permission.'); r.start(); };
})();
