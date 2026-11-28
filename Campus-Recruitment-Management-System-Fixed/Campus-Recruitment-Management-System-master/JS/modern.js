document.addEventListener('DOMContentLoaded',()=>{
  const menu=document.getElementById('menuToggle'),nav=document.getElementById('navLinks');
  menu?.addEventListener('click',()=>{const open=nav.classList.toggle('open');menu.setAttribute('aria-expanded',String(open));menu.textContent=open?'✕':'☰';});
  nav?.querySelectorAll('a').forEach(a=>a.addEventListener('click',()=>{nav.classList.remove('open');menu.setAttribute('aria-expanded','false');menu.textContent='☰';}));
  const toggle=document.getElementById('themeToggle');
  toggle?.addEventListener('click',()=>{document.body.classList.toggle('dark');toggle.textContent=document.body.classList.contains('dark')?'☀':'☾';});
  const show=document.getElementById('showPassword'),password=document.getElementById('pwd');
  show?.addEventListener('click',()=>{const reveal=password.type==='password';password.type=reveal?'text':'password';show.textContent=reveal?'Hide':'Show';});
  document.getElementById('forgotLink')?.addEventListener('click',e=>{e.preventDefault();alert('Please contact your campus placement administrator to reset your password.');});
  document.getElementById('year').textContent=new Date().getFullYear();
  const elements=document.querySelectorAll('.reveal');
  if('IntersectionObserver' in window){const observer=new IntersectionObserver(entries=>entries.forEach(entry=>{if(entry.isIntersecting){entry.target.classList.add('visible');observer.unobserve(entry.target);}}),{threshold:.12});elements.forEach(el=>observer.observe(el));}else elements.forEach(el=>el.classList.add('visible'));
  document.getElementById('loginForm')?.addEventListener('submit',e=>{const email=document.getElementById('uname').value.trim();if(!email){e.preventDefault();document.getElementById('uname').focus();}});
});
