(function () {
  var btn = document.getElementById('wpfq-scan');
  if (!btn) return;
  var status = document.getElementById('wpfq-scan-status');

  function post(action) {
    var body = new URLSearchParams({ action: action, nonce: WPFQ.nonce });
    return fetch(WPFQ.ajax, { method: 'POST', credentials: 'same-origin', body: body })
      .then(function (r) { return r.json(); });
  }

  function batch() {
    post('wpfq_scan_batch').then(function (res) {
      if (!res.success) {
        status.textContent = 'Scan failed: ' + (res.data && res.data.message ? res.data.message : 'unknown error');
        btn.disabled = false;
        return;
      }
      var d = res.data;
      status.textContent = 'Scanning… phase: ' + d.phase + ' · posts scanned: ' + d.scanned;
      if (d.done) {
        status.textContent = 'Scan complete. Reloading queue…';
        window.location.reload();
      } else {
        batch();
      }
    }).catch(function () {
      status.textContent = 'Scan request failed (timeout?). Progress is saved — press Scan to resume.';
      btn.disabled = false;
    });
  }

  btn.addEventListener('click', function () {
    btn.disabled = true;
    if (btn.dataset.resume === '1') {
      status.textContent = 'Resuming scan…';
      batch();
    } else {
      status.textContent = 'Starting scan…';
      post('wpfq_scan_start').then(batch).catch(function () {
        status.textContent = 'Could not start scan.';
        btn.disabled = false;
      });
    }
  });
})();
