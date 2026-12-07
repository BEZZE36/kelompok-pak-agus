/**
 * Vue Router Configuration
 * Pure Vue Router SPA - Inertia.js removed
 */
import { createRouter, createWebHistory } from 'vue-router';
import { setSeo } from '../composables/useSeo.js';
import { markRouteReady, startPageLoading } from '../composables/usePageLoading.js';

// Use import.meta.glob for proper Vite dynamic imports
const pages = import.meta.glob('../pages/**/*.vue');

// Helper to lazy load components with proper Vite resolution
const lazyLoad = (path) => {
    const importPath = `../pages/${path}.vue`;

    // Direct match
    if (pages[importPath]) {
        return pages[importPath];
    }

    // Try lowercase match (in case of case sensitivity issues)
    const lowerPath = importPath.toLowerCase();
    const matchedKey = Object.keys(pages).find(key => key.toLowerCase() === lowerPath);
    if (matchedKey) {
        return pages[matchedKey];
    }

    console.warn(`[Router] Component not found: ${importPath}`);
    // Return inline 404 component to avoid import issues
    return () => Promise.resolve({
        default: {
            template: '<div class="p-8 text-center"><h1 class="text-2xl font-bold text-red-500">404 - Page Not Found</h1><p>Component: ' + path + '</p></div>'
        }
    });
};

// ============================================
// ADMIN ROUTES
// ============================================
const adminRoutes = [
    // Admin Login (blank layout - has its own full-page design)
    { path: '/admin/login', name: 'admin.login', component: lazyLoad('Admin/Auth/Login'), meta: { layout: 'blank' } },
    { path: '/admin/two-factor/verify', name: 'admin.2fa.verify', component: lazyLoad('Admin/Auth/TwoFactorVerify'), meta: { layout: 'blank' } },
    { path: '/admin/account-blocked', name: 'admin.account.blocked', component: lazyLoad('Admin/Auth/BlockedAdmin'), meta: { layout: 'blank' } },

    // Dashboard
    { path: '/admin', name: 'admin.dashboard', component: lazyLoad('Admin/Dashboard/Index'), meta: { layout: 'admin', requiresAuth: true } },
    { path: '/admin/dashboard', redirect: '/admin' }, // Alias for /admin/dashboard

    // Flora
    { path: '/admin/flora', name: 'admin.flora.index', component: lazyLoad('Admin/Flora/Index'), meta: { layout: 'admin' } },
    { path: '/admin/flora/dashboard', name: 'admin.flora.dashboard', component: lazyLoad('Admin/Flora/Dashboard'), meta: { layout: 'admin' } },
    { path: '/admin/flora/create', name: 'admin.flora.create', component: lazyLoad('Admin/Flora/Create'), meta: { layout: 'admin' } },
    { path: '/admin/flora/:id/edit', name: 'admin.flora.edit', component: lazyLoad('Admin/Flora/Edit'), meta: { layout: 'admin' } },
    { path: '/admin/flora/comments', name: 'admin.flora.comments', component: lazyLoad('Admin/Flora/Comments'), meta: { layout: 'admin' } },
    { path: '/admin/flora/:id', name: 'admin.flora.show', component: lazyLoad('Admin/Flora/Show'), meta: { layout: 'admin' } },

    // Fauna
    { path: '/admin/fauna', name: 'admin.fauna.index', component: lazyLoad('Admin/Fauna/Index'), meta: { layout: 'admin' } },
    { path: '/admin/fauna/dashboard', name: 'admin.fauna.dashboard', component: lazyLoad('Admin/Fauna/Dashboard'), meta: { layout: 'admin' } },
    { path: '/admin/fauna/create', name: 'admin.fauna.create', component: lazyLoad('Admin/Fauna/Create'), meta: { layout: 'admin' } },
    { path: '/admin/fauna/:id/edit', name: 'admin.fauna.edit', component: lazyLoad('Admin/Fauna/Edit'), meta: { layout: 'admin' } },
    { path: '/admin/fauna/comments', name: 'admin.fauna.comments', component: lazyLoad('Admin/Fauna/Comments'), meta: { layout: 'admin' } },
    { path: '/admin/fauna/:id', name: 'admin.fauna.show', component: lazyLoad('Admin/Fauna/Show'), meta: { layout: 'admin' } },

    // Gallery
    { path: '/admin/gallery', name: 'admin.gallery.index', component: lazyLoad('Admin/Gallery/Index'), meta: { layout: 'admin' } },
    { path: '/admin/gallery/dashboard', name: 'admin.gallery.dashboard', component: lazyLoad('Admin/Gallery/Dashboard'), meta: { layout: 'admin' } },
    { path: '/admin/gallery/create', name: 'admin.gallery.create', component: lazyLoad('Admin/Gallery/Create'), meta: { layout: 'admin' } },
    { path: '/admin/gallery/:id/edit', name: 'admin.gallery.edit', component: lazyLoad('Admin/Gallery/Edit'), meta: { layout: 'admin' } },
    { path: '/admin/gallery/comments', name: 'admin.gallery.comments', component: lazyLoad('Admin/Gallery/Comments'), meta: { layout: 'admin' } },
    { path: '/admin/gallery/:id', name: 'admin.gallery.show', component: lazyLoad('Admin/Gallery/Show'), meta: { layout: 'admin' } },

    // News
    { path: '/admin/news', name: 'admin.news.index', component: lazyLoad('Admin/News/Index'), meta: { layout: 'admin' } },
    { path: '/admin/news/dashboard', name: 'admin.news.dashboard', component: lazyLoad('Admin/News/Dashboard'), meta: { layout: 'admin' } },
    { path: '/admin/news/create', name: 'admin.news.create', component: lazyLoad('Admin/News/Create'), meta: { layout: 'admin' } },
    { path: '/admin/news/:id/edit', name: 'admin.news.edit', component: lazyLoad('Admin/News/Edit'), meta: { layout: 'admin' } },
    { path: '/admin/news/comments', name: 'admin.news.comments', component: lazyLoad('Admin/News/Comments'), meta: { layout: 'admin' } },
    { path: '/admin/news/tags', name: 'admin.news.tags', component: lazyLoad('Admin/News/Tags'), meta: { layout: 'admin' } },

    // Articles
    { path: '/admin/articles', name: 'admin.articles.index', component: lazyLoad('Admin/Articles/Index'), meta: { layout: 'admin' } },
    { path: '/admin/articles/dashboard', name: 'admin.articles.dashboard', component: lazyLoad('Admin/Articles/Dashboard'), meta: { layout: 'admin' } },
    { path: '/admin/articles/create', name: 'admin.articles.create', component: lazyLoad('Admin/Articles/Create'), meta: { layout: 'admin' } },
    { path: '/admin/articles/:id/edit', name: 'admin.articles.edit', component: lazyLoad('Admin/Articles/Edit'), meta: { layout: 'admin' } },
    { path: '/admin/articles/comments', name: 'admin.articles.comments', component: lazyLoad('Admin/Articles/Comments'), meta: { layout: 'admin' } },
    { path: '/admin/articles/tags', name: 'admin.articles.tags', component: lazyLoad('Admin/Articles/Tags'), meta: { layout: 'admin' } },

    // Destinations
    { path: '/admin/destinations', name: 'admin.destinations.index', component: lazyLoad('Admin/Destinations/Index'), meta: { layout: 'admin' } },
    { path: '/admin/destinations/dashboard', name: 'admin.destinations.dashboard', component: lazyLoad('Admin/Destinations/Dashboard'), meta: { layout: 'admin' } },
    { path: '/admin/destinations/create', name: 'admin.destinations.create', component: lazyLoad('Admin/Destinations/Create'), meta: { layout: 'admin' } },
    { path: '/admin/destinations/:id', name: 'admin.destinations.show', component: lazyLoad('Admin/Destinations/Show'), meta: { layout: 'admin' } },
    { path: '/admin/destinations/:id/edit', name: 'admin.destinations.edit', component: lazyLoad('Admin/Destinations/Edit'), meta: { layout: 'admin' } },
    { path: '/admin/destinations/comments', name: 'admin.destinations.comments', component: lazyLoad('Admin/Destinations/Comments'), meta: { layout: 'admin' } },

    // Tickets
    { path: '/admin/tickets', name: 'admin.tickets.index', component: lazyLoad('Admin/Tickets/Index'), meta: { layout: 'admin' } },
    { path: '/admin/tickets/validate', name: 'admin.tickets.validate', component: lazyLoad('Admin/Tickets/Validate'), meta: { layout: 'admin' } },
    { path: '/admin/tickets/scan', name: 'admin.tickets.scan', component: lazyLoad('Admin/Tickets/Scan'), meta: { layout: 'admin' } },
    { path: '/admin/tickets/:id', name: 'admin.tickets.show', component: lazyLoad('Admin/Tickets/Show'), meta: { layout: 'admin' } },

    // Bookings
    { path: '/admin/bookings', name: 'admin.bookings.index', component: lazyLoad('Admin/Bookings/Index'), meta: { layout: 'admin' } },
    { path: '/admin/bookings/create', name: 'admin.bookings.create', component: lazyLoad('Admin/Bookings/Create'), meta: { layout: 'admin' } },
    // Export should redirect to backend with query params - use beforeEnter to trigger direct download
    {
        path: '/admin/bookings/export',
        beforeEnter(to) {
            const queryString = new URLSearchParams(to.query).toString();
            window.location.href = `/admin/bookings-export${queryString ? '?' + queryString : ''}`;
            return false; // Prevent navigation
        }
    },
    { path: '/admin/bookings/:id', name: 'admin.bookings.show', component: lazyLoad('Admin/Bookings/Show'), meta: { layout: 'admin' } },
    { path: '/admin/bookings/:id/edit', name: 'admin.bookings.edit', component: lazyLoad('Admin/Bookings/Edit'), meta: { layout: 'admin' } },


    // Users
    { path: '/admin/users', name: 'admin.users.index', component: lazyLoad('Admin/Users/Index'), meta: { layout: 'admin' } },
    { path: '/admin/users/create', name: 'admin.users.create', component: lazyLoad('Admin/Users/Create'), meta: { layout: 'admin' } },
    { path: '/admin/users/:id', name: 'admin.users.show', component: lazyLoad('Admin/Users/Show'), meta: { layout: 'admin' } },
    { path: '/admin/users/:id/edit', name: 'admin.users.edit', component: lazyLoad('Admin/Users/Edit'), meta: { layout: 'admin' } },

    // Admins
    { path: '/admin/admins', name: 'admin.admins.index', component: lazyLoad('Admin/Admins/Index'), meta: { layout: 'admin' } },
    { path: '/admin/admins/create', name: 'admin.admins.create', component: lazyLoad('Admin/Admins/Create'), meta: { layout: 'admin' } },
    { path: '/admin/admins/:id/edit', name: 'admin.admins.edit', component: lazyLoad('Admin/Admins/Edit'), meta: { layout: 'admin' } },

    // Roles
    { path: '/admin/roles', name: 'admin.roles.index', component: lazyLoad('Admin/Roles/Index'), meta: { layout: 'admin' } },
    { path: '/admin/roles/create', name: 'admin.roles.create', component: lazyLoad('Admin/Roles/Create'), meta: { layout: 'admin' } },
    { path: '/admin/roles/:id/edit', name: 'admin.roles.edit', component: lazyLoad('Admin/Roles/Edit'), meta: { layout: 'admin' } },
    { path: '/admin/roles-admins', name: 'admin.roles.admins', component: lazyLoad('Admin/Roles/Admins'), meta: { layout: 'admin' } },

    // Announcements
    { path: '/admin/announcements', name: 'admin.announcements.index', component: lazyLoad('Admin/Announcements/Index'), meta: { layout: 'admin' } },
    { path: '/admin/announcements/create', name: 'admin.announcements.create', component: lazyLoad('Admin/Announcements/Create'), meta: { layout: 'admin' } },
    { path: '/admin/announcements/statistics', name: 'admin.announcements.statistics', component: lazyLoad('Admin/Announcements/Statistics'), meta: { layout: 'admin' } },
    { path: '/admin/announcements/:id/edit', name: 'admin.announcements.edit', component: lazyLoad('Admin/Announcements/Edit'), meta: { layout: 'admin' } },

    // Site Info (backend uses 'site-info' with dash)
    { path: '/admin/site-info', name: 'admin.site-info.index', component: lazyLoad('Admin/SiteInfo/General'), meta: { layout: 'admin' } },
    { path: '/admin/site-info/about', name: 'admin.site-info.about', component: lazyLoad('Admin/SiteInfo/About'), meta: { layout: 'admin' } },
    { path: '/admin/site-info/contact', name: 'admin.site-info.contact', component: lazyLoad('Admin/SiteInfo/Contact'), meta: { layout: 'admin' } },
    { path: '/admin/site-info/privacy', name: 'admin.site-info.privacy', component: lazyLoad('Admin/SiteInfo/Privacy'), meta: { layout: 'admin' } },
    { path: '/admin/site-info/terms', name: 'admin.site-info.terms', component: lazyLoad('Admin/SiteInfo/Terms'), meta: { layout: 'admin' } },
    { path: '/admin/site-info/faq', name: 'admin.site-info.faq', component: lazyLoad('Admin/FAQ/Index'), meta: { layout: 'admin' } },
    { path: '/admin/site-info/social', name: 'admin.site-info.social', component: lazyLoad('Admin/SiteInfo/Social'), meta: { layout: 'admin' } },
    { path: '/admin/site-info/detail-web', name: 'admin.site-info.detail-web', component: lazyLoad('Admin/SiteInfo/DetailWeb'), meta: { layout: 'admin' } },
    { path: '/admin/site-info/general', name: 'admin.site-info.general', component: lazyLoad('Admin/SiteInfo/General'), meta: { layout: 'admin' } },
    // siteinfo alias for backwards compatibility
    { path: '/admin/siteinfo', redirect: '/admin/site-info' },


    // Testimonials (backend uses singular 'testimonial')
    { path: '/admin/testimonial', name: 'admin.testimonial.index', component: lazyLoad('Admin/Testimonial/Index'), meta: { layout: 'admin' } },
    { path: '/admin/testimonial/create', name: 'admin.testimonial.create', component: lazyLoad('Admin/Testimonial/Create'), meta: { layout: 'admin' } },
    { path: '/admin/testimonial/:id', name: 'admin.testimonial.show', component: lazyLoad('Admin/Testimonial/Show'), meta: { layout: 'admin' } },
    { path: '/admin/testimonial/:id/edit', name: 'admin.testimonial.edit', component: lazyLoad('Admin/Testimonial/Edit'), meta: { layout: 'admin' } },
    // Plural aliases for backwards compatibility
    { path: '/admin/testimonials', redirect: '/admin/testimonial' },
    { path: '/admin/testimonials/create', redirect: '/admin/testimonial/create' },
    { path: '/admin/testimonials/:id', redirect: to => `/admin/testimonial/${to.params.id}` },
    { path: '/admin/testimonials/:id/edit', redirect: to => `/admin/testimonial/${to.params.id}/edit` },


    // Activity Logs
    { path: '/admin/activity-logs', name: 'admin.activity-logs.index', component: lazyLoad('Admin/ActivityLogs/Index'), meta: { layout: 'admin' } },

    // Newsletter
    { path: '/admin/newsletter', name: 'admin.newsletter.index', component: lazyLoad('Admin/Newsletter/Index'), meta: { layout: 'admin' } },
    { path: '/admin/newsletter/campaigns', name: 'admin.newsletter.campaigns', component: lazyLoad('Admin/Newsletter/Campaigns/Index'), meta: { layout: 'admin' } },
    { path: '/admin/newsletter/campaigns/create', name: 'admin.newsletter.campaigns.create', component: lazyLoad('Admin/Newsletter/Campaigns/Create'), meta: { layout: 'admin' } },
    { path: '/admin/newsletter/campaigns/:id/edit', name: 'admin.newsletter.campaigns.edit', component: lazyLoad('Admin/Newsletter/Campaigns/Edit'), meta: { layout: 'admin' } },


    // Database
    { path: '/admin/database', name: 'admin.database.index', component: lazyLoad('Admin/Database/Index'), meta: { layout: 'admin' } },

    // Coupons
    { path: '/admin/coupons', name: 'admin.coupons.index', component: lazyLoad('Admin/Coupons/Index'), meta: { layout: 'admin' } },
    { path: '/admin/coupons/create', name: 'admin.coupons.create', component: lazyLoad('Admin/Coupons/Create'), meta: { layout: 'admin' } },
    { path: '/admin/coupons/:id/edit', name: 'admin.coupons.edit', component: lazyLoad('Admin/Coupons/Edit'), meta: { layout: 'admin' } },

    // Analytics
    { path: '/admin/analytics', name: 'admin.analytics.index', component: lazyLoad('Admin/Analytics/Index'), meta: { layout: 'admin' } },

    // Notifications
    { path: '/admin/notifications', name: 'admin.notifications.index', component: lazyLoad('Admin/Notifications/Index'), meta: { layout: 'admin' } },
];

// ============================================
// AUTH ROUTES
// ============================================
const authRoutes = [
    { path: '/login', name: 'login', component: lazyLoad('Auth/Login'), meta: { layout: 'blank' } },
    { path: '/register', name: 'register', component: lazyLoad('Auth/Register'), meta: { layout: 'blank' } },
    { path: '/forgot-password', name: 'forgot-password', component: lazyLoad('Auth/ForgotPassword'), meta: { layout: 'blank' } },
    // verify-otp is still needed for register flow
    { path: '/verify-otp', name: 'verify-otp', component: lazyLoad('Auth/VerifyOtp'), meta: { layout: 'blank' } },
    { path: '/account-blocked', name: 'account.blocked', component: lazyLoad('Auth/BlockedAccount'), meta: { layout: 'blank' } },
    // Security: redirect reset-password to forgot-password (flow is integrated there)
    { path: '/reset-password', redirect: '/forgot-password' },
    { path: '/reset-password/:token', redirect: '/forgot-password' },
    // Redirect old admin login path to new one
    { path: '/login/admin', redirect: '/admin/login' },
];

// ============================================
// PUBLIC ROUTES
// ============================================
const publicRoutes = [
    { path: '/', name: 'home', component: lazyLoad('Public/Home'), meta: { layout: 'public', seo: { title: 'Beranda', description: 'Jelajahi keindahan Taman Nasional Lore Lindu, rumah bagi keanekaragaman hayati yang luar biasa di Sulawesi Tengah.' } } },
    { path: '/about', name: 'about', component: lazyLoad('Public/About'), meta: { layout: 'public', seo: { title: 'Tentang Kami', description: 'Mengenal lebih dekat Taman Nasional Lore Lindu, sejarah, misi konservasi, dan keanekaragaman hayati Sulawesi Tengah.' } } },
    { path: '/contact', name: 'contact', component: lazyLoad('Public/Contact'), meta: { layout: 'public', seo: { title: 'Hubungi Kami', description: 'Hubungi tim TNLL Explore untuk informasi kunjungan, pemesanan tiket, dan pertanyaan seputar Taman Nasional Lore Lindu.' } } },
    { path: '/faq', name: 'faq', component: lazyLoad('Public/FAQ'), meta: { layout: 'public', seo: { title: 'FAQ', description: 'Pertanyaan yang sering diajukan tentang kunjungan ke Taman Nasional Lore Lindu.' } } },

    // Legal Pages
    { path: '/privacy', name: 'privacy', component: lazyLoad('Public/Privacy'), meta: { layout: 'public', seo: { title: 'Kebijakan Privasi' } } },
    { path: '/privacy-policy', redirect: '/privacy' },
    { path: '/terms', name: 'terms', component: lazyLoad('Public/Terms'), meta: { layout: 'public', seo: { title: 'Syarat & Ketentuan' } } },

    // Testimonials
    { path: '/testimonials', name: 'testimonials.index', component: lazyLoad('Public/Testimonials/Index'), meta: { layout: 'public', seo: { title: 'Testimoni Pengunjung', description: 'Baca pengalaman nyata pengunjung Taman Nasional Lore Lindu.' } } },
    { path: '/testimonials/create', name: 'testimonials.create', component: lazyLoad('Public/Testimonials/Create'), meta: { layout: 'public', seo: { title: 'Tulis Testimoni' } } },

    // Destinations
    { path: '/destinations', name: 'destinations.index', component: lazyLoad('Public/Destinations/Index'), meta: { layout: 'public', seo: { title: 'Destinasi Wisata', description: 'Temukan destinasi wisata terbaik di Taman Nasional Lore Lindu — danau, air terjun, hutan, dan situs megalitik.' } } },
    { path: '/destinations/:slug', name: 'destinations.show', component: lazyLoad('Public/Destinations/Show'), meta: { layout: 'public' } },
    { path: '/destinations/compare', name: 'destinations.compare', component: lazyLoad('Public/Destinations/Compare'), meta: { layout: 'public', seo: { title: 'Bandingkan Destinasi' } } },

    // Flora
    { path: '/flora', name: 'flora.index', component: lazyLoad('Public/Flora/Index'), meta: { layout: 'public', seo: { title: 'Flora', description: 'Koleksi 263+ spesies flora Taman Nasional Lore Lindu, termasuk spesies endemik dan langka Sulawesi.' } } },
    { path: '/flora/:slug', name: 'flora.show', component: lazyLoad('Public/Flora/Show'), meta: { layout: 'public' } },

    // Fauna
    { path: '/fauna', name: 'fauna.index', component: lazyLoad('Public/Fauna/Index'), meta: { layout: 'public', seo: { title: 'Fauna', description: 'Koleksi 144+ spesies fauna Taman Nasional Lore Lindu, termasuk Anoa, Maleo, dan satwa endemik Sulawesi.' } } },
    { path: '/fauna/:slug', name: 'fauna.show', component: lazyLoad('Public/Fauna/Show'), meta: { layout: 'public' } },

    // Gallery
    { path: '/gallery', name: 'gallery.index', component: lazyLoad('Public/Gallery/Index'), meta: { layout: 'public', seo: { title: 'Galeri Foto', description: 'Galeri foto keindahan alam, flora, fauna, dan budaya Taman Nasional Lore Lindu.' } } },
    { path: '/gallery/:slug', name: 'gallery.show', redirect: to => ({ path: '/gallery', query: { item: to.params.slug } }) },

    // News
    { path: '/news', name: 'news.index', component: lazyLoad('Public/News/Index'), meta: { layout: 'public', seo: { title: 'Berita', description: 'Berita terbaru seputar Taman Nasional Lore Lindu, konservasi, dan kegiatan ekowisata.' } } },
    { path: '/news/:slug', name: 'news.show', component: lazyLoad('Public/News/Show'), meta: { layout: 'public' } },

    // Blog/Articles
    { path: '/blog', name: 'blog.index', component: lazyLoad('Public/Blog/Index'), meta: { layout: 'public', seo: { title: 'Blog & Artikel', description: 'Artikel inspiratif tentang konservasi, tips perjalanan, dan cerita petualangan di Taman Nasional Lore Lindu.' } } },
    { path: '/blog/:slug', name: 'blog.show', component: lazyLoad('Public/Blog/Show'), meta: { layout: 'public' } },


    // Events
    { path: '/events', name: 'events.index', component: lazyLoad('Public/Events/Index'), meta: { layout: 'public', seo: { title: 'Event & Kegiatan', description: 'Temukan event dan kegiatan menarik di Taman Nasional Lore Lindu — festival, workshop, hiking, dan program konservasi.' } } },
    { path: '/events/:slug', name: 'events.show', component: lazyLoad('Public/Events/Show'), meta: { layout: 'public' } },

    // Explore
    { path: '/explore/map', name: 'explore.map', component: lazyLoad('Public/Explore/Map'), meta: { layout: 'public', seo: { title: 'Peta Eksplorasi', description: 'Jelajahi peta interaktif Taman Nasional Lore Lindu — temukan destinasi, flora, dan fauna.' } } },
];

// ============================================
// USER ROUTES (paths match Laravel routes)
// ============================================
const userRoutes = [
    // Main user routes - paths match Laravel user.php
    { path: '/dashboard', name: 'user.dashboard', component: lazyLoad('User/Dashboard'), meta: { layout: 'public', requiresAuth: true } },
    { path: '/profile', name: 'user.profile', component: lazyLoad('User/Profile'), meta: { layout: 'public', requiresAuth: true } },
    { path: '/activity-log', name: 'user.activity-log', component: lazyLoad('User/ActivityLog'), meta: { layout: 'public', requiresAuth: true } },
    { path: '/my-bookings', name: 'user.bookings.index', component: lazyLoad('User/Bookings/Index'), meta: { layout: 'public', requiresAuth: true } },
    { path: '/my-bookings/:orderNumber', name: 'user.bookings.show', component: lazyLoad('User/Bookings/Show'), meta: { layout: 'public', requiresAuth: true } },
    { path: '/my-reviews', name: 'user.reviews', component: lazyLoad('User/Reviews/Index'), meta: { layout: 'public', requiresAuth: true } },
    { path: '/wishlist', name: 'user.wishlist', component: lazyLoad('User/Wishlist/Index'), meta: { layout: 'public', requiresAuth: true } },
    { path: '/notifications', name: 'user.notifications', component: lazyLoad('User/Notifications/Index'), meta: { layout: 'public', requiresAuth: true } },

    // Legacy /user/* routes - redirect to new paths
    { path: '/user/dashboard', redirect: '/dashboard' },
    { path: '/user/profile', redirect: '/profile' },
    { path: '/user/bookings', redirect: '/my-bookings' },
    { path: '/user/bookings/:id', redirect: to => `/my-bookings/${to.params.id}` },
    { path: '/user/reviews', redirect: '/my-reviews' },
    { path: '/user/wishlist', redirect: '/wishlist' },
    { path: '/user/notifications', redirect: '/notifications' },
];

// ============================================
// BOOKING ROUTES (paths match Laravel routes)
// ============================================
const bookingRoutes = [
    { path: '/book/:slug', name: 'booking.create', component: lazyLoad('Booking/Form'), meta: { layout: 'public', requiresAuth: true } },
    { path: '/booking/:orderNumber/payment', name: 'booking.payment', component: lazyLoad('Booking/Payment'), meta: { layout: 'public' } },
    { path: '/booking/:orderNumber/success', name: 'booking.success', component: lazyLoad('Booking/Success'), meta: { layout: 'public' } },
    { path: '/booking/:orderNumber/edit', name: 'booking.edit', component: lazyLoad('Booking/Edit'), meta: { layout: 'public', requiresAuth: true } },
];

// ============================================
// CREATE ROUTER
// ============================================
const router = createRouter({
    history: createWebHistory(),
    routes: [
        ...authRoutes,
        ...publicRoutes,
        ...userRoutes,
        ...bookingRoutes,
        ...adminRoutes,
        // Error pages
        { path: '/error/403', name: 'error.403', component: lazyLoad('Errors/403'), meta: { layout: 'blank' } },
        { path: '/error/500', name: 'error.500', component: lazyLoad('Errors/500'), meta: { layout: 'blank' } },
        { path: '/error/503', name: 'error.503', component: lazyLoad('Errors/503'), meta: { layout: 'blank' } },
        // Catch-all 404
        { path: '/:pathMatch(.*)*', name: 'not-found', component: lazyLoad('Errors/404'), meta: { layout: 'blank' } },
    ],
    scrollBehavior(to, from, savedPosition) {
        if (savedPosition) return savedPosition;
        // Don't scroll if only query/hash changed on the same path (e.g., modal query param like ?item=...)
        if (to.path === from.path) return false;
        return { top: 0, behavior: 'smooth' };
    }
});

// ============================================
// NAVIGATION GUARDS
// ============================================
// Cache auth checks for 20 seconds to prevent redundant network requests on fast internal navigation
const authCheckCache = new Map();

router.beforeEach(async (to, from, next) => {
    const withoutModalItem = (query) => {
        const normalized = { ...query };
        delete normalized.item;
        return JSON.stringify(normalized);
    };

    if (from.name && (to.path !== from.path || withoutModalItem(to.query) !== withoutModalItem(from.query))) {
        startPageLoading('Menyiapkan halaman');
    }

    // Check if route requires authentication
    if (to.meta.requiresAuth) {
        const isAdminRoute = to.path.startsWith('/admin');
        const authEndpoint = isAdminRoute ? '/admin/api/me' : '/api/auth/check';
        const now = Date.now();
        const cached = authCheckCache.get(authEndpoint);

        if (cached && (now - cached.time < 20000)) {
            if (cached.authenticated) {
                return next();
            } else {
                return next({ name: isAdminRoute ? 'admin.login' : 'login', query: { redirect: to.fullPath } });
            }
        }

        try {
            const response = await fetch(authEndpoint, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'include'
            });

            const isOk = response.ok;
            authCheckCache.set(authEndpoint, { authenticated: isOk, time: now });

            if (!isOk) {
                if (isAdminRoute) {
                    return next({ name: 'admin.login', query: { redirect: to.fullPath } });
                }
                return next({ name: 'login', query: { redirect: to.fullPath } });
            }
        } catch (error) {
            authCheckCache.set(authEndpoint, { authenticated: false, time: now });
            if (isAdminRoute) {
                return next({ name: 'admin.login' });
            }
            return next({ name: 'login' });
        }
    }

    next();
});

// Auto-apply route-level SEO on navigation
router.afterEach((to) => {
    if (to.meta?.seo) {
        setSeo(to.meta.seo);
    }
    setTimeout(markRouteReady, 0);
});

// A deployment can remove a hashed lazy-loaded chunk while a visitor still has
// the previous app shell or service-worker cache. Reload once to obtain the
// current Vite manifest instead of making the visitor refresh manually.
const CHUNK_RELOAD_KEY = 'tnll:chunk-reload-at';
const CHUNK_RELOAD_COOLDOWN = 10_000;

// Handle errors - refresh stale chunks once, then use the error page as a fallback.
router.onError((error) => {
    console.error('Router error:', error);

    const message = error?.message || '';
    const isChunkLoadError = /failed to fetch dynamically imported module|importing a module script failed|error loading dynamically imported module/i.test(message);

    if (!isChunkLoadError) {
        return;
    }

    const now = Date.now();
    const lastReload = Number(sessionStorage.getItem(CHUNK_RELOAD_KEY) || 0);

    if (now - lastReload >= CHUNK_RELOAD_COOLDOWN) {
        sessionStorage.setItem(CHUNK_RELOAD_KEY, String(now));
        window.location.reload();
        return;
    }

    // The new page could not load the chunk either, so avoid a reload loop.
    sessionStorage.removeItem(CHUNK_RELOAD_KEY);
    router.replace({ name: 'error.500' });
});

export default router;
