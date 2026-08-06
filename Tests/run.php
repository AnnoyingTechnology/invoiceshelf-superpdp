<?php

use Illuminate\Contracts\Console\Kernel;

$root = getenv('INVOICESHELF_ROOT') ?: dirname(__DIR__, 3);

if (! is_file($root.'/vendor/autoload.php')) {
    fwrite(STDERR, "InvoiceShelf root not found. Set INVOICESHELF_ROOT or run from Modules/SuperPdp/Tests/run.php inside the app.\n");
    exit(2);
}

require $root.'/vendor/autoload.php';

$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['superpdp.invoiceshelf_company_id' => 990001]);

$tests = [];

foreach ([
    'InvoiceShelfInvoiceMapperTest.php',
    'InvoiceShelfInvoicePdfServiceTest.php',
    'SuperPdpClientTest.php',
    'SuperPdpRecipientDirectoryServiceTest.php',
    'SuperPdpSyncRepositoryTest.php',
    'SuperPdpOutgoingSubmissionServiceTest.php',
    'SuperPdpOutgoingPreparationServiceTest.php',
    'SuperPdpIncomingServiceTest.php',
    'SuperPdpAutomationTest.php',
    'SuperPdpDashboardTest.php',
    'SuperPdpManualOperationsTest.php',
] as $testFile) {
    $tests = array_merge($tests, require __DIR__.'/'.$testFile);
}

$failed = 0;

foreach ($tests as $name => $test) {
    try {
        $test();
        fwrite(STDOUT, "[PASS] {$name}\n");
    } catch (Throwable $e) {
        $failed++;
        fwrite(STDERR, "[FAIL] {$name}\n");
        fwrite(STDERR, '       '.$e->getMessage()."\n");
    }
}

if ($failed > 0) {
    fwrite(STDERR, "{$failed} test(s) failed.\n");
    exit(1);
}

fwrite(STDOUT, count($tests)." test(s) passed.\n");
