document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('form[data-validate]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const message = form.querySelector('.validation-error');
      if (message) message.textContent = '';
      const name = form.querySelector('[name="nom"]');
      const price = form.querySelector('[name="prix"]');
      if (name && !name.value.trim()) {
        event.preventDefault();
        if (message) message.textContent = 'Le nom de la formule est obligatoire.';
        name.focus();
        return;
      }
      if (price && (!Number.isFinite(Number(price.value)) || Number(price.value) < 0)) {
        event.preventDefault();
        if (message) message.textContent = 'Saisissez un prix valide et positif.';
        price.focus();
      }
    });
  });
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });
});
