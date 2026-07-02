(function() {
  // Mock Shopify global object to prevent third-party theme scripts from crashing on static clone
  window.Shopify = window.Shopify || {};
  window.Shopify.theme = window.Shopify.theme || { role: 'main', id: 196182507903, name: 'Elessi' };
  window.Shopify.designMode = false;
  window.Shopify.shop = 'pastaevangelists.myshopify.com';

  var scriptPath = '/';
  var scripts = document.getElementsByTagName('script');
  for (var i = 0; i < scripts.length; i++) {
    var src = scripts[i].src;
    if (src && src.indexOf('nav.js') !== -1) {
      scriptPath = src.substring(0, src.lastIndexOf('/') + 1);
      break;
    }
  }

  // Inject critical layout styles synchronously to prevent Flash of Unstyled Content (FOUC)
  // Only inject if the navbar is not already pre-rendered in the document
  if (!document.querySelector('.navbar')) {
    var style = document.createElement('style');
    style.innerHTML = '.navbar { height: 80px !important; background: #F2F5EC !important; border-bottom: 1px solid #DDE4D4 !important; display: flex !important; align-items: center !important; padding: 0 40px !important; position: sticky !important; top: 0 !important; z-index: 1000 !important; } .navbar-container { max-width: 1440px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between; width: 100%; } .logo { display: flex; align-items: center; height: 80px; } .nav-links { display: flex; align-items: center; gap: 50px; } .nav-links a { font-family: \'Inter\', sans-serif; font-size: 16px; color: #243826; text-decoration: none; font-weight: 500; }';
    document.head.appendChild(style);
  }

  function loadCSS(callback) {
    var cssUrl = scriptPath + 'nav.css';
    if (document.querySelector('link[href*="nav.css"]')) {
      if (callback) callback();
      return;
    }
    var link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = cssUrl;
    link.onload = callback;
    document.head.appendChild(link);
  }

  function cleanupOriginalHeaders() {
    document.querySelectorAll('.pe-header, .pe-mobile-nav, .nt-canvas-menu, header.header_section').forEach(function(el) {
      if (el && el.remove) el.remove();
    });
  }

  function cleanupOldNav() {
    cleanupOriginalHeaders();
    document.querySelectorAll('.navbar, .mobile-menu').forEach(function(el) {
      if (el && el.remove) el.remove();
    });
  }

  function setupHamburger() {
    var hamburger = document.querySelector('.hamburger');
    var mobileMenu = document.querySelector('.mobile-menu');
    var closeBtn = document.querySelector('.mobile-menu__close');
    if (!hamburger || !mobileMenu) return;

    function openMenu() {
      hamburger.classList.add('active');
      mobileMenu.classList.add('open');
      document.body.classList.add('mobile-menu-visible');
    }

    function closeMenu() {
      hamburger.classList.remove('active');
      mobileMenu.classList.remove('open');
      document.body.classList.remove('mobile-menu-visible');
    }

    hamburger.addEventListener('click', function(e) {
      e.stopPropagation();
      if (mobileMenu.classList.contains('open')) {
        closeMenu();
      } else {
        openMenu();
      }
    });

    if (closeBtn) closeBtn.addEventListener('click', closeMenu);

    mobileMenu.querySelectorAll('a').forEach(function(link) {
      link.addEventListener('click', closeMenu);
    });

    document.addEventListener('click', function(e) {
      if (mobileMenu.classList.contains('open') && !mobileMenu.contains(e.target) && !hamburger.contains(e.target)) {
        closeMenu();
      }
    });
  }

  function setupScroll() {
    var navbar = document.querySelector('.navbar');
    if (!navbar) return;

    function checkScroll() {
      navbar.classList.toggle('navbar--scrolled', window.scrollY > 10);
    }

    checkScroll();
    requestAnimationFrame(checkScroll);

    var ticking = false;
    function onScroll() {
      if (!ticking) {
        requestAnimationFrame(function() {
          checkScroll();
          ticking = false;
        });
        ticking = true;
      }
    }

    if (window.navbarScrollListener) {
      window.removeEventListener('scroll', window.navbarScrollListener);
    }
    window.navbarScrollListener = onScroll;
    window.addEventListener('scroll', window.navbarScrollListener);
  }

  function setActiveLinks() {
    var currentPath = window.location.pathname;
    if (currentPath.endsWith('index.html')) {
      currentPath = currentPath.slice(0, -10);
    }
    document.querySelectorAll('.nav-links a, .mobile-menu__links a').forEach(function(link) {
      var href = link.getAttribute('href');
      if (!href) return;
      if (href === '/' && (currentPath === '/' || currentPath === '')) {
        link.classList.add('active');
      } else if (href !== '/' && currentPath.startsWith(href)) {
        link.classList.add('active');
      }
    });
  }

  function setupLogoAnimation() {
    var logoEl = document.querySelector('#experiment_nav_logo');
    if (!logoEl) return;

    var isFirstTime = true;

    function checkLogoScroll() {
      var pathname = window.location.pathname;
      var isHomepage = pathname === '/' || 
                       pathname === '/index.html' || 
                       pathname.endsWith('/pastaevangelists.com/') || 
                       pathname.endsWith('/pastaevangelists.com/index.html');

      var threshold = isHomepage ? 0.8 * window.innerHeight : 50;
      var currentScrollY = window.scrollY;

      if (currentScrollY > threshold) {
        logoEl.classList.add('show-logos-container');
        logoEl.classList.remove('hide-logos-container');
      } else {
        logoEl.classList.add('hide-logos-container');
        logoEl.classList.remove('show-logos-container');
      }

      if (isFirstTime && currentScrollY > 10) {
        setTimeout(function() {
          logoEl.classList.remove('first-time');
        }, 500);
        isFirstTime = false;
      }
    }

    checkLogoScroll();

    if (window.logoScrollListener) {
      window.removeEventListener('scroll', window.logoScrollListener);
    }
    window.logoScrollListener = checkLogoScroll;
    window.addEventListener('scroll', window.logoScrollListener);
  }

  function injectNav(html) {
    var existingNavbar = document.querySelector('.navbar');
    if (existingNavbar) {
      if (existingNavbar.getAttribute('data-unified-navbar') === 'true' && window.navHtml === html) {
        setActiveLinks();
        setupLogoAnimation();
        return;
      }
    }

    cleanupOldNav();
    var temp = document.createElement('div');
    temp.innerHTML = html;
    var navbar = temp.querySelector('.navbar');
    var mobileMenu = temp.querySelector('.mobile-menu');
    
    if (navbar) {
      navbar.setAttribute('data-unified-navbar', 'true');
      var currentNavbar = document.querySelector('.navbar');
      if (currentNavbar) {
        currentNavbar.parentNode.replaceChild(navbar, currentNavbar);
      } else {
        document.body.insertBefore(navbar, document.body.firstChild);
      }
    }
    
    if (mobileMenu) {
      var currentMobileMenu = document.querySelector('.mobile-menu');
      if (currentMobileMenu) {
        currentMobileMenu.parentNode.replaceChild(mobileMenu, currentMobileMenu);
      } else {
        document.body.appendChild(mobileMenu);
      }
    }
    
    setupHamburger();
    setupScroll();
    setActiveLinks();
    setupLogoAnimation();
    window.navInjected = true;
    window.navHtml = html;
  }

  function initNav() {
    var existingNavbar = document.querySelector('.navbar');
    if (existingNavbar && existingNavbar.getAttribute('data-unified-navbar') === 'true') {
      cleanupOriginalHeaders();
      setupHamburger();
      setupScroll();
      setActiveLinks();
      setupLogoAnimation();
      return;
    }

    loadCSS();

    var cachedHtml = null;
    try {
      cachedHtml = localStorage.getItem('nav_html');
    } catch (e) {}

    if (cachedHtml) {
      injectNav(cachedHtml);
    }

    var xhr = new XMLHttpRequest();
    xhr.onreadystatechange = function() {
      if (xhr.readyState === 4) {
        if (xhr.status === 200 || xhr.status === 304 || xhr.status === 0) {
          var freshHtml = xhr.responseText;
          if (freshHtml && freshHtml !== cachedHtml) {
            injectNav(freshHtml);
            try {
              localStorage.setItem('nav_html', freshHtml);
            } catch (e) {}
          }
        }
      }
    };
    xhr.open('GET', '/nav.html', true);
    xhr.send();
  }

  function setupFooterAccordion() {
    var footerTitles = document.querySelectorAll('.footer__title');
    footerTitles.forEach(function(title) {
      var oldListener = title.getAttribute('data-accordion-listener');
      if (oldListener === 'true') return;
      
      title.addEventListener('click', function() {
        if (window.innerWidth >= 1024) return;
        
        var arrow = title.querySelector('.footer__arrow');
        var dropdownId = title.id.replace('toggle', 'dropdown');
        var dropdown = document.getElementById(dropdownId);
        
        if (dropdown) {
          var isActive = dropdown.classList.contains('is-active');
          if (isActive) {
            dropdown.classList.remove('is-active');
            title.classList.remove('is-active');
            if (arrow) arrow.classList.remove('is-active');
          } else {
            dropdown.classList.add('is-active');
            title.classList.add('is-active');
            if (arrow) arrow.classList.add('is-active');
          }
        }
      });
      title.setAttribute('data-accordion-listener', 'true');
    });
  }

  function initFooter() {
    var cachedFooter = null;
    try {
      cachedFooter = localStorage.getItem('footer_html');
    } catch (e) {}

    function injectFooter(html) {
      var existingFooter = document.querySelector('#footer-app, footer, .site-footer');
      if (existingFooter) {
        if (existingFooter.getAttribute('data-unified-footer') === 'true' && window.footerHtml === html) {
          setupFooterAccordion();
          return;
        }
        
        var temp = document.createElement('div');
        temp.innerHTML = html;
        var newFooter = temp.querySelector('.footer') || temp.firstElementChild;
        
        if (newFooter) {
          newFooter.setAttribute('data-unified-footer', 'true');
          existingFooter.parentNode.replaceChild(newFooter, existingFooter);
          window.footerHtml = html;
          setupFooterAccordion();
        }
      }
    }

    if (cachedFooter) {
      injectFooter(cachedFooter);
    }

    var xhr = new XMLHttpRequest();
    xhr.onreadystatechange = function() {
      if (xhr.readyState === 4) {
        if (xhr.status === 200 || xhr.status === 304 || xhr.status === 0) {
          var freshHtml = xhr.responseText;
          if (freshHtml && freshHtml !== cachedFooter) {
            injectFooter(freshHtml);
            try {
              localStorage.setItem('footer_html', freshHtml);
            } catch (e) {}
          }
        }
      }
    };
    xhr.open('GET', '/footer.html', true);
    xhr.send();
  }

  function initScrollAnimations() {
    var animElements = document.querySelectorAll('.fade-up, .fade-left, .fade-right');
    if (animElements.length === 0) return;

    if (typeof IntersectionObserver === 'undefined') {
      animElements.forEach(function(el) {
        el.classList.add('visible');
      });
      return;
    }

    var observer = new IntersectionObserver(function(entries) {
      entries.forEach(function(entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
        }
      });
    }, { threshold: 0.15 });

    animElements.forEach(function(el) {
      observer.observe(el);
    });

    var heroBg = document.querySelector('.agw-hero-bg');
    if (heroBg) {
      if (window.heroScrollListener) {
        window.removeEventListener('scroll', window.heroScrollListener);
      }
      window.heroScrollListener = function() {
        var scrollY = window.pageYOffset;
        heroBg.style.transform = 'translateY(' + (scrollY * 0.3) + 'px) scale(1.05)';
      };
      window.addEventListener('scroll', window.heroScrollListener, { passive: true });
    }
  }

  // Initial load
  initNav();
  initFooter();
  initScrollAnimations();

  // Re-initialize navbar after PJAX content swaps (pjax library replaces body content)
  // This ensures hamburger, scroll, active links and logo animation stay working
  document.addEventListener('pjax:end', function() { initNav(); initFooter(); initScrollAnimations(); });
  document.addEventListener('pjax:success', function() { initNav(); initFooter(); initScrollAnimations(); });
  document.addEventListener('pjax:complete', function() { initNav(); initFooter(); initScrollAnimations(); });

  // Also listen to jQuery pjax events if jQuery is available
  if (typeof window !== 'undefined') {
    document.addEventListener('DOMContentLoaded', function() {
      if (typeof jQuery !== 'undefined') {
        jQuery(document).on('pjax:end pjax:complete', function() { initNav(); initFooter(); initScrollAnimations(); });
      }
    });
  }
})();
