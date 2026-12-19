// Theme toggle (remembered in the browser) + show/hide password + submit loading state
(function(){
  const root=document.documentElement;
  root.setAttribute('data-theme',localStorage.getItem('sn-theme')||'dark');
  document.addEventListener('click',function(e){
    const t=e.target.closest('#themeToggle');
    if(t){const n=root.getAttribute('data-theme')==='dark'?'light':'dark';
      root.setAttribute('data-theme',n);localStorage.setItem('sn-theme',n);}
    const p=e.target.closest('[data-toggle-pass]');
    if(p){const i=document.querySelector(p.dataset.togglePass);i.type=i.type==='password'?'text':'password';}
  });
  document.addEventListener('submit',function(e){
    const b=e.target.querySelector('button[type=submit]');
    if(b){b.disabled=true;b.innerHTML='<span class="spinner-border spinner-border-sm me-2"></span>Please wait...';}
  });
})();
