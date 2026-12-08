@if(($part ?? 'scripts') === 'styles')
<script>
if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.documentElement.classList.add('ppt-anim-ready');
}
</script>
<style>
/* PowerPoint-style bottom-to-top slide presentation scroll reveal */
html.ppt-anim-ready .hero-content:not(.ppt-done),
html.ppt-anim-ready .page-header h1:not(.ppt-done),
html.ppt-anim-ready .page-header p:not(.ppt-done),
html.ppt-anim-ready .brand-inner:not(.ppt-done),
html.ppt-anim-ready .login-card:not(.ppt-done) {
    opacity: 0;
    transform: translate3d(0, 44px, 0);
}
html.ppt-anim-ready .ppt-reveal {
    opacity: 0 !important;
    transform: translate3d(0, 56px, 0) !important;
    will-change: opacity, transform;
}
html.ppt-anim-ready .ppt-reveal.ppt-reveal-fast {
    transform: translate3d(0, 34px, 0) !important;
}
html.ppt-anim-ready .ppt-reveal.ppt-visible {
    opacity: 1 !important;
    transform: translate3d(0, 0, 0) !important;
    transition: opacity 0.72s cubic-bezier(0.22, 1, 0.36, 1),
                transform 0.72s cubic-bezier(0.22, 1, 0.36, 1) !important;
}
html.ppt-anim-ready .ppt-reveal.ppt-reveal-fast.ppt-visible {
    transition: opacity 0.48s cubic-bezier(0.22, 1, 0.36, 1),
                transform 0.48s cubic-bezier(0.22, 1, 0.36, 1) !important;
}
@media (prefers-reduced-motion: reduce) {
    html.ppt-anim-ready .hero-content:not(.ppt-done),
    html.ppt-anim-ready .page-header h1:not(.ppt-done),
    html.ppt-anim-ready .page-header p:not(.ppt-done),
    html.ppt-anim-ready .brand-inner:not(.ppt-done),
    html.ppt-anim-ready .login-card:not(.ppt-done),
    html.ppt-anim-ready .ppt-reveal {
        opacity: 1 !important;
        transform: none !important;
        transition: none !important;
    }
}
</style>
@else
<script>
(() => {
    if (!document.documentElement.classList.contains('ppt-anim-ready')) return;

    const isFast = @json(!empty($fast));
    const DURATION_MS = isFast ? 500 : 740;
    const STAGGER_MS = isFast ? 65 : 90;
    const MAX_STAGGER_MS = isFast ? 260 : 450;

    const EXPLICIT_SELECTOR = [
        '.hero-content',
        '.page-header h1',
        '.page-header p',
        '.brand-inner',
        '.login-card',
        '.guest-card',
        '.section-title',
        '.card',
        '.value-card',
        '.update-card',
        '.stat-counter-card',
        '.stat-card',
        '.home-section-card',
        '.section-preview-box',
        '.learning-feature-item',
        '.learning-video-container',
        '.scholarship-intro-text',
        '.scholarship-stat',
        '.scholarship-card',
        '.sch-intro',
        '.sch-table-wrap',
        '.award-card',
        '.note-card',
        '.essence-card',
        '.sch-cta',
        '.sch-center',
        '.campus-carousel',
        '.gallery-item',
        '.gallery-photo-card',
        '.contact-home-card',
        '.form-section',
        '.form-info',
        '.school-card',
        '.downloads-table-wrap',
        '.news-controls',
        '.donate-intro',
        '.purpose-box',
        '.pay-banner',
        '.event-cover-banner',
        '.detail-meta',
        '.detail-full > *',
        '.sidebar-card',
        '.footer-section',
        '.footer-bottom',
        '.alert-success',
        '.alert-error'
    ].join(',');

    const EXCLUDED_ANCESTORS = '.navbar, .dropdown, .sidebar, .topbar, .image-preview-modal, .pdf-viewer-modal, .logout-modal, .photo-modal-backdrop, .swish-modal, [hidden], script, style';

    const candidates = new Set();

    function isEligible(el) {
        if (!el || el.nodeType !== 1) return false;
        if (el.matches('script, style, link, meta, br, hr')) return false;
        if (el.hasAttribute('hidden')) return false;
        if (el.closest(EXCLUDED_ANCESTORS)) return false;
        const cs = getComputedStyle(el);
        if (cs.display === 'none' || cs.visibility === 'hidden') return false;
        if (el.classList.contains('doc-filter')) return false;
        return true;
    }

    document.querySelectorAll(EXPLICIT_SELECTOR).forEach(el => {
        if (isEligible(el)) candidates.add(el);
    });

    document.querySelectorAll('main section > .container > *, main > .container > *, .doc-group > *, .page-body > *').forEach(el => {
        if (!isEligible(el)) return;
        if (el.matches('.breadcrumb, .doc-filter, .doc-no-results, .doc-filter-status, .cards-grid, .updates-grid, .stats-counter-grid, .learning-grid, .scholarship-intro, .scholarship-cards, .schools-grid, .award-grid, .notes-grid, .essence-grid, .gallery-grid, .contact-home-grid, .event-layout, .event-gallery-grid, .stat-cards')) {
            return;
        }
        candidates.add(el);
    });

    // Keep innermost targets so outer wrappers don't double-animate nested cards
    const candidateArray = Array.from(candidates);
    const targets = candidateArray.filter(el => {
        for (const other of candidateArray) {
            if (other !== el && el.contains(other)) {
                return false;
            }
        }
        return true;
    });

    if (!targets.length) return;

    function finishReveal(el) {
        el.classList.remove('ppt-reveal', 'ppt-visible', 'ppt-reveal-fast');
        el.classList.add('ppt-done');
        el.style.transitionDelay = '';
    }

    function revealBatch(elements) {
        if (!elements.length) return;

        elements.sort((a, b) => {
            const ra = a.getBoundingClientRect();
            const rb = b.getBoundingClientRect();
            if (Math.abs(ra.top - rb.top) > 24) return ra.top - rb.top;
            return ra.left - rb.left;
        });

        let visualIdx = 0;
        elements.forEach(el => {
            if (el.classList.contains('ppt-done') || el.classList.contains('ppt-visible')) return;

            const rect = el.getBoundingClientRect();
            // Already scrolled past above viewport: reveal cleanly without delay
            if (rect.bottom < -20) {
                finishReveal(el);
                return;
            }

            const delay = Math.min(visualIdx * STAGGER_MS, MAX_STAGGER_MS);
            visualIdx++;

            el.style.transitionDelay = delay + 'ms';
            el.classList.add('ppt-visible');

            let cleaned = false;
            const cleanup = () => {
                if (cleaned) return;
                cleaned = true;
                el.removeEventListener('transitionend', onEnd);
                finishReveal(el);
            };
            const onEnd = (e) => {
                if (e.target === el && (e.propertyName === 'transform' || e.propertyName === 'opacity')) {
                    cleanup();
                }
            };
            el.addEventListener('transitionend', onEnd);
            setTimeout(cleanup, DURATION_MS + delay + 140);
        });
    }

    const initialVisible = [];
    const belowFold = [];
    const vh = window.innerHeight || document.documentElement.clientHeight;

    targets.forEach(el => {
        el.classList.add('ppt-reveal');
        if (isFast) el.classList.add('ppt-reveal-fast');
        const rect = el.getBoundingClientRect();
        if (rect.top < vh - 10) {
            initialVisible.push(el);
        } else {
            belowFold.push(el);
        }
    });

    if (initialVisible.length) {
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                revealBatch(initialVisible);
            });
        });
    }

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            const batch = [];
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    observer.unobserve(entry.target);
                    batch.push(entry.target);
                }
            });
            if (batch.length) {
                revealBatch(batch);
            }
        }, {
            rootMargin: '0px 0px 30px 0px',
            threshold: 0.01
        });

        belowFold.forEach(el => observer.observe(el));

        let scrollTicking = false;
        function checkRemainingOnScroll() {
            scrollTicking = false;
            const winH = window.innerHeight || document.documentElement.clientHeight;
            const atBottom = (winH + window.scrollY) >= (document.documentElement.scrollHeight - 45);
            const batch = [];

            for (let i = belowFold.length - 1; i >= 0; i--) {
                const el = belowFold[i];
                if (el.classList.contains('ppt-done') || el.classList.contains('ppt-visible')) {
                    belowFold.splice(i, 1);
                    continue;
                }
                if (el.closest('[hidden]') || el.hasAttribute('hidden')) continue;
                const rect = el.getBoundingClientRect();
                if (atBottom || rect.top <= winH + 15) {
                    observer.unobserve(el);
                    belowFold.splice(i, 1);
                    batch.push(el);
                }
            }
            if (batch.length) {
                revealBatch(batch);
            }
        }

        window.addEventListener('scroll', () => {
            if (!scrollTicking && belowFold.length) {
                scrollTicking = true;
                requestAnimationFrame(checkRemainingOnScroll);
            }
        }, { passive: true });
    } else {
        belowFold.forEach(finishReveal);
    }
})();
</script>
@endif
