# VPS Global School website

A fast, mobile-first PHP website for VPS Global School, Noida. No build step and no Composer packages, so it runs on ordinary shared hosting such as Hostinger.

## What is in it

| Area | Files |
|---|---|
| Pages | `index.php`, `admission.php`, `contact.php`, `gallery.php`, `mandatory-disclosure.php`, `privacy.php`, `terms.php`, `refund.php`, `404.php` |
| Hero | An illustrated campus whose sun, sky, clock and school bus follow a day slider (`includes/scene.php`, `assets/js/app.js`) |
| Parent app preview | Tappable phone mockup on the home page. It is a preview with sample data, not a working app |
| Enquiry form | `api/enquiry.php` saves to SQLite, with CSRF token, honeypot, fill-time check, per-IP rate limit and optional email alert |
| School desk | `/admin/` has staff logins with roles: enquiries, applications, students, payments, reports and staff accounts |
| Installable | `manifest.webmanifest`, `sw.js`, `offline.html` (add to home screen, offline fallback) |
| SEO | Titles and descriptions per page, schema.org `School` data, Open Graph image, `sitemap.xml`, `robots.txt` |

Fonts are self-hosted (Bricolage Grotesque and Figtree), so there are no third-party font requests.

## Run it locally

```bash
php -S 127.0.0.1:8000 -t .
```

Needs PHP 8.1+ with `pdo_sqlite`.

## Deploy on Hostinger

1. Upload everything to `public_html/` (File Manager, FTP, or `hostinger up`).
2. Create `includes/config.local.php` (never committed):
   ```php
   <?php return [
     'base_url'            => 'https://www.vpsglobalschool.com',
     'notify_email'        => 'vpsgnoida@gmail.com',      // optional email alert per enquiry
     'admin_password_hash' => '...output of: php admin/make-hash.php "your password"...',
   ];
   ```
3. Make `data/` writable by PHP. The `.htaccess` files block web access to `data/` and `includes/`. For extra safety, point `db_path` to a folder above `public_html`.
4. Open `/admin/` and sign in. Until a password hash is set, the admin page stays off.
5. Add `assets/img/og.png` to your social previews by setting `base_url`.

## Edit the content

* School details, phone, hours, social links: `includes/config.php`
* Home page copy (pillars, campus spaces, admission steps, leaders, FAQ, the school-day timeline): `includes/content.php`
* Class list in the form: `class_options()` in `includes/bootstrap.php`
* Gallery photos: drop `.jpg`, `.png` or `.webp` files into `uploads/gallery/`
* Disclosure PDFs: drop files into `doc/disclosure/` with the names listed in `mandatory-disclosure.php`

## Check before launch

These items are drafts or assumptions and need a person from the school to confirm:

* The campus spaces, the school-day timeline and the FAQ answers are plausible defaults, not verified facts.
* The parent app screens use sample data.
* Privacy, terms and refund pages are drafts. Have them reviewed. The refund page asks the office to supply the policy.
* No testimonials, photos of children, fee amounts or affiliation numbers have been invented. Add real ones where indicated (`school.affiliation` in the config shows in the footer).
* Leader names and roles come from the old site. Confirm them.

## Next phases

Parent and student login with OTP, fee payment (Razorpay), attendance and homework, WhatsApp notifications, and a native app if parents ask for one. The enquiry table and admin desk are the first piece of that backend.

## Parent portal (admission, enrollment, fee payment)

Demo build: plain PHP and SQLite, with fictional data and a mock payment gateway.

```
php tools/seed.php --reset      # creates dummy data and includes/config.local.php (demo mode)
php -S 127.0.0.1:8000 -t .
```

- Parents: `/portal/`. Mobile and OTP `123456`. Try `9000000001` (fee due and a seat offer) or `9000000002` (draft application).
- Office: `/admin/` (password `demo123`): enquiries, applications, students, payments and reconciliation.
- Flow: application, documents, office offers a seat, parent pays the admission fee, enrollment number (`VPS26-0001`), class, section and roll number are created, then term fees, receipts and reconciliation.

Before going live: delete `includes/config.local.php`, set a real admin hash (`admin/make-hash.php`), choose the real fee structure, turn `demo_mode` off, set `gateway.driver` to `razorpay` with keys in `config.local.php`, and replace `send_sms()` with an SMS provider. The Razorpay driver is written but untested against the live API. Move to MySQL when traffic needs it; the schema is portable.

## Staff roles

Staff sign in at `/admin/` with their own email and password. Roles:

| Role | Can do |
|---|---|
| Office administrator | Everything, plus create, deactivate and reset staff accounts |
| Admissions officer | Enquiries and applications: review, verify documents, offer seats |
| Accountant | Students, fees and payments, record cash and cheque payments, reports |
| Principal | View everything, change nothing |
| Teacher | Marks attendance only for the class assigned to them, for the dates assigned; can claim a class when its teacher is absent |
| Management | Aggregated reports only, no names |

Demo accounts (password `demo123`): `admin@`, `admissions@`, `accounts@`, `principal@`, `management@` + `vps.demo`. For a real install create the first administrator with `php tools/create-staff.php "Name" email@school.org admin 'a-strong-password'`, then add others from the Staff page.

## Attendance

Attendance follows the teacher roster. The administrator assigns a class teacher to a class and section for a date range (Teacher roster). A teacher opens My classes and sees only the classes they hold today, then marks the register from that class's student list. A teacher who will be absent marks the day, which opens their class to others. Another teacher claims it for that one day and can then mark it; it disappears from the absent teacher's list. Parents see the percentage and the last seven days on their dashboard, and the parent of a child marked absent gets an SMS (stubbed in the demo). The principal sees an all-classes overview; management sees attendance totals in Reports.

Demo teachers (password `demo123`): anita@ (Class 3), rakesh@ (Class 1 and 2), meena@ (Class 6 and 7, absent today so they can be claimed), suman@ (Nursery to UKG), all @vps.demo.
