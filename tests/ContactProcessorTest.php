<?php

declare(strict_types=1);

namespace RioSlum\HiringTest\Tests;

use PHPUnit\Framework\TestCase;
use RioSlum\HiringTest\Services\ContactProcessor;

class ContactProcessorTest extends TestCase
{
    private ContactProcessor $processor;

    protected function setUp(): void
    {
        $this->processor = new ContactProcessor();
    }

    public function testProcessNormalizesEmailToLowercase(): void
    {
        $contact = ['email' => 'JOHN.DOE@EXAMPLE.COM'];
        $result = $this->processor->process($contact);

        $this->assertTrue($result['isValid']);
        $this->assertEquals('john.doe@example.com', $result['normalized']['email']);
    }

    public function testProcessIdentifiesInvalidEmail(): void
    {
        $contact = ['email' => 'not-an-email'];
        $result = $this->processor->process($contact);

        $this->assertFalse($result['isValid']);
        $this->assertEquals('Invalid or missing email', $result['reason']);
    }

    public function testProcessIdentifiesMissingEmail(): void
    {
        $contact = ['first_name' => 'No Email'];
        $result = $this->processor->process($contact);

        $this->assertFalse($result['isValid']);
        $this->assertEquals('Invalid or missing email', $result['reason']);
    }
}
