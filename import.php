<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use RioSlum\HiringTest\ContactDeduplicator;
use RioSlum\HiringTest\ContactImporter;
use RioSlum\HiringTest\ContactNormalizer;
use RioSlum\HiringTest\CrmClientInterface;
use RioSlum\HiringTest\MockCrmClient;

$inputPath = __DIR__ . '/data/contacts.json';
$outputPath = __DIR__ . '/output/import-results.json';

$importer = new ContactImporter(
    new MockCrmClient(),
    new ContactNormalizer(),
    new ContactDeduplicator()
);

$result = $importer->run($inputPath, $outputPath);
$summary = $result['summary'];

echo PHP_EOL;
echo "==============================" . PHP_EOL;
echo "  Contact Import — Summary    " . PHP_EOL;
echo "==============================" . PHP_EOL;
echo sprintf("  Total records     : %d\n", $summary['total_records']);
echo sprintf("  Valid             : %d\n", $summary['valid_records']);
echo sprintf("  Invalid (skipped) : %d\n", $summary['invalid_records']);
echo sprintf("  Duplicates merged : %d\n", $summary['duplicates_merged']);
echo sprintf("  Attempted imports : %d\n", $summary['attempted_imports']);
echo sprintf("  Successful        : %d\n", $summary['successful_imports']);
echo sprintf("  Failed            : %d\n", $summary['failed_imports']);
echo "==============================" . PHP_EOL;
echo "  Report: output/import-results.json" . PHP_EOL;
echo PHP_EOL;
