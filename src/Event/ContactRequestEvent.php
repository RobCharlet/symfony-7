<?php

namespace App\Event;

use App\DTO\ContactFormDTO;

readonly class ContactRequestEvent
{
    public function __construct(
        public readonly ContactFormDTO $data,
    )
    {
    }
}
