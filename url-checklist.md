# URL Checklist — TNLL Explore
Base URL: `https://tamannasionallorelindu.com`

> Daftar semua halaman untuk pengecekan manual satu per satu.
> Rute `{slug}` / `{orderNumber}` / `{id}` = URL dinamis dari database.

## 1. PUBLIC (tanpa login)

| # | URL | Keterangan |
|---|-----|------------|
| 1 | `/` | Beranda (hero, destinasi, testimoni) |
| 2 | `/about` | Tentang Kami |
| 3 | `/contact` | Hubungi Kami (form + info) |
| 4 | `/faq` | FAQ |
| 5 | `/privacy` | Kebijakan Privasi |
| 6 | `/terms` | Syarat & Ketentuan |
| 7 | `/testimonials` | Testimoni Pengunjung |
| 8 | `/testimonials/create` | Tulis Testimoni |
| 9 | `/destinations` | Daftar Destinasi Wisata |
| 10 | `/destinations/compare` | Bandingkan Destinasi |
| 11 | `/destinations/{slug}` | Detail Destinasi (mis. `/destinations/danau-lindo`) |
| 12 | `/flora` | Daftar Flora |
| 13 | `/flora/{slug}` | Detail Flora |
| 14 | `/fauna` | Daftar Fauna |
| 15 | `/fauna/{slug}` | Detail Fauna |
| 16 | `/gallery` | Galeri Foto (klik item → modal detail `?item=slug`) |
| 17 | `/news` | Berita |
| 18 | `/news/{slug}` | Detail Berita |
| 19 | `/blog` | Blog & Artikel |
| 20 | `/blog/{slug}` | Detail Artikel |
| 21 | `/events` | Event & Kegiatan |
| 22 | `/events/{slug}` | Detail Event |
| 23 | `/explore/map` | Peta Eksplorasi Interaktif |
| 24 | `/login` | Login User |
| 25 | `/register` | Register User |
| 26 | `/forgot-password` | Lupa Password (OTP/reset) |
| 27 | `/verify-otp` | Verifikasi OTP Register |
| 28 | `/account-blocked` | Halaman Akun Diblokir |
| 29 | `/error/403`, `/error/500`, `/error/503` | Halaman error |
| 30 | `/{path-salah}` | 404 (catch-all) |

## 2. USER (harus login)

| # | URL | Keterangan |
|---|-----|------------|
| 1 | `/dashboard` | Dashboard user |
| 2 | `/profile` | Profil & edit profil |
| 3 | `/activity-log` | Riwayat aktivitas |
| 4 | `/my-bookings` | Daftar booking saya |
| 5 | `/my-bookings/{orderNumber}` | Detail booking + tiket/invoice |
| 6 | `/my-reviews` | Ulasan saya |
| 7 | `/wishlist` | Wishlist destinasi |
| 8 | `/notifications` | Notifikasi |

## 3. BOOKING / PEMBAYARAN

| # | URL | Keterangan |
|---|-----|------------|
| 1 | `/book/{slug}` | Form booking destinasi (login required) |
| 2 | `/booking/{orderNumber}/payment` | Halaman pembayaran Midtrans Snap |
| 3 | `/booking/{orderNumber}/success` | Sukses booking |
| 4 | `/booking/{orderNumber}/edit` | Edit booking (dalam batas waktu) |

## 4. ADMIN (harus login admin — bisa 2FA)

| # | URL | Keterangan |
|---|-----|------------|
| 1 | `/admin/login` | Login admin |
| 2 | `/admin/two-factor/verify` | Verifikasi 2FA |
| 3 | `/admin/account-blocked` | Admin diblokir |
| 4 | `/admin` (`/admin/dashboard`) | Dashboard admin |
| 5 | `/admin/flora` | Kelola Flora |
| 6 | `/admin/flora/dashboard` | Statistik flora |
| 7 | `/admin/flora/create` | Tambah flora |
| 8 | `/admin/flora/{id}/edit` | Edit flora |
| 9 | `/admin/flora/comments` | Komentar flora |
| 10 | `/admin/flora/{id}` | Detail flora |
| 11 | `/admin/fauna` | Kelola Fauna |
| 12 | `/admin/fauna/dashboard` | Statistik fauna |
| 13 | `/admin/fauna/create` | Tambah fauna |
| 14 | `/admin/fauna/{id}/edit` | Edit fauna |
| 15 | `/admin/fauna/comments` | Komentar fauna |
| 16 | `/admin/fauna/{id}` | Detail fauna |
| 17 | `/admin/gallery` | Kelola Galeri |
| 18 | `/admin/gallery/dashboard` | Statistik galeri |
| 19 | `/admin/gallery/create` | Tambah galeri |
| 20 | `/admin/gallery/{id}/edit` | Edit galeri |
| 21 | `/admin/gallery/comments` | Komentar galeri |
| 22 | `/admin/gallery/{id}` | Detail galeri |
| 23 | `/admin/news` | Kelola Berita |
| 24 | `/admin/news/dashboard` | Statistik berita |
| 25 | `/admin/news/create` | Tambah berita |
| 26 | `/admin/news/{id}/edit` | Edit berita |
| 27 | `/admin/news/comments` | Komentar berita |
| 28 | `/admin/news/tags` | Tag berita |
| 29 | `/admin/articles` | Kelola Artikel Blog |
| 30 | `/admin/articles/dashboard` | Statistik artikel |
| 31 | `/admin/articles/create` | Tambah artikel |
| 32 | `/admin/articles/{id}/edit` | Edit artikel |
| 33 | `/admin/articles/comments` | Komentar artikel |
| 34 | `/admin/articles/tags` | Tag artikel |
| 35 | `/admin/destinations` | Kelola Destinasi |
| 36 | `/admin/destinations/dashboard` | Statistik destinasi |
| 37 | `/admin/destinations/create` | Tambah destinasi |
| 38 | `/admin/destinations/{id}` | Detail destinasi |
| 39 | `/admin/destinations/{id}/edit` | Edit destinasi |
| 40 | `/admin/destinations/comments` | Komentar destinasi |
| 41 | `/admin/tickets` | Kelola Tiket |
| 42 | `/admin/tickets/validate` | Validasi tiket manual |
| 43 | `/admin/tickets/scan` | Scan tiket QR |
| 44 | `/admin/tickets/{id}` | Detail tiket |
| 45 | `/admin/bookings` | Kelola Booking |
| 46 | `/admin/bookings/create` | Booking manual (walk-in) |
| 47 | `/admin/bookings/export` | Export booking (Excel) |
| 48 | `/admin/bookings/{id}` | Detail booking |
| 49 | `/admin/bookings/{id}/edit` | Edit booking |
| 50 | `/admin/users` | Kelola User |
| 51 | `/admin/users/create` | Tambah user |
| 52 | `/admin/users/{id}` | Detail user |
| 53 | `/admin/users/{id}/edit` | Edit user |
| 54 | `/admin/admins` | Kelola Admin |
| 55 | `/admin/admins/create` | Tambah admin |
| 56 | `/admin/admins/{id}/edit` | Edit admin |
| 57 | `/admin/roles` | Kelola Role |
| 58 | `/admin/roles/create` | Tambah role |
| 59 | `/admin/roles/{id}/edit` | Edit role |
| 60 | `/admin/roles-admins` | Assign role ke admin |
| 61 | `/admin/announcements` | Pengumuman |
| 62 | `/admin/announcements/create` | Tambah pengumuman |
| 63 | `/admin/announcements/statistics` | Statistik pengumuman |
| 64 | `/admin/announcements/{id}/edit` | Edit pengumuman |
| 65 | `/admin/site-info` | Site Info: General |
| 66 | `/admin/site-info/about` | Site Info: About |
| 67 | `/admin/site-info/contact` | Site Info: Contact |
| 68 | `/admin/site-info/privacy` | Site Info: Privacy |
| 69 | `/admin/site-info/terms` | Site Info: Terms |
| 70 | `/admin/site-info/faq` | Site Info: FAQ |
| 71 | `/admin/site-info/social` | Site Info: Social |
| 72 | `/admin/site-info/detail-web` | Site Info: Detail Web |
| 73 | `/admin/testimonial` | Kelola Testimoni |
| 74 | `/admin/testimonial/create` | Tambah testimoni |
| 75 | `/admin/testimonial/{id}` | Detail testimoni |
| 76 | `/admin/testimonial/{id}/edit` | Edit testimoni |
| 77 | `/admin/activity-logs` | Log Aktivitas |
| 78 | `/admin/newsletter` | Subscriber Newsletter |
| 79 | `/admin/newsletter/campaigns` | Campaign Newsletter |
| 80 | `/admin/newsletter/campaigns/create` | Buat campaign |
| 81 | `/admin/newsletter/campaigns/{id}/edit` | Edit campaign |
| 82 | `/admin/database` | Database manager |
| 83 | `/admin/coupons` | Kelola Kupon |
| 84 | `/admin/coupons/create` | Tambah kupon |
| 85 | `/admin/coupons/{id}/edit` | Edit kupon |
| 86 | `/admin/analytics` | Analytics |
| 87 | `/admin/notifications` | Notifikasi admin |

## 5. ENDPOINT PENTING (bukan halaman, tapi wajib jalan)

| URL | Fungsi | Ekspetasi |
|-----|--------|-----------|
| `/sitemap.xml` | Sitemap SEO | XML valid |
| `/robots.txt` | Robots | Ada baris `Sitemap:` |
| `/health` | Health check | JSON status operational |
| `/offline` | PWA offline fallback | Halaman offline |
| `/push/vapid-public-key` | Public key web-push | 200 + key |
| `/feed-news.xml` | RSS berita | XML valid |
| `/feed-blog.xml` | RSS blog | XML valid |
| `/auth/google/redirect` | Login Google | Redirect ke Google OAuth |
| `/auth/google/callback` | Callback Google | (dipanggil Google) |
| `/lang/{en\|id}` | Ganti bahasa | Redirect back |
| `/newsletter/subscribe` | Subscribe newsletter (POST) | 201/200 |
| `/chat` | Chatbot (POST) | Respons JSON |
| `/chat/live` | Live chat (POST) | Respons JSON |

## Catatan
- Redirect lama yang tetap jalan: `/login/admin` → `/admin/login`, `/user/*` → versi baru (`/dashboard` dll), `/admin/siteinfo` → `/admin/site-info`, `/admin/testimonials*` → `/admin/testimonial*`, `/reset-password*` → `/forgot-password`, `/feedback` → `/testimonials`.
- Sitemap otomatis regenerate tiap hari 03:00 (scheduler `sitemap:generate`).
- Saat data DB produksi terisi, URL detail (`/destinations/{slug}` dll.) otomatis masuk sitemap.
