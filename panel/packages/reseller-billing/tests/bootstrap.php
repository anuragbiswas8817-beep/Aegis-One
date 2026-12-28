<?php

declare(strict_types=1);

// Run from the panel root with:
// SKIP_MIGRATIONS=1 vendor/bin/pest --bootstrap packages/reseller-billing/tests/bootstrap.php packages/reseller-billing/tests/Feature
// The panel bootstrap uses its configured testing database. Never point it at a production DB.
// Its default bootstrap refreshes the core schema; opt out explicitly so this package
// never invokes migrate:fresh or drops panel tables during the package test run.
$skipMigrations = getenv('SKIP_MIGRATIONS');
if ($skipMigrations === false || ! in_array(strtolower($skipMigrations), ['1', 'true', 'yes'], true)) {
    throw new RuntimeException('Set SKIP_MIGRATIONS=1 and prepare the dedicated panel testing schema before running package tests.');
}
// The panel bootstrap reads env(), not just getenv(). Propagate the normalized flag
// through every environment source before requiring it, so migrate:fresh/db:seed cannot run.
putenv('SKIP_MIGRATIONS=1');
$_ENV['SKIP_MIGRATIONS'] = '1';
$_SERVER['SKIP_MIGRATIONS'] = '1';
$packageRoot = dirname(__DIR__);
$panelRoot = dirname($packageRoot, 2);
$fixtureRoot = sys_get_temp_dir().'/aegisone-reseller-billing-'.getmypid();
if (! is_dir($fixtureRoot) && ! mkdir($fixtureRoot, 0777, true) && ! is_dir($fixtureRoot)) {
    throw new RuntimeException('Unable to create the reseller test extension directory.');
}
$link = $fixtureRoot.'/reseller-billing';
if (is_link($link)) {
    unlink($link);
} elseif (file_exists($link)) {
    throw new RuntimeException('Refusing to replace a non-symlink test extension path.');
}
if (! symlink($packageRoot, $link)) {
    throw new RuntimeException('Unable to link the reseller package into the test extension directory.');
}
register_shutdown_function(static function () use ($link, $fixtureRoot): void {
    if (is_link($link)) {
        unlink($link);
    }
    if (is_dir($fixtureRoot)) {
        rmdir($fixtureRoot);
    }
});

foreach (['AEGISONE_EXTENSIONS_DIRECTORY' => $fixtureRoot, 'AEGISONE_BUNDLED_THEMES' => ''] as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

require $panelRoot.'/bootstrap/tests.php';
if (! function_exists('aegisoneTestCase')) {
    require $panelRoot.'/tests/Pest.php';
}

// Apply only this package's migration after the normal core test setup. Each test
// application then discovers the enabled extension through the temporary symlink.
$exitCode = $app->make(Illuminate\Contracts\Console\Kernel::class)->call('migrate', [
    '--path' => $packageRoot.'/database/migrations',
    '--realpath' => true,
    '--force' => true,
]);
if ($exitCode !== 0) {
    throw new RuntimeException('The reseller-billing test migration failed.');
}
AegisOne\Models\Extension::query()->updateOrCreate(
    ['identifier' => 'reseller-billing'],
    ['version' => '0.1.0', 'enabled' => true, ...AegisOne\Models\Extension::NO_ERROR],
);
