const overlay=document.getElementById('overlay');
const drawer=document.getElementById('drawer');
const openBtn=document.getElementById('openDrawer');

const profileBtn=document.getElementById('profileBtn');
const profileMenu=document.getElementById('profileMenu');

function openMenu(){
  if(!drawer||!overlay) return;
  drawer.classList.add('show');
  overlay.classList.add('show');
  if(openBtn) openBtn.setAttribute('aria-expanded','true');
}
function closeMenu(){
  if(!drawer||!overlay) return;
  drawer.classList.remove('show');
  overlay.classList.remove('show');
  if(openBtn) openBtn.setAttribute('aria-expanded','false');
}
if(openBtn) openBtn.addEventListener('click',openMenu);
if(overlay) overlay.addEventListener('click',()=>{closeMenu();hideProfile();});
document.querySelectorAll('.navlink').forEach(a=>a.addEventListener('click',closeMenu));

function toggleProfile(){
  if(!profileMenu) return;
  const show=!profileMenu.classList.contains('show');
  document.querySelectorAll('.dropdown.show').forEach(d=>d.classList.remove('show'));
  if(show){ profileMenu.classList.add('show'); profileBtn?.setAttribute('aria-expanded','true'); }
  else{ hideProfile(); }
}
function hideProfile(){
  if(profileMenu){ profileMenu.classList.remove('show'); }
  if(profileBtn){ profileBtn.setAttribute('aria-expanded','false'); }
}
if(profileBtn) profileBtn.addEventListener('click', (e)=>{e.stopPropagation(); toggleProfile();});
document.addEventListener('click', (e)=>{
  if(profileMenu && !profileMenu.contains(e.target) && !profileBtn.contains(e.target)){ hideProfile(); }
});
document.addEventListener('keydown',(e)=>{
  if(e.key==='Escape'){ closeMenu(); hideProfile(); }
});
