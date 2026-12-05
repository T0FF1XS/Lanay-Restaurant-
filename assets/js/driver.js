const ROLE = 'driver';
const R = {
  driver: {
    n: 'Driver',
    d: 'Deliveries and map',
    e: 'bike',
    nav: [
      ['jobs', 'Deliveries', 'bike'],
      ['map', 'Map', 'map-pin'],
    ],
  },
};

/* ---------- state ---------- */
const D = {
  board: { upcoming: [], available: [], mine: [], done: [] },
  sel: null, // delivery id selected on the map
  pinFor: null, // delivery id waiting for the rider to tap its location on the map
  gps: null, // { lat, lng, acc, ts }
  gpsState: 'idle', // idle | asking | on | denied | unsupported
  watch: null,
  lastSent: 0,
  geo: {}, // id -> busy | ok | fail
  coords: {}, // id -> { lat, lng } found this session (covers the gap before the server echoes them)
  seen: null,
  route: null,
  routeKey: '',
  map: null,
  mapEl: null,
  layer: null,
  fitted: false,
  forceFull: false,
};

const esc = (s) =>
  String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
const everything = () => [...D.board.mine, ...D.board.available, ...D.board.upcoming];
const find = (id) => [...everything(), ...D.board.done].find((d) => d.id == id);
const itemText = (d) => d.items.map((i) => `${i.quantity}× ${esc(i.name)}`).join(', ');
const telHref = (phone) => 'tel:' + String(phone || '').replace(/[^\d+]/g, '');
const away = (d) =>
  D.gps && DMap.valid(d) ? DMap.fmtDistance(DMap.distance(D.gps, d)) + ' away (straight line)' : '';

const alerts = () => D.board.available.map((d) => `Delivery #${d.id} is ready for pickup · ${esc(d.name)}`);

/* ---------- data ---------- */
const baseLoad = API.load.bind(API);
API.load = async function () {
  const state = await baseLoad();
  await loadBoard();
  return state;
};

async function loadBoard() {
  const { board } = await API.action('driver-board');
  for (const list of Object.values(board)) {
    list.forEach((d) => {
      if (!DMap.valid(d) && D.coords[d.id]) Object.assign(d, D.coords[d.id]);
    });
  }
  const ids = new Set(board.available.map((d) => d.id));
  if (D.seen) {
    const fresh = [...ids].filter((id) => !D.seen.has(id));
    if (fresh.length) toast(fresh.length > 1 ? `${fresh.length} new deliveries ready for pickup` : 'New delivery ready for pickup');
  }
  D.seen = ids;
  D.board = board;
  if (D.sel && !find(D.sel)) {
    D.sel = null;
    D.route = null;
  }
  startGps();
  shareLocation(false);
  geocodeQueue();
}

/* Look up any destination that has no coordinates yet (one request per second, saved for next time). */
async function geocodeQueue() {
  if (D.geocoding) return;
  D.geocoding = true;
  try {
    for (;;) {
      const d = everything().find((x) => !DMap.valid(x) && !D.geo[x.id]);
      if (!d) break;
      D.geo[d.id] = 'busy';
      const hit = await DMap.geocode(d.address);
      if (hit) {
        D.coords[d.id] = { lat: hit.lat, lng: hit.lng };
        Object.assign(d, D.coords[d.id]);
        D.geo[d.id] = 'ok';
        try {
          await API.action('driver-destination', { id: d.id, lat: hit.lat, lng: hit.lng });
        } catch (error) {
          /* still usable locally */
        }
      } else {
        D.geo[d.id] = 'fail';
      }
      refreshUi();
      await sleep(1100);
    }
  } finally {
    D.geocoding = false;
  }
}

/* ---------- GPS ---------- */
function startGps() {
  if (D.watch != null || D.gpsState === 'denied') return;
  if (!navigator.geolocation) {
    D.gpsState = 'unsupported';
    return;
  }
  D.gpsState = 'asking';
  D.watch = navigator.geolocation.watchPosition(onGps, onGpsError, {
    enableHighAccuracy: true,
    maximumAge: 4000,
    timeout: 25000,
  });
}
function stopGps() {
  if (D.watch != null) navigator.geolocation.clearWatch(D.watch);
  D.watch = null;
  D.gps = null;
  D.gpsState = 'idle';
}
function onGps(pos) {
  const first = !D.gps;
  D.gps = { lat: pos.coords.latitude, lng: pos.coords.longitude, acc: pos.coords.accuracy, ts: Date.now() };
  D.gpsState = 'on';
  shareLocation(false);
  if (first) refreshUi();
  if (D.mapEl?.isConnected) syncMap(!D.fitted);
  updateRoute();
}
function onGpsError(error) {
  if (error.code === 1) {
    D.gpsState = 'denied';
    if (D.watch != null) navigator.geolocation.clearWatch(D.watch);
    D.watch = null;
  } else if (!D.gps) {
    D.gpsState = 'idle';
  }
  refreshUi();
}
/* The restaurant only sees the rider's position while a delivery is out. */
function shareLocation(force) {
  if (!D.gps || !D.board.mine.length) return;
  const now = Date.now();
  if (!force && now - D.lastSent < 12000) return;
  D.lastSent = now;
  API.action('driver-location', { lat: D.gps.lat, lng: D.gps.lng, accuracy: D.gps.acc }).catch(() => {});
}

/* ---------- screens ---------- */
const gpsChip = () =>
  ({
    on: chip('GPS on', 'ok'),
    idle: chip('GPS off', 'warn'),
    asking: chip('Finding you…', 'info'),
    denied: chip('GPS blocked', 'bad'),
    unsupported: chip('No GPS', 'bad'),
  })[D.gpsState];

const deliveryExtras = (d) =>
  `${d.requestedFor ? `<div><b>Deliver at:</b> ${esc(d.requestedFor)}</div>` : ''}${d.customerNote ? `<div><b>Customer note:</b> ${esc(d.customerNote)}</div>` : ''}`;
const pinNote = (d) =>
  DMap.valid(d)
    ? ''
    : D.geo[d.id] === 'fail'
      ? `<div class="row sp" style="flex-wrap:wrap">${chip('Not found on the map', 'warn')}<button class="btn g" data-a="pin" data-v="${d.id}">${ico('map-pin')} Set pin on map</button></div>`
      : `<div>${chip('Finding location…', 'info')}</div>`;

const contactButtons = (d) =>
  `<a class="btn g" target="_blank" rel="noopener" href="${esc(DMap.navUrl(d))}">${ico('navigation')} Navigate</a><a class="btn g" href="${esc(telHref(d.phone))}">${ico('phone')} Call</a>`;

const jobCard = (d, kind) => {
  const head = `<div class="row sp"><b>#${d.id} · ${esc(d.name)}</b>${
    kind == 'mine' ? chip('On the road', 'info') : kind == 'available' ? chip('Ready', 'ok') : chip('Preparing', 'warn')
  }</div><div>${esc(d.address)}</div><div class="mut">${itemText(d)}</div>${deliveryExtras(d)}${
    away(d) ? `<div class="mut">${away(d)}</div>` : ''
  }${pinNote(d)}`;
  if (kind == 'mine')
    return `<div class="card col dj-card rise">${head}<div class="dj-actions"><button class="btn" data-a="show" data-v="${d.id}">${ico('map')} Route</button>${contactButtons(d)}</div><div class="dj-actions"><button class="btn" data-a="done" data-v="${d.id}">${ico('circle-check')} Delivered</button><button class="btn g" data-a="release" data-v="${d.id}">Return to queue</button></div></div>`;
  if (kind == 'available')
    return `<div class="card col dj-card tint rise">${head}<div class="dj-actions"><button class="btn" data-a="take" data-v="${d.id}">${ico('bike')} Take this delivery</button><button class="btn g" data-a="show" data-v="${d.id}">${ico('map')} See on map</button></div></div>`;
  return `<div class="card col dj-card rise">${head}<p class="mut">The kitchen is still preparing this order. You will be alerted when it is ready.</p></div>`;
};

const section = (title, body) => (body ? `<h3 class="rise">${title}</h3>${body}` : '');

const V = {
  'driver.jobs': () => {
    const { mine, available, upcoming, done } = D.board;
    const gpsCard = `<div class="card row sp rise" style="flex-wrap:wrap">${gpsChip()}<span class="mut" style="flex:1;min-width:180px">Your location is shared with the restaurant only while you have a delivery out.</span>${
      D.gpsState == 'on' || D.gpsState == 'asking' ? '' : `<button class="btn g" data-a="gps">${ico('locate')} Turn on location</button>`
    }</div>`;
    const stats = `<div class="grid stag">${stat('On the road', mine.length)}${stat('Ready for pickup', available.length)}${stat('Recent deliveries', done.length)}</div>`;
    const nothing = !mine.length && !available.length && !upcoming.length;
    return (
      stats +
      gpsCard +
      section('On the road', L(mine, (d) => jobCard(d, 'mine'))) +
      section('Ready for pickup', L(available, (d) => jobCard(d, 'available'))) +
      section('Coming up', L(upcoming, (d) => jobCard(d, 'upcoming'))) +
      (nothing ? empty('bike', 'No deliveries right now', 'New deliveries appear here as soon as the kitchen has them ready.') : '') +
      (done.length
        ? `<h3 class="rise">Recent deliveries</h3><div class="card rise">${L(done, (d) => `<div class="dj-done"><span><b>#${d.id}</b> ${esc(d.name)}<br><span class="mut">${esc(d.address)}</span></span>${chip('Delivered', 'ok')}</div>`)}</div>`
        : '')
    );
  },
  'driver.map': () =>
    `<div class="col"><div id="dmSel" class="card col dj-card rise">${selPanel()}</div><div id="mapslot" class="dm-slot rise"></div><div class="dj-actions"><button class="btn g" data-a="locate">${ico('locate')} My location</button><button class="btn g" data-a="fit">${ico('map')} Show all</button></div><div class="dj-legend"><span><i style="background:#2b72ff"></i>You</span><span><i style="background:#b3262c"></i>On the road</span><span><i style="background:#1f6f5c"></i>Ready</span><span><i style="background:#c98a1b"></i>Preparing</span></div></div>`,
};

function selPanel() {
  if (D.pinFor) {
    const d = find(D.pinFor);
    return `<b>Set the delivery pin</b><p class="mut">Tap the map where ${esc(d?.name || 'the customer')} is. Zoom in for accuracy.</p><button class="btn g" data-a="cancelPin">Cancel</button>`;
  }
  const d = D.sel && find(D.sel);
  if (!d) return `<b>Tap a pin to see the route</b><p class="mut">${everything().length ? 'Pins show your deliveries. Tap one to see distance and time.' : 'No active deliveries right now.'}</p>`;
  const live = D.board.mine.some((m) => m.id == d.id);
  let info = '';
  if (!DMap.valid(d)) info = `<div>${chip('Location not on map', 'warn')}</div><button class="btn g" data-a="pin" data-v="${d.id}">${ico('map-pin')} Set pin on map</button>`;
  else if (!D.gps) info = '<p class="mut">Turn on location to see the route from where you are.</p>';
  else if (D.route && D.routeKey.startsWith(d.id + ':'))
    info = D.route.fallback
      ? `<div class="dj-route">${DMap.fmtDistance(D.route.meters)} straight line</div><p class="mut">Road directions are unavailable right now.</p>`
      : `<div class="dj-route">${DMap.fmtDistance(D.route.meters)} · about ${DMap.fmtDuration(D.route.seconds)}</div>`;
  else info = '<p class="mut">Finding the best route…</p>';
  return `<div class="row sp"><b>#${d.id} · ${esc(d.name)}</b>${live ? chip('On the road', 'info') : d.status == 'ready' ? chip('Ready', 'ok') : chip('Preparing', 'warn')}</div><div>${esc(d.address)}</div>${deliveryExtras(d)}${info}<div class="dj-actions">${
    live
      ? `<button class="btn" data-a="done" data-v="${d.id}">${ico('circle-check')} Delivered</button>`
      : d.status == 'ready'
        ? `<button class="btn" data-a="take" data-v="${d.id}">${ico('bike')} Take this delivery</button>`
        : ''
  }${contactButtons(d)}</div>`;
}

/* ---------- map ---------- */
function mountMap() {
  if (!me || scr != 'map') return;
  const slot = $('#mapslot');
  if (!slot) return;
  if (!DMap.ready()) {
    slot.innerHTML = '<p class="dm-note">The map could not load. Check your connection and reload the page.</p>';
    return;
  }
  if (!D.mapEl) {
    D.mapEl = document.createElement('div');
    D.mapEl.className = 'dmap';
    D.mapEl.style.cssText = 'position:absolute;inset:0'; // set inline: Leaflet reads it before the element is attached
    D.map = DMap.create(D.mapEl);
    D.layer = DMap.leaflet().layerGroup().addTo(D.map);
    D.map.on('click', onMapClick);
  }
  slot.appendChild(D.mapEl);
  D.map.invalidateSize();
  syncMap(!D.fitted);
  updateRoute();
}

function syncMap(fit) {
  if (!D.map) return;
  const Lf = DMap.leaflet();
  D.layer.clearLayers();
  const bounds = [];
  const add = (d, kind) => {
    if (!DMap.valid(d)) return;
    const selected = d.id == D.sel;
    Lf.marker([d.lat, d.lng], { icon: DMap.pin(kind + (selected ? ' sel' : ''), d.id), zIndexOffset: selected ? 1000 : 0 })
      .on('click', () => pick(d.id))
      .addTo(D.layer);
    bounds.push([d.lat, d.lng]);
  };
  D.board.upcoming.forEach((d) => add(d, 'soon'));
  D.board.available.forEach((d) => add(d, 'ready'));
  D.board.mine.forEach((d) => add(d, 'mine'));
  if (D.gps) {
    Lf.marker([D.gps.lat, D.gps.lng], { icon: DMap.me(), zIndexOffset: 2000, interactive: false }).addTo(D.layer);
    if (D.gps.acc && D.gps.acc < 500)
      Lf.circle([D.gps.lat, D.gps.lng], { radius: D.gps.acc, weight: 1, color: '#2b72ff', fillOpacity: 0.08, interactive: false }).addTo(D.layer);
    bounds.push([D.gps.lat, D.gps.lng]);
  }
  if (D.route && D.sel && D.routeKey.startsWith(D.sel + ':'))
    Lf.polyline(D.route.points, {
      color: D.route.fallback ? '#8b7a72' : '#2b72ff',
      weight: D.route.fallback ? 3 : 5,
      opacity: 0.85,
      dashArray: D.route.fallback ? '6 8' : null,
    }).addTo(D.layer);
  if (fit && bounds.length) {
    D.map.fitBounds(bounds, { padding: [44, 44], maxZoom: 16 });
    D.fitted = true;
  }
}

function renderSel() {
  const el = $('#dmSel');
  if (el) el.innerHTML = selPanel();
}

function pick(id) {
  if (D.pinFor) return;
  D.sel = id;
  D.route = null;
  D.routeKey = '';
  renderSel();
  syncMap(false);
  const d = find(id);
  if (d && DMap.valid(d) && D.map) D.map.panTo([d.lat, d.lng]);
  updateRoute();
}

async function updateRoute() {
  const d = D.sel && find(D.sel);
  if (!d || !D.gps || !DMap.valid(d)) return;
  // One route per ~500 m of rider movement keeps the free routing service happy.
  const key = `${d.id}:${Math.round(D.gps.lat * 200)}:${Math.round(D.gps.lng * 200)}`;
  if (key === D.routeKey) return;
  D.routeKey = key;
  const result = await DMap.route(D.gps, d);
  if (D.routeKey !== key) return; // a newer request replaced this one
  const straight = DMap.distance(D.gps, d);
  D.route = result || { fallback: true, meters: straight, seconds: 0, points: [[D.gps.lat, D.gps.lng], [d.lat, d.lng]] };
  renderSel();
  const firstRoute = D.map && !D.routeShown?.[d.id];
  syncMap(false);
  if (firstRoute && D.map) {
    (D.routeShown ||= {})[d.id] = true;
    D.map.fitBounds(D.route.points, { padding: [44, 44], maxZoom: 17 });
  }
}

async function onMapClick(event) {
  if (!D.pinFor) return;
  const id = D.pinFor;
  D.pinFor = null;
  const point = { lat: +event.latlng.lat.toFixed(6), lng: +event.latlng.lng.toFixed(6) };
  try {
    await API.action('driver-destination', { id, ...point });
    D.coords[id] = point;
    D.geo[id] = 'ok';
    const d = find(id);
    if (d) Object.assign(d, point);
    toast('Pin saved');
    pick(id);
  } catch (error) {
    toast(error.message);
    renderSel();
  }
}

/* The shell re-renders #app every few seconds. Keep the map alive: on the map screen only the
   side panel and markers are refreshed, so panning and zooming are never interrupted. */
const shellDraw = draw;
draw = function (anim) {
  const full = D.forceFull || anim;
  D.forceFull = false;
  if (!full && me && scr == 'map' && D.mapEl?.isConnected) {
    if (!D.pinFor) renderSel();
    syncMap(false);
    return;
  }
  shellDraw(anim);
  if (me) mountMap();
};
function refreshUi() {
  if (me) draw();
}
function redraw() {
  D.forceFull = true;
  render();
}

/* ---------- actions ---------- */
const A = {
  ...A_COMMON,
  out: async () => {
    stopGps();
    D.sel = null;
    D.route = null;
    D.seen = null;
    await A_COMMON.out();
  },
  gps: () => {
    if (D.gpsState === 'denied') {
      D.gpsState = 'idle';
    }
    startGps();
    toast('Allow location access when your browser asks');
    refreshUi();
  },
  show: (id) => {
    D.sel = +id;
    D.route = null;
    D.routeKey = '';
    D.fitted = true; // keep the view on the delivery rather than refitting everything
    A.go('map');
    const d = find(id);
    if (d && DMap.valid(d) && D.map) D.map.setView([d.lat, d.lng], 15);
    updateRoute();
  },
  locate: () => {
    if (D.gps && D.map) D.map.setView([D.gps.lat, D.gps.lng], 16);
    else {
      A.gps();
    }
  },
  fit: () => {
    D.sel = null;
    D.route = null;
    D.routeKey = '';
    renderSel();
    syncMap(true);
  },
  pin: (id) => {
    D.pinFor = +id;
    D.sel = +id;
    if (scr != 'map') A.go('map');
    else {
      renderSel();
    }
    toast('Tap the map where the customer is');
  },
  cancelPin: () => {
    D.pinFor = null;
    renderSel();
  },
  take: async (id) => {
    try {
      await API.action('driver-pickup', { id: +id });
      await loadBoard();
      D.sel = +id;
      D.route = null;
      D.routeKey = '';
      shareLocation(true);
      toast('Delivery taken. Safe trip!');
      redraw();
      updateRoute();
    } catch (error) {
      toast(error.message);
      try {
        await loadBoard();
      } catch (reloadError) {
        /* ignore */
      }
      redraw();
    }
  },
  done: (id) => {
    const d = find(id);
    modal(
      `<h2>Delivered?</h2><p class="mut">#${+id} · ${esc(d?.name || '')}</p><textarea id="dnote" maxlength="500" placeholder="Optional note (left with guard, paid cash, etc.)" style="margin:12px 0"></textarea><div class="row"><button class="btn" data-a="confirmDone" data-v="${+id}">Confirm delivered</button><button class="btn g" data-a="closeModal">Cancel</button></div>`
    );
  },
  confirmDone: async (id) => {
    const note = $('#dnote')?.value || '';
    try {
      await API.action('driver-deliver', { id: +id, note });
      shut();
      if (D.sel == id) {
        D.sel = null;
        D.route = null;
      }
      await loadBoard();
      toast('Delivery completed');
      redraw();
    } catch (error) {
      toast(error.message);
    }
  },
  release: (id) => {
    modal(
      `<h2>Return to queue?</h2><p class="mut">Another rider will be able to take delivery #${+id}.</p><div class="row" style="margin-top:12px"><button class="btn" data-a="confirmRelease" data-v="${+id}">Return it</button><button class="btn g" data-a="closeModal">Keep it</button></div>`
    );
  },
  confirmRelease: async (id) => {
    try {
      await API.action('driver-release', { id: +id });
      shut();
      if (D.sel == id) {
        D.sel = null;
        D.route = null;
      }
      await loadBoard();
      toast('Delivery returned to the queue');
      redraw();
    } catch (error) {
      toast(error.message);
    }
  },
  closeModal: () => shut(),
};
boot();
