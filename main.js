const menuToggle = document.getElementById('menuToggle');
const mainNav = document.getElementById('mainNav');
const themeToggle = document.getElementById('themeToggle');
const themeToggleLabel = document.getElementById('themeToggleLabel');
const root = document.documentElement;

const revealElements = Array.from(document.querySelectorAll('[data-reveal]'));
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

const heroRotatingWord = document.getElementById('heroRotatingWord');
const heroWords = ['destaque', 'impacte', 'evolucione'];

if (heroRotatingWord && !prefersReducedMotion.matches) {
  let heroWordIndex = 0;

  window.setInterval(() => {
    heroRotatingWord.style.opacity = '0';
    heroRotatingWord.style.transform = 'translateY(0.15em)';

    window.setTimeout(() => {
      heroWordIndex = (heroWordIndex + 1) % heroWords.length;
      heroRotatingWord.textContent = heroWords[heroWordIndex];
      heroRotatingWord.style.transform = 'translateY(-0.15em)';

      requestAnimationFrame(() => {
        heroRotatingWord.style.opacity = '1';
        heroRotatingWord.style.transform = 'translateY(0)';
      });
    }, 250);
  }, 2800);
}

if (revealElements.length > 0 && 'IntersectionObserver' in window && !prefersReducedMotion.matches) {
  root.classList.add('has-scroll-reveal');

  revealElements.forEach((element) => {
    const siblings = Array.from(element.parentElement.children)
      .filter((sibling) => sibling.hasAttribute('data-reveal'));
    const delay = Math.min(siblings.indexOf(element) * 90, 270);

    element.dataset.revealState = 'pending';
    element.style.setProperty('--reveal-delay', delay + 'ms');
  });

  const revealObserver = new IntersectionObserver((entries, observer) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.dataset.revealState = 'visible';
        observer.unobserve(entry.target);
      }
    });
  }, {
    threshold: 0.12,
    rootMargin: '0px 0px -32px 0px',
  });

  requestAnimationFrame(() => {
    requestAnimationFrame(() => {
      revealElements.forEach((element) => revealObserver.observe(element));
    });
  });
}

if (localStorage.getItem('titans-theme') === 'dark') {
  root.dataset.theme = 'dark';
}

function updateThemeToggle() {
  const isDark = root.dataset.theme === 'dark';

  if (themeToggle) {
    themeToggle.setAttribute('aria-pressed', String(isDark));
    themeToggle.setAttribute('aria-label', isDark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
  }

  if (themeToggleLabel) {
    themeToggleLabel.textContent = isDark ? 'Modo claro' : 'Modo oscuro';
  }
}

if (menuToggle && mainNav) {
  menuToggle.addEventListener('click', () => {
    const isOpen = mainNav.classList.toggle('nav--open');
    menuToggle.setAttribute('aria-expanded', String(isOpen));
  });
}

if (themeToggle) {
  updateThemeToggle();

  themeToggle.addEventListener('click', () => {
    const isDark = root.dataset.theme !== 'dark';
    root.dataset.theme = isDark ? 'dark' : 'light';
    localStorage.setItem('titans-theme', isDark ? 'dark' : 'light');
    updateThemeToggle();
  });
}

const contactForm = document.getElementById('contactForm');
const contactFormDisclosure = document.getElementById('contactFormDisclosure');

if (contactFormDisclosure) {
  const disclosureSummary = contactFormDisclosure.querySelector('summary');
  const disclosureForm = contactFormDisclosure.querySelector('form');

  if (disclosureSummary && disclosureForm) {
    const updateDisclosureLabel = () => {
      disclosureSummary.textContent = contactFormDisclosure.open ? 'Ocultar formulario' : 'Contáctanos';
    };

    const scrollToContactForm = () => {
      window.requestAnimationFrame(() => {
        disclosureForm.scrollIntoView({
          behavior: prefersReducedMotion.matches ? 'auto' : 'smooth',
          block: 'start',
        });
      });
    };

    updateDisclosureLabel();
    contactFormDisclosure.addEventListener('toggle', () => {
      updateDisclosureLabel();

      if (contactFormDisclosure.open) {
        scrollToContactForm();
      }
    });

    if (contactFormDisclosure.open) {
      scrollToContactForm();
    }
  }
}

if (contactForm) {
  const contactFields = Array.from(contactForm.querySelectorAll('input, textarea'))
    .filter((field) => field.name !== 'csrf_token');

  contactForm.noValidate = true;

  function validateContactField(field) {
    const value = field.value.trim();
    const length = Array.from(value).length;
    let error = '';

    if (field.required && value === '') {
      error = 'Este campo es obligatorio.';
    } else if (field.id === 'contactName' && (length < 2 || length > 120)) {
      error = 'Escribe entre 2 y 120 caracteres.';
    } else if (field.type === 'email' && value !== '' && field.validity.typeMismatch) {
      error = 'Escribe un correo electrónico válido.';
    } else if (field.id === 'contactSubject' && length > 180) {
      error = 'El asunto no debe superar 180 caracteres.';
    } else if (field.id === 'contactMessage' && (length < 10 || length > 5000)) {
      error = 'El mensaje debe tener entre 10 y 5000 caracteres.';
    }

    const errorElement = document.getElementById(field.id + 'Error');
    errorElement.textContent = error;
    if (error) {
      field.setAttribute('aria-invalid', 'true');
    } else {
      field.removeAttribute('aria-invalid');
    }

    return error === '';
  }

  contactFields.forEach((field) => {
    field.addEventListener('input', () => {
      if (field.getAttribute('aria-invalid') === 'true') {
        validateContactField(field);
      }
    });
  });

  contactForm.addEventListener('submit', (event) => {
    let firstInvalidField = null;

    contactFields.forEach((field) => {
      if (!validateContactField(field) && firstInvalidField === null) {
        firstInvalidField = field;
      }
    });

    if (firstInvalidField) {
      event.preventDefault();
      firstInvalidField.focus();
    }
  });
}