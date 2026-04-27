<?php

declare(strict_types=1);

namespace RioSlum\HiringTest;

interface CrmClientInterface
{
    public function sendContact(array $contact): array;
}
