document.addEventListener('DOMContentLoaded', function () {
  const container = document.querySelector('.package-row');
  if (!container) return;

  fetch('/api/getPackages.php')
    .then(res => res.json())
    .then(data => {
      if (!data.success) return;
      const packages = data.data;
      if (!packages || packages.length === 0) return;

      container.innerHTML = packages.map(pkg => {
        const img = pkg.image_url ? pkg.image_url.replace(/^\//, '') : 'images/t1.jpg';
        const name = pkg.package_name || 'Package';
        const description = pkg.description ? (pkg.description.length > 120 ? pkg.description.substring(0,120) + '...' : pkg.description) : '';
        return `
          <article class="package-card">
            <div class="package-image" style="background-image:url('${img}');"></div>
            <h3>${escapeHtml(name)}</h3>
            <p>${escapeHtml(description)}</p>
            <a class="btn btn-primary" href="booking.php?package_id=${pkg.id}">Book now</a>
          </article>
        `;
      }).join('');
    }).catch(err => console.error('Failed to load packages', err));

  function escapeHtml(s) {
    if (!s) return '';
    return String(s).replace(/[&<>"']/g, function (m) {
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"})[m];
    });
  }
});
