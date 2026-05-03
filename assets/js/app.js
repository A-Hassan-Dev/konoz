const hotelsContainer = document.getElementById('hotelsContainer');
const filtersNote = document.getElementById('filters_note');

const api = async (action, payload = null) => {
  const options = payload
    ? { method: 'POST', body: payload }
    : { method: 'GET' };
  const res = await fetch(`api.php?action=${action}`, options);
  return res.json();
};

const apiList = async (params) => {
  const usp = new URLSearchParams({ action: 'list', ...params });
  const res = await fetch(`api.php?${usp.toString()}`);
  return res.json();
};

function setFieldError(id, msg) {
  const el = document.getElementById(`err_${id}`);
  if (!el) return;
  el.textContent = msg || '';
}

function clearFieldError(id) {
  setFieldError(id, '');
}

function showFormError(formId, msg) {
  const el = document.getElementById(formId);
  if (!el) return;
  if (!msg) {
    el.textContent = '';
    el.classList.remove('show');
    return;
  }
  el.textContent = msg;
  el.classList.add('show');
}

function bindAutoClear(inputId) {
  const input = document.getElementById(inputId);
  if (!input) return;
  input.addEventListener('input', () => {
    clearFieldError(inputId);
    showFormError(inputId.startsWith('hotel_') ? 'hotel_form_error' : 'period_form_error', '');
  });
}

function starsMarkup(n) {
  const rating = Number(n || 0);
  return `<span class="star-rating" style="--rating:${rating}" title="${rating} / 5"></span><span class="star-value">${rating.toFixed(1)}</span>`;
}

function logoMarkup(logoPath) {
  const p = (logoPath || '').trim();
  if (!p) return '';
  const normalized = p.replace(/^[.][/\\]/, '');
  if (!normalized.startsWith('assets/img/')) return '';
  return `<div class="hotel-logo"><img src="${normalized}" alt=""></div>`;
}

function openModal(id) {
  document.getElementById(id).classList.add('open');
}

function closeModal(id) {
  document.getElementById(id).classList.remove('open');
}

window.closeModal = closeModal;

async function loadHotels() {
  const params = getFilterParams();
  const json = await apiList(params);
  if (!json.ok) {
    console.error(json.message || 'Error loading data');
    return;
  }

  hotelsContainer.innerHTML = json.data.map(hotel => `
    <section class="hotel-card">
      <div class="hotel-head">
        <div class="hotel-meta">
          ${logoMarkup(hotel.logo_path)}
          <div>
          <div class="star">${starsMarkup(hotel.stars)}</div>
          <div class="hotel-title">${hotel.name}</div>
          </div>
        </div>
        <div class="ops">
          <button class="btn" onclick='editHotel(${JSON.stringify(hotel).replace(/'/g, "&#39;")})'>Edit Hotel</button>
          <button class="btn" onclick='deleteHotel(${hotel.id})'>Delete Hotel</button>
          <button class="btn" onclick='openPeriodModal(${hotel.id})'>+ Add Period</button>
        </div>
      </div>
      <table class="period-table">
        <thead>
          <tr><th colspan="2">Period</th><th colspan="3">Room Type</th><th>Meals</th><th>Actions</th></tr>
          <tr><th>From</th><th>To</th><th>DBL</th><th>TRPL</th><th>QUAD</th><th></th><th></th></tr>
        </thead>
        <tbody>
          ${hotel.periods.map(period => `
            <tr>
              <td>${formatDate(period.from_gregorian)}<div class="hijri">${period.from_hijri || ''}</div></td>
              <td>${formatDate(period.to_gregorian)}<div class="hijri">${period.to_hijri || ''}</div></td>
              <td>${Number(period.price.dbl).toFixed(0)}</td>
              <td>${Number(period.price.trpl).toFixed(0)}</td>
              <td>${Number(period.price.quad).toFixed(0)}</td>
              <td>${hotel.meals}</td>
              <td>
                <button class="btn" onclick='editPeriod(${JSON.stringify(period).replace(/'/g, "&#39;")}, ${hotel.id})'>Edit</button>
                <button class="btn" onclick='deletePeriod(${period.id})'>Delete</button>
              </td>
            </tr>
          `).join('')}
        </tbody>
      </table>
    </section>
  `).join('');
}

function getFilterParams() {
  const q = (document.getElementById('filter_q')?.value || '').trim();
  const meals = (document.getElementById('filter_meals')?.value || '').trim();
  const starsMin = (document.getElementById('filter_stars_min')?.value || '').trim();
  const starsMax = (document.getElementById('filter_stars_max')?.value || '').trim();
  const fromG = (document.getElementById('filter_from_gregorian')?.value || '').trim();
  const toG = (document.getElementById('filter_to_gregorian')?.value || '').trim();
  const order = (document.getElementById('filter_order')?.value || 'asc').trim();

  let note = '';
  const minNum = starsMin === '' ? null : Number(starsMin);
  const maxNum = starsMax === '' ? null : Number(starsMax);
  if (minNum !== null && (Number.isNaN(minNum) || minNum < 0 || minNum > 5 || !Number.isInteger(minNum * 2))) {
    note = 'Stars (من) لازم تكون بين 0 و 5 وبخطوة 0.5';
  }
  if (!note && maxNum !== null && (Number.isNaN(maxNum) || maxNum < 0 || maxNum > 5 || !Number.isInteger(maxNum * 2))) {
    note = 'Stars (إلى) لازم تكون بين 0 و 5 وبخطوة 0.5';
  }
  if (!note && minNum !== null && maxNum !== null && minNum > maxNum) {
    note = 'Stars (من) لازم تكون أقل أو تساوي Stars (إلى)';
  }
  if (filtersNote) filtersNote.textContent = note;

  return {
    q,
    meals,
    stars_min: starsMin,
    stars_max: starsMax,
    from_gregorian: fromG,
    to_gregorian: toG,
    order,
  };
}

let filterTimer = null;
function scheduleFilterReload() {
  clearTimeout(filterTimer);
  filterTimer = setTimeout(() => loadHotels(), 250);
}

function bindFilterInput(id) {
  const el = document.getElementById(id);
  if (!el) return;
  el.addEventListener('input', scheduleFilterReload);
  el.addEventListener('change', scheduleFilterReload);
}

function formatDate(date) {
  const d = new Date(date);
  return `${d.getDate()}/${d.getMonth() + 1}/${d.getFullYear()}`;
}

document.getElementById('addHotelBtn').addEventListener('click', () => {
  document.getElementById('hotel_id').value = '';
  document.getElementById('hotel_name').value = '';
  document.getElementById('hotel_stars').value = '5.0';
  document.getElementById('hotel_meals').value = 'FB';
  document.getElementById('hotel_logo_path').value = '';
  showFormError('hotel_form_error', '');
  ['hotel_name','hotel_stars','hotel_meals','hotel_logo_path'].forEach(clearFieldError);
  openModal('hotelModal');
});

document.getElementById('saveHotelBtn').addEventListener('click', async () => {
  showFormError('hotel_form_error', '');
  ['hotel_name','hotel_stars','hotel_meals','hotel_logo_path'].forEach(clearFieldError);

  const nameVal = (document.getElementById('hotel_name').value || '').trim();
  if (!nameVal) {
    setFieldError('hotel_name', 'من فضلك اكتب اسم الفندق.');
    return;
  }

  const starsVal = (document.getElementById('hotel_stars').value || '').trim();
  const starsNum = Number(starsVal);
  if (starsVal === '' || Number.isNaN(starsNum)) {
    setFieldError('hotel_stars', 'النجوم لازم تكون رقم بين 0 و 5 (بخطوة 0.5).');
    return;
  }
  if (starsNum < 0 || starsNum > 5) {
    setFieldError('hotel_stars', 'مينفعش: النجوم لازم تكون بين 0 و 5.');
    return;
  }
  const twice = starsNum * 2;
  if (!Number.isInteger(twice)) {
    setFieldError('hotel_stars', 'مينفعش: النجوم لازم تكون .0 أو .5 (مثال 3.5).');
    return;
  }

  const logoPathRaw = (document.getElementById('hotel_logo_path').value || '').trim();
  if (logoPathRaw !== '') {
    const normalized = logoPathRaw.replace(/^[.][/\\]/, '');
    if (!normalized.startsWith('assets/img/')) {
      setFieldError('hotel_logo_path', 'مسار اللوجو لازم يبدأ من assets/img/');
      return;
    }
    if (/[<>"]/.test(logoPathRaw)) {
      setFieldError('hotel_logo_path', 'مسار اللوجو فيه محارف مش مسموحة.');
      return;
    }
  }

  const fd = new FormData();
  fd.append('id', document.getElementById('hotel_id').value);
  fd.append('name', nameVal);
  fd.append('stars', String(starsNum));
  fd.append('meals', document.getElementById('hotel_meals').value);
  fd.append('logo_path', logoPathRaw);
  const json = await api('save_hotel', fd);
  if (!json.ok) {
    showFormError('hotel_form_error', json.message || 'فشل الحفظ. عدّل البيانات وحاول مرة أخرى.');
    return;
  }
  closeModal('hotelModal');
  loadHotels();
});

['filter_q','filter_meals','filter_stars_min','filter_stars_max','filter_from_gregorian','filter_to_gregorian','filter_order'].forEach(bindFilterInput);

document.getElementById('printAllBtn')?.addEventListener('click', () => {
  const params = getFilterParams();
  const usp = new URLSearchParams(params);
  window.open(`print-all.php?${usp.toString()}`, '_blank');
});
document.getElementById('resetFiltersBtn')?.addEventListener('click', () => {
  const ids = ['filter_q','filter_meals','filter_stars_min','filter_stars_max','filter_from_gregorian','filter_to_gregorian'];
  ids.forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
  const ord = document.getElementById('filter_order'); if (ord) ord.value = 'asc';
  if (filtersNote) filtersNote.textContent = '';
  loadHotels();
});

document.getElementById('savePeriodBtn').addEventListener('click', async () => {
  showFormError('period_form_error', '');
  ['from_gregorian','to_gregorian','from_hijri','to_hijri','dbl','trpl','quad'].forEach(clearFieldError);

  const fromG = (document.getElementById('from_gregorian').value || '').trim();
  const toG = (document.getElementById('to_gregorian').value || '').trim();
  if (!fromG) { setFieldError('from_gregorian', 'من فضلك اختر تاريخ البداية.'); return; }
  if (!toG) { setFieldError('to_gregorian', 'من فضلك اختر تاريخ النهاية.'); return; }

  const fd = new FormData();
  ['period_id','period_hotel_id','from_gregorian','to_gregorian','from_hijri','to_hijri','dbl','trpl','quad'].forEach(id => fd.append(id.replace('period_',''), document.getElementById(id).value));
  const json = await api('save_period', fd);
  if (!json.ok) {
    showFormError('period_form_error', json.message || 'فشل الحفظ. عدّل البيانات وحاول مرة أخرى.');
    return;
  }
  closeModal('periodModal');
  loadHotels();
});

window.editHotel = function (hotel) {
  document.getElementById('hotel_id').value = hotel.id;
  document.getElementById('hotel_name').value = hotel.name;
  document.getElementById('hotel_stars').value = Number(hotel.stars).toFixed(1);
  document.getElementById('hotel_meals').value = hotel.meals;
  document.getElementById('hotel_logo_path').value = hotel.logo_path || '';
  showFormError('hotel_form_error', '');
  ['hotel_name','hotel_stars','hotel_meals','hotel_logo_path'].forEach(clearFieldError);
  openModal('hotelModal');
};

window.openPeriodModal = function (hotelId) {
  document.getElementById('period_id').value = '';
  document.getElementById('period_hotel_id').value = hotelId;
  ['from_gregorian','to_gregorian','from_hijri','to_hijri','dbl','trpl','quad'].forEach(id => document.getElementById(id).value = '');
  showFormError('period_form_error', '');
  ['from_gregorian','to_gregorian','from_hijri','to_hijri','dbl','trpl','quad'].forEach(clearFieldError);
  openModal('periodModal');
};

window.editPeriod = function (period, hotelId) {
  document.getElementById('period_id').value = period.id;
  document.getElementById('period_hotel_id').value = hotelId;
  document.getElementById('from_gregorian').value = period.from_gregorian;
  document.getElementById('to_gregorian').value = period.to_gregorian;
  document.getElementById('from_hijri').value = period.from_hijri;
  document.getElementById('to_hijri').value = period.to_hijri;
  document.getElementById('dbl').value = period.price.dbl;
  document.getElementById('trpl').value = period.price.trpl;
  document.getElementById('quad').value = period.price.quad;
  showFormError('period_form_error', '');
  ['from_gregorian','to_gregorian','from_hijri','to_hijri','dbl','trpl','quad'].forEach(clearFieldError);
  openModal('periodModal');
};

window.deleteHotel = async function (id) {
  if (!confirm('Delete this hotel?')) return;
  const fd = new FormData();
  fd.append('id', id);
  const json = await api('delete_hotel', fd);
  if (!json.ok) return console.error(json.message || 'Delete failed');
  loadHotels();
};

window.deletePeriod = async function (id) {
  if (!confirm('Delete this period?')) return;
  const fd = new FormData();
  fd.append('id', id);
  const json = await api('delete_period', fd);
  if (!json.ok) return console.error(json.message || 'Delete failed');
  loadHotels();
};

['hotel_name','hotel_stars','hotel_meals','hotel_logo_path','from_gregorian','to_gregorian','from_hijri','to_hijri','dbl','trpl','quad'].forEach(bindAutoClear);
loadHotels();
