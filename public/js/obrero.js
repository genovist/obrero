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
