/* Accessible navigation and working asynchronous forms. */
(() => {
  const menuButton = document.querySelector('.menu-toggle');
  const navigation = document.querySelector('.main-nav');
  if (menuButton && navigation) {
    menuButton.addEventListener('click', () => {
      const opened = menuButton.getAttribute('aria-expanded') === 'true';
      menuButton.setAttribute('aria-expanded', String(!opened));
      navigation.classList.toggle('is-open', !opened);
    });
  }

  const toast = document.querySelector('.toast');
  const showMessage = (message, failed = false) => {
    if (!toast) return;
    toast.textContent = message;
    toast.classList.toggle('is-error', failed);
    toast.classList.add('is-visible');
    window.setTimeout(() => toast.classList.remove('is-visible'), 4200);
  };

  async function submitForm(form, action) {
    const button = form.querySelector('button[type="submit"]');
    const result = form.querySelector('.form-result');
    const data = new FormData(form);
    if (button) button.disabled = true;
    if (result) result.textContent = 'Please wait…';
    try {
      const response = await fetch('api.php?action=' + encodeURIComponent(action), {
        method: 'POST',
        body: data,
        headers: { 'X-CSRF-Token': window.LAMARTI?.csrf || '' }
      });
      const payload = await response.json();
      if (!response.ok || !payload.ok) throw new Error(payload.message || 'Request failed.');
      if (result) result.textContent = payload.message || 'Done.';
      if (payload.redirect) window.location.href = payload.redirect;
      else {
        form.reset();
        showMessage(payload.message || 'Done.');
      }
    } catch (error) {
      const message = error.message || 'Something went wrong. Please try again.';
      if (result) result.textContent = message;
      showMessage(message, true);
    } finally {
      if (button) button.disabled = false;
    }
  }

  document.querySelectorAll('[data-form]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      submitForm(form, form.dataset.form);
    });
  });

  document.querySelectorAll('[data-api="signout"]').forEach((button) => {
    button.addEventListener('click', async () => {
      const data = new FormData();
      data.append('csrf', window.LAMARTI?.csrf || '');
      try {
        const response = await fetch('api.php?action=signout', {
          method: 'POST',
          body: data,
          headers: { 'X-CSRF-Token': window.LAMARTI?.csrf || '' }
        });
        const payload = await response.json();
        if (!response.ok || !payload.ok) throw new Error(payload.message || 'Sign out failed.');
        window.location.href = payload.redirect || '?page=home';
      } catch (error) {
        showMessage(error.message, true);
      }
    });
  });
})();
