<?php

declare(strict_types=1);

namespace RioSlum\HiringTest\Tests;

use PHPUnit\Framework\TestCase;
use RioSlum\HiringTest\ContactDeduplicator;

class ContactDeduplicatorTest extends TestCase
{
    private ContactDeduplicator $deduplicator;

    protected function setUp(): void
    {
        $this->deduplicator = new ContactDeduplicator();
    }

    public function testReturnsSingleContactUnchanged(): void
    {
        $contacts = [
            ['first_name' => 'John', 'last_name' => 'Doe', 'email' => 'john@example.com', 'phone' => '555-1000', 'state' => 'AZ'],
        ];

        $result = $this->deduplicator->deduplicate($contacts);

        $this->assertCount(1, $result['contacts']);
        $this->assertSame(0, $result['merged_count']);
    }

    public function testMergesDuplicatesByEmail(): void
    {
        $contacts = [
            ['first_name' => 'John', 'last_name' => 'Doe', 'email' => 'john@example.com', 'phone' => '', 'state' => 'AZ'],
            ['first_name' => 'John', 'last_name' => 'Doe', 'email' => 'john@example.com', 'phone' => '555-1000', 'state' => 'Arizona'],
        ];

        $result = $this->deduplicator->deduplicate($contacts);

        $this->assertCount(1, $result['contacts']);
        $this->assertSame(1, $result['merged_count']);
    }

    public function testKeepsLongerFieldWhenMerging(): void
    {
        $contacts = [
            ['first_name' => 'John', 'last_name' => 'Doe', 'email' => 'john@example.com', 'phone' => '555-1000', 'state' => 'AZ'],
            ['first_name' => 'John', 'last_name' => 'Doe', 'email' => 'john@example.com', 'phone' => '555-1000', 'state' => 'Arizona'],
        ];

        $result = $this->deduplicator->deduplicate($contacts);

        $this->assertSame('Arizona', $result['contacts'][0]['state']);
    }

    public function testKeepsNonEmptyFieldOverEmpty(): void
    {
        $contacts = [
            ['first_name' => 'Jane', 'last_name' => 'Smith', 'email' => 'jane@example.com', 'phone' => '', 'state' => 'FL'],
            ['first_name' => 'Jane', 'last_name' => 'Smith', 'email' => 'jane@example.com', 'phone' => '555-2000', 'state' => 'FL'],
        ];

        $result = $this->deduplicator->deduplicate($contacts);

        $this->assertSame('555-2000', $result['contacts'][0]['phone']);
    }

    public function testDoesNotMergeContactsWithDifferentEmails(): void
    {
        $contacts = [
            ['first_name' => 'John', 'last_name' => 'Doe', 'email' => 'john@example.com', 'phone' => '555-1000', 'state' => 'AZ'],
            ['first_name' => 'Jane', 'last_name' => 'Smith', 'email' => 'jane@example.com', 'phone' => '555-2000', 'state' => 'FL'],
        ];

        $result = $this->deduplicator->deduplicate($contacts);

        $this->assertCount(2, $result['contacts']);
        $this->assertSame(0, $result['merged_count']);
    }
}
