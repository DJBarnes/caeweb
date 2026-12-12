<?php

return [
    /*
     * The password DatabaseSeeder gives every demo user (admin1, attendant1,
     * ...). Used whenever the database is filled or reset.
     */
    'demo_password' => env('CAEWEB_DEMO_PASSWORD', 'password'),

    /*
     * Reset the database to the demo data every night at 3:00, for a public
     * demo. See routes/console.php.
     */
    /*
     * Where new inventory orders are emailed (the original emailed whoever
     * buys supplies). Empty: no email.
     */
    'order_email' => env('CAEWEB_ORDER_EMAIL'),

    'nightly_reset' => (bool) env('CAEWEB_NIGHTLY_RESET', false),
];
