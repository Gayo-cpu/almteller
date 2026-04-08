/**
 * TourComparison - Professional JavaScript Framework
 * Complete Feature Set with Error Handling & Performance Optimization
 * No Undefined Variables | Proper Error Handling | Accessibility Ready
 */

// ============ UTILITY FUNCTIONS ============

/**
 * Safely query elements with error handling
 */
const $ = (selector) => {
  try {
    const element = document.querySelector(selector);
    if (!element && selector !== '') {
      console.warn(`Element not found: ${selector}`);
    }
    return element;
  } catch (error) {
    console.error(`Selector error: ${selector}`, error);
    return null;
  }
};

/**
 * Safely query all elements
 */
const $$ = (selector) => {
  try {
    return document.querySelectorAll(selector);
  } catch (error) {
    console.error(`Selector error: ${selector}`, error);
    return [];
  }
};

/**
 * Add event listeners safely
 */
const on = (element, event, handler, capture = false) => {
  if (!element) return;
  try {
    element.addEventListener(event, handler, capture);
  } catch (error) {
    console.error(`Event listener error: ${event}`, error);
  }
};

/**
 * Log with optional debug mode
 */
const log = (message, data = null, isError = false) => {
  const timestamp = new Date().toLocaleTimeString();
  const prefix = isError ? '❌' : 'ℹ️';
  console.log(`${prefix} [${timestamp}] ${message}`, data || '');
};

// ============ DOM UTILITY FUNCTIONS ============

/**
 * Add class to element
 */
const addClass = (element, className) => {
  if (element) element.classList.add(className);
};

/**
 * Remove class from element
 */
const removeClass = (element, className) => {
  if (element) element.classList.remove(className);
};

/**
 * Toggle class on element
 */
const toggleClass = (element, className) => {
  if (element) element.classList.toggle(className);
};

/**
 * Check if element has class
 */
const hasClass = (element, className) => {
  return element ? element.classList.contains(className) : false;
};

// ============ NAVBAR FUNCTIONALITY ============

class Navbar {
  constructor() {
    this.navbar = $('#mainNav');
    this.toggler = $('#navbarToggler');
    this.menu = $('#navbarResponsive');
    
    if (this.navbar) {
      this.init();
    }
  }

  init() {
    // Scroll event for navbar shrink
    on(window, 'scroll', () => this.handleScroll());
    
    // Mobile menu toggle
    if (this.toggler) {
      on(this.toggler, 'click', () => this.toggleMenu());
    }
    
    // Close menu on outside click
    on(document, 'click', (e) => this.handleOutsideClick(e));
    
    // Close menu on navigation link click
    const navLinks = $$('.nav-link');
    navLinks.forEach(link => {
      on(link, 'click', () => this.closeMenu());
    });
  }

  handleScroll() {
    if (window.scrollY > 100) {
      addClass(this.navbar, 'navbar-shrink');
    } else {
      removeClass(this.navbar, 'navbar-shrink');
    }
  }

  toggleMenu() {
    toggleClass(this.menu, 'active');
    toggleClass(this.toggler, 'active');
  }

  closeMenu() {
    removeClass(this.menu, 'active');
    removeClass(this.toggler, 'active');
  }

  handleOutsideClick(e) {
    if (this.toggler && this.menu) {
      const isMenuOpen = hasClass(this.menu, 'active');
      const clickedToggler = this.toggler.contains(e.target);
      const clickedMenu = this.menu.contains(e.target);
      
      if (isMenuOpen && !clickedToggler && !clickedMenu) {
        this.closeMenu();
      }
    }
  }
}

// ============ SMOOTH SCROLLING ============

class SmoothScroll {
  constructor() {
    this.init();
  }

  init() {
    $$('a[href^="#"]').forEach(link => {
      on(link, 'click', (e) => this.handleClick(e));
    });
  }

  handleClick(e) {
    const href = e.currentTarget.getAttribute('href');
    if (href === '#') return;
    
    const target = $(href);
    if (target) {
      e.preventDefault();
      target.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
      });
    }
  }
}

// ============ FORM VALIDATION ============

class FormValidator {
  constructor() {
    this.emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    this.phonePattern = /^[\d\s\+\-\(\)]{10,}$/;
    this.init();
  }

  init() {
    const forms = $$('form');
    forms.forEach(form => {
      on(form, 'submit', (e) => this.validateForm(e, form));
      
      // Real-time validation
      const inputs = form.querySelectorAll('input, textarea, select');
      inputs.forEach(input => {
        on(input, 'input', () => this.clearError(input));
      });
    });
  }

  validateForm(e, form) {
    e.preventDefault();
    let isValid = true;
    
    // Check required fields
    const requiredFields = form.querySelectorAll('[required]');
    requiredFields.forEach(field => {
      if (!field.value.trim()) {
        this.showError(field, 'This field is required');
        isValid = false;
      }
    });

    // Validate emails
    const emailFields = form.querySelectorAll('input[type="email"]');
    emailFields.forEach(field => {
      if (field.value && !this.emailPattern.test(field.value)) {
        this.showError(field, 'Please enter a valid email');
        isValid = false;
      }
    });

    // Validate phones
    const phoneFields = form.querySelectorAll('input[type="tel"]');
    phoneFields.forEach(field => {
      if (field.value && !this.phonePattern.test(field.value)) {
        this.showError(field, 'Please enter a valid phone number');
        isValid = false;
      }
    });

    if (isValid) {
      form.submit();
    } else {
      const firstError = form.querySelector('.form-group.error input');
      if (firstError) {
        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }
  }

  showError(field, message) {
    const formGroup = field.closest('.form-group');
    if (formGroup) {
      addClass(formGroup, 'error');
      
      let errorMsg = formGroup.querySelector('.form-error');
      if (!errorMsg) {
        errorMsg = document.createElement('small');
        addClass(errorMsg, 'form-error');
        formGroup.appendChild(errorMsg);
      }
      errorMsg.textContent = message;
    }
  }

  clearError(field) {
    const formGroup = field.closest('.form-group');
    if (formGroup) {
      removeClass(formGroup, 'error');
      const errorMsg = formGroup.querySelector('.form-error');
      if (errorMsg) {
        errorMsg.textContent = '';
      }
    }
  }
}

// ============ INTERSECTION OBSERVER FOR ANIMATIONS ============

class ScrollAnimations {
  constructor() {
    this.init();
  }

  init() {
    const options = {
      threshold: 0.15,
      rootMargin: '0px 0px -100px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          addClass(entry.target, 'animate-in');
          observer.unobserve(entry.target);
        }
      });
    }, options);

    // Observe elements
    $$('.card, .service-card, .gallery-item, .stat-item').forEach(el => {
      observer.observe(el);
    });
  }
}

// ============ PARALLAX EFFECT ============

class ParallaxEffect {
  constructor() {
    this.heroBg = $('#hero-bg, .hero-bg');
    if (this.heroBg) {
      this.init();
    }
  }

  init() {
    on(window, 'scroll', () => this.handleScroll());
  }

  handleScroll() {
    const scrolled = window.pageYOffset;
    if (this.heroBg) {
      this.heroBg.style.transform = `translateY(${scrolled * 0.5}px)`;
    }
  }
}

// ============ MODAL FUNCTIONALITY ============

class Modal {
  constructor(triggerId, modalId) {
    this.trigger = $(triggerId);
    this.modal = $(modalId);
    this.close = this.modal ? this.modal.querySelector('.modal-close') : null;
    
    if (this.modal && this.trigger) {
      this.init();
    }
  }

  init() {
    on(this.trigger, 'click', () => this.open());
    
    if (this.close) {
      on(this.close, 'click', () => this.closeModal());
    }
    
    on(this.modal, 'click', (e) => {
      if (e.target === this.modal) {
        this.closeModal();
      }
    });

    on(document, 'keydown', (e) => {
      if (e.key === 'Escape' && hasClass(this.modal, 'active')) {
        this.closeModal();
      }
    });
  }

  open() {
    if (this.modal) {
      addClass(this.modal, 'active');
      document.body.style.overflow = 'hidden';
    }
  }

  closeModal() {
    if (this.modal) {
      removeClass(this.modal, 'active');
      document.body.style.overflow = 'auto';
    }
  }
}

// ============ ALERTS AUTO-HIDE ============

class AlertManager {
  constructor() {
    this.init();
  }

  init() {
    const alerts = $$('.alert');
    alerts.forEach(alert => {
      setTimeout(() => {
        this.closeAlert(alert);
      }, 5000);
    });
  }

  closeAlert(alert) {
    try {
      alert.style.opacity = '0';
      alert.style.transform = 'translateY(-20px)';
      alert.style.transition = 'all 0.3s ease';
      
      setTimeout(() => {
        if (alert.parentNode) {
          alert.remove();
        }
      }, 300);
    } catch (error) {
      log('Error closing alert', error, true);
    }
  }
}

// ============ SCROLL TO TOP BUTTON ============

class ScrollToTop {
  constructor() {
    this.button = $('#scroll-top');
    if (this.button) {
      this.init();
    }
  }

  init() {
    on(window, 'scroll', () => this.handleScroll());
    on(this.button, 'click', (e) => this.scrollToTop(e));
  }

  handleScroll() {
    if (window.scrollY > 300) {
      this.button.style.display = 'flex';
    } else {
      this.button.style.display = 'none';
    }
  }

  scrollToTop(e) {
    e.preventDefault();
    window.scrollTo({
      top: 0,
      behavior: 'smooth'
    });
  }
}

// ============ COUNTERS ANIMATION ============

class CounterAnimation {
  constructor() {
    this.init();
  }

  init() {
    const counters = $$('[data-counter]');
    if (counters.length === 0) return;

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          this.animateCounter(entry.target);
          observer.unobserve(entry.target);
        }
      });
    });

    counters.forEach(counter => observer.observe(counter));
  }

  animateCounter(element) {
    const target = parseInt(element.getAttribute('data-counter')) || 0;
    const duration = 2000;
    const increment = target / (duration / 16);
    let current = 0;

    const update = () => {
      current += increment;
      if (current < target) {
        element.textContent = Math.floor(current);
        requestAnimationFrame(update);
      } else {
        element.textContent = target;
      }
    };

    update();
  }
}

// ============ DELETE CONFIRMATION ============

class DeleteConfirmation {
  constructor() {
    this.init();
  }

  init() {
    const deleteButtons = $$('.delete-btn, [data-delete]');
    deleteButtons.forEach(btn => {
      on(btn, 'click', (e) => this.confirm(e));
    });
  }

  confirm(e) {
    const message = e.target.getAttribute('data-delete-message') || 
                   'Are you sure? This action cannot be undone.';
    
    if (!window.confirm(message)) {
      e.preventDefault();
    }
  }
}

// ============ LOADING SPINNER ============

class LoadingSpinner {
  static show(element = document.body) {
    const spinner = document.createElement('div');
    spinner.className = 'spinner-overlay';
    spinner.innerHTML = '<div class="spinner"></div>';
    element.appendChild(spinner);
    return spinner;
  }

  static hide(spinner) {
    if (spinner) {
      spinner.remove();
    }
  }
}

// ============ API HELPER ============

class APIHelper {
  static async fetch(url, options = {}) {
    const defaultOptions = {
      method: 'GET',
      headers: {
        'Content-Type': 'application/json'
      },
      ...options
    };

    try {
      const response = await fetch(url, defaultOptions);
      
      if (!response.ok) {
        throw new Error(`HTTP Error: ${response.status}`);
      }
      
      const data = await response.json();
      return { success: true, data };
    } catch (error) {
      log('API Error', error, true);
      return { success: false, error: error.message };
    }
  }

  static async post(url, payload) {
    return this.fetch(url, {
      method: 'POST',
      body: JSON.stringify(payload)
    });
  }
}

// ============ LOCAL STORAGE HELPER ============

class StorageHelper {
  static set(key, value) {
    try {
      localStorage.setItem(key, JSON.stringify(value));
    } catch (error) {
      log('Storage error', error, true);
    }
  }

  static get(key) {
    try {
      const item = localStorage.getItem(key);
      return item ? JSON.parse(item) : null;
    } catch (error) {
      log('Storage error', error, true);
      return null;
    }
  }

  static remove(key) {
    try {
      localStorage.removeItem(key);
    } catch (error) {
      log('Storage error', error, true);
    }
  }

  static clear() {
    try {
      localStorage.clear();
    } catch (error) {
      log('Storage error', error, true);
    }
  }
}

// ============ DEBOUNCE FUNCTION ============

const debounce = (func, wait) => {
  let timeout;
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout);
      func(...args);
    };
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
};

// ============ THROTTLE FUNCTION ============

const throttle = (func, limit) => {
  let inThrottle;
  return function(...args) {
    if (!inThrottle) {
      func.apply(this, args);
      inThrottle = true;
      setTimeout(() => inThrottle = false, limit);
    }
  };
};

// ============ INITIALIZE ALL ON DOM READY ============

document.addEventListener('DOMContentLoaded', () => {
  try {
    // Initialize all components
    new Navbar();
    new SmoothScroll();
    new FormValidator();
    new ScrollAnimations();
    new ParallaxEffect();
    new AlertManager();
    new ScrollToTop();
    new CounterAnimation();
    new DeleteConfirmation();

    // Set page top margin for fixed navbar
    const mainContent = $('[role="main"], main, .main-content');
    if (mainContent) {
      mainContent.style.marginTop = '80px';
    }

    // Hide preloader if exists
    const preloader = $('#preloader');
    if (preloader) {
      setTimeout(() => {
        preloader.style.opacity = '0';
        setTimeout(() => preloader.remove(), 500);
      }, 500);
    }

    log('App initialized successfully');
  } catch (error) {
    log('Initialization Error', error, true);
  }
});

// ============ WINDOW ERROR HANDLER ============

window.addEventListener('error', (event) => {
  log('JavaScript Error', event.error, true);
});

// ============ UNHANDLED PROMISE REJECTION ============

window.addEventListener('unhandledrejection', (event) => {
  log('Unhandled Promise Rejection', event.reason, true);
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
  module.exports = {
    $, $$, on, addClass, removeClass, toggleClass, hasClass,
    Navbar, SmoothScroll, FormValidator, ScrollAnimations,
    Modal, AlertManager, ScrollToTop, CounterAnimation,
    DeleteConfirmation, LoadingSpinner, APIHelper, StorageHelper,
    debounce, throttle, log
  };
}

// End of complete.js