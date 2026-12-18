(function () {
  var menu = document.querySelector('.menu');
  if (menu) menu.addEventListener('click', function () {
    var open = menu.getAttribute('aria-expanded') !== 'true';
    menu.setAttribute('aria-expanded', open); document.body.classList.toggle('nav-open', open);
  });
  document.querySelectorAll('form[data-ask]').forEach(function (f) {
    f.addEventListener('submit', function (ev) { if (!confirm(f.dataset.ask)) ev.preventDefault(); });
  });
  var place = document.getElementById('place'), addr = document.getElementById('address');
  if (place) { var sync = function () { addr.hidden = place.value !== 'home'; }; place.addEventListener('change', sync); sync(); }

  var car = document.querySelector('.car.pick'); if (!car) return;
  var text = document.getElementById('text'), hint = document.getElementById('hint'), rest = hint.innerHTML, timer, seq = 0;
  var radios = [].slice.call(document.querySelectorAll('input[name=part]'));
  var chosen = function () { return radios.find(function (r) { return r.checked; }); };
  function light(part) { car.querySelectorAll('.part').forEach(function (g) { g.classList.toggle('lit', g.dataset.part === part); }); }
  function guess() {
    var q = text.value.trim(), mine = ++seq;
    if (chosen()) return;
    if (q.length < 4) { light(''); hint.innerHTML = rest; return; }
    fetch('api.php?q=' + encodeURIComponent(q)).then(function (r) { return r.json(); }).then(function (d) {
      if (mine !== seq || chosen()) return;
      light(d.part || '');
      hint.textContent = d.name ? 'Sounds like: ' + d.name.toLowerCase() : 'Keep going. Say what you hear, feel, see or smell, and when.';
    }).catch(function () {});
  }
  text.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(guess, 350); });
  function pick(r) { r.checked = true; r.was = true; light(r.value); }
  radios.forEach(function (r) {
    r.was = r.checked;
    r.addEventListener('change', function () { radios.forEach(function (x) { x.was = false; }); pick(r); });
    // Choosing the same part again clears it.
    r.addEventListener('click', function () { if (r.was === 'armed') { r.checked = false; r.was = false; light(''); guess(); } else if (r.checked) r.was = 'armed'; });
  });
  car.addEventListener('click', function (ev) {
    var g = ev.target.closest('.part'); if (!g) return;
    radios.find(function (r) { return r.value === g.dataset.part; }).click();
  });
  if (text.value) guess();
})();
