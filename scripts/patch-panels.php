<?php

/*
 * One-time patch for the two Filament panel providers.
 * Run from the app folder:  php scripts/patch-panels.php
 * Safe to run more than once. Each file is backed up as .bak and checked for
 * syntax errors, and is restored automatically if anything looks wrong.
 */

$files = [
    'app/Providers/Filament/OfficePanelProvider.php',
    'app/Providers/Filament/MemberPanelProvider.php',
];

/** Insert a line (with the same indentation) after the first line that contains $needle. */
function insertAfter(string $code, string $needle, string $newLine): array
{
    $lines = explode("\n", $code);

    foreach ($lines as $i => $line) {
        if (str_contains($line, $needle)) {
            preg_match('/^[ \t]*/', $line, $m);
            array_splice($lines, $i + 1, 0, [$m[0] . $newLine]);

            return [implode("\n", $lines), true];
        }
    }

    return [$code, false];
}

/** Insert lines (with the same indentation) before the first line that contains $needle. */
function insertBefore(string $code, string $needle, array $newLines): array
{
    $lines = explode("\n", $code);

    foreach ($lines as $i => $line) {
        if (str_contains($line, $needle)) {
            preg_match('/^[ \t]*/', $line, $m);
            array_splice($lines, $i, 0, array_map(fn ($l) => $m[0] . $l, $newLines));

            return [implode("\n", $lines), true];
        }
    }

    return [$code, false];
}

/** Remove every line that contains one of the needles. */
function removeLines(string $code, array $needles): array
{
    $count = 0;
    $kept = [];

    foreach (explode("\n", $code) as $line) {
        foreach ($needles as $needle) {
            if (str_contains($line, $needle)) {
                $count++;
                continue 2;
            }
        }
        $kept[] = $line;
    }

    return [implode("\n", $kept), $count];
}

foreach ($files as $file) {
    if (! is_file($file)) {
        echo "SKIP   $file (not found)\n";
        continue;
    }

    $original = file_get_contents($file);
    $code = $original;
    $notes = [];
    $isMember = str_contains($file, 'MemberPanelProvider');

    // 1. The old Filament login page is gone; /login is now our own page.
    [$code, $n] = removeLines($code, ['PhoneLogin::class']);
    if ($n) { $notes[] = 'removed old login page'; }

    // 2. People with a temporary password must choose their own first.
    if (! str_contains($code, 'EnsurePasswordChanged')) {
        [$code, $ok] = insertAfter($code, 'Authenticate::class,', '\App\Http\Middleware\EnsurePasswordChanged::class,');
        $notes[] = $ok ? 'added password-change check' : 'WARNING: could not find Authenticate::class';
    }

    // 2b. Only active members reach the member dashboard; the rest go to onboarding.
    if ($isMember && ! str_contains($code, 'EnsureMemberActive')) {
        [$code, $ok] = insertAfter($code, 'EnsurePasswordChanged::class,', '\App\Http\Middleware\EnsureMemberActive::class,');
        $notes[] = $ok ? 'added active-member check' : 'WARNING: could not add active-member check';
    }

    // 3. TAPBPA blue instead of Filament's default amber.
    if (str_contains($code, 'Color::Amber')) {
        $code = str_replace('Color::Amber', 'Color::Blue', $code);
        $notes[] = 'primary colour set to blue';
    }

    // 4. Name, logo and favicon.
    if (! str_contains($code, 'brandName(')) {
        [$code, $ok] = insertBefore($code, '->colors([', [
            "->brandName('TAPBPA')",
            "->brandLogo(asset('images/tapbpa-logo.png'))",
            "->brandLogoHeight('2.5rem')",
            "->favicon(asset('images/tapbpa-logo.png'))",
        ]);
        $notes[] = $ok ? 'added name and logo' : 'WARNING: could not find ->colors([';
    }

    // 5. Filament's demo cards are replaced by our own welcome banner.
    [$code, $n] = removeLines($code, ['AccountWidget::class,', 'FilamentInfoWidget::class,']);
    if ($n) { $notes[] = 'removed demo widgets'; }

    if ($code === $original) {
        echo "OK     $file (already up to date)\n";
        continue;
    }

    if (trim($code) === '' || ! str_contains($code, 'class ')) {
        echo "ABORT  $file (result looked wrong, file left untouched)\n";
        continue;
    }

    copy($file, $file . '.bak');
    file_put_contents($file, $code);

    exec('php -l ' . escapeshellarg($file) . ' 2>&1', $out, $rc);
    if ($rc !== 0) {
        copy($file . '.bak', $file);
        echo "ABORT  $file (syntax check failed, original restored)\n";
        continue;
    }

    echo 'PATCH  ' . $file . ': ' . implode(', ', $notes) . "\n";
}

if (is_file('app/Filament/Auth/PhoneLogin.php')) {
    unlink('app/Filament/Auth/PhoneLogin.php');
    echo "DELETE app/Filament/Auth/PhoneLogin.php\n";
}
