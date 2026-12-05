const CATERING_BASE = new URL('../../', document.currentScript.src);
const CATERING_API = new URL('api.php', CATERING_BASE).href;
const CATERING_KEYS = 'lanay.customer.catering-requests';
const DELIVERY_KEYS = 'lanay.customer.delivery-requests';
const DELIVERY_MAX_QTY = 20;
const CATERING_MAX_QTY = 10000;

document.getElementById('logo').src = LOGO;
document.getElementById('logo-big').src = LOGO;

const newKey = () =>
  globalThis.crypto?.randomUUID ? crypto.randomUUID() : `${Date.now()}-${Math.random().toString(36).slice(2)}`;

const esc = (value) =>
  String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);

const peso = (amount) => '₱' + amount.toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const rememberKey = (storageKey, key) => {
  try {
    const saved = JSON.parse(localStorage.getItem(storageKey) || '[]');
    const keys = (Array.isArray(saved) ? saved : []).filter((item) => typeof item === 'string' && item !== key);
    localStorage.setItem(storageKey, JSON.stringify([...keys, key].slice(-50)));
  } catch (error) {
    return;
  }
};

const postJson = async (action, payload) => {
  const response = await fetch(`${CATERING_API}?action=${action}&public=1`, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  });
  let result = {};
  try {
    result = await response.json();
  } catch (error) {
    throw new Error('The server returned an invalid response.');
  }
  if (!response.ok) throw new Error(result.error || 'Your request could not be sent. Please try again.');
  return result;
};

const createPicker = ({ list, hint, idPrefix, maxQty, showPrice, emptyHint, onChange }) => {
  let menu = [];

  const selected = () =>
    [...list.querySelectorAll('input[type="checkbox"]:checked')].map((box) => ({
      id: +box.value,
      quantity: Math.max(1, Math.min(maxQty, parseInt(list.querySelector(`[data-qty="${box.value}"]`).value, 10) || 1)),
    }));

  const total = () =>
    selected().reduce((sum, item) => sum + item.quantity * (menu.find((dish) => dish.id === item.id)?.p || 0), 0);

  const refresh = () => {
    list.querySelectorAll('.cat').forEach((group) => {
      const count = group.querySelectorAll('input[type="checkbox"]:checked').length;
      const badge = group.querySelector('.count');
      badge.textContent = count;
      badge.hidden = !count;
    });
    const count = selected().length;
    hint.textContent = count ? `${count} dish${count === 1 ? '' : 'es'} selected. Set the quantity for each.` : emptyHint;
    if (onChange) onChange();
  };

  const render = (items, categories) => {
    menu = items;
    const groups = categories
      .filter((name) => name !== 'Unlimited')
      .map((name) => [name, items.filter((item) => item.c === name && item.on)])
      .filter(([, dishes]) => dishes.length);
    list.innerHTML = groups
      .map(
        ([name, dishes]) =>
          `<details class="cat"><summary>${esc(name)}<span class="count" hidden>0</span></summary>${dishes
            .map(
              (item) =>
                `<div class="dish"><input type="checkbox" id="${idPrefix}${item.id}" value="${item.id}"><label for="${idPrefix}${item.id}">${esc(item.n)}${
                  showPrice ? `<span class="price">${peso(item.p)}</span>` : ''
                }${item.d ? `<small>${esc(item.d)}</small>` : ''}</label><input type="number" min="1" max="${maxQty}" step="1" value="1" data-qty="${item.id}" aria-label="Quantity for ${esc(item.n)}" disabled></div>`
            )
            .join('')}</details>`
      )
      .join('');
    refresh();
  };

  const reset = () => {
    list.querySelectorAll('[data-qty]').forEach((input) => {
      input.disabled = true;
    });
    refresh();
  };

  list.addEventListener('change', (event) => {
    const box = event.target.closest('input[type="checkbox"]');
    if (box) list.querySelector(`[data-qty="${box.value}"]`).disabled = !box.checked;
    refresh();
  });
  list.addEventListener('input', (event) => {
    if (event.target.matches('[data-qty]') && onChange) onChange();
  });

  return {
    render,
    selected,
    total,
    reset,
    fail: (text) => {
      hint.textContent = text;
    },
    openFirst: () => list.querySelector('.cat')?.setAttribute('open', ''),
  };
};

const setMessage = (node, text) => {
  node.textContent = text;
  node.hidden = !text;
};

const form = document.getElementById('cateringForm');
const done = document.getElementById('done');
const msg = document.getElementById('formMsg');
const button = document.getElementById('submitBtn');
let requestKey = '';
let pending = false;

const cateringPicker = createPicker({
  list: document.getElementById('dishList'),
  hint: document.getElementById('dishHint'),
  idPrefix: 'dish',
  maxQty: CATERING_MAX_QTY,
  showPrice: false,
  emptyHint: 'Choose at least one dish. You can adjust quantities with the restaurant later.',
});

const deliveryForm = document.getElementById('deliveryForm');
const deliveryDone = document.getElementById('dDone');
const deliveryMsg = document.getElementById('dMsg');
const deliveryButton = document.getElementById('dSubmit');
const pinButton = document.getElementById('pinBtn');
const totalRow = document.getElementById('dTotal');
const totalValue = document.getElementById('dTotalValue');
let deliveryKey = '';
let deliveryPending = false;
let pin = null;
const whenInput = document.getElementById('dWhen');
const asapBox = document.getElementById('dAsap');

const pad = (value) => String(value).padStart(2, '0');
const localStamp = (date) =>
  `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;

const syncWhen = () => {
  const soon = new Date(Date.now() + 30 * 60 * 1000);
  const latest = new Date(Date.now() + 30 * 24 * 60 * 60 * 1000);
  whenInput.min = localStamp(soon);
  whenInput.max = localStamp(latest);
  whenInput.disabled = asapBox.checked;
  whenInput.required = !asapBox.checked;
  if (asapBox.checked) whenInput.value = '';
};

asapBox.addEventListener('change', () => {
  syncWhen();
  if (!asapBox.checked) whenInput.focus();
});
syncWhen();

const deliveryPicker = createPicker({
  list: document.getElementById('dDishList'),
  hint: document.getElementById('dDishHint'),
  idPrefix: 'dl',
  maxQty: DELIVERY_MAX_QTY,
  showPrice: true,
  emptyHint: `Choose at least one dish. Up to ${DELIVERY_MAX_QTY} of each.`,
  onChange: () => {
    deliveryKey = '';
    const amount = deliveryPicker.total();
    totalRow.hidden = !amount;
    totalValue.textContent = peso(amount);
  },
});

const loadMenu = async () => {
  try {
    const response = await fetch(`${CATERING_API}?action=bootstrap&public=1`, { credentials: 'same-origin', cache: 'no-store' });
    const state = await response.json();
    if (!response.ok) throw new Error(state.error || 'The menu could not be loaded.');
    cateringPicker.render(state.MENU || [], state.CATS || []);
    deliveryPicker.render(state.MENU || [], state.CATS || []);
  } catch (error) {
    const text = 'The menu could not be loaded. Please refresh the page and try again.';
    cateringPicker.fail(text);
    deliveryPicker.fail(text);
    button.disabled = true;
    deliveryButton.disabled = true;
  }
};

form.addEventListener('input', () => {
  requestKey = '';
  setMessage(msg, '');
});

form.addEventListener('submit', async (event) => {
  event.preventDefault();
  if (pending) return;
  if (!form.checkValidity()) {
    form.reportValidity();
    return;
  }
  const items = cateringPicker.selected();
  if (!items.length) {
    setMessage(msg, 'Choose at least one dish so we can prepare your quote.');
    cateringPicker.openFirst();
    return;
  }
  const field = (name) => form.elements[name].value.trim();
  pending = true;
  button.disabled = true;
  button.textContent = 'Sending...';
  setMessage(msg, '');
  try {
    requestKey = requestKey || newKey();
    await postJson('catering-inquiry', {
      name: field('name'),
      phone: field('phone'),
      eventDate: field('eventDate'),
      guestCount: field('guestCount'),
      requirements: field('requirements'),
      items,
      requestKey,
    });
    rememberKey(CATERING_KEYS, requestKey);
    form.hidden = true;
    done.hidden = false;
    done.focus();
  } catch (error) {
    setMessage(msg, error.message);
  } finally {
    pending = false;
    button.disabled = false;
    button.textContent = 'Send catering inquiry';
  }
});

document.getElementById('again').addEventListener('click', () => {
  form.reset();
  requestKey = '';
  setMessage(msg, '');
  cateringPicker.reset();
  done.hidden = true;
  form.hidden = false;
  form.elements.name.focus();
});

const setPin = (value) => {
  pin = value;
  deliveryKey = '';
  pinButton.classList.toggle('on', !!value);
  pinButton.querySelector('span').textContent = value
    ? 'Location pinned. Tap to update'
    : 'Pin my location (helps the rider find you)';
};

pinButton.addEventListener('click', () => {
  if (!navigator.geolocation) {
    setMessage(deliveryMsg, 'Your browser cannot share location. Type your address instead.');
    return;
  }
  setMessage(deliveryMsg, '');
  pinButton.disabled = true;
  pinButton.querySelector('span').textContent = 'Finding your location...';
  navigator.geolocation.getCurrentPosition(
    (position) => {
      pinButton.disabled = false;
      setPin({ lat: +position.coords.latitude.toFixed(6), lng: +position.coords.longitude.toFixed(6) });
    },
    () => {
      pinButton.disabled = false;
      setPin(null);
      setMessage(deliveryMsg, 'Could not get your location. Please type your address.');
    },
    { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 }
  );
});

deliveryForm.addEventListener('input', () => {
  deliveryKey = '';
  setMessage(deliveryMsg, '');
});

deliveryForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  if (deliveryPending) return;
  if (!deliveryForm.checkValidity()) {
    deliveryForm.reportValidity();
    return;
  }
  const items = deliveryPicker.selected();
  if (!items.length) {
    setMessage(deliveryMsg, 'Choose at least one dish to deliver.');
    deliveryPicker.openFirst();
    return;
  }
  const field = (name) => deliveryForm.elements[name].value.trim();
  deliveryPending = true;
  deliveryButton.disabled = true;
  deliveryButton.textContent = 'Sending...';
  setMessage(deliveryMsg, '');
  try {
    deliveryKey = deliveryKey || newKey();
    await postJson('customer-delivery', {
      mode: 'delivery',
      name: field('name'),
      phone: field('phone'),
      address: field('address'),
      lat: pin ? pin.lat : null,
      lng: pin ? pin.lng : null,
      requestedFor: asapBox.checked ? '' : whenInput.value,
      note: field('note'),
      items,
      requestKey: deliveryKey,
    });
    rememberKey(DELIVERY_KEYS, deliveryKey);
    deliveryForm.hidden = true;
    deliveryDone.hidden = false;
    deliveryDone.focus();
  } catch (error) {
    setMessage(deliveryMsg, error.message);
  } finally {
    deliveryPending = false;
    deliveryButton.disabled = false;
    deliveryButton.textContent = 'Send delivery request';
  }
});

document.getElementById('dAgain').addEventListener('click', () => {
  deliveryForm.reset();
  deliveryKey = '';
  syncWhen();
  setPin(null);
  setMessage(deliveryMsg, '');
  deliveryPicker.reset();
  deliveryDone.hidden = true;
  deliveryForm.hidden = false;
  deliveryForm.elements.name.focus();
});

done.tabIndex = -1;
deliveryDone.tabIndex = -1;
setMessage(msg, '');
setMessage(deliveryMsg, '');
loadMenu();
