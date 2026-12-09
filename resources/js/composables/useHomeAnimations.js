import { nextTick, onMounted, onUnmounted } from 'vue';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

/**
 * Minimal, non-overlapping GSAP scroll & entrance animations for the Home page.
 * Desktop uses directional & staggered reveals; mobile falls back to subtle fades.
 */
export function useHomeAnimations(rootRef) {
  let mm = null;
  let refreshTimer = null;
  let onWindowLoad = null;

  onMounted(async () => {
    if (typeof window === 'undefined') return;
    if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;

    await nextTick();
    const root = rootRef?.value;
    if (!root) return;

    mm = gsap.matchMedia();

    mm.add('(min-width: 769px)', () => {
      // 1. Hero fade-in, then Categories one-by-one from left to right.
      const heroBanner = root.querySelector('.hero-slider-wrapper');
      const catTiles = root.querySelectorAll('.fl-cat-tile');

      if (heroBanner || catTiles.length) {
        const intro = gsap.timeline({ defaults: { ease: 'power2.out' } });

        if (heroBanner) {
          intro.from(heroBanner, {
            opacity: 0,
            duration: 0.7,
            clearProps: 'opacity',
          });
        }

        if (catTiles.length) {
          intro.from(
            catTiles,
            {
              opacity: 0,
              x: -22,
              duration: 0.45,
              stagger: 0.05,
              clearProps: 'transform,opacity',
            },
            heroBanner ? '-=0.3' : 0,
          );
        }
      }

      // 2a. Offer cards reveal (preserve marquee track transform when active).
      const offerGridCards = root.querySelectorAll('.fl-offers-grid .fl-offer-card');
      const offerMarquee = root.querySelector('.fl-offers-marquee');

      if (offerGridCards.length) {
        gsap.from(offerGridCards, {
          opacity: 0,
          y: 24,
          duration: 0.55,
          stagger: 0.1,
          ease: 'power2.out',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: '.fl-offers-section',
            start: 'top 88%',
            once: true,
          },
        });
      } else if (offerMarquee) {
        gsap.from(offerMarquee, {
          opacity: 0,
          y: 20,
          duration: 0.6,
          ease: 'power2.out',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: '.fl-offers-section',
            start: 'top 88%',
            once: true,
          },
        });
      }

      // 2b. Product showcase sections & cards reveal on scroll.
      root.querySelectorAll('.fl-showcase-section').forEach((section) => {
        const header = section.querySelector('.fl-showcase-header');
        const cards = section.querySelectorAll('.fl-showcase-card');

        if (header) {
          gsap.from(header, {
            opacity: 0,
            y: 16,
            duration: 0.5,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
              trigger: section,
              start: 'top 88%',
              once: true,
            },
          });
        }

        if (cards.length) {
          gsap.from(cards, {
            opacity: 0,
            y: 26,
            duration: 0.55,
            stagger: 0.07,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
              trigger: section,
              start: 'top 84%',
              once: true,
            },
          });
        }
      });

      // 3. Reels pop-in with zoom-in effect sequentially from left to right.
      const mandiSection = root.querySelector('.fl-mandi-section');
      if (mandiSection) {
        const mandiHeader = mandiSection.querySelector('.fl-mandi-header');
        const mandiCards = mandiSection.querySelectorAll('.fl-mandi-card');

        if (mandiHeader) {
          gsap.from(mandiHeader, {
            opacity: 0,
            y: 16,
            duration: 0.5,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
              trigger: mandiSection,
              start: 'top 88%',
              once: true,
            },
          });
        }

        if (mandiCards.length) {
          gsap.from(mandiCards, {
            opacity: 0,
            scale: 0.8,
            transformOrigin: 'center center',
            duration: 0.55,
            stagger: 0.09,
            ease: 'back.out(1.4)',
            clearProps: 'transform,opacity',
            scrollTrigger: {
              trigger: mandiSection,
              start: 'top 84%',
              once: true,
            },
          });
        }
      }

      // 4. Customer reviews: left intro slides from left; cards reveal top-left -> bottom-right.
      const reviewsSection = root.querySelector('.fl-reviews-section');
      if (reviewsSection) {
        const revTop = reviewsSection.querySelector('.fl-reviews-top');
        const revLeft = reviewsSection.querySelector('.fl-rev-left');
        const revCards = reviewsSection.querySelectorAll('.fl-rev-card');

        if (revTop) {
          gsap.from(revTop, {
            opacity: 0,
            y: 18,
            duration: 0.5,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
              trigger: reviewsSection,
              start: 'top 88%',
              once: true,
            },
          });
        }

        if (revLeft) {
          gsap.from(revLeft, {
            opacity: 0,
            x: -48,
            duration: 0.65,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
              trigger: reviewsSection,
              start: 'top 82%',
              once: true,
            },
          });
        }

        if (revCards.length) {
          gsap.from(revCards, {
            opacity: 0,
            x: -16,
            y: -16,
            clipPath: 'inset(0 100% 100% 0 round 16px)',
            duration: 0.7,
            stagger: 0.14,
            ease: 'power2.out',
            clearProps: 'clipPath,transform,opacity',
            scrollTrigger: {
              trigger: reviewsSection,
              start: 'top 82%',
              once: true,
            },
          });
        }
      }

      // 5. FAQ: heading top->bottom, image from left, questions from right.
      const faqSection = root.querySelector('.fl-faq-section');
      if (faqSection) {
        const faqHeading = faqSection.querySelectorAll('.fl-faq-pill, .fl-faq-title');
        const faqArt = faqSection.querySelector('.fl-faq-art');
        const faqItems = faqSection.querySelectorAll('.fl-faq-list .fl-faq-item');

        if (faqHeading.length) {
          gsap.from(faqHeading, {
            opacity: 0,
            y: -24,
            duration: 0.55,
            stagger: 0.08,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
              trigger: faqSection,
              start: 'top 86%',
              once: true,
            },
          });
        }

        if (faqArt) {
          gsap.from(faqArt, {
            opacity: 0,
            x: -45,
            duration: 0.65,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
              trigger: faqSection,
              start: 'top 82%',
              once: true,
            },
          });
        }

        if (faqItems.length) {
          gsap.from(faqItems, {
            opacity: 0,
            x: 45,
            duration: 0.55,
            stagger: 0.08,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
              trigger: faqSection,
              start: 'top 82%',
              once: true,
            },
          });
        }
      }

      // 6. Footer reveals smoothly from bottom.
      const footer = root.querySelector('.fl-footer');
      if (footer) {
        gsap.from(footer, {
          opacity: 0,
          y: 36,
          duration: 0.65,
          ease: 'power2.out',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: footer,
            start: 'top 95%',
            once: true,
          },
        });
      }
    });

    // 8. Mobile view: minimal fade-in reveal only (no horizontal slides or zooms).
    mm.add('(max-width: 768px)', () => {
      const heroBanner = root.querySelector('.hero-slider-wrapper');
      if (heroBanner) {
        gsap.from(heroBanner, {
          opacity: 0,
          duration: 0.5,
          ease: 'power1.out',
          clearProps: 'opacity',
        });
      }

      const targets = root.querySelectorAll(
        '.fl-cat-strip, .fl-offers-section, .fl-showcase-section, .fl-mandi-section, .fl-reviews-section, .fl-faq-section, .fl-footer',
      );

      targets.forEach((el) => {
        gsap.from(el, {
          opacity: 0,
          y: 14,
          duration: 0.45,
          ease: 'power1.out',
          clearProps: 'transform,opacity',
          scrollTrigger: {
            trigger: el,
            start: 'top 92%',
            once: true,
          },
        });
      });
    });

    ScrollTrigger.refresh();
    refreshTimer = setTimeout(() => ScrollTrigger.refresh(), 450);
    onWindowLoad = () => ScrollTrigger.refresh();
    window.addEventListener('load', onWindowLoad, { once: true });
  });

  onUnmounted(() => {
    if (refreshTimer) clearTimeout(refreshTimer);
    if (onWindowLoad) window.removeEventListener('load', onWindowLoad);
    mm?.revert();
  });
}

