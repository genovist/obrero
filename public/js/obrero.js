// Obreros: small helpers, no framework.

// Shrink photos on the phone before upload, so each uses well under 300 KB of data.
document.querySelectorAll('input[type=file][data-shrink]').forEach(function (input) {
  input.addEventListener('change', async function () {
    var file = input.files && input.files[0];
    if (!file || !file.type.startsWith('image/') || !window.createImageBitmap || !window.DataTransfer) return;
    try {
      var bitmap = await createImageBitmap(file);
      var max = 1600;
      var scale = Math.min(1, max / Math.max(bitmap.width, bitmap.height));
      var canvas = document.createElement('canvas');
      canvas.width = Math.round(bitmap.width * scale);
      canvas.height = Math.round(bitmap.height * scale);
      canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
      var quality = 0.72, blob;
      do {
        blob = await new Promise(function (r) { canvas.toBlob(r, 'image/jpeg', quality); });
        quality -= 0.1;
      } while (blob && blob.size > 300 * 1024 && quality > 0.3);
      if (!blob || blob.size >= file.size) return;
      var dt = new DataTransfer();
      dt.items.add(new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }));
      input.files = dt.files;
      var note = input.parentElement.querySelector('[data-size]');
      if (note) note.textContent = 'Ready: ' + Math.round(blob.size / 1024) + ' KB';
    } catch (e) { /* send the original if shrinking fails */ }
  });
});

// Keep the send button from being pressed twice on slow connections.
document.querySelectorAll('form').forEach(function (form) {
  form.addEventListener('submit', function () {
    form.querySelectorAll('button[type=submit]').forEach(function (b) { setTimeout(function () { b.disabled = true; }, 0); });
  });
});

// Face login (passkeys). The device checks the face, fingerprint or PIN itself and only sends back a signature.
(function () {
  var setup = document.querySelector('[data-face-setup]');
  var login = document.querySelector('[data-face-login]');
  if (!setup && !login) return;

  if (!window.PublicKeyCredential || !navigator.credentials) {
    if (setup) {
      setup.querySelector('button').hidden = true;
      setup.querySelector('[data-unsupported]').hidden = false;
    }
    return;
  }

  function toBytes(text) {
    var raw = atob(text.replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from(raw, function (c) { return c.charCodeAt(0); });
  }
  function toText(buffer) {
    var raw = '';
    new Uint8Array(buffer).forEach(function (b) { raw += String.fromCharCode(b); });
    return btoa(raw).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  }
  async function post(url, data) {
    var res = await fetch(url, {
      method: 'POST', credentials: 'same-origin', body: JSON.stringify(data || {}),
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }
    });
    var body = await res.json().catch(function () { return {}; });
    if (res.ok) return body;
    var text = res.status === 419 ? 'This page is too old. Reload it and try again.'
      : res.status === 429 ? 'Too many tries. Wait a few minutes, then try again.'
      : res.status === 422 && body.message ? body.message : 'Something went wrong. Try again, or use your password.';
    throw Object.assign(new Error(text), { show: true });
  }
  function deviceName() {
    var ua = navigator.userAgent;
    return /iPhone/.test(ua) ? 'iPhone' : /iPad/.test(ua) ? 'iPad' : /Android/.test(ua) ? 'Android phone'
      : /Windows/.test(ua) ? 'Windows computer' : /Mac/.test(ua) ? 'Mac' : 'Computer';
  }
  function credentialJson(cred, fields) {
    var response = {};
    fields.forEach(function (f) { if (cred.response[f]) response[f] = toText(cred.response[f]); });
    return { id: cred.id, rawId: toText(cred.rawId), type: cred.type, response: response };
  }
  function wire(box, work) {
    var button = box.querySelector('button'), error = box.querySelector('.error');
    button.addEventListener('click', async function () {
      button.disabled = true;
      error.hidden = true;
      try {
        window.location.href = (await work()).redirect;
      } catch (e) {
        error.textContent = e.show ? e.message
          : e.name === 'InvalidStateError' ? 'This device is already set up.'
          : e.name === 'NotAllowedError' ? 'It was cancelled, or this device is not set up. Try again, or use your password.'
          : 'This device could not do it. Use your password instead.';
        error.hidden = false;
        button.disabled = false;
      }
    });
  }

  if (setup) wire(setup, async function () {
    var password = setup.querySelector('#current_password');
    var o = (await post(setup.dataset.options, { current_password: password ? password.value : null })).options;
    o.challenge = toBytes(o.challenge);
    o.user.id = toBytes(o.user.id);
    (o.excludeCredentials || []).forEach(function (c) { c.id = toBytes(c.id); });
    var cred = await navigator.credentials.create({ publicKey: o });
    return post(setup.dataset.faceSetup, { name: deviceName(), credential: credentialJson(cred, ['clientDataJSON', 'attestationObject']) });
  });

  if (login) {
    login.hidden = false;
    wire(login, async function () {
      var o = (await post(login.dataset.options)).options;
      o.challenge = toBytes(o.challenge);
      var cred = await navigator.credentials.get({ publicKey: o });
      return post(login.dataset.faceLogin, { credential: credentialJson(cred, ['clientDataJSON', 'authenticatorData', 'signature', 'userHandle']) });
    });
  }
})();
