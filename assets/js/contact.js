document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('contactForm');
  if (!form) return;

  const successEl = form.querySelector('.form-success');
  const submitBtn = form.querySelector('button[type="submit"]');

  form.addEventListener('submit', function (e) {
    e.preventDefault();

    const formData = new FormData(form);
    const payload = {};
    formData.forEach((v, k) => payload[k] = v);

    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = 'Sending...';
    }

    fetch('/api/sendMessage.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    }).then(r => r.json()).then(res => {
      if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Send message'; }
      if (res && res.success) {
        if (successEl) successEl.textContent = 'Message sent — we will respond shortly.';
        form.reset();
      } else {
        alert(res.error || 'Failed to send message.');
      }
    }).catch(err => {
      if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Send message'; }
      console.error(err);
      alert('Request failed, please try again.');
    });
  });
});
