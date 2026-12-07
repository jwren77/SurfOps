// SurfOps front-end behaviour: live booking form, simple validation, checklist ticks.
(function () {
  'use strict';
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => Array.from(el.querySelectorAll(s));
  const money = n => '$' + Number(n).toLocaleString('en-US');
  const fmtDate = d => new Date(d + 'T12:00:00').toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
  const fmtTime = t => { const [h, m] = t.split(':').map(Number); return ((h + 11) % 12 + 1) + ':' + String(m).padStart(2, '0') + (h < 12 ? ' AM' : ' PM'); };
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  // ---------- booking form ----------
  const form = $('#bookForm');
  if (form && window.SURFOPS) {
    const cfg = window.SURFOPS;
    const dateEl = $('#f-date'), typeEl = $('#f-type'), timeEl = $('#f-time');
    const chips = $('#timeChips'), list = $('#instrList'), surfers = $('#surfers');
    let lastSlots = [];

    const count = () => $$('.surfer', surfers).length;

    function summary() {
      const n = count(), type = typeEl.value, price = cfg.prices[type] * n;
      const free = cfg.loyaltyFree ? cfg.prices[type] : 0;
      $('#s-type').textContent = type + ' lesson × ' + n;
      $('#s-price').textContent = money(price);
      if ($('#s-loyal')) $('#s-loyal').textContent = '−' + money(free);
      $('#s-total').textContent = money(price - free);
      $('#s-date').textContent = fmtDate(dateEl.value) + (timeEl.value ? ' · ' + fmtTime(timeEl.value) : '');
      const picked = $('input[name=instructor]:checked', form);
      const lbl = picked && picked.value !== 'best' ? picked.closest('.instr').querySelector('b').textContent : 'Best available';
      $('#s-instr').textContent = lbl;
      $('#s-video').textContent = $('input[name=filming]', form).checked ? 'Included' : 'Not requested';
      $('#addSurfer').disabled = n >= cfg.caps[type];
      const steps = $$('.steps-chips span');
      const filled = [!!timeEl.value, $$('input[name="p_name[]"]', form).every(i => i.value.trim()), !!picked, $('#f-email').value.includes('@')];
      steps.forEach((s, i) => s.classList.toggle('done', filled.slice(0, i + 1).every(Boolean)));
    }

    function renderInstructors() {
      const slot = lastSlots.find(s => s.time.slice(0, 5) === timeEl.value);
      const keep = ($('input[name=instructor]:checked', form) || {}).value;
      if (!slot) { list.innerHTML = '<p class="empty small">Pick a time to see which instructors are free.</p>'; }
      else if (!slot.instructors.length) { list.innerHTML = '<p class="empty small">No named instructor is free at this time. Choose "Assign me the best available".</p>'; }
      else {
        list.innerHTML = slot.instructors.map(i =>
          `<label class="instr"><span class="av">${esc(i.name[0])}</span><span><b>${esc(i.name.split(' ')[0])}</b><span>${esc(i.note)} · ${esc(i.specialty || '')}</span></span>` +
          `<input type="radio" name="instructor" value="${i.id}"${String(i.id) === keep ? ' checked' : ''}></label>`).join('');
      }
      if (!$('input[name=instructor]:checked', form)) $('input[name=instructor][value=best]', form).checked = true;
      summary();
    }

    async function load() {
      const url = `${cfg.api}?date=${encodeURIComponent(dateEl.value)}&type=${typeEl.value}&surfers=${count()}`;
      try {
        const data = await (await fetch(url)).json();
        lastSlots = data.slots;
        chips.innerHTML = data.slots.map(s => {
          const t = s.time.slice(0, 5);
          return `<button type="button" data-time="${t}" class="${t === timeEl.value && s.available ? 'on' : ''}"${s.available ? '' : ' disabled'} title="${s.available ? s.spots + ' spots' : esc(s.reason)}">${esc(s.label)}</button>`;
        }).join('');
        if (timeEl.value && !data.slots.some(s => s.time.slice(0, 5) === timeEl.value && s.available)) timeEl.value = '';
        renderInstructors();
      } catch (e) { /* keep the server-rendered times */ }
    }

    chips.addEventListener('click', e => {
      const b = e.target.closest('button[data-time]');
      if (!b || b.disabled) return;
      timeEl.value = b.dataset.time;
      $$('button', chips).forEach(x => x.classList.toggle('on', x === b));
      renderInstructors();
    });
    dateEl.addEventListener('change', load);
    typeEl.addEventListener('change', () => {
      const cap = cfg.caps[typeEl.value];
      while (count() > cap) surfers.lastElementChild.remove();
      load();
    });
    $('#addSurfer').addEventListener('click', () => {
      if (count() >= cfg.caps[typeEl.value]) return;
      const clone = surfers.firstElementChild.cloneNode(true);
      $$('input', clone).forEach(i => { i.value = ''; i.classList.remove('invalid'); });
      $$('select', clone).forEach(s => s.selectedIndex = 0);
      if (!$('.remove', clone)) {
        const x = document.createElement('button');
        x.type = 'button'; x.className = 'remove'; x.setAttribute('aria-label', 'Remove surfer'); x.textContent = '×';
        clone.prepend(x);
      }
      surfers.appendChild(clone);
      $('input', clone).focus();
      load();
    });
    surfers.addEventListener('click', e => {
      if (e.target.classList.contains('remove')) { e.target.closest('.surfer').remove(); load(); }
    });
    form.addEventListener('change', summary);
    form.addEventListener('input', summary);
    form.addEventListener('submit', e => {
      let bad = [];
      if (!timeEl.value) bad.push(chips);
      $$('input[name="p_name[]"], input[name="p_ft[]"], input[name="p_w[]"], #f-name, #f-email, #f-phone', form).forEach(i => {
        const ok = i.value.trim() !== '' && (i.type !== 'email' || /.+@.+\..+/.test(i.value));
        i.classList.toggle('invalid', !ok);
        if (!ok) bad.push(i);
      });
      if (bad.length) {
        e.preventDefault();
        if (bad[0] === chips) { chips.scrollIntoView({ behavior: 'smooth', block: 'center' }); chips.animate([{ transform: 'translateX(-4px)' }, { transform: 'translateX(4px)' }, { transform: 'none' }], 250); }
        else bad[0].focus();
      }
    });
    load();
  }

  // ---------- light validation for other forms ----------
  $$('form[data-validate]').forEach(f => f.addEventListener('submit', e => {
    const bad = $$('[required]', f).filter(i => !i.value.trim() || (i.type === 'email' && !/.+@.+\..+/.test(i.value)));
    $$('[required]', f).forEach(i => i.classList.toggle('invalid', bad.includes(i)));
    if (bad.length) { e.preventDefault(); bad[0].focus(); }
  }));

  // ---------- confirm buttons (built into the page, no browser dialogs) ----------
  $$('[data-confirm]').forEach(btn => btn.addEventListener('click', e => {
    if (btn.dataset.armed) return;
    e.preventDefault();
    btn.dataset.armed = '1';
    const old = btn.textContent;
    btn.textContent = btn.dataset.confirm;
    setTimeout(() => { delete btn.dataset.armed; btn.textContent = old; }, 3500);
  }));

  // ---------- requirements checklist ticks (remembered in this browser) ----------
  $$('.reqs input[type=checkbox][data-req]').forEach(cb => {
    const key = 'surfops-req-' + cb.dataset.req;
    try { cb.checked = localStorage.getItem(key) === '1'; } catch (e) {}
    cb.addEventListener('change', () => { try { localStorage.setItem(key, cb.checked ? '1' : '0'); } catch (e) {} });
  });
  const reset = $('#resetReqs');
  if (reset) reset.addEventListener('click', () => $$('.reqs input[data-req]').forEach(cb => { cb.checked = false; try { localStorage.removeItem('surfops-req-' + cb.dataset.req); } catch (e) {} }));

  // ---------- chat assistant (answers FAQs, saves leads to the Inquiry table) ----------
  const chat = $('#chat');
  if (chat) {
    const panel = $('#chat-panel'), fab = $('.chat-fab', chat), log = $('.chat-log', chat), chipsEl = $('.chat-chips', chat);
    const input = $('.chat-input', chat), lead = $('.chat-lead', chat);
    let asked = 0, greeted = false, offered = false;
    const post = data => {
      const fd = new FormData();
      fd.append('csrf', chat.dataset.csrf);
      Object.entries(data).forEach(([k, v]) => fd.append(k, v));
      return fetch(chat.dataset.api, { method: 'POST', body: fd, credentials: 'same-origin' }).then(r => r.json());
    };
    const say = (who, text, link) => {
      const b = document.createElement('div');
      b.className = 'msg ' + who;
      b.innerHTML = esc(text) + (link ? `<a class="btn btn-line btn-xs" href="${esc(link.href)}">${esc(link.label)}</a>` : '');
      log.appendChild(b);
      log.scrollTop = log.scrollHeight;
    };
    const chips = list => {
      chipsEl.innerHTML = (list || []).map(c => `<button type="button">${esc(c)}</button>`).join('');
    };
    const showLead = topic => {
      lead.hidden = false;
      lead.topic.value = topic || 'Other';
      chips([]);
      lead.name.focus();
      log.scrollTop = log.scrollHeight;
    };
    const open = show => {
      panel.hidden = !show;
      fab.setAttribute('aria-expanded', String(show));
      chat.classList.toggle('open', show);
      if (show && !greeted) {
        greeted = true;
        say('bot', 'Aloha! I can help with prices, open times, kids lessons and board rentals. What would you like to know?');
        chips(['Prices', 'Open times today', 'Kids lessons', 'Board rentals', 'Talk to a person']);
      }
      if (show) input.message.focus();
    };
    const ask = text => {
      if (!text.trim()) return;
      say('me', text);
      chips([]);
      asked++;
      post({ message: text }).then(r => {
        say('bot', r.reply, r.link);
        if (r.form) showLead(r.topic);
        else if (r.chips) chips(r.chips);
        if (r.offer) offered = true;
        if (asked >= 3 && !offered && !r.form && lead.hidden) {
          offered = true;
          say('bot', 'Want our team to follow up? Leave your details and get 10% off your first lesson.');
          chips(['Yes, contact me', ...(r.chips || []).slice(0, 2)]);
        }
      }).catch(() => say('bot', 'Sorry, I could not reach the server. Please try again.'));
    };
    fab.addEventListener('click', () => open(panel.hidden));
    $('.chat-x', chat).addEventListener('click', () => { open(false); fab.focus(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !panel.hidden) { open(false); fab.focus(); } });
    chipsEl.addEventListener('click', e => { const b = e.target.closest('button'); if (b) ask(b.textContent); });
    input.addEventListener('submit', e => { e.preventDefault(); const t = input.message.value; input.message.value = ''; ask(t); });
    lead.addEventListener('submit', e => {
      e.preventDefault();
      const err = $('.chat-err', lead);
      const data = { action: 'lead' };
      ['topic', 'name', 'email', 'phone', 'date', 'message'].forEach(k => data[k] = lead[k].value.trim());
      if (!data.name) { err.textContent = 'Please add your name.'; return; }
      if (!data.email && !data.phone) { err.textContent = 'Add an email or a mobile number so we can reply.'; return; }
      err.textContent = '';
      post(data).then(r => {
        if (!r.ok) { err.textContent = r.error || 'Please check your details.'; return; }
        lead.hidden = true;
        lead.reset();
        say('bot', r.reply, r.link);
        chips(['Prices', 'Open times today']);
      }).catch(() => { err.textContent = 'Could not send. Please try again.'; });
    });
  }
})();
