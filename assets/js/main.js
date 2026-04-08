const BASE_URL = window.BASE_URL || '/tourism-system/';

document.addEventListener('DOMContentLoaded', () => {
  initNavbar();
  initHeroSlider();
  initSmoothScroll();
  initBookingCalculator();
  initFormValidation();
  initFaqAccordion();
});

function initNavbar() {
  const toggler = document.getElementById('navbarToggler');
  const navMenu = document.getElementById('navbarResponsive');
  const nav = document.getElementById('mainNav');

  if (!toggler || !navMenu || !nav) return;

  toggler.addEventListener('click', () => {
    navMenu.classList.toggle('open');
    toggler.classList.toggle('open');
  });

  window.addEventListener('scroll', () => {
    if (window.scrollY > 20) {
      nav.classList.add('navbar-scrolled');
    } else {
      nav.classList.remove('navbar-scrolled');
    }
  });
}

function initHeroSlider() {
  const slides = document.querySelectorAll('.hero-slide');
  if (!slides.length) return;
  let current = 0;
  slides[current].classList.add('active');

  setInterval(() => {
    slides[current].classList.remove('active');
    current = (current + 1) % slides.length;
    slides[current].classList.add('active');
  }, 6000);
}

function initSmoothScroll() {
  document.querySelectorAll('a[href^="#"]').forEach((link) => {
    link.addEventListener('click', (event) => {
      const target = document.querySelector(link.getAttribute('href'));
      if (target) {
        event.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        document.getElementById('navbarResponsive')?.classList.remove('open');
      }
    });
  });
}

function initBookingCalculator() {
  const priceInput = document.querySelector('[data-package-price]');
  if (!priceInput) return;

  const adultInput = document.querySelector('input[name="adults"]');
  const childInput = document.querySelector('input[name="children"]');
  const infantInput = document.querySelector('input[name="infants"]');
  const totalTravelers = document.querySelector('.total-travelers');
  const priceTotal = document.querySelector('.total-price');
  const priceAdults = document.querySelector('.price-adults');
  const priceChildren = document.querySelector('.price-children');
  const priceInfants = document.querySelector('.price-infants');

  const adultPrice = Number(priceInput.dataset.packagePrice || 0);
  const infantFee = Number(priceInput.dataset.infantFee || 0);

  if (!adultInput || !childInput || !totalTravelers || !priceTotal) return;

  const update = () => {
    const adults = Number(adultInput.value) || 0;
    const children = Number(childInput.value) || 0;
    const infants = Number(infantInput?.value || 0);
    const total = adults + children + infants;
    const adultsCost = adults * adultPrice;
    const childrenCost = children * adultPrice * 0.5;
    const infantsCost = infants * infantFee;
    const totalCost = adultsCost + childrenCost + infantsCost;

    totalTravelers.textContent = total;
    priceTotal.textContent = totalCost.toLocaleString('en-US', { style: 'currency', currency: 'USD' });
    if (priceAdults) priceAdults.textContent = adultsCost.toLocaleString('en-US', { style: 'currency', currency: 'USD' });
    if (priceChildren) priceChildren.textContent = childrenCost.toLocaleString('en-US', { style: 'currency', currency: 'USD' });
    if (priceInfants) priceInfants.textContent = infantsCost.toLocaleString('en-US', { style: 'currency', currency: 'USD' });
  };

  [adultInput, childInput, infantInput].forEach((input) => {
    if (!input) return;
    input.addEventListener('input', () => {
      if (Number(input.value) < Number(input.min || 0)) {
        input.value = input.min || 0;
      }
      update();
    });
  });

  update();
}

function initFormValidation() {
  document.querySelectorAll('.validate-form').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const requiredFields = form.querySelectorAll('[required]');
      let valid = true;

      requiredFields.forEach((field) => {
        field.classList.remove('invalid');
        const errorMessage = field.parentElement.querySelector('.form-error');
        if (errorMessage) {
          errorMessage.remove();
        }

        if (!field.value.trim()) {
          valid = false;
          setFieldError(field, 'This field is required.');
        }

        if (field.type === 'email' && field.value && status[^\s@]+@[^\s@]+\.[^\s@]+$/.test(field.value)) {
          valid = false;
          setFieldError(field, 'Please enter a valid email address.');
        }
      });

      if (!valid) {
        event.preventDefault();
      }
    });
  });
}

function setFieldError(field, message) {
  field.classList.add('invalid');
  const error = document.createElement('div');
  error.className = 'form-error';
  error.textContent = message;
  field.parentElement.appendChild(error);
}

function initFaqAccordion() {
  document.querySelectorAll('.faq-question').forEach((question) => {
    question.addEventListener('click', () => {
      question.parentElement.classList.toggle('open');
    });
  });
}
