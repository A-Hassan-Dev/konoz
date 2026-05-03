<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Konoz Hotels Rates</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Teko:wght@400;500;600;700&family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="page-wrap">
    <header class="top-header">
      <div class="brand-left">FOR HAJJ &amp; UMRAH SERVICES</div>
      <div class="brand-right">Konoz United</div>
    </header>

    <main class="container">
      <div class="toolbar">
        <h1>Umrah Hotels Rates</h1>
        <div class="toolbar-actions">
          <button class="btn gold" id="printAllBtn" type="button">Print All Hotels</button>
          <button class="btn gold" id="addHotelBtn">+ Add Hotel</button>
        </div>
      </div>

      <div class="filters">
        <div class="filters-row">
          <div class="f">
            <label>Search by name</label>
            <input id="filter_q" type="text" placeholder="Hotel name...">
          </div>
          <div class="f">
            <label>Meals</label>
            <input id="filter_meals" type="text" placeholder="FB">
          </div>
          <div class="f">
            <label>Stars (from)</label>
            <input id="filter_stars_min" type="number" min="0" max="5" step="0.5" placeholder="0">
          </div>
          <div class="f">
            <label>Stars (to)</label>
            <input id="filter_stars_max" type="number" min="0" max="5" step="0.5" placeholder="5">
          </div>
        </div>
        <div class="filters-row">
          <div class="f">
            <label>Period From</label>
            <input id="filter_from_gregorian" type="date">
          </div>
          <div class="f">
            <label>Period To</label>
            <input id="filter_to_gregorian" type="date">
          </div>
          <div class="f">
            <label>Order</label>
            <select id="filter_order">
              <option value="asc" selected>Oldest → Newest</option>
              <option value="desc">Newest → Oldest</option>
            </select>
          </div>
          <div class="f f-actions">
            <button class="btn" id="resetFiltersBtn">Reset Filters</button>
          </div>
        </div>
        <div class="filters-note" id="filters_note"></div>
      </div>

      <div id="hotelsContainer"></div>
    </main>

    <footer class="bottom-footer">
      <div>+966 566 4105</div>
      <div>www.konozunited.net</div>
      <div>KonozUnitedOfficial</div>
      <div>info@konozunited.com</div>
    </footer>
  </div>

  <div class="modal" id="hotelModal">
    <div class="modal-card">
      <h3>Hotel</h3>
      <div class="form-error" id="hotel_form_error"></div>
      <input type="hidden" id="hotel_id">
      <label>Hotel Name</label>
      <input id="hotel_name" type="text">
      <div class="field-error" id="err_hotel_name"></div>

      <label>Stars</label>
      <input id="hotel_stars" type="number" min="0" max="5" step="0.5" value="5.0">
      <div class="field-error" id="err_hotel_stars"></div>

      <label>Meals</label>
      <input id="hotel_meals" type="text" value="FB">
      <div class="field-error" id="err_hotel_meals"></div>

      <label>Logo path (optional)</label>
      <input id="hotel_logo_path" type="text" placeholder="Example: assets/img/hotels/movenpick.png">
      <div class="field-error" id="err_hotel_logo_path"></div>
      <div class="actions"><button class="btn" onclick="closeModal('hotelModal')">Cancel</button><button class="btn gold" id="saveHotelBtn">Save</button></div>
    </div>
  </div>

  <div class="modal" id="periodModal">
    <div class="modal-card">
      <h3>Period & Price</h3>
      <div class="form-error" id="period_form_error"></div>
      <input type="hidden" id="period_id">
      <input type="hidden" id="period_hotel_id">
      <label>From (Gregorian)</label><input id="from_gregorian" type="date"><div class="field-error" id="err_from_gregorian"></div>
      <label>To (Gregorian)</label><input id="to_gregorian" type="date"><div class="field-error" id="err_to_gregorian"></div>
      <label>From (Hijri)</label><input id="from_hijri" type="text"><div class="field-error" id="err_from_hijri"></div>
      <label>To (Hijri)</label><input id="to_hijri" type="text"><div class="field-error" id="err_to_hijri"></div>
      <label>DBL</label><input id="dbl" type="number" step="0.01"><div class="field-error" id="err_dbl"></div>
      <label>TRPL</label><input id="trpl" type="number" step="0.01"><div class="field-error" id="err_trpl"></div>
      <label>QUAD</label><input id="quad" type="number" step="0.01"><div class="field-error" id="err_quad"></div>
      <div class="actions"><button class="btn" onclick="closeModal('periodModal')">Cancel</button><button class="btn gold" id="savePeriodBtn">Save</button></div>
    </div>
  </div>

  <script src="assets/js/app.js"></script>
</body>
</html>
