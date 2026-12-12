<?php

namespace App\Dto;

class NotificationDto
{
    public function __construct(

        public string $content,
        public ?string $recipient = null,
        public ?string $subject = null,
        public ?string $provider = null,
    ) {}
}
