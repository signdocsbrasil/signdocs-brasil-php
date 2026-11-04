<?php

declare(strict_types=1);

namespace SignDocsBrasil\Api\Models;

final class ResendSigningInviteRequest
{
    /**
     * @param list<string>|null $deliverVia Channels for this resend: email, whatsapp and/or telegram. Null uses the channels the signer was created with, or e-mail for sessions with none recorded.
     */
    public function __construct(
        public readonly ?array $deliverVia = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $result = [];

        if ($this->deliverVia !== null) {
            $result['deliverVia'] = $this->deliverVia;
        }

        return $result;
    }
}
