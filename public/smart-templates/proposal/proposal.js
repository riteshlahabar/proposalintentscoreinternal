const PAGE=document.getElementById('smart-page').dataset;
const DEMO_URL=PAGE.demoUrl;
const SALES_WHATSAPP_NUMBER=PAGE.whatsapp;
function openSalesWhatsApp(message){const number=SALES_WHATSAPP_NUMBER.replace(/\D/g,'');if(!/^\d{10,15}$/.test(number)){return;}window.open('https://wa.me/'+number+'?text='+encodeURIComponent(message||'Hello, I would like to connect with Turnkey Infotech sales.'),'_blank','noopener');}
document.querySelectorAll('.wa-cta').forEach(link=>link.addEventListener('click',event=>{event.preventDefault();openSalesWhatsApp(link.dataset.message);}));
document.querySelectorAll('[data-open-booking]').forEach(btn=>btn.addEventListener('click',()=>{const overlay=document.getElementById('bookingOverlay');overlay.classList.add('open');document.body.style.overflow='hidden';renderCalendar();refreshTaken();}));
const bookingOverlay=document.getElementById('bookingOverlay'), calendarGrid=document.getElementById('calendarGrid'), slotList=document.getElementById('slotList');
let calendarMonth=new Date();calendarMonth.setDate(1);let chosenDate=null,chosenSlot=null;
const bookingRules=JSON.parse(PAGE.booking);
/* Booked times by date; null until the server has answered. */
let takenSlots=PAGE.takenUrl?null:{};
const pad=n=>String(n).padStart(2,'0'),dateKey=d=>d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate());
function freeSlots(date){const taken=takenSlots?.[dateKey(date)]||[];return bookingRules.slots.filter(slot=>!taken.includes(slot));}
function canPick(date){
  const today=new Date();today.setHours(0,0,0,0);const last=new Date(today);last.setFullYear(last.getFullYear()+1);
  return date>=today&&date<=last&&bookingRules.days.includes(date.getDay()||7)&&!bookingRules.closed_dates.includes(dateKey(date))&&freeSlots(date).length>0;
}
async function refreshTaken(){
  if(!PAGE.takenUrl){return;}
  const before=JSON.stringify(takenSlots);
  try{const response=await fetch(PAGE.takenUrl,{headers:{Accept:'application/json'},cache:'no-store'});if(response.ok){takenSlots=(await response.json()).taken;}}catch(error){/* The server still refuses a booked time. */}
  takenSlots=takenSlots||{};
  if(JSON.stringify(takenSlots)===before){return;}
  if(chosenSlot&&!freeSlots(chosenDate).includes(chosenSlot)){chosenSlot=null;}
  renderCalendar();renderSlots();
}
function renderCalendar(){const y=calendarMonth.getFullYear(),m=calendarMonth.getMonth();document.getElementById('monthLabel').textContent=calendarMonth.toLocaleDateString('en-IN',{month:'long',year:'numeric'});calendarGrid.innerHTML='';['S','M','T','W','T','F','S'].forEach(d=>{const el=document.createElement('span');el.textContent=d;calendarGrid.appendChild(el)});const first=new Date(y,m,1).getDay(),days=new Date(y,m+1,0).getDate();for(let i=0;i<first;i++){calendarGrid.appendChild(document.createElement('span'))}for(let day=1;day<=days;day++){const date=new Date(y,m,day),b=document.createElement('button');b.type='button';b.textContent=day;b.disabled=!canPick(date);b.classList.toggle('selected',!!chosenDate&&date.toDateString()===chosenDate.toDateString());b.addEventListener('click',()=>{chosenDate=date;chosenSlot=null;renderCalendar();renderSlots();refreshTaken()});calendarGrid.appendChild(b)}}
function renderSlots(){
  const note=text=>{const p=document.createElement('p');p.className='booking-note';p.textContent=text;slotList.appendChild(p);};
  slotList.innerHTML='';
  if(!chosenDate){return note('Select a '+bookingRules.day_word+' to view available time slots.');}
  if(!takenSlots){return note('Loading available times...');}
  const free=freeSlots(chosenDate);
  if(!free.length){return note('No times left on this date. Please choose another date.');}
  free.forEach(slot=>{const b=document.createElement('button');b.type='button';b.textContent=slot;b.classList.toggle('selected',chosenSlot===slot);b.addEventListener('click',()=>{chosenSlot=slot;renderSlots()});slotList.appendChild(b)});
}
document.getElementById('prevMonth').addEventListener('click',()=>{calendarMonth.setMonth(calendarMonth.getMonth()-1);renderCalendar()});document.getElementById('nextMonth').addEventListener('click',()=>{calendarMonth.setMonth(calendarMonth.getMonth()+1);renderCalendar()});
document.getElementById('bookingClose').addEventListener('click',closeBooking);bookingOverlay.addEventListener('click',e=>{if(e.target===bookingOverlay)closeBooking()});document.addEventListener('keydown',e=>{if(e.key==='Escape')closeBooking()});function closeBooking(){bookingOverlay.classList.remove('open');document.body.style.overflow=''}
renderCalendar();renderSlots();
function showBookingStatus(text,isError){const status=document.getElementById('bookingStatus');status.textContent=text;status.classList.toggle('error',isError);status.classList.add('show');}
async function saveBooking(f){
  if(!PAGE.bookUrl){throw new Error('Booking works on a client link, not in this preview.');}
  const response=await fetch(PAGE.bookUrl,{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify({name:f.get('name'),whatsapp:f.get('whatsapp'),date:dateKey(chosenDate),time:chosenSlot})});
  if(response.ok){return;}
  const body=await response.json().catch(()=>({}));
  throw new Error(response.status===422?Object.values(body.errors||{})[0]?.[0]||'Please check your details.':response.status===429?'Too many tries. Please wait a few minutes.':'Your meeting was not booked. Please refresh the page and try again.');
}
document.getElementById('bookingForm').addEventListener('submit',async e=>{e.preventDefault();if(!chosenDate||!chosenSlot){showBookingStatus('Please select a date and time first.',true);return}const form=e.currentTarget,submit=form.querySelector('[type=submit]');submit.disabled=true;try{await saveBooking(new FormData(form));}catch(error){showBookingStatus(error.message,true);submit.disabled=false;refreshTaken();return}submit.disabled=false;const f=new FormData(form),[time,ampm]=chosenSlot.split(' '),[hh,mm]=time.split(':').map(Number);let hour=hh%12+(ampm==='PM'?12:0);const start=new Date(chosenDate);start.setHours(hour,mm,0,0);const end=new Date(start.getTime()+bookingRules.length*60000);const stamp=d=>d.toISOString().replace(/[-:]/g,'').replace(/\.\d{3}Z$/,'Z');const esc=v=>String(v||'').replace(/\\/g,'\\\\').replace(/\n/g,'\\n').replace(/,/g,'\\,').replace(/;/g,'\\;');const details='Name: '+f.get('name')+'\\nWhatsApp: '+f.get('whatsapp')+'\\nAppointment: Online discussion with Turnkey Infotech';const ics=['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//Turnkey Infotech//Appointment//EN','BEGIN:VEVENT','UID:'+Date.now()+'@turnkeyinfotech.com','DTSTAMP:'+stamp(new Date()),'DTSTART:'+stamp(start),'DTEND:'+stamp(end),'SUMMARY:Online discussion with Turnkey Infotech','DESCRIPTION:'+esc(details),'LOCATION:Online meeting link to be shared by Turnkey Infotech','END:VEVENT','END:VCALENDAR'].join('\r\n');const blob=new Blob([ics],{type:'text/calendar;charset=utf-8'}),url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download='turnkey-online-discussion.ics';a.click();URL.revokeObjectURL(url);showBookingStatus('Your meeting is booked for '+chosenDate.toLocaleDateString('en-GB')+' at '+chosenSlot+' IST. We will confirm on WhatsApp.',false);refreshTaken();});


function copyDemoLink(){navigator.clipboard?.writeText(DEMO_URL).then(()=>alert('Demo link copied.')).catch(()=>alert('Demo link: '+DEMO_URL));}
const observer=new IntersectionObserver(entries=>entries.forEach(e=>{if(e.isIntersecting){e.target.classList.add('visible');observer.unobserve(e.target)}}),{threshold:.12});document.querySelectorAll('.reveal').forEach(el=>observer.observe(el));
const visual=document.querySelector('.visual');if(visual&&window.matchMedia('(pointer:fine)').matches){const stage=visual.querySelector('.hero-stage');visual.addEventListener('pointermove',e=>{const r=visual.getBoundingClientRect(),x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;stage.style.transform=`rotateY(${x*5}deg) rotateX(${-y*4}deg)`});visual.addEventListener('pointerleave',()=>stage.style.transform='');}

/* Section links scroll without adding #demo and the like to the address bar. */
function clearHash(){if(location.hash){history.replaceState(null,'',location.pathname+location.search);}}
document.querySelectorAll('a[href^="#"]:not([href="#"])').forEach(link=>link.addEventListener('click',event=>{event.preventDefault();const target=document.getElementById(link.getAttribute('href').slice(1));if(target){target.scrollIntoView();}else{window.scrollTo(0,0);}}));
window.addEventListener('load',clearHash);window.addEventListener('hashchange',clearHash);
