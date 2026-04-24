// nav.js - navbar scroll behavior + mobile menu

document.addEventListener('DOMContentLoaded', function () {
    const navbar = document.getElementById('navbar');
    const hamburger = document.getElementById('hamburger-btn');
    const mobileNav = document.getElementById('mobile-nav');

    // add scrolled class when user scrolls past 10px
    window.addEventListener('scroll', function () {
        navbar.classList.toggle('scrolled', window.scrollY > 10);
    }, { passive: true });

    // mobile menu toggle
    if (hamburger && mobileNav) {
        hamburger.addEventListener('click', function () {
            const isOpen = mobileNav.classList.toggle('open');
            hamburger.classList.toggle('open', isOpen);
            hamburger.setAttribute('aria-expanded', isOpen);
            mobileNav.setAttribute('aria-hidden', !isOpen);
        });

        // close on outside click
        document.addEventListener('click', function (e) {
            if (!navbar.contains(e.target) && mobileNav.classList.contains('open')) {
                mobileNav.classList.remove('open');
                hamburger.classList.remove('open');
                hamburger.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // scroll animations via intersection observer
    const animated = document.querySelectorAll('[data-animate]');
    if (animated.length) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animated');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });

        animated.forEach(el => observer.observe(el));
    }

    // hero parallax (subtle)
    const heroBg = document.querySelector('.hero-bg');
    if (heroBg) {
        window.addEventListener('scroll', function () {
            const scrolled = window.scrollY;
            heroBg.style.transform = 'scale(1.08) translateY(' + (scrolled * 0.25) + 'px)';
        }, { passive: true });
    }
});
