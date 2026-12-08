<?php

namespace App\Services\Auth;

/**
 * Compte Google dont le jeton d'identité a été vérifié.
 */
final readonly class GoogleIdentity
{
    public function __construct(
        public string $subject,
        public string $email,
        public ?string $name,
        public ?string $hostedDomain = null,
    ) {}

    public function googleControlsEmail(): bool
    {
        return str_ends_with(strtolower($this->email), '@gmail.com')
            || ($this->hostedDomain !== null && $this->hostedDomain !== '');
    }
}
