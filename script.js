const navToggle = document.querySelector('.nav-toggle');
const navMenu = document.querySelector('.nav-menu');
const contactForm = document.getElementById('contactForm');
const formSuccess = document.querySelector('.form-success');
const sliderButtons = document.querySelectorAll('.slider-btn');
const testimonialCards = document.querySelectorAll('.testimonial-card');
let activeTestimonial = 0;

function toggleMenu() {
  navMenu.classList.toggle('open');
}

function closeMenuOnLinkClick(event) {
  if (event.target.closest('a')) {
    navMenu.classList.remove('open');
  }
}

function showTestimonial(index) {
  testimonialCards.forEach((card, cardIndex) => {
    card.classList.toggle('active', cardIndex === index);
  });
}

function nextTestimonial() {
  activeTestimonial = (activeTestimonial + 1) % testimonialCards.length;
  showTestimonial(activeTestimonial);
}

function prevTestimonial() {
  activeTestimonial = (activeTestimonial - 1 + testimonialCards.length) % testimonialCards.length;
  showTestimonial(activeTestimonial);
}

function validateField(input) {
  const errorMessage = input.nextElementSibling;
  let valid = true;

  if (!input.value.trim()) {
    valid = false;
    errorMessage.textContent = 'This field is required.';
  } else if (input.type === 'email') {
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailPattern.test(input.value.trim())) {
      valid = false;
      errorMessage.textContent = 'Enter a valid email address.';
    } else {
      errorMessage.textContent = '';
    }
  } else {
    errorMessage.textContent = '';
  }

  if (!valid) {
    input.classList.add('invalid');
  } else {
    input.classList.remove('invalid');
  }

  return valid;
}

async function handleSubmit(event) {
  event.preventDefault();

  const fields = [
    document.getElementById('name'),
    document.getElementById('email'),
    document.getElementById('message'),
  ];

  const isValid = fields.every(validateField);

  if (!isValid) {
    formSuccess.textContent = '';
    return;
  }

  const formData = new FormData(contactForm);

  try {
    const response = await fetch('pages/contact-submit.php', {
      method: 'POST',
      body: formData,
    });
    const result = await response.json();
    formSuccess.textContent = result.message || 'Submission complete.';
    if (result.success) {
      contactForm.reset();
    }
  } catch (error) {
    formSuccess.textContent = 'Submission failed. Please try again later.';
  }
}

navToggle.addEventListener('click', toggleMenu);
navMenu.addEventListener('click', closeMenuOnLinkClick);
contactForm.addEventListener('submit', handleSubmit);

[...document.querySelectorAll('#name, #email, #message')].forEach((input) => {
  input.addEventListener('input', () => validateField(input));
});

sliderButtons.forEach((button) => {
  button.addEventListener('click', () => {
    if (button.classList.contains('next')) {
      nextTestimonial();
    } else {
      prevTestimonial();
    }
  });
});

setInterval(nextTestimonial, 7000);
