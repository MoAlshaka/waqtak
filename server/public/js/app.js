/* Small, dependency-free behaviour layer for the web side. */
(function () {
  'use strict';

  const blockForm = document.getElementById('block-form');
  const blockDrawer = document.getElementById('block-drawer');
  const drawerTitle = document.querySelector('[data-drawer-title]');
  const storeUrl = blockForm ? blockForm.getAttribute('action') : null;

  function setMethod(form, method) {
    let input = form.querySelector('input[name="_method"]');
    if (!method) {
      if (input) input.remove();
      return;
    }
    if (!input) {
      input = document.createElement('input');
      input.type = 'hidden';
      input.name = '_method';
      form.appendChild(input);
    }
    input.value = method;
  }

  function toggleRecurrence(scope) {
    const select = scope.querySelector('[data-recurrence]');
    const days = scope.querySelector('[data-recurrence-days]');
    if (!select || !days) return;
    const sync = () => { days.hidden = select.value !== 'weekly'; };
    select.addEventListener('change', sync);
    sync();
  }

  document.querySelectorAll('form').forEach(toggleRecurrence);

  function openDrawer() {
    if (blockDrawer) blockDrawer.open = true;
  }

  document.querySelectorAll('[data-open-block]').forEach(function (button) {
    button.addEventListener('click', function () {
      if (!blockForm) return;
      blockForm.reset();
      blockForm.setAttribute('action', storeUrl);
      setMethod(blockForm, null);

      const scopeField = blockForm.querySelector('[data-scope-field]');
      if (scopeField) scopeField.hidden = true;

      if (drawerTitle) drawerTitle.textContent = drawerTitle.dataset.createLabel || drawerTitle.textContent;

      openDrawer();
      blockDrawer.scrollIntoView({ behavior: 'smooth', block: 'start' });
      const title = blockForm.querySelector('#block-title');
      if (title) setTimeout(() => title.focus(), 240);
    });
  });

  document.querySelectorAll('[data-edit-block]').forEach(function (button) {
    button.addEventListener('click', function () {
      if (!blockForm) return;

      let data = {};
      try { data = JSON.parse(button.dataset.block || '{}'); } catch (e) { return; }

      blockForm.setAttribute('action', '/blocks/' + data.id);
      setMethod(blockForm, 'PATCH');

      const set = (selector, value) => {
        const field = blockForm.querySelector(selector);
        if (field && value !== undefined && value !== null) field.value = value;
      };

      set('#block-title', data.title);
      set('#block-date', data.date);
      set('#block-start', data.start_time);
      set('#block-end', data.end_time);
      set('#block-lead', data.reminder_lead_minutes);
      set('#block-recurrence', data.recurrence || 'none');
      set('#block-notes', data.notes || '');

      const category = blockForm.querySelector('#block-category');
      if (category) category.value = data.category_id || '';

      blockForm.querySelectorAll('input[name="recurrence_days[]"]').forEach(function (box) {
        box.checked = Array.isArray(data.recurrence_days) &&
          data.recurrence_days.map(Number).indexOf(Number(box.value)) !== -1;
      });

      const scopeField = blockForm.querySelector('[data-scope-field]');
      if (scopeField) scopeField.hidden = !data.series_id;

      const days = blockForm.querySelector('[data-recurrence-days]');
      if (days) days.hidden = (data.recurrence || 'none') !== 'weekly';

      if (drawerTitle) drawerTitle.textContent = drawerTitle.dataset.editLabel || drawerTitle.textContent;

      openDrawer();
      blockDrawer.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });

  document.querySelectorAll('[data-open-task]').forEach(function (button) {
    button.addEventListener('click', function () {
      const form = document.getElementById('task-form');
      if (!form) return;
      form.scrollIntoView({ behavior: 'smooth', block: 'center' });
      const title = form.querySelector('#task-title');
      if (title) setTimeout(() => title.focus(), 240);
    });
  });

  // Keep the browser's local clock on the "now" chip honest without a reload.
  const clock = document.querySelector('.now-bar .clock');
  if (clock) {
    const zone = clock.dataset.timezone;
    if (zone) {
      setInterval(function () {
        try {
          clock.textContent = new Intl.DateTimeFormat('en-GB', {
            hour: '2-digit', minute: '2-digit', timeZone: zone, hour12: false,
          }).format(new Date());
        } catch (e) { /* older browser, leave it */ }
      }, 30000);
    }
  }
})();
