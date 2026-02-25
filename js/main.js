/* =============================================
   BOUVREUILS.FR — Scripts principaux
   ============================================= */

document.addEventListener('DOMContentLoaded', () => {

  /* ── NAVIGATION MOBILE ── */
  const toggle = document.querySelector('.nav-toggle');
  const nav    = document.querySelector('.main-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', nav.classList.contains('open'));
    });
    // Fermer si clic extérieur
    document.addEventListener('click', (e) => {
      if (!toggle.contains(e.target) && !nav.contains(e.target)) {
        nav.classList.remove('open');
      }
    });
  }

  /* ── SCROLL-TO-TOP ── */
  const btn = document.querySelector('.scrolltop');
  if (btn) {
    window.addEventListener('scroll', () => {
      btn.classList.toggle('visible', window.scrollY > 380);
    }, { passive: true });
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  /* ── ACTIVE NAV LINK ── */
  const currentPath = window.location.pathname.replace(/\/$/, '') || '/';
  document.querySelectorAll('.main-nav a').forEach(link => {
    const href = link.getAttribute('href').replace(/\/$/, '') || '/';
    if (href === currentPath || (href !== '/' && currentPath.startsWith(href))) {
      link.classList.add('active');
    } else {
      link.classList.remove('active');
    }
  });

  /* ── FADE-IN OBSERVER ── */
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.style.opacity  = '1';
        entry.target.style.transform = 'translateY(0)';
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1 });

  document.querySelectorAll('.article-card, .info-card, .nature-card, .annonce-card, .step-card, .team-card').forEach((el, i) => {
    el.style.opacity   = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = `opacity 0.45s ease ${i * 0.06}s, transform 0.45s ease ${i * 0.06}s`;
    observer.observe(el);
  });

  /* ── LOGIN FORM ── */
  const loginForm = document.querySelector('.login-form');
  if (loginForm) {
    loginForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const btn = loginForm.querySelector('button');
      btn.textContent = 'Connexion…';
      btn.disabled = true;
      setTimeout(() => { btn.textContent = 'Connexion'; btn.disabled = false; }, 1500);
    });
  }

  /* ── ANNONCE FORM VALIDATION ── */
  const annonceForm = document.getElementById('annonceForm');
  if (annonceForm) {
    annonceForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const required = annonceForm.querySelectorAll('[required]');
      let valid = true;
      required.forEach(field => {
        if (!field.value.trim()) {
          field.style.borderColor = '#e05252';
          valid = false;
        } else {
          field.style.borderColor = '';
        }
      });
      if (valid) {
        const btn = annonceForm.querySelector('.btn-submit');
        btn.textContent = '✓ Annonce envoyée !';
        btn.style.background = '#4a7c4a';
        setTimeout(() => {
          btn.textContent = 'Déposer l\'annonce';
          btn.style.background = '';
          annonceForm.reset();
        }, 3000);
      }
    });
  }

  /* ── SEARCH (filtrage côté client) ── */
  const searchInput = document.getElementById('searchInput');
  if (searchInput) {
    searchInput.addEventListener('input', () => {
      const query = searchInput.value.toLowerCase().trim();
      document.querySelectorAll('[data-searchable]').forEach(el => {
        const text = el.textContent.toLowerCase();
        el.style.display = (!query || text.includes(query)) ? '' : 'none';
      });
    });
  }

  /* ── COOKIE NOTICE ── */
  const cookieKey = 'bouvreuils_cookie_ok';
  const cookieBanner = document.getElementById('cookieBanner');
  if (cookieBanner && !localStorage.getItem(cookieKey)) {
    cookieBanner.style.display = 'flex';
  }
  const cookieAccept = document.getElementById('cookieAccept');
  if (cookieAccept) {
    cookieAccept.addEventListener('click', () => {
      localStorage.setItem(cookieKey, '1');
      if (cookieBanner) {
        cookieBanner.style.opacity = '0';
        setTimeout(() => cookieBanner.remove(), 400);
      }
    });
  }

});
