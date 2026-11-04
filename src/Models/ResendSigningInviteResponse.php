<?php

declare(strict_types=1);

namespace SignDocsBrasil\Api\Models;

final class ResendSigningInviteResponse
{
    /**
     * @param string      $sessionId          Signing session identifier.
     * @param string      $transactionId      Underlying transaction identifier.
     * @param string      $resentAt           ISO 8601 time of the resend (UTC).
     * @param string|null $to                 E-mail the invite was resent to. Set only when the resend included e-mail.
     * @param bool|null   $whatsappInviteSent True when Meta accepted the WhatsApp message, which does not confirm delivery. Null otherwise.
     * @param bool|null   $telegramInviteSent Result of the Telegram send, set whenever the resend included Telegram. False means the invite did not arrive.
     */
    public function __construct(
        public readonly string $sessionId,
        public readonly string $transactionId,
        public readonly string $resentAt,
        public readonly ?string $to = null,
        public readonly ?bool $whatsappInviteSent = null,
        public readonly ?bool $telegramInviteSent = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            sessionId: (string) ($data['sessionId'] ?? ''),
            transactionId: (string) ($data['transactionId'] ?? ''),
            resentAt: (string) ($data['resentAt'] ?? ''),
            to: isset($data['to']) ? (string) $data['to'] : null,
            whatsappInviteSent: isset($data['whatsappInviteSent']) ? (bool) $data['whatsappInviteSent'] : null,
            telegramInviteSent: isset($data['telegramInviteSent']) ? (bool) $data['telegramInviteSent'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $result = [
            'sessionId' => $this->sessionId,
            'transactionId' => $this->transactionId,
            'resentAt' => $this->resentAt,
        ];

        if ($this->to !== null) {
            $result['to'] = $this->to;
        }
        if ($this->whatsappInviteSent !== null) {
            $result['whatsappInviteSent'] = $this->whatsappInviteSent;
        }
        if ($this->telegramInviteSent !== null) {
            $result['telegramInviteSent'] = $this->telegramInviteSent;
        }

        return $result;
    }
}
