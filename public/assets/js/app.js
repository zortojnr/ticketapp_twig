// Toast auto-hide
(function(){
  const toasts = document.querySelectorAll('#toast-root .toast');
  toasts.forEach((t, i) => {
    setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity .6s'; setTimeout(()=> t.remove(), 700); }, 3500 + i*500);
  });
})();

// Real-time validation for forms
(function(){
  const forms = document.querySelectorAll('form');
  forms.forEach(form => {
    form.addEventListener('input', (e) => {
      const f = e.target;
      if (!f.closest('.form-field')) return;
      const errorEl = f.closest('.form-field').querySelector('.error');
      if (errorEl) errorEl.textContent = '';
      if (f.required && !f.value.trim()) {
        if (errorEl) errorEl.textContent = 'This field is required.';
      }
      if (f.id === 'status' && f.value && !['open','in_progress','closed'].includes(f.value)) {
        if (errorEl) errorEl.textContent = 'Invalid status.';
      }
      if (f.id === 'description' && f.value.length > 500) {
        if (errorEl) errorEl.textContent = 'Max 500 characters.';
      }
    });
  });
})();