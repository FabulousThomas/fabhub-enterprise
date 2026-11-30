      <footer class="fh-admin-foot">
         &copy; <?= date('Y') ?> <?= e(SITENAME) ?> &middot; <a href="<?= URLROOT ?>" target="_blank" rel="noopener">View site</a>
      </footer>
   </main>
</div><!-- /.content -->
</div><!-- /.fh-shell -->

<?php showFlashToast(); ?>

<!-- Suggested icon names for icon fields -->
<datalist id="fh-icon-list">
   <?php foreach (['bi-stars', 'bi-robot', 'bi-cpu', 'bi-cloud', 'bi-cloud-check', 'bi-activity', 'bi-window-stack', 'bi-code-slash', 'bi-chat-square-dots', 'bi-database', 'bi-shield-lock', 'bi-shield-check', 'bi-graph-up-arrow', 'bi-bar-chart-line', 'bi-lightning-charge', 'bi-gear', 'bi-diagram-3', 'bi-people', 'bi-award', 'bi-patch-check', 'bi-clock-history', 'bi-bullseye', 'bi-rocket-takeoff', 'bi-phone', 'bi-globe', 'bi-box-seam', 'bi-github', 'bi-google', 'bi-microsoft', 'bi-amazon', 'bi-filetype-py', 'bi-filetype-php', 'bi-filetype-jsx', 'bi-link-45deg', 'bi-fire', 'bi-arrows-angle-expand', 'bi-compass', 'bi-heart', 'bi-star', 'bi-check2-circle'] as $ic): ?>
      <option value="<?= $ic ?>">
   <?php endforeach; ?>
</datalist>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
   integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
<script nonce="<?= csp_nonce() ?>">
(function () {
   // Small behaviours set with data attributes (no inline onclick/onsubmit, so the Content Security Policy can block injected scripts)
   document.addEventListener('submit', function (e) {
      var form = e.target.closest('form[data-confirm]');
      if (form && !confirm(form.getAttribute('data-confirm'))) e.preventDefault();
   });
   document.addEventListener('change', function (e) {
      if (e.target.matches('[data-autosubmit]') && e.target.form) e.target.form.submit();
   });
   document.addEventListener('click', function (e) {
      if (e.target.closest('[data-print]')) { window.print(); return; }
      var focus = e.target.closest('[data-focus]');
      if (focus) setTimeout(function () { var el = document.querySelector(focus.getAttribute('data-focus')); if (el) el.focus(); }, 50);
   });

   // Mobile sidebar: open/close with overlay, Escape closes
   var side = document.getElementById('fhSide');
   var overlay = document.querySelector('.fh-side__overlay');
   var opener = document.querySelector('[data-fh-side-open]');
   function setSide(open) {
      if (!side) return;
      side.classList.toggle('is-open', open);
      document.body.classList.toggle('fh-side-open', open);
      if (overlay) overlay.hidden = !open;
      if (opener) opener.setAttribute('aria-expanded', open ? 'true' : 'false');
   }
   document.addEventListener('click', function (e) {
      if (e.target.closest('[data-fh-side-open]')) setSide(true);
      else if (e.target.closest('[data-fh-side-close]')) setSide(false);
   });
   document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && side && side.classList.contains('is-open')) { setSide(false); if (opener) opener.focus(); }
   });

   // Live preview for icon fields
   document.addEventListener('input', function (e) {
      if (!e.target.matches('[data-icon-input]')) return;
      var v = e.target.value.trim();
      if (v && v.indexOf('bi-') !== 0) v = 'bi-' + v;
      var preview = document.querySelector('[data-icon-preview="' + e.target.id + '"]');
      if (preview) preview.className = 'bi ' + (/^bi-[a-z0-9-]+$/.test(v) ? v : 'bi-question-circle');
   });

   // Toast messages auto-hide after a few seconds
   document.querySelectorAll('.toast').forEach(function (el) {
      if (window.bootstrap) bootstrap.Toast.getOrCreateInstance(el, { delay: 5000 }).show();
   });

   // Inbox: "select all" checkbox and bulk-action bar
   var all = document.querySelector('[data-select-all]');
   var boxes = document.querySelectorAll('[data-select-row]');
   var bar = document.querySelector('[data-bulk-bar]');
   function refreshBulk() {
      var n = document.querySelectorAll('[data-select-row]:checked').length;
      if (bar) {
         bar.hidden = n === 0;
         var c = bar.querySelector('[data-bulk-count]');
         if (c) c.textContent = n + (n === 1 ? ' selected' : ' selected');
      }
      if (all) {
         all.checked = n > 0 && n === boxes.length;
         all.indeterminate = n > 0 && n < boxes.length;
      }
   }
   if (all) all.addEventListener('change', function () {
      boxes.forEach(function (b) { b.checked = all.checked; });
      refreshBulk();
   });
   boxes.forEach(function (b) { b.addEventListener('change', refreshBulk); });

   // "Clear selection" in the bulk bar, and Escape does the same while rows are selected
   function clearSelection() {
      boxes.forEach(function (b) { b.checked = false; });
      if (all) all.checked = false;
      refreshBulk();
   }
   var clearBtn = document.querySelector('[data-bulk-clear]');
   if (clearBtn) clearBtn.addEventListener('click', clearSelection);
   document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && bar && !bar.hidden && !document.querySelector('.modal.show')) clearSelection();
   });

   // Prevent double-sending: disable the button and show "Sending…" once a send form is submitted
   document.querySelectorAll('button[data-sending-label]').forEach(function (btn) {
      var form = btn.closest('form');
      if (!form) return;
      form.addEventListener('submit', function () {
         setTimeout(function () { btn.disabled = true; btn.textContent = btn.getAttribute('data-sending-label'); }, 0);
      });
   });

   // Confirm before bulk delete
   document.querySelectorAll('[data-bulk-form]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
         var op = e.submitter ? e.submitter.value : '';
         var n = document.querySelectorAll('[data-select-row]:checked').length;
         if (op === 'delete' && !confirm('Delete ' + n + ' item' + (n === 1 ? '' : 's') + ' permanently? This cannot be undone.')) e.preventDefault();
      });
   });
})();
</script>
</body>

</html>
