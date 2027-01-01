<?php

return [
    /*
     * Version date of the terms and the privacy notice. It is shown on both pages and
     * saved when someone agrees. Change it whenever the meaning of either page changes.
     */
    'version' => '2027-01-01',

    // Where people send privacy requests. Shown on the privacy page; leave empty until there is a real address.
    'privacy_email' => env('PRIVACY_EMAIL'),
    'privacy_phone' => env('PRIVACY_PHONE'),
];
