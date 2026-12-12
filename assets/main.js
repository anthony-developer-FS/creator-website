// Creator website. No secrets live here: the contact form posts to our own
// server endpoint (api/contact.php), and the release lookup uses GitHub's
// public, unauthenticated API.
(function () {
  'use strict';

  var RELEASES_API = 'https://api.github.com/repos/anthony-developer-FS/Creator-releases/releases/latest';

  function $(sel) { return document.querySelector(sel); }

  function toast(msg) {
    var t = $('#toast');
    if (!t) return;
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(toast.timer);
    toast.timer = setTimeout(function () { t.classList.remove('show'); }, 2600);
  }

  var year = $('#year');
  if (year) year.textContent = String(new Date().getFullYear());

  // Point the download buttons straight at the latest installers.
  // If the lookup fails, the buttons keep linking to the latest release page.
  function pickAsset(assets, test) {
    for (var i = 0; i < assets.length; i++) {
      if (test(assets[i].name.toLowerCase())) return assets[i];
    }
    return null;
  }

  if (window.fetch) {
    fetch(RELEASES_API, { headers: { Accept: 'application/vnd.github+json' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (rel) {
        if (!rel || !Array.isArray(rel.assets)) return;
        var win = pickAsset(rel.assets, function (n) { return /setup.*\.exe$/.test(n) && n.indexOf('blockmap') < 0; });
        var mac = pickAsset(rel.assets, function (n) { return /\.dmg$/.test(n); });
        if (win) $('#dl-win').href = win.browser_download_url;
        if (mac) $('#dl-mac').href = mac.browser_download_url;
        if (rel.tag_name) $('#dl-version').textContent = rel.tag_name;
      })
      .catch(function () { /* keep the release-page links */ });
  }

  // Contact form
  var form = $('#contact-form');
  if (!form) return;
  var status = $('#form-status');
  var ts = $('#form-ts');
  if (ts) ts.value = String(Math.floor(Date.now() / 1000));

  // After a no-JavaScript post, the server sends people back with ?contact=sent|error.
  var back = /[?&]contact=(sent|error)/.exec(location.search);

  function setStatus(msg, kind) {
    status.textContent = msg;
    status.className = 'form-status' + (kind ? ' ' + kind : '');
  }

  // Loading rule: every loading state shows the Creator logo spinning around its centre dot
  // (see "Loading indicators" in README.md). Never a generic spinner.
  function setLoading(msg) {
    status.className = 'form-status';
    status.textContent = '';
    var spinner = document.createElement('span');
    spinner.className = 'logo-spinner';
    var mark = document.createElement('img');
    mark.src = 'assets/mark.svg';
    mark.alt = '';
    mark.width = 20;
    mark.height = 20;
    spinner.appendChild(mark);
    status.appendChild(spinner);
    status.appendChild(document.createTextNode(msg));
  }

  if (back) {
    setStatus(back[1] === 'sent' ? 'Thanks! Your message is on its way.' : 'Something went wrong. Please try again.', back[1] === 'sent' ? 'ok' : 'err');
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var name = form.elements.name.value.trim();
    var email = form.elements.email.value.trim();
    var message = form.elements.message.value.trim();
    if (!name || !email || !message) return setStatus('Please fill in your name, email and message.', 'err');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return setStatus('Please check your email address.', 'err');
    if (message.length < 10) return setStatus('Please write a little more so we can help.', 'err');

    var btn = form.querySelector('button[type=submit]');
    btn.disabled = true;
    btn.setAttribute('aria-busy', 'true');
    setLoading('Sending…');

    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: { Accept: 'application/json' }
    })
      .then(function (r) {
        return r.json().catch(function () { return {}; }).then(function (body) { return { ok: r.ok, body: body }; });
      })
      .then(function (res) {
        if (res.ok && res.body.ok) {
          form.reset();
          setStatus('Thanks! Your message is on its way. We\'ll reply by email.', 'ok');
          toast('Message sent');
        } else {
          setStatus(res.body.error || 'Something went wrong. Please try again in a minute.', 'err');
        }
      })
      .catch(function () { setStatus('We couldn\'t reach the server. Please try again in a minute.', 'err'); })
      .then(function () { btn.disabled = false; btn.removeAttribute('aria-busy'); });
  });
})();
