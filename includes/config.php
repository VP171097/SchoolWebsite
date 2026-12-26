<?php
/**
 * Site configuration. Edit values here, or override any of them in
 * includes/config.local.php (git-ignored) so secrets never reach the repo.
 */
declare(strict_types=1);

$config = [
    'school' => [
        'name'      => 'VPS Global School',
        'short'     => 'VPS',
        'tagline'   => 'A school where every day begins with curiosity',
        'city'      => 'Noida',
        'address'   => 'FNG Road, Sector 63A, Noida, Uttar Pradesh 201301',
        'phone'     => '9220711228',
        'whatsapp'  => '919220711228',
        'email'     => 'vpsgnoida@gmail.com',
        'hours'     => 'Monday to Saturday, 7:30 am to 2:00 pm',
        'founded'   => '6 April 2025',
        'maps_query'=> 'VPS Global School, FNG Road, Sector 63A, Noida',
        'maps_latlng'=> '28.6247981,77.3981038',
        'maps_link' => 'https://www.google.com/maps/place/VPS+GLOBAL+SCHOOL/@28.6247981,77.3981038,17z/data=!3m1!4b1!4m6!3m5!1s0x390cef27a23f5c25:0xb20ea71a13239949!8m2!3d28.6247981!4d77.3981038',
        'social'    => [
            'youtube'   => 'https://www.youtube.com/@vpsglobalschool',
            'instagram' => 'https://www.instagram.com/vps_global_school',
            'facebook'  => 'https://www.facebook.com/share/1DYmdzg3PA/',
        ],
        // Set once verified, e.g. 'CBSE, affiliation no. ...'. Shown in the footer when not empty.
        'affiliation' => '',
        // Third-party admission portal currently in use. Leave '' to use only the built-in form.
    ],

    // Where new enquiries are emailed. Empty disables email (they are still saved).
    'notify_email' => '',

    // Admin login. Generate with: php admin/make-hash.php "your password"
    'admin_password_hash' => '',

    // SQLite file. Keep it outside the public web root on production if you can.
    'db_path' => __DIR__ . '/../data/school.sqlite',

    // Welcome popup on the home page. Edit the offers here. Keep only things the school really offers.
    'promo' => [
        'enabled' => true,
        'title'   => 'Admissions are open',
        'sub'     => 'Session 2027-28',
        // SAMPLE OFFERS for the demo. The school must confirm or replace each one before going live.
        // Each offer: [icon (book, bus, star, gift, family), badge, title, detail]
        'offers'  => [
            ['gift',   'Early bird',    'Special concession for early applications', 'Apply online before 31 March 2027 and ask the office about the early-bird concession.'],
            ['family', 'Siblings',      'Sibling benefit',                           'A concession on the admission fee when a brother or sister is already studying at VPS.'],
            ['star',   'Free',          'No registration charge for online applications', 'Apply from your phone in about 10 minutes. Save a draft and finish later.'],
            ['bus',    'Visit',         'Free campus visit and meeting',             'Walk in Monday to Saturday, 7:30 am to 2:00 pm.'],
        ],
    ],

    'portal' => [
        'demo_mode'        => false,      // true shows OTP codes on screen and enables the mock payment page. NEVER on production.
        'academic_year'    => '2026-27',
        'admission_sessions' => '2027-28', // shown wherever the site says admissions are open
        'admission_year'   => '2027-28',   // new applications are filed under this session
        'school_code'      => 'VPS',
        'sections'         => ['A', 'B', 'C'],
        'section_capacity' => 30,
        'doc_max_mb'       => 3,
    ],
    'gateway' => [
        'driver'      => 'mock',          // 'mock' (demo only) or 'razorpay'
        'mock_secret' => 'demo-only-secret',
        'razorpay'    => ['key_id' => '', 'key_secret' => '', 'webhook_secret' => ''],
    ],

    'base_url' => '',  // e.g. https://www.vpsglobalschool.com (used in the sitemap)
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}
return $config;
