<?php

declare(strict_types=1);

namespace RioSlum\HiringTest\Tests;

use PHPUnit\Framework\TestCase;
use RioSlum\HiringTest\Services\ContactMerger;

class ContactMergerTest extends TestCase
{
    private ContactMerger $merger;

    protected function setUp(): void
    {
        $this->merger = new ContactMerger();
    }

    public function testMergePrioritizesNonEmptyFields(): void
    {
        $existing = ['first_name' => 'John', 'phone' => ''];
        $new = ['first_name' => 'John', 'phone' => '555-1234'];

        $result = $this->merger->merge($existing, $new);

        $this->assertEquals('555-1234', $result['phone']);
    }

    public function testMergePrioritizesLongerStrings(): void
    {
        $existing = ['state' => 'AZ'];
        $new = ['state' => 'Arizona'];

        $result = $this->merger->merge($existing, $new);

        $this->assertEquals('Arizona', $result['state']);
    }

    public function testMergeKeepsExistingIfNewIsShorter(): void
    {
        $existing = ['state' => 'California'];
        $new = ['state' => 'CA'];

        $result = $this->merger->merge($existing, $new);

        $this->assertEquals('California', $result['state']);
    }
}
