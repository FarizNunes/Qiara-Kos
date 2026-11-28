const content = document.querySelector('main');
let dirty = false;
content.addEventListener('input', () => { dirty = true; });
document.querySelectorAll('form[data-confirm]').forEach(form => {
  form.addEventListener('submit', event => {
    if (!confirm(form.dataset.confirm)) event.preventDefault();
  });
});
document.querySelector('[data-show]')?.addEventListener('click', event => {
  const input = event.target.previousElementSibling;
  input.type = input.type === 'password' ? 'text' : 'password';
  event.target.textContent = input.type === 'password' ? 'Tampilkan' : 'Sembunyikan';
});
const filterFeedback = new Map();
for (const filter of document.querySelectorAll('[data-search], [data-status]')) {
  const id = filter.dataset.search || filter.dataset.status;
  const list = document.getElementById(id);
  if (!list) continue;
  if (!filterFeedback.has(id)) {
    const message = document.createElement('p');
    message.setAttribute('role','status');
    message.hidden = true;
    const reset = document.createElement('button');
    reset.type = 'button';
    reset.className = 'light';
    reset.textContent = 'Reset filter';
    reset.hidden = true;
    reset.addEventListener('click', () => {
      for (const control of document.querySelectorAll('[data-search="'+id+'"], [data-status="'+id+'"]')) control.value='';
      filter.dispatchEvent(new Event('input'));
      filter.focus();
    });
    list.after(message,reset);
    filterFeedback.set(id,{message,reset});
  }
  filter.addEventListener('input', () => {
    const term = document.querySelector('[data-search="'+id+'"]')?.value.trim().toLowerCase() || '';
    const status = document.querySelector('[data-status="'+id+'"]')?.value || '';
    let visible = 0;
    for (const row of list.querySelectorAll('[data-record]')) {
      row.hidden = !row.dataset.record.toLowerCase().includes(term) || Boolean(status && row.dataset.state !== status);
      if (!row.hidden) visible++;
    }
    const {message,reset}=filterFeedback.get(id);
    message.hidden = reset.hidden = !term && !status;
    message.textContent = visible ? visible+' hasil ditemukan.' : 'Tidak ada data yang sesuai dengan filter.';
  });
}
const live = document.body.dataset.live;
const refresh = document.getElementById('updates');
refresh.addEventListener('click', () => location.reload());
function changed(version) {
  if (String(version) === document.body.dataset.version) return;
  if (dirty || document.querySelector('details[open], dialog[open]') || document.activeElement?.matches('input,select,textarea')) {
    refresh.hidden = false;
  } else location.reload();
}
let checking = false;
async function check() {
  if (document.hidden || checking) return;
  checking = true;
  try {
    const response = await fetch('?page=revision', {cache:'no-store'});
    if (response.ok) changed((await response.json()).v);
  } catch { /* Recheck after reconnection. */ }
  finally { checking = false; }
}
if (live) {
  if (live === 'stream' && window.EventSource) {
    const stream = new EventSource('?page=stream');
    stream.onmessage = event => changed(event.data);
    window.addEventListener('pagehide', () => stream.close(), {once:true});
  }
  setInterval(check, live === 'poll' ? 4000 : 30000);
  document.addEventListener('visibilitychange', check);
}

const rentalQuote = document.querySelector('[data-rental-quote]');
if (rentalQuote) {
  const duration = rentalQuote.elements.namedItem('bulan');
  const total = rentalQuote.querySelector('[data-rental-total]');
  const tierLabel = rentalQuote.querySelector('[data-rental-tier]');
  const regular = Number(rentalQuote.dataset.regularRate);
  const tiers = JSON.parse(rentalQuote.dataset.promoTiers);
  const rupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
  const showQuote = () => {
    const months = Number(duration.value);
    const bookRoom=document.querySelector('[data-book-room]');
    const tier = tiers.find(({ minimum_bulan }) => months >= Number(minimum_bulan));
    const rate = Math.min(regular, Number(tier?.tarif_bulanan ?? regular));
    const approvedRate=rentalQuote.elements.namedItem('tarif_disetujui');
    if (approvedRate) approvedRate.value=String(rate);
    const payable = Math.round(rate * 100) * months;
    if (!Number.isInteger(months) || months < 1 || months > 2147483647 || payable > 999999999999) {
      if (bookRoom) bookRoom.hidden=true;
      tierLabel.hidden = true;
      total.textContent = 'Pilih jumlah bulan dengan total sewa yang dapat dicatat.';
      return;
    }
    if (bookRoom) {
      bookRoom.hidden=false;
      const url=new URL(bookRoom.href);
      url.searchParams.set('bulan',String(months));
      bookRoom.href=url.toString();
    }
    tierLabel.hidden = false;
    tierLabel.textContent = rate < regular
      ? `Promo minimal ${tier.minimum_bulan} bulan diterapkan: Rp ${rupiah.format(rate)}/bln`
      : `Tarif normal: Rp ${rupiah.format(regular)}/bln`;
    total.textContent = `Total sewa Rp ${rupiah.format(rate)} × ${months} bulan = Rp ${rupiah.format(payable / 100)}`;
  };
  duration.addEventListener('input', showQuote);
  showQuote();
}

const bookingStatus=document.querySelector('[data-booking-status]');
if (bookingStatus) {
  let busy=false;
  const checkBooking=async () => {
    if(document.hidden || busy) return;
    busy=true;
    try {
      const response=await fetch(bookingStatus.dataset.statusUrl,{cache:'no-store'});
      if(response.ok && (await response.json()).status!==bookingStatus.dataset.bookingStatus) {
        if(!dirty) location.reload(); else refresh.hidden=false;
      }
    } catch { /* The manual status link remains available offline. */ }
    finally { busy=false; }
  };
  setInterval(checkBooking,15000);
  document.addEventListener('visibilitychange',checkBooking);
}
document.addEventListener('submit', event => {
  const form=event.target;
  if(event.defaultPrevented || form.method!=='post') return;
  if(form.getAttribute('aria-busy')==='true') {event.preventDefault();return;}
  form.setAttribute('aria-busy','true');
  const indicator=document.createElement('small');
  indicator.dataset.submitting='';
  indicator.setAttribute('role','status');
  indicator.textContent='Sedang diproses…';
  form.append(indicator);
});
window.addEventListener('pageshow',()=>{
  document.querySelectorAll('form[aria-busy]').forEach(form=>form.removeAttribute('aria-busy'));
  document.querySelectorAll('[data-submitting]').forEach(node=>node.remove());
});

const gallery = document.querySelector('[data-room-gallery]');
const photoDialog = document.querySelector('.room-photo-dialog');
if (gallery && typeof photoDialog?.showModal === 'function') {
  const photos = [...gallery.querySelectorAll('a')];
  const preview = photoDialog.querySelector('img');
  const count = photoDialog.querySelector('[data-photo-count]');
  let current = 0;

  function showPhoto(index) {
    current = (index + photos.length) % photos.length;
    preview.src = photos[current].href;
    preview.alt = photos[current].querySelector('img').alt;
    count.textContent = (current + 1) + ' / ' + photos.length;
  }

  photos.forEach((link, index) => {
    link.addEventListener('click', event => {
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      showPhoto(index);
      photoDialog.showModal();
    });
  });

  for (const button of photoDialog.querySelectorAll('[data-photo-step]')) {
    button.addEventListener('click', () => showPhoto(current + Number(button.dataset.photoStep)));
  }
}
