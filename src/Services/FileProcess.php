<?php
namespace RioSlum\HiringTest\Services;

use RioSlum\HiringTest\Domain\Contact;

class FileProcess
{
    private array $contacts = [];

    public function __construct(
        private string $filePath
    ) {
        $contents = file_get_contents($filePath);
        $this->contacts = json_decode($contents, true);
    }

    public function process(): array
    {
        $invalidContacts = [];
        $validContacts = [];
        $merged = [];

        foreach ($this->contacts as $row) {
            try {
                $contact = new Contact(
                    firstName: $row['first_name'] ?? '',
                    lastName: $row['last_name'] ?? '',
                    email: $row['email'] ?? '',
                    phone: $row['phone'] ?? null,
                    state: $row['state'] ?? '',
                );
                $key = $contact->email->__toString();
                $val = $validContacts[$key] ?? null;
                if ($val) {
                    $val->merge($contact);
                    $merged[] = [
                        'name' => $contact->fullName,
                        'email' => $contact->email->value,
                        'phone' => $contact->phone,
                        'state' => $contact->state,
                    ];
                } else {
                    $validContacts[$key] = $contact;
                }
            } catch (\InvalidArgumentException $e) {
                $invalidContacts[] = [
                    'name' => $row['first_name'] ?? '',
                    'email' => $row['email'] ?? '',
                    'phone' => $row['phone'] ?? null,
                    'state' => $row['state'] ?? '',
                    'error' => $e->getMessage(),
                ];
            }
        }

        return [
            'summary' => [
                'total_records' => count($this->contacts),
                'valid_records' => count($validContacts),
                'invalid_records' => count($invalidContacts), 
                'duplicates_merged' => count($merged),
            ],
            "invalid_records" => $invalidContacts,
            "duplicates_merged" => $merged,
            "valid_contacts" => $validContacts,
        ];

    }
}
?>
