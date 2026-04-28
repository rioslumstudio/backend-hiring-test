<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use PHPUnit\Framework\TestCase;

use RioSlum\HiringTest\ContactImporter;
use RioSlum\HiringTest\ContactMerger;
use RioSlum\HiringTest\EmailValidator;
use RioSlum\HiringTest\MockCrmClient;

class ContactImporterTest extends TestCase
{
    private string $testInputPath;
    private string $testOutputPath;

    protected function setUp(): void
    {
        $this->testInputPath = __DIR__ . '/fixtures/test-contacts.json';
        $this->testOutputPath = __DIR__ . '/fixtures/test-output.json';

        @mkdir(__DIR__ . '/fixtures', 0755, true);
    }

    protected function tearDown(): void
    {
        @unlink($this->testInputPath);
        @unlink($this->testOutputPath);
    }

    public function testImportWithValidContacts(): void
    {
        $contacts = [
            [
                'first_name' => 'John',
                'last_name' => 'Doe',
                'email' => 'john@example.com',
                'phone' => '555-1000',
                'state' => 'CA'
            ]
        ];

        file_put_contents($this->testInputPath, json_encode($contacts));

        $client = new MockCrmClient();
        $importer = new ContactImporter($client);
        $result = $importer->run($this->testInputPath, $this->testOutputPath);

        $this->assertEquals(1, $result['summary']['total_records']);
        $this->assertEquals(1, $result['summary']['successful_imports']);
        $this->assertEquals(0, $result['summary']['failed_imports']);
    }

    public function testSkipsInvalidEmails(): void
    {
        $contacts = [
            ['email' => '', 'first_name' => 'Missing'],
            ['email' => 'not-an-email', 'first_name' => 'Invalid'],
            ['email' => 'valid@example.com', 'first_name' => 'Valid']
        ];

        file_put_contents($this->testInputPath, json_encode($contacts));

        $client = new MockCrmClient();
        $importer = new ContactImporter($client);
        $result = $importer->run($this->testInputPath, $this->testOutputPath);

        $this->assertEquals(3, $result['summary']['total_records']);
        $this->assertEquals(1, $result['summary']['valid_records']);
        $this->assertEquals(2, $result['summary']['invalid_records']);
    }

    public function testMergesDuplicates(): void
    {
        $contacts = [
            [
                'first_name' => 'John',
                'email' => 'John@Example.com',
                'phone' => '555-1000',
                'state' => ''
            ],
            [
                'first_name' => 'John',
                'email' => 'john@example.com',
                'phone' => '',
                'state' => 'CA'
            ]
        ];

        file_put_contents($this->testInputPath, json_encode($contacts));

        $client = new MockCrmClient();
        $importer = new ContactImporter($client);
        $result = $importer->run($this->testInputPath, $this->testOutputPath);

        $this->assertEquals(2, $result['summary']['total_records']);
        $this->assertEquals(1, $result['summary']['duplicates_merged']);
        $this->assertEquals(1, $result['summary']['attempted_imports']);
    }

    public function testHandlesRateLimit(): void
    {
        $contacts = [
            [
                'first_name' => 'Rate',
                'email' => 'rate.limit@example.com',
                'phone' => '555-5000'
            ]
        ];

        file_put_contents($this->testInputPath, json_encode($contacts));

        $client = new MockCrmClient();
        $importer = new ContactImporter($client, 1, 2);
        $result = $importer->run($this->testInputPath, $this->testOutputPath);

        // Should retry but eventually succeed after rate limit
        $this->assertEquals(1, $result['summary']['attempted_imports']);
    }
}

class EmailValidatorTest extends TestCase
{
    private EmailValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new EmailValidator();
    }

    public function testValidatesCorrectEmail(): void
    {
        $this->assertTrue($this->validator->isValid('test@example.com'));
    }

    public function testRejectsInvalidEmail(): void
    {
        $this->assertFalse($this->validator->isValid('not-an-email'));
        $this->assertFalse($this->validator->isValid(''));
    }

    public function testNormalizesEmail(): void
    {
        $normalized = $this->validator->normalize('Test@Example.COM');
        $this->assertEquals('test@example.com', $normalized);
    }
}

class ContactMergerTest extends TestCase
{
    private ContactMerger $merger;

    protected function setUp(): void
    {
        $this->merger = new ContactMerger();
    }

    public function testMergesFillsEmptyFields(): void
    {
        $contacts = [
            ['email' => 'test@example.com', 'phone' => '555-1000', 'state' => ''],
            ['email' => 'test@example.com', 'phone' => '', 'state' => 'CA']
        ];

        $result = $this->merger->mergeDuplicates($contacts);

        $this->assertCount(1, $result['contacts']);
        $this->assertEquals('555-1000', $result['contacts'][0]['phone']);
        $this->assertEquals('CA', $result['contacts'][0]['state']);
        $this->assertEquals(1, $result['merge_count']);
    }
}
