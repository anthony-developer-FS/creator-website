<?php
// Copy this file to the server as `creator-contact-config.php`, ONE LEVEL ABOVE
// the web root (for Hostinger: domains/<your-domain>/creator-contact-config.php,
// next to public_html, never inside it). Do not commit the real file.
return [
    // Where contact form messages are delivered.
    'to' => 'hello@example.com',
    // Sender address. Use a mailbox on the site's own domain so mail isn't flagged as spam.
    'from' => 'Creator website <no-reply@example.com>',
    // Messages allowed per visitor IP per hour.
    'rate_limit_per_hour' => 5,
    // Any random string; used only to hash IP addresses for the rate limit.
    'salt' => 'change-me-to-a-random-string',
];
