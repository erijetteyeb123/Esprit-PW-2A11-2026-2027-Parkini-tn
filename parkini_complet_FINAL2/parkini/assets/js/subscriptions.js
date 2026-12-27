(() => {
  const form = document.querySelector('[data-sub-payment]');
  if (form) {
    const radios = form.querySelectorAll('input[name="methode_paiement"]');
    const panels = form.querySelectorAll('[data-payment-details]');
    const refresh = () => {
      const selected = form.querySelector('input[name="methode_paiement"]:checked')?.value;
      panels.forEach(panel => { panel.hidden = panel.dataset.paymentDetails !== selected; });
    };
    radios.forEach(radio => radio.addEventListener('change', refresh));
    refresh();
    const card = form.querySelector('[data-card-number]');
    card?.addEventListener('input', () => { card.value = card.value.replace(/\D/g, '').slice(0, 19).replace(/(.{4})/g, '$1 ').trim(); });
  }
  document.querySelector('[data-plan-form]')?.addEventListener('submit', event => {
    const form = event.currentTarget;
    const price = Number(form.elements.prix.value);
    const days = Number(form.elements.duree.value);
    if (!form.elements.nom.value.trim() || !form.elements.description.value.trim() || !Number.isFinite(price) || price <= 0 || !Number.isInteger(days) || days < 1 || days > 3650) {
      event.preventDefault();
      form.reportValidity();
    }
  });
})();
