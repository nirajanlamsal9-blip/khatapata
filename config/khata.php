<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Settings of Khatapataapp
    |--------------------------------------------------------------------------
    | Everything here is set in .env.
    */

    // Shown on the public pages and used for replies.
    'support_email' => env('SUPPORT_EMAIL'),

    // The email that runs the whole site. It becomes super admin once it has signed up and typed its emailed code.
    'super_admin' => strtolower(trim((string) env('SUPER_ADMIN', ''))) ?: null,

    // "closed" stops strangers signing up; invites still work.
    'signups' => env('SIGNUPS', 'open') !== 'closed',

    // A look-only login with sample books. "off" removes it.
    'demo' => env('SIGNUPS', 'open') !== 'closed' && env('DEMO', 'on') !== 'off' && env('DEMO', 'on') !== false,

    // Behind Nginx, Caddy or a load balancer: its address (several with commas), or * for any.
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    // A copy of the database once a day without a cron job, made after a visitor has the page.
    'auto_backup' => env('AUTO_BACKUP', 'off') === 'on' || env('AUTO_BACKUP') === true,

    // How many requests one address may make in a minute.
    'requests_per_minute' => (int) env('REQUESTS_PER_MINUTE', 600),

    // The helper chat. The key itself is saved under Super admin, AI helper.
    'ai' => ['url' => env('AI_URL', 'https://api.anthropic.com/v1/messages'), 'model' => env('AI_MODEL', 'claude-haiku-5-5')],

    // Log in with Google. The client ID and secret are saved under Super admin, Google log in.
    'google_token_url' => env('GOOGLE_TOKEN_URL', 'https://oauth2.googleapis.com/token'),

    // Tests set this so that emails count as sent.
    'mail_test' => false,

];
