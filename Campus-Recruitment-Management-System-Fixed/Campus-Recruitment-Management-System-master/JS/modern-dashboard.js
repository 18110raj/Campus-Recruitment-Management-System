/* Small enhancement layer for legacy pages; no backend behavior is replaced. */
document.addEventListener('DOMContentLoaded',()=>{
  // Add an accessible current-page label to the title when legacy pages have no title.
  if(!document.title || document.title===''){document.title='CampusConnect | Placement Portal';}
  // Mark external links safely and improve keyboard focus visibility.
  document.querySelectorAll('a,button,input,select,textarea').forEach(el=>{el.addEventListener('focus',()=>el.classList.add('keyboard-focus'));el.addEventListener('blur',()=>el.classList.remove('keyboard-focus'));});
  // Make wide data tables usable on phones without altering their contents.
  document.querySelectorAll('table').forEach(table=>{if(!table.parentElement.classList.contains('table-responsive')){const wrap=document.createElement('div');wrap.className='table-responsive';table.parentNode.insertBefore(wrap,table);wrap.appendChild(table);}});
  // Subtle reveal animation for cards and dashboard blocks.
  const blocks=document.querySelectorAll('.well,.panel,.feature,.portal-card');
  if('IntersectionObserver' in window){const observer=new IntersectionObserver(entries=>entries.forEach(entry=>{if(entry.isIntersecting){entry.target.classList.add('modern-visible');observer.unobserve(entry.target);}}),{threshold:.06});blocks.forEach(el=>observer.observe(el));}
});
