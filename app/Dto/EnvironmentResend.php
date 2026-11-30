<?php

namespace App\Dto;

use Spatie\LaravelData\Data;

class EnvironmentResend extends Data
{
    public function __construct(
        public readonly ?string $fromAddress,
        public readonly ?string $fromName,
        public readonly string $keyName,
    ) {
        //
    }

    public static function createFromResponse(array $resend): self
    {
        return new self(
            fromAddress: $resend['from_address'] ?? null,
            fromName: $resend['from_name'] ?? null,
            keyName: $resend['key_name'],
        );
    }

    /**
     * The API can report Resend attached with no sender set, so either half may be missing.
     */
    public function sender(): ?string
    {
        if ($this->fromName !== null && $this->fromAddress !== null) {
            return "{$this->fromName} <{$this->fromAddress}>";
        }

        return $this->fromAddress ?? $this->fromName;
    }
}
