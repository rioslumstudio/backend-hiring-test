<?php

declare(strict_types=1);

namespace RioSlum\HiringTest\Tests;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use RioSlum\HiringTest\ContactDeduplicator;
use RioSlum\HiringTest\ContactImporter;
use RioSlum\HiringTest\ContactNormalizer;
use RioSlum\HiringTest\CrmClientInterface;

class ContactImporterTest extends TestCase
{
    private CrmClientInterface&MockObject $client;
    private ContactImporter $importer;
    private string $inputPath;
    private string $outputPath;

    protected function setUp(): void
    {
        $this->client   = $this->createMock(CrmClientInterface::class);
        $this->importer = new ContactImporter(
            $this->client,
            new ContactNormalizer(),
            new ContactDeduplicator(),
            batchSize: 3,
            maxRetries: 2
        );

        $this->inputPath  = sys_get_temp_dir() . '/contacts_test.json';
        $this->outputPath = sys_get_temp_dir() . '/import_results_test.json';
    }

    protected function tearDown(): void
    {
        @unlink($this->inputPath);
        @unlink($this->outputPath);
    }

    public function testSkipsContactsWithInvalidEmail(): void
    {
        $this->writeInput([
            ['first_name' => 'Bad', 'last_name' => 'Email', 'email' => 'not-an-email', 'phone' => '', 'state' => ''],
            ['first_name' => 'No',  'last_name' => 'Email', 'email' => '',              'phone' => '', 'state' => ''],
        ]);

        $this->client->expects($this->never())->method('sendContact');

        $result = $this->importer->run($this->inputPath, $this->outputPath);

        $this->assertSame(2, $result['summary']['total_records']);
        $this->assertSame(0, $result['summary']['valid_records']);
        $this->assertSame(2, $result['summary']['invalid_records']);
        $this->assertCount(2, $result['skipped']);
    }

    public function testSuccessfulImport(): void
    {
        $this->writeInput([
            ['first_name' => 'Maria', 'last_name' => 'Garcia', 'email' => 'maria@example.com', 'phone' => '555-8000', 'state' => 'PA'],
        ]);

        $this->client->method('sendContact')->willReturn([
            'success' => true,
            'status'  => 200,
            'id'      => 'crm_abc123',
        ]);

        $result = $this->importer->run($this->inputPath, $this->outputPath);

        $this->assertSame(1, $result['summary']['successful_imports']);
        $this->assertSame(0, $result['summary']['failed_imports']);
        $this->assertSame('crm_abc123', $result['imported'][0]['crm_id']);
    }

    public function testMergesDuplicatesBeforeImporting(): void
    {
        $this->writeInput([
            ['first_name' => 'John', 'last_name' => 'Doe', 'email' => 'john@example.com', 'phone' => '',         'state' => 'AZ'],
            ['first_name' => 'John', 'last_name' => 'Doe', 'email' => 'john@example.com', 'phone' => '555-1000', 'state' => 'Arizona'],
        ]);

        $this->client->expects($this->once())->method('sendContact')->willReturn([
            'success' => true, 'status' => 200, 'id' => 'crm_xyz',
        ]);

        $result = $this->importer->run($this->inputPath, $this->outputPath);

        $this->assertSame(1, $result['summary']['duplicates_merged']);
        $this->assertSame(1, $result['summary']['attempted_imports']);
    }

    public function testRetriesOnTemporaryFailure(): void
    {
        $this->writeInput([
            ['first_name' => 'Temp', 'last_name' => 'Fail', 'email' => 'temp@example.com', 'phone' => '', 'state' => ''],
        ]);

        // Fail twice (500) then succeed
        $this->client->expects($this->exactly(3))->method('sendContact')->willReturnOnConsecutiveCalls(
            ['success' => false, 'status' => 500, 'error' => 'Temporary CRM error'],
            ['success' => false, 'status' => 500, 'error' => 'Temporary CRM error'],
            ['success' => true,  'status' => 200, 'id'    => 'crm_recovered']
        );

        $result = $this->importer->run($this->inputPath, $this->outputPath);

        $this->assertSame(1, $result['summary']['successful_imports']);
    }

    public function testDoesNotRetryPermanentFailure(): void
    {
        $this->writeInput([
            ['first_name' => 'Bad', 'last_name' => 'CRM', 'email' => 'bad@example.com', 'phone' => '', 'state' => ''],
        ]);

        // Should only be called once — 400 is permanent
        $this->client->expects($this->once())->method('sendContact')->willReturn([
            'success' => false, 'status' => 400, 'error' => 'Invalid contact data',
        ]);

        $result = $this->importer->run($this->inputPath, $this->outputPath);

        $this->assertSame(1, $result['summary']['failed_imports']);
    }

    public function testExhaustsRetriesAndCountsAsFailed(): void
    {
        $this->writeInput([
            ['first_name' => 'Always', 'last_name' => 'Fails', 'email' => 'fail@example.com', 'phone' => '', 'state' => ''],
        ]);

        // maxRetries = 2, so 3 total attempts all failing
        $this->client->expects($this->exactly(3))->method('sendContact')->willReturn([
            'success' => false, 'status' => 500, 'error' => 'Temporary CRM error',
        ]);

        $result = $this->importer->run($this->inputPath, $this->outputPath);

        $this->assertSame(0, $result['summary']['successful_imports']);
        $this->assertSame(1, $result['summary']['failed_imports']);
    }

    public function testWritesOutputFile(): void
    {
        $this->writeInput([
            ['first_name' => 'Maria', 'last_name' => 'Garcia', 'email' => 'maria@example.com', 'phone' => '', 'state' => ''],
        ]);

        $this->client->method('sendContact')->willReturn([
            'success' => true, 'status' => 200, 'id' => 'crm_abc',
        ]);

        $this->importer->run($this->inputPath, $this->outputPath);

        $this->assertFileExists($this->outputPath);

        $output = json_decode(file_get_contents($this->outputPath), true);
        $this->assertArrayHasKey('summary', $output);
        $this->assertArrayHasKey('imported', $output);
        $this->assertArrayHasKey('failed', $output);
        $this->assertArrayHasKey('skipped', $output);
    }

    public function testThrowsExceptionForMissingFile(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->importer->run('/non/existent/path.json', $this->outputPath);
    }

    private function writeInput(array $contacts): void
    {
        file_put_contents($this->inputPath, json_encode($contacts));
    }
}
