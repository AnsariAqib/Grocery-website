import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { useSmoothScroll } from './composables/useSmoothScroll';
import CustomAlert from './Components/CustomAlert.vue';

createInertiaApp({
    resolve: name => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        return pages[`./Pages/${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        createApp({
            render: () => [
                h(App, props),
                h(CustomAlert),
            ],
        })
            .use(plugin)
            .mount(el);

        // Set up once for the whole SPA rather than per page, so the glide is
        // not torn down and rebuilt on every Inertia visit.
        useSmoothScroll();

        // The head is printed by app.blade.php, which only runs on a full
        // page load — a crawler always gets the right one, but a visitor
        // clicking through the SPA kept the title, canonical and share tags of
        // the page they came from. HandleInertiaRequests attaches the same
        // head as `seoHead` to every Inertia visit, and it is applied here.
        const setTag = (selector, create, attr, value) => {
            let el = document.head.querySelector(selector);

            if (!value) {
                if (el && create) el.remove();
                return;
            }

            if (!el) {
                if (!create) return;
                el = create();
                document.head.appendChild(el);
            }

            el.setAttribute(attr, value);
        };

        const metaTag = (key, value, keyAttr = 'name') => setTag(
            `meta[${keyAttr}="${key}"]`,
            () => {
                const el = document.createElement('meta');
                el.setAttribute(keyAttr, key);
                return el;
            },
            'content',
            value,
        );

        const applyHead = (page) => {
            const head = page?.props?.seoHead;

            if (!head) {
                const title = page?.props?.meta?.title;
                if (title) document.title = title;
                return;
            }

            if (head.title) document.title = head.title;

            metaTag('description', head.description);
            metaTag('keywords', head.keywords);
            metaTag('robots', head.robots);
            setTag('link[rel="canonical"]', null, 'href', head.canonical);

            metaTag('og:type', head.ogType, 'property');
            metaTag('og:title', head.title, 'property');
            metaTag('og:description', head.description, 'property');
            metaTag('og:url', head.canonical, 'property');
            metaTag('og:image', head.image, 'property');
            metaTag('og:image:alt', head.title, 'property');
            metaTag('twitter:title', head.title);
            metaTag('twitter:description', head.description);
            metaTag('twitter:image', head.image);
        };

        // A visit that comes back as plain HTML instead of an Inertia page (a
        // server error, a hosting error page, or a stale page served by the
        // CDN) would otherwise be shown raw inside Inertia's debug modal,
        // which looks like a broken site. Load the URL normally instead.
        router.on('invalid', (event) => {
            event.preventDefault();

            const response = event.detail.response;
            const method = String(response?.config?.method || 'get').toLowerCase();

            if (method === 'get') {
                window.location.href = response?.request?.responseURL || window.location.href;
            } else {
                window.alert('Something went wrong. Please try again.');
            }
        });

        let isInitialLoad = true;
        router.on('success', (event) => {
            applyHead(event.detail.page);

            // Initial page view is already recorded by the inline <head> snippets.
            if (isInitialLoad) {
                isInitialLoad = false;
                return;
            }

            if (typeof window.gtag === 'function') {
                window.gtag('event', 'page_view', {
                    page_path: window.location.pathname + window.location.search,
                    page_title: document.title,
                });
            }

            if (typeof window.fbq === 'function') {
                window.fbq('track', 'PageView');
            }
        });
    },
});
