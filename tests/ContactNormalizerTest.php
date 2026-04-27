<?php

declare(strict_types=1);

namespace RioSlum\HiringTest\Tests;

use PHPUnit\Framework\TestCase;
use RioSlum\HiringTest\ContactNormalizer;

class ContactNormalizerTest extends TestCase
{
    private ContactNormalizer $normalizer;

    protected function setUp(): void
    {
        $this->normalizer = new ContactNormalizer();
    }

    public function testNormalizesEmailToLowercase(): void
    {
        $result = $this->normalizer->normalize([
            'first_name' => 'John',
            'last_name'  => 'Doe',
            'email'      => 'John.DOE@Example.COM',
            'phone'      => '555-1000',
            'state'      => 'AZ',
        ]);

        $this->assertSame('john.doe@example.com', $result['email']);
    }

    public function testReturnsNullForMissingEmail(): void
    {
        $result = $this->normalizer->normalize([
            'first_name' => 'Missing',
            'last_name'  => 'Email',
            'email'      => '',
            'phone'      => '555-0000',
            'state'      => 'TX',
        ]);

        $this->assertNull($result);
    }

    public function testReturnsNullForInvalidEmail(): void
    {
        $result = $this->normalizer->normalize([
            'first_name' => 'Bad',
            'last_name'  => 'Email',
            'email'      => 'not-an-email',
            'phone'      => '555-0000',
            'state'      => 'NV',
        ]);

        $this->assertNull($result);
    }

    public function testTrimsWhitespaceFromFields(): void
    {
        $result = $this->normalizer->normalize([
            'first_name' => '  Jane  ',
            'last_name'  => '  Smith  ',
            'email'      => '  jane@example.com  ',
            'phone'      => '  555-2000  ',
            'state'      => '  FL  ',
        ]);

        $this->assertSame('Jane', $result['first_name']);
        $this->assertSame('Smith', $result['last_name']);
        $this->assertSame('jane@example.com', $result['email']);
        $this->assertSame('555-2000', $result['phone']);
        $this->assertSame('FL', $result['state']);
    }

    public function testReturnsAllExpectedFields(): void
    {
        $result = $this->normalizer->normalize([
            'first_name' => 'Maria',
            'last_name'  => 'Garcia',
            'email'      => 'maria@example.com',
            'phone'      => '555-8000',
            'state'      => 'PA',
        ]);

        $this->assertArrayHasKey('first_name', $result);
        $this->assertArrayHasKey('last_name', $result);
        $this->assertArrayHasKey('email', $result);
        $this->assertArrayHasKey('phone', $result);
        $this->assertArrayHasKey('state', $result);
    }
}
