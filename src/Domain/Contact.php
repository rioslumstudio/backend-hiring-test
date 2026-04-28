<?php
namespace RioSlum\HiringTest\Domain;

use RioSlum\HiringTest\ValueObjects\Email;

class Contact
{
    public Email $email;
    public string $fullName;

    public function __construct(
        public string $firstName,
        public string $lastName,
        string $email,
        public string $state,
        public ?string $phone = null,
        public ?string $id = null
    ) {
        $this->email = new Email($email);
        $this->fullName = trim("$firstName $lastName");
    }

    public function merge(Contact $other): void
    {
        if ($this->email->__toString() !== $other->email->__toString()) {
            throw new \InvalidArgumentException("Cannot merge contacts with different emails");
        }

        $this->phone = empty($this->phone) ? $other->phone : $this->phone;
        $this->firstName = empty($this->firstName) ? $other->firstName : $this->firstName;
        $this->lastName = empty($this->lastName) ? $other->lastName : $this->lastName;
        $this->state = empty($this->state) ? $other->state : $this->state;
    }

    public function toArray(): array
    {
        return [
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'email' => $this->email->__toString(),
            'phone' => $this->phone,
            'state' => $this->state,
        ];
    }
}
?>
