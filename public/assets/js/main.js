/* ResumeForge — vanilla JS progressive enhancement. No build step. */
(function () {
  'use strict';

  function csrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }

  function jsonBody(form) {
    var data = {};
    new FormData(form).forEach(function (value, key) { data[key] = value; });
    return data;
  }

  async function api(method, url, body) {
    var opts = {
      method: method,
      headers: {
        'X-CSRF-Token': csrfToken(),
        'Accept': 'application/json'
      }
    };
    if (body !== undefined) {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(body);
    }
    var res = await fetch(url, opts);
    var data = await res.json().catch(function () { return {}; });
    return { status: res.status, data: data };
  }

  document.addEventListener('DOMContentLoaded', function () {
    // Flash auto-dismiss
    document.querySelectorAll('.flash').forEach(function (el) {
      setTimeout(function () { el.style.opacity = '0.4'; }, 6000);
    });

    // Mobile navigation
    var toggle = document.querySelector('.nav-toggle');
    var links = document.querySelector('.nav-links');
    if (toggle && links) {
      toggle.addEventListener('click', function () { links.classList.toggle('open'); });
    }

    // Confirmation for irreversible actions
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
      el.addEventListener('click', function (e) {
        if (!window.confirm(el.getAttribute('data-confirm'))) { e.preventDefault(); e.stopPropagation(); }
      });
    });

    // Print button
    document.querySelectorAll('[data-print]').forEach(function (el) {
      el.addEventListener('click', function (e) { e.preventDefault(); window.print(); });
    });

    // Copy-to-clipboard (share URL)
    document.querySelectorAll('[data-copy]').forEach(function (el) {
      el.addEventListener('click', function () {
        var text = el.getAttribute('data-copy');
        navigator.clipboard && navigator.clipboard.writeText(text);
        el.textContent = 'Copied!';
        setTimeout(function () { el.textContent = 'Copy link'; }, 1500);
      });
    });

    // Tabs
    document.querySelectorAll('[data-tabs]').forEach(function (bar) {
      var buttons = bar.querySelectorAll('button[data-tab]');
      buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
          buttons.forEach(function (b) { b.classList.remove('active'); });
          btn.classList.add('active');
          var target = btn.getAttribute('data-tab');
          document.querySelectorAll('[data-panel]').forEach(function (panel) {
            panel.classList.toggle('active', panel.getAttribute('data-panel') === target);
          });
        });
      });
    });

    // Generic API forms (data-api="METHOD /url")
    document.querySelectorAll('form[data-api]').forEach(function (form) {
      form.addEventListener('submit', async function (e) {
        e.preventDefault();
        var parts = form.getAttribute('data-api').split(' ');
        var method = parts[0], url = parts.slice(1).join(' ');
        var submitBtn = form.querySelector('[type=submit]');
        if (submitBtn) submitBtn.disabled = true;

        var result = await api(method, url, jsonBody(form));
        if (submitBtn) submitBtn.disabled = false;

        if (result.data && result.data.redirect) { window.location.href = result.data.redirect; return; }
        if (result.data && result.data.ok) {
          if (form.hasAttribute('data-reload')) { window.location.reload(); return; }
          var outlet = document.querySelector('[data-flash-outlet]');
          if (outlet) { outlet.innerHTML = '<div class="flash flash-success">Saved.</div>'; }
          return;
        }
        var message = (result.data && (result.data.message || result.data.error)) || 'Something went wrong.';
        var outlet = document.querySelector('[data-flash-outlet]');
        if (outlet) {
          outlet.innerHTML = '<div class="flash flash-error">' + escapeHtml(message) + '</div>';
        } else {
          window.alert(message);
        }
      });
    });

    // Suggestion accept / reject
    document.querySelectorAll('[data-suggestion-action]').forEach(function (btn) {
      btn.addEventListener('click', async function (e) {
        e.preventDefault();
        var result = await api('POST', btn.getAttribute('data-suggestion-action'));
        if (result.data && result.data.ok) { window.location.reload(); }
        else { window.alert((result.data && result.data.message) || 'Action failed.'); }
      });
    });

    // Stepper (wizard)
    var steps = document.querySelectorAll('[data-step-panel]');
    var current = 0;
    function showStep(n) {
      steps.forEach(function (p, i) { p.classList.toggle('active', i === n); });
      document.querySelectorAll('[data-step-index]').forEach(function (el, i) {
        el.classList.toggle('active', i === n);
        el.classList.toggle('done', i < n);
      });
      current = n;
    }
    document.querySelectorAll('[data-step-next]').forEach(function (btn) {
      btn.addEventListener('click', function () { if (current < steps.length - 1) showStep(current + 1); });
    });
    document.querySelectorAll('[data-step-prev]').forEach(function (btn) {
      btn.addEventListener('click', function () { if (current > 0) showStep(current - 1); });
    });
    if (steps.length) showStep(0);
  });

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
})();
