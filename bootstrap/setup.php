<?php

/**
 * The first visit on a new server. public/index.php comes here only while there is no .env.
 * It finds the domain, makes the secret key and the database, writes .env, and then never runs again.
 * Nobody is asked anything, so a stranger who comes first cannot choose a setting.
 * Written for old PHP too, so that it can say which version is needed.
 */
$root = dirname(__DIR__);

$say = function ($title, $lines, $status = 503) {
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><meta name="robots" content="noindex"><title>'.$title.'</title>'
        .'<body style="font:17px/1.6 system-ui,sans-serif;max-width:38rem;margin:12vh auto;padding:0 1.2rem;color:#2b1a31"><h1 style="color:#3d1648">'.$title.'</h1><ul>';
    foreach ($lines as $line) {
        echo '<li>'.$line.'</li>';
    }
    echo '</ul><p>Then reload this page.</p></body></html>';
    exit;
};

// ---------- what the server must have
$need = [];
if (PHP_VERSION_ID < 80300) {
    $need[] = 'This site runs on PHP '.PHP_VERSION.'. In cPanel, open <b>MultiPHP Manager</b> (or Select PHP Version) and choose <b>8.3</b> or newer for this domain.';
}
foreach (['pdo_sqlite', 'mbstring', 'openssl', 'curl', 'fileinfo', 'dom', 'tokenizer', 'ctype', 'session'] as $ext) {
    if (! extension_loaded($ext)) {
        $need[] = "Turn on the PHP extension <b>$ext</b> in cPanel, Select PHP Version, Extensions. If you cannot, ask your host.";
    }
}
if (extension_loaded('pdo_sqlite')) {
    $memory = new PDO('sqlite::memory:');
    $sqlite = $memory->query('SELECT sqlite_version()')->fetchColumn();
    if (version_compare($sqlite, '3.26.0', '<')) {
        $need[] = "This server has SQLite $sqlite. Ask your host for 3.26 or newer.";
    }
}
foreach (['', '/database', '/storage/app/private', '/storage/framework/cache/data', '/storage/framework/views', '/storage/logs', '/bootstrap/cache'] as $dir) {
    if (! is_dir($root.$dir) && ! @mkdir($root.$dir, 0755, true) || ! is_writable($root.$dir)) {
        $need[] = 'The folder <b>'.($dir ? ltrim($dir, '/') : 'of the site').'</b> must be writable. In File Manager set its permissions to 755.';
    }
}
if (! is_file("$root/vendor/autoload.php") || ! is_file("$root/.env.cpanel")) {
    $need[] = 'Some files are missing. Extract the zip again.';
}
if ($need) {
    $say('Almost ready', $need);
}

// ---------- the address
$host = strtolower(preg_replace('/:\d+$/', '', isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : ''));
$host = preg_replace('/^www\./', '', $host);
if (! preg_match('/^(?=.{4,190}$)([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z][a-z0-9-]*[a-z0-9]$/D', $host) || preg_match('/^(mail|webmail|cpanel|webdisk|autodiscover|autoconfig|ftp)\./', $host) || strpos($_SERVER['REQUEST_URI'], '/~') === 0) {
    $say('Open the site by its own domain', ['The site takes its address from this first visit, so open it as <b>https://your-domain</b>, not by a number or a temporary address.'], 400);
}
$https = (! empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
if (! $https) {
    $say('Open the site with https', ["Go to <a href=\"https://$host/\">https://$host</a>.", 'If the browser warns you there, the free certificate is not ready: in cPanel open <b>SSL/TLS Status</b>, press Run AutoSSL and wait some minutes.']);
}

// ---------- one visit at a time
$lock = fopen("$root/storage/framework/setup.lock", 'c');
if (! $lock || ! flock($lock, LOCK_EX)) {
    $say('Almost ready', ['The folder <b>storage</b> must be writable.']);
}
$done = function () {
    header('Cache-Control: no-store');
    header('Location: /', true, 302);
    exit;
};
clearstatcache();
if (is_file("$root/.env")) {
    $done(); // another visit finished it while this one waited
}

// The settings wait under this name until everything worked, so a second try keeps the same key.
$draft = '.env.setup';
$books = "$root/database/database.sqlite";
if (! is_file("$root/$draft")) {
    if (is_file($books) && filesize($books) > 0) {
        $say('The settings file is missing', ['There are books on this server, but the file <b>.env</b> that belongs to them is gone. Put it back from your copy. A new one would not open two-step logins and saved keys.'], 500);
    }
    $text = strtr(file_get_contents("$root/.env.cpanel"), ['{key}' => 'base64:'.base64_encode(random_bytes(32)), '{domain}' => $host]);
    if (file_put_contents("$root/$draft", $text) === false) {
        $say('Almost ready', ['The folder of the site must be writable.']);
    }
    chmod("$root/$draft", 0600);
}

// ---------- the database
try {
    foreach (glob("$root/bootstrap/cache/*.php") as $old) {
        unlink($old); // notes of another computer
    }
    if (! is_file($books)) {
        touch($books);
    }
    require_once "$root/vendor/autoload.php";
    $app = require "$root/bootstrap/app.php";
    $app->loadEnvironmentFrom($draft);
    $kernel = $app->make('Illuminate\Contracts\Console\Kernel');
    if ($kernel->call('migrate', ['--force' => true]) !== 0) {
        throw new RuntimeException($kernel->output());
    }
    if (! rename("$root/$draft", "$root/.env")) {
        throw new RuntimeException('.env could not be written');
    }
} catch (Throwable $e) {
    @file_put_contents("$root/storage/logs/setup.log", date('c')." $e\n\n", FILE_APPEND);
    $say('The setup stopped', ['Nothing is lost. The reason is in <b>storage/logs/setup.log</b>; open it in File Manager.'], 500);
}
$done();
