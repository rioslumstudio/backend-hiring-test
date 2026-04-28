<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmailValueObjectTest extends TestCase
{
    public static function validEmailProvider(): array
    {
        return [
            ["TEST@test.com"],
            ["Foo@baz.org"],
        ];
    }

    public static function invalidEmailProvider(): array
    {
        return [
            ["invalid-email"],
            ["missing-at-sign.com"],
            ["missing-domain@.com"],
            ["missing-tld@domain."],
        ];
    }

    #[DataProvider("validEmailProvider")]
    public function testValidEmail(string $email): void
    {
        $email = new \RioSlum\HiringTest\ValueObjects\Email($email);

        $this->assertEquals(strtolower($email), (string)$email);
    }


    #[DataProvider("invalidEmailProvider")]
    public function testInvalidEmail(string $email): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new \RioSlum\HiringTest\ValueObjects\Email($email);
    }
}
?>
