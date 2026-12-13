<?php

/*
 * One-time patch for the two Filament panel providers.
 * Run from the app folder:  php scripts/patch-panels.php
 * Safe to run more than once.
 */

$files = [
    'app/Providers/Filament/OfficePanelProvider.php',
    'app/Providers/Filament/MemberPanelProvider.php',
];

foreach ($files as $file) {
    if (! is_file($file)) {
        echo "SKIP  $file (not found)\n";
        continue;
    }

    $code = file_get_contents($file);
    $original = $code;
    $notes = [];

    // 1. The old Filament login page is gone; /login is now our own page.
    $code = preg_replace('/^[ \t]*->login\(\\\\App\\\\Filament\\\\Auth\\\\PhoneLogin::class\)\R/m', '', $code, -1, $n);
    if ($n) { $notes[] = 'removed old login page'; }

    // 2. Make people with a temporary password choose their own first.
    if (! str_contains($code, 'EnsurePasswordChanged')) {
        $code = preg_replace(
            '/^([ \t]*)Authenticate::class,\R/m',
            "$1Authenticate::class,\n$1\\App\\Http\\Middleware\\EnsurePasswordChanged::class,\n",
            $code, 1, $n
        );
        $notes[] = $n ? 'added password-change check' : 'WARNING: could not find Authenticate::class';
    }

    // 3. TAPBPA blue instead of Filament's default amber.
    if (str_contains($code, 'Color::Amber')) {
        $code = str_replace('Color::Amber', 'Color::Blue', $code);
        $notes[] = 'primary colour set to blue';
    }

    // 4. Name, logo and favicon.
    if (! str_contains($code, 'brandName(')) {
        $code = preg_replace(
            '/^([ \t]*)->colors\(\[/m',
            "$1->brandName('TAPBPA')\n$1->brandLogo(asset('images/tapbpa-logo.png'))\n$1->brandLogoHeight('2.5rem')\n$1->favicon(asset('images/tapbpa-logo.png'))\n$1->colors([",
            $code, 1, $n
        );
        $notes[] = $n ? 'added name and logo' : 'WARNING: could not find ->colors([';
    }

    // 5. Filament's demo cards are replaced by our own welcome banner.
    $code = preg_replace('/^[ \t]*(?:Widgets\\\\)?(?:AccountWidget|FilamentInfoWidget)::class,\R/m', '', $code, -1, $n);
    if ($n) { $notes[] = 'removed demo widgets'; }

    if ($code !== $original) {
        file_put_contents($file, $code);
    }

    echo ($notes ? 'PATCH ' : 'OK    ') . "$file" . ($notes ? ': ' . implode(', ', $notes) : ' (already up to date)') . "\n";
}

if (is_file('app/Filament/Auth/PhoneLogin.php')) {
    unlink('app/Filament/Auth/PhoneLogin.php');
    echo "DELETE app/Filament/Auth/PhoneLogin.php\n";
}
