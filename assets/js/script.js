function toggleForms(){
  document.getElementById('loginForm').classList.toggle('hidden');
  document.getElementById('registerForm').classList.toggle('hidden');
  var tabs=document.getElementById('authTabs');
  if(tabs) tabs.classList.toggle('hidden');
  var label=document.getElementById('accessLabel');
  if(label) label.textContent=document.getElementById('registerForm').classList.contains('hidden')?'Student Access':'Student Registration';
}
function currentTheme(){
  return document.documentElement.getAttribute('data-theme') || 'light';
}
function paintThemeIcon(){
  var dark = currentTheme() === 'dark';
  document.querySelectorAll('.theme-toggle').forEach(function(btn){
    var sun = btn.querySelector('.icon-sun');
    var moon = btn.querySelector('.icon-moon');
    if(sun) sun.style.display = dark ? '' : 'none';
    if(moon) moon.style.display = dark ? 'none' : '';
  });
}
function toggleTheme(){
  var next = currentTheme() === 'dark' ? 'light' : 'dark';
  document.body.classList.add('theme-anim');
  document.documentElement.setAttribute('data-theme', next);
  try{ localStorage.setItem('bl-theme', next); }catch(e){}
  paintThemeIcon();
  setTimeout(function(){ document.body.classList.remove('theme-anim'); }, 450);
}
function showPageLoader(text){
  var l = document.getElementById('pageLoader');
  if(!l){
    l = document.createElement('div');
    l.id = 'pageLoader';
    l.className = 'page-loader';
    l.innerHTML = '<div class="spinner"></div><p></p>';
    document.body.appendChild(l);
  }
  l.querySelector('p').textContent = text || 'Processing...';
  l.classList.add('show');
}
document.addEventListener('DOMContentLoaded',()=>{
  paintThemeIcon();
  var splash = document.getElementById('splash');
  if(splash){
    var seen = null;
    try{ seen = sessionStorage.getItem('bl-splash'); }catch(e){}
    if(seen){
      splash.remove();
    } else {
      setTimeout(function(){
        splash.classList.add('hide');
        try{ sessionStorage.setItem('bl-splash','1'); }catch(e){}
        setTimeout(function(){ if(splash.parentNode) splash.parentNode.removeChild(splash); }, 700);
      }, 1500);
    }
  }
  document.querySelectorAll('form').forEach(function(f){
    f.addEventListener('submit', function(){
      showPageLoader(f.getAttribute('data-loading') || 'Processing...');
    });
  });
  const s=document.querySelector('.search input');
  if(s){ s.addEventListener('keyup',e=>{ if(e.key==='Enter') e.target.form.submit(); }); }
  document.querySelectorAll('.sidebar nav a').forEach(a=>{
    a.addEventListener('click',()=>document.body.classList.remove('nav-open'));
  });
  document.addEventListener('keydown',e=>{
    if(e.key==='Escape') document.body.classList.remove('nav-open');
  });
});
