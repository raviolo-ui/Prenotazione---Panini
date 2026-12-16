import Alpine from 'alpinejs';

/* ------------------------------------------------------------------ */
/* Utilità                                                             */
/* ------------------------------------------------------------------ */

const euroFmt = new Intl.NumberFormat('it-IT', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const euro = (cents) => `${euroFmt.format((cents || 0) / 100)} €`;
const euroRound = (cents) => `${Math.round((cents || 0) / 100).toLocaleString('it-IT')} €`;

const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

async function api(url, { method = 'POST', body } = {}) {
  const res = await fetch(url, {
    method,
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrf(),
      'X-Requested-With': 'XMLHttpRequest',
    },
    body: body ? JSON.stringify(body) : undefined,
  });

  const data = await res.json().catch(() => ({}));

  if (res.status === 419 || res.status === 401) {
    throw new Error('Sessione scaduta: ricarica la pagina.');
  }
  if (!res.ok) {
    const first = data.errors ? Object.values(data.errors).flat()[0] : null;
    throw new Error(first || data.message || 'Qualcosa è andato storto, riprova.');
  }

  return data;
}

/**
 * Aggiorna il DOM dentro una View Transition: gli elementi con data-vt
 * (e style="--vt: nome-unico") scivolano nella nuova posizione.
 */
async function vt(update) {
  if (!document.startViewTransition || reduceMotion()) {
    update();
    return;
  }
  const root = document.documentElement;
  root.classList.add('vt-on');
  const transition = document.startViewTransition(async () => {
    update();
    await Alpine.nextTick();
  });
  transition.ready.catch(() => {});
  try {
    await transition.finished;
  } catch {
    // transizione saltata (es. altra transizione in corso): il DOM è comunque aggiornato
  } finally {
    root.classList.remove('vt-on');
  }
}

/* Cambio tema con cerchio che si allarga dal pulsante */
function toggleTheme(event) {
  const root = document.documentElement;
  const dark = !root.classList.contains('dark');
  const apply = () => {
    root.classList.toggle('dark', dark);
    localStorage.setItem('theme', dark ? 'dark' : 'light');
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', dark ? '#0b0b0c' : '#f2f0eb');
  };

  if (!document.startViewTransition || reduceMotion()) return apply();

  const x = event?.clientX ?? window.innerWidth - 40;
  const y = event?.clientY ?? 40;
  const r = Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y));

  root.classList.add('theme-switching');
  const transition = document.startViewTransition(apply);
  transition.ready.catch(() => {}).then(() => {
    if (!root.classList.contains('theme-switching')) return;
    root.animate(
      { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${r}px at ${x}px ${y}px)`] },
      { duration: 650, easing: 'cubic-bezier(.16,1,.3,1)', pseudoElement: '::view-transition-new(root)' },
    );
  });
  transition.finished.catch(() => {}).finally(() => root.classList.remove('theme-switching'));
}

/* Pallina che vola dal pulsante "+" al carrello */
function flyToCart(from) {
  if (!from || reduceMotion()) return;
  const target = [...document.querySelectorAll('[data-cart-target]')].find((el) => el.offsetParent !== null);
  if (!target) return;

  const a = from.getBoundingClientRect();
  const b = target.getBoundingClientRect();
  const start = { x: a.left + a.width / 2, y: a.top + a.height / 2 };
  const end = { x: b.left + Math.min(b.width / 2, 60), y: b.top + b.height / 2 };
  const lift = Math.min(160, Math.abs(end.y - start.y) * 0.35 + 60);

  const dot = document.createElement('div');
  dot.className = 'pointer-events-none fixed left-0 top-0 z-[80] size-4 rounded-full bg-brand shadow-[0_0_0_6px_rgb(255_122_26/.25)]';
  document.body.appendChild(dot);

  const mid = { x: (start.x + end.x) / 2, y: Math.min(start.y, end.y) - lift };
  dot
    .animate(
      [
        { transform: `translate(${start.x - 8}px, ${start.y - 8}px) scale(.6)`, opacity: 0 },
        { transform: `translate(${start.x - 8}px, ${start.y - 8}px) scale(1.1)`, opacity: 1, offset: 0.12 },
        { transform: `translate(${mid.x - 8}px, ${mid.y - 8}px) scale(1)`, offset: 0.55 },
        { transform: `translate(${end.x - 8}px, ${end.y - 8}px) scale(.4)`, opacity: 0.6 },
      ],
      { duration: 720, easing: 'cubic-bezier(.45,0,.2,1)' },
    )
    .finished.finally(() => {
      dot.remove();
      target.animate([{ transform: 'scale(1)' }, { transform: 'scale(1.035)' }, { transform: 'scale(1)' }], {
        duration: 380,
        easing: 'cubic-bezier(.34,1.56,.64,1)',
      });
    });
}

function retrigger(el, cls = 'pop') {
  el.classList.remove(cls);
  void el.offsetWidth;
  el.classList.add(cls);
}

window.Alpine = Alpine;
window.euro = euro;
window.euroRound = euroRound;
window.toggleTheme = toggleTheme;
window.toast = (message, opts) => Alpine.store('toasts').push(message, opts);

/* ------------------------------------------------------------------ */
/* Store e direttive                                                   */
/* ------------------------------------------------------------------ */

Alpine.store('toasts', {
  items: [],
  push(message, { type = 'info', action = null, onAction = null, timeout = 3800 } = {}) {
    if (!message) return;
    const id = Date.now() + Math.random();
    this.items.push({ id, message, type, action, onAction });
    if (this.items.length > 3) this.items.shift();
    setTimeout(() => this.remove(id), timeout);
  },
  run(toast) {
    toast.onAction?.();
    this.remove(toast.id);
  },
  remove(id) {
    this.items = this.items.filter((t) => t.id !== id);
  },
});

/* x-countup="valore" data-format="euro|euro0" — numeri che scorrono */
Alpine.directive('countup', (el, { expression }, { evaluateLater, effect, cleanup }) => {
  const read = evaluateLater(expression);
  const format = (v) => (el.dataset.format === 'euro0' ? euroRound(v) : el.dataset.format === 'euro' ? euro(v) : Math.round(v).toString());
  let current = null;
  let frame;

  effect(() => {
    read((target) => {
      target = Number(target) || 0;
      if (current === null || reduceMotion()) {
        const from = reduceMotion() ? target : 0;
        current = from;
        if (from === target) {
          el.textContent = format(target);
          return;
        }
      }
      const from = current;
      const start = performance.now();
      const duration = current === 0 && target > 0 ? 1100 : 600;
      cancelAnimationFrame(frame);
      const step = (now) => {
        const t = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - t, 4);
        current = from + (target - from) * eased;
        el.textContent = format(current);
        if (t < 1) frame = requestAnimationFrame(step);
        else current = target;
      };
      frame = requestAnimationFrame(step);
    });
  });

  cleanup(() => cancelAnimationFrame(frame));
});

/* ------------------------------------------------------------------ */
/* Conto alla rovescia della chiusura prenotazioni                     */
/* ------------------------------------------------------------------ */

Alpine.data('countdown', (clock) => ({
  offset: clock.now - Date.now(),
  now: clock.now,
  segments: 12,
  timer: null,
  lastOpen: null,

  init() {
    this.tick();
    this.timer = setInterval(() => this.tick(), 1000);
  },
  destroy() {
    clearInterval(this.timer);
  },
  tick() {
    this.now = Date.now() + this.offset;
    // Quando una fascia chiude, il listino lo deve sapere.
    const open = this.openKeys.join();
    if (this.lastOpen !== null && open !== this.lastOpen) {
      this.lastOpen
        .split(',')
        .filter((k) => k && !this.openKeys.includes(k))
        .forEach((slot) => this.$dispatch('service-closed', { slot }));
    }
    this.lastOpen = open;
  },
  get openKeys() {
    if (!clock.serviceDay) return [];
    return clock.slots.filter((s) => this.now < s.cutoff).map((s) => s.key);
  },
  // La prima fascia ancora aperta; se sono tutte chiuse, l'ultima.
  get current() {
    return clock.slots.find((s) => this.openKeys.includes(s.key)) || clock.slots[clock.slots.length - 1];
  },
  // Posizione della fascia corrente (per chiave: i getter restituiscono copie reattive).
  get index() {
    return clock.slots.findIndex((s) => s.key === this.current.key);
  },
  get next() {
    const i = this.index;
    return this.closed ? null : clock.slots[i + 1] || null;
  },
  get closed() {
    return !this.openKeys.length;
  },
  // Chiuse davvero (in modalità test si può ordinare comunque).
  get shut() {
    return this.closed && !clock.ignoreCutoff;
  },
  get minutes() {
    return Math.max(0, Math.ceil((this.current.cutoff - this.now) / 60000));
  },
  get label() {
    if (!clock.serviceDay) return clock.ignoreCutoff ? 'Test' : 'Chiuso oggi';
    if (this.closed) return clock.ignoreCutoff ? 'Test' : 'Chiuse';
    const m = this.minutes;
    if (m >= 60) return `−${Math.floor(m / 60)} h ${String(m % 60).padStart(2, '0')}`;
    return `−${m} min`;
  },
  get urgent() {
    return !this.closed && this.minutes <= 15;
  },
  // La barra si riempie dall'apertura (o dalla chiusura della fascia prima) alla chiusura di questa.
  get filled() {
    const i = this.index;
    const from = i > 0 ? clock.slots[i - 1].cutoff : clock.opens;
    const span = this.current.cutoff - from;
    const done = span > 0 ? (this.now - from) / span : 1;
    return Math.round(Math.min(1, Math.max(0, done)) * this.segments);
  },
}));

/* ------------------------------------------------------------------ */
/* Listino e carrello (studente)                                       */
/* ------------------------------------------------------------------ */

Alpine.data('shop', (cfg) => ({
  products: cfg.products,
  offer: cfg.offer,
  drinks: cfg.drinks,
  slots: cfg.slots,
  slot: cfg.slot,
  editing: !!cfg.editing,
  max: cfg.max || 10,
  filter: 'Tutto',
  cart: [],
  note: '',
  sheet: false,
  drinkSheet: false,
  drinkFor: null,
  submitting: false,
  error: null,

  init() {
    if (cfg.editing) {
      this.cart = (cfg.cart || []).filter((l) => this.find(l.id));
      this.note = cfg.note || '';
    }
    try {
      const saved = JSON.parse(localStorage.getItem(cfg.storageKey) || 'null');
      if (saved && this.anyAvailable && !cfg.editing) {
        this.cart = (saved.cart || []).filter((l) => this.find(l.id) && l.qty > 0);
        this.note = saved.note || '';
        const s = this.slots.find((x) => x.key === saved.slot);
        if (s && this.available(s)) this.slot = s.key;
      }
    } catch {
      /* carrello salvato non valido: si riparte da vuoto */
    }

    this.$watch('cart', () => this.persist());
    this.$watch('note', () => this.persist());
    this.$watch('slot', () => this.persist());
    this.$watch('sheet', () => this.lockScroll());
    this.$watch('drinkSheet', () => this.lockScroll());
  },

  persist() {
    if (cfg.editing) return;
    localStorage.setItem(cfg.storageKey, JSON.stringify({ cart: this.cart, note: this.note, slot: this.slot }));
  },
  lockScroll() {
    document.documentElement.classList.toggle('overflow-hidden', this.sheet || this.drinkSheet);
  },

  find(id) {
    if (this.offer && this.offer.id === id) return this.offer;
    return this.products.find((p) => p.id === id);
  },
  drinkName(id) {
    return this.drinks.find((d) => d.id === id)?.name;
  },

  /* Filtri */
  shows(category) {
    return this.filter === 'Tutto' || this.filter === category;
  },
  get visibleCount() {
    return this.products.filter((p) => this.shows(p.category)).length;
  },
  setFilter(category) {
    if (category === this.filter) return;
    vt(() => (this.filter = category));
  },

  /* Carrello */
  get submitLabel() {
    return cfg.editing ? 'Salva modifiche' : 'Conferma ordine';
  },
  /* Fasce di ritiro */
  get current() {
    return this.slots.find((s) => s.key === this.slot) || this.slots[0];
  },
  available(s) {
    const open = s.open || cfg.ignoreCutoff;
    // In modifica la fascia resta quella dell'ordine.
    if (this.editing) return open && s.key === cfg.slot;
    return open && !s.taken;
  },
  get anyAvailable() {
    return this.slots.some((s) => this.available(s));
  },
  slotNote(s) {
    if (this.editing && s.key !== cfg.slot) return 'Non in questa modifica';
    if (s.taken && !this.editing) return 'Hai già ordinato';
    if (!s.open && !cfg.ignoreCutoff) return `Chiusa alle ${s.cutoffLabel}`;
    return `Prenota entro le ${s.cutoffLabel}`;
  },
  pickSlot(key) {
    const s = this.slots.find((x) => x.key === key);
    if (!s || key === this.slot) return;
    if (!this.available(s)) return toast(`${s.label}: ${this.slotNote(s).toLowerCase()}.`, { type: 'error' });
    this.slot = key;
  },
  get blockedLabel() {
    const s = this.current;
    if (s.taken && !this.editing) return `Hai già ordinato per le ${s.pickupLabel}`;
    return 'Prenotazioni chiuse';
  },
  get canOrder() {
    return this.available(this.current);
  },
  get count() {
    return this.cart.reduce((s, l) => s + l.qty, 0);
  },
  get total() {
    return this.cart.reduce((s, l) => s + (this.find(l.id)?.price || 0) * l.qty, 0);
  },
  get summary() {
    return this.cart.map((l) => this.lineText(l)).join(', ');
  },
  lineText(line) {
    const p = this.find(line.id);
    if (!p) return '';
    const drink = line.drinkId ? ` (${this.drinkName(line.drinkId)})` : '';
    return `${line.qty > 1 ? `${line.qty} × ` : ''}${p.label}${drink}`;
  },
  qty(id) {
    return this.cart.filter((l) => l.id === id).reduce((s, l) => s + l.qty, 0);
  },

  add(id, event) {
    if (!this.anyAvailable) return this.explainClosed();
    const product = this.find(id);
    if (!product) return;
    if (product.kind === 'menu') {
      this.drinkFor = product;
      this.drinkSheet = true;
      return;
    }
    this.addLine(id, null, event?.currentTarget);
  },
  addLine(id, drinkId, el) {
    const line = this.cart.find((l) => l.id === id && (l.drinkId || null) === (drinkId || null));
    if (line) {
      if (line.qty >= this.max) return toast(`Massimo ${this.max} per prodotto.`);
      line.qty++;
    } else {
      this.cart.push({ id, drinkId: drinkId || null, qty: 1 });
    }
    flyToCart(el);
    this.$nextTick(() => document.querySelectorAll('[data-cart-count]').forEach((n) => retrigger(n)));
  },
  chooseDrink(drink) {
    this.addLine(this.drinkFor.id, drink.id, null);
    this.drinkSheet = false;
    toast(`${this.drinkFor.name} con ${drink.name} nel carrello`);
  },
  remove(id) {
    for (let i = this.cart.length - 1; i >= 0; i--) {
      if (this.cart[i].id === id) {
        this.dec(this.cart[i]);
        return;
      }
    }
  },
  inc(line) {
    if (!this.anyAvailable) return this.explainClosed();
    if (line.qty >= this.max) return toast(`Massimo ${this.max} per prodotto.`);
    line.qty++;
  },
  dec(line) {
    line.qty--;
    if (line.qty <= 0) this.cart = this.cart.filter((l) => l !== line);
  },
  clear() {
    this.cart = [];
  },
  explainClosed() {
    const taken = this.slots.some((s) => s.taken) && this.slots.every((s) => s.taken || !s.open);
    toast(taken ? 'Hai già ordinato per oggi: trovi i tuoi ordini in "I miei ordini".' : 'Le prenotazioni di oggi sono chiuse.', { type: 'error' });
  },
  onClosed(detail) {
    if (cfg.ignoreCutoff) return;
    const s = this.slots.find((x) => x.key === detail?.slot);
    if (!s) return;
    s.open = false;
    // Se era la fascia scelta, si passa alla prossima ancora libera.
    const next = this.slots.find((x) => this.available(x));
    if (this.slot === s.key && next && !this.editing) {
      this.slot = next.key;
      toast(`Prenotazioni per la ${s.label.toLowerCase()} chiuse: il carrello ora è per le ${next.pickupLabel}.`, { timeout: 7000 });
    } else {
      toast(`Le prenotazioni per la ${s.label.toLowerCase()} si sono appena chiuse.`, { type: 'error', timeout: 6000 });
    }
  },

  async submit() {
    if (!this.count || this.submitting) return;
    if (!this.canOrder) {
      const next = this.slots.find((x) => this.available(x));
      if (!next) return this.explainClosed();
      this.sheet = true;
      return toast(`Scegli quando ritirarlo: ${this.blockedLabel.toLowerCase()}.`, { type: 'error' });
    }
    this.submitting = true;
    this.error = null;
    try {
      const res = await api(cfg.storeUrl, {
        method: cfg.method || 'POST',
        body: {
          items: this.cart.map((l) => ({ product_id: l.id, quantity: l.qty, drink_id: l.drinkId })),
          note: this.note || null,
          slot: this.slot,
        },
      });
      if (!cfg.editing) localStorage.removeItem(cfg.storageKey);
      window.location.assign(res.redirect);
    } catch (e) {
      this.error = e.message;
      toast(e.message, { type: 'error' });
      this.submitting = false;
    }
  },
}));

/* ------------------------------------------------------------------ */
/* Pannello bar                                                        */
/* ------------------------------------------------------------------ */

Alpine.data('barBoard', (cfg) => ({
  d: cfg.data,
  slot: cfg.data.service.slot,
  tab: 'todo',
  q: '',
  view: 'prep',
  busy: {},
  poller: null,

  init() {
    this.poller = setInterval(() => this.refresh(), 15000);
    document.addEventListener('visibilitychange', () => {
      if (!document.hidden) this.refresh();
    });
  },
  destroy() {
    clearInterval(this.poller);
  },

  async refresh() {
    if (Object.values(this.busy).some(Boolean)) return;
    try {
      const data = await api(this.url(cfg.dataUrl), { method: 'GET' });
      if (data.service.slot === this.slot) vt(() => (this.d = data));
    } catch {
      /* nuovo tentativo al prossimo giro */
    }
  },

  url(base) {
    return `${base}${base.includes('?') ? '&' : '?'}fascia=${encodeURIComponent(this.slot)}`;
  },
  get slotInfo() {
    return this.d.service.slots.find((s) => s.key === this.slot) || this.d.service.slots[0];
  },
  async setSlot(key) {
    if (key === this.slot) return;
    this.slot = key;
    this.q = '';
    const url = new URL(window.location.href);
    url.searchParams.set('fascia', key);
    history.replaceState(null, '', url);
    try {
      const data = await api(this.url(cfg.dataUrl), { method: 'GET' });
      if (data.service.slot === this.slot) vt(() => (this.d = data));
    } catch (e) {
      toast(e.message, { type: 'error' });
    }
  },

  get hot() {
    return this.d.hot;
  },
  get stats() {
    return this.d.stats;
  },
  get hotLeft() {
    return Math.max(0, this.stats.hotTotal - this.stats.hotReady);
  },
  get progress() {
    return this.stats.hotTotal ? (this.stats.hotReady / this.stats.hotTotal) * 100 : 0;
  },
  get toDeliver() {
    return this.d.orders.filter((o) => !o.delivered);
  },
  get delivered() {
    return this.d.orders.filter((o) => o.delivered);
  },
  get filtered() {
    const list = this.tab === 'todo' ? this.toDeliver : this.tab === 'done' ? this.delivered : this.d.orders;
    const q = this.q.trim().toLowerCase().replace(/^n[°º.]?\s*/, '');
    if (!q) return list;
    return list.filter((o) => String(o.number) === q || o.name.toLowerCase().includes(q) || o.email.toLowerCase().includes(q));
  },
  setTab(tab) {
    if (tab !== this.tab) vt(() => (this.tab = tab));
  },
  setView(view) {
    if (view === this.view) return;
    this.view = view;
    window.scrollTo({ top: 0, behavior: reduceMotion() ? 'auto' : 'smooth' });
  },

  async togglePrep(item) {
    const key = `p${item.productId}`;
    if (this.busy[key]) return;
    this.busy[key] = true;
    const ready = !item.ready;

    // Aggiornamento immediato e riordino animato, poi conferma dal server.
    await vt(() => {
      item.ready = ready;
      this.stats.hotReady += ready ? item.qty : -item.qty;
      this.d.hot = [...this.d.hot].sort((a, b) => a.ready - b.ready || b.qty - a.qty || a.label.localeCompare(b.label));
    });

    try {
      this.d = await api(this.url(cfg.prepUrl.replace('__ID__', item.productId)));
    } catch (e) {
      toast(e.message, { type: 'error' });
      this.busy[key] = false;
      return this.refresh();
    }
    this.busy[key] = false;
  },

  async deliver(order) {
    const key = `o${order.id}`;
    if (this.busy[key]) return;
    this.busy[key] = true;
    const delivering = !order.delivered;

    await vt(() => {
      order.delivered = delivering;
      order.deliveredAt = delivering ? new Date().toLocaleTimeString('it-IT', { hour: '2-digit', minute: '2-digit' }) : null;
      this.stats.delivered += delivering ? 1 : -1;
    });

    try {
      this.d = await api(this.url(cfg.deliverUrl.replace('__ID__', order.id)));
      if (delivering) {
        toast(`N° ${order.number} · ${order.name} consegnato`, {
          type: 'success',
          action: 'Annulla',
          onAction: () => {
            const fresh = this.d.orders.find((o) => o.id === order.id);
            if (fresh?.delivered) this.deliver(fresh);
          },
        });
      }
    } catch (e) {
      toast(e.message, { type: 'error' });
      this.busy[key] = false;
      return this.refresh();
    }
    this.busy[key] = false;
  },
}));

/* Indicatore che scivola sotto la voce attiva di un gruppo di pulsanti */
/* ------------------------------------------------------------------ */
/* Avvisi del bar: pop-up a ogni apertura del sito. "Già visto" vale   */
/* solo per la visita in corso (sessionStorage): riaprendo il sito o   */
/* l'app sul telefono ricompare; navigando tra le pagine no.           */
/* ------------------------------------------------------------------ */
Alpine.data('notices', (list, storageKey) => ({
  items: [],
  index: 0,
  open: false,

  init() {
    const seen = this.seen();
    this.items = list.filter((n) => !seen.includes(n.key));
    if (!this.items.length) return;
    // dopo l'entrata della pagina, così l'animazione si nota
    setTimeout(() => (this.open = true), 700);
    this.$watch('open', (v) => document.documentElement.classList.toggle('overflow-hidden', v));
  },
  seen() {
    try {
      return JSON.parse(sessionStorage.getItem(storageKey)) || [];
    } catch {
      return [];
    }
  },
  get current() {
    return this.items[this.index] || {};
  },
  go(i) {
    if (i < 0 || i >= this.items.length || i === this.index) return;
    const swap = this.$refs.swap;
    swap.dataset.dir = i > this.index ? 'next' : 'prev';
    this.index = i;
    retrigger(swap, 'is-anim');
  },
  next() {
    if (this.index < this.items.length - 1) this.go(this.index + 1);
    else this.close();
  },
  close() {
    const keys = [...new Set([...this.seen(), ...this.items.map((n) => n.key)])].slice(-50);
    sessionStorage.setItem(storageKey, JSON.stringify(keys));
    this.open = false;
  },
}));

Alpine.data('slider', () => ({
  style: '',
  init() {
    this.$nextTick(() => this.move());
    document.fonts?.ready.then(() => this.move());
    window.addEventListener('resize', () => this.move());
  },
  move() {
    const active = this.$root.querySelector('[data-active="true"]');
    if (!active) return;
    this.style = `transform: translateX(${active.offsetLeft}px); width: ${active.offsetWidth}px;`;
  },
}));

Alpine.start();

// Finita la comparsa iniziale, le animazioni .reveal ripartono senza ritardo (filtri, cambio vista).
setTimeout(() => document.documentElement.classList.add('is-loaded'), 2200);

/* PWA: installabile come app sul telefono */
if ('serviceWorker' in navigator && window.location.protocol === 'https:') {
  window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}
