<?php
namespace RioSlum\HiringTest\ValueObjects;

class Email
{
    private string $email;

    public function __construct(public string $value)
    {
        $this->validate($value);
        $this->email = strtolower($value);
    }

    private function validate(string $email): void
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException("Invalid email format: $email");
        }
    }

    public function __toString(): string
    {
        return $this->email;
    }
}
?>
