const $=s=>document.querySelector(s)
const slides=[...document.querySelectorAll('.slide')]
let current=0
function change(delta){
 current=(current+delta+slides.length)%slides.length
 slides.forEach((el,i)=>{el.classList.toggle('active',i===current);el.tabIndex=i===current?0:-1})
 $('#num').textContent=current+1
 $('#title').textContent=$('#'+slides[current].dataset.open+' h2').textContent
}
$('#next').onclick=()=>change(1)
$('#prev').onclick=()=>change(-1)
$('#expand').onclick=()=>slides[current].click()
function swipe(el,fn){
 let x,y
 el.ontouchstart=e=>{x=e.touches[0].clientX;y=e.touches[0].clientY}
 el.ontouchend=e=>{const dx=x-e.changedTouches[0].clientX;if(Math.abs(dx)>Math.max(55,Math.abs(y-e.changedTouches[0].clientY)))fn(Math.sign(dx))}
}
swipe($('.feature'),change)
document.querySelectorAll('[data-open]').forEach(el=>el.onclick=()=>{let d=$('#'+el.dataset.open);d.showModal();d.scrollTop=0})
document.querySelectorAll('dialog').forEach(d=>{
 const gallery=d.querySelector('.gallery'),items=[...gallery.children]
 let index=0
 function show(delta){
 index=(index+delta+items.length)%items.length
 items.forEach((item,i)=>{item.hidden=i!==index;if(item.hidden)item.pause?.()})
 if(items.length>1)d.querySelector('output').textContent=(index+1)+' / '+items.length
 }
 show(0)
 d.addEventListener("mediaadded",()=>{items.splice(0,items.length,...gallery.children);d.querySelector(".pager").hidden=items.length<2;show(0)})
 swipe(gallery,show)
 d.querySelectorAll('.step').forEach((el,i)=>el.onclick=()=>show(i?1:-1))
 d.onkeydown=e=>{if(e.target.tagName!=='VIDEO'&&['ArrowRight','ArrowLeft'].includes(e.key))show(e.key==='ArrowRight'?1:-1)}
 d.querySelector('.close').onclick=()=>d.close()
 d.onclick=e=>{if(e.target===d)d.close()}
 d.onclose=()=>items.forEach(item=>item.pause?.())
})
$('#menu').onclick=()=>$('#menu').setAttribute('aria-expanded',$('nav').classList.toggle('open'))
$('nav').onclick=()=>{$('nav').classList.remove('open');$('#menu').setAttribute('aria-expanded','false')}
function active(){document.querySelectorAll('nav a').forEach(a=>a.classList.toggle('current',a.hash===(location.hash||'#home')))}
active()
window.addEventListener('hashchange',active)

// GitHub Pages generates the manifest from the upload directories at publish time.
const root=new URL('./',location.href)
fetch(new URL('uploads.json',root)).then(r=>r.json()).then(paths=>{
 const changed=new Set()
 for(const path of paths){
  const match=/^\/uploads\/(waam|amr|chess)\/([^/]+)\.(\w+)$/i.exec(path)
  if(!match)continue
  const [,id,stem,ext]=match,dialog=document.getElementById(id)
  if(!dialog)continue
  const url=new URL(path.slice(1).split('/').map(encodeURIComponent).join('/'),root)
  const label=stem.replace(/[-_]/g,' ')
  if(/^(pdf|docx?|pptx?|xlsx?|txt|md|zip)$/i.test(ext)){
   const link=document.createElement('a')
   link.href=url.href
   link.textContent=label+' · '+ext.toUpperCase()
   link.className='btn'
   dialog.querySelector('.resources').append(link)
  }else if(/^(jpg|jpeg|webp|avif|png|gif|mp4|webm|m4v)$/i.test(ext)){
   const video=/^(mp4|webm|m4v)$/i.test(ext)
   const item=document.createElement(video?'video':'img')
   item.hidden=true
   if(video){item.controls=true;item.playsInline=true;item.preload='metadata';item.setAttribute('aria-label',label)}
   else{item.alt=label;item.loading='lazy'}
   item.src=url.href
   dialog.querySelector('.gallery').append(item)
   changed.add(dialog)
  }
 }
 changed.forEach(d=>d.dispatchEvent(new Event('mediaadded')))
}).catch(()=>console.info('Using bundled project files'))
