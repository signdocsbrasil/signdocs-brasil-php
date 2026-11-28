<?php

declare(strict_types=1);

namespace SignDocsBrasil\Api\Models;

/**
 * ICP-Brasil validation result for one detected signature, returned in
 * `signatures[].validation` of `POST /v1/verify/document` only when the
 * request set `validate: true`.
 *
 * Enum-like fields are plain strings so that values added by the server in
 * the future never break deserialization.
 */
final class SignatureValidation
{
    /**
     * @param string       $status                        `VALID`, `INVALID` or `INDETERMINATE`
     * @param list<string> $reasons                       Open set of reason codes (e.g. `DIGEST_MISMATCH`, `NOT_ICP_BRASIL`, `CERTIFICATE_REVOKED`, `REVOCATION_UNKNOWN`)
     * @param string       $integrity                     `VALID`, `INVALID` or `UNKNOWN`
     * @param string       $certificateChain              `ICP_BRASIL`, `NOT_ICP_BRASIL`, `INCOMPLETE` or `UNKNOWN`
     * @param bool|null    $certificateValidAtSigningTime Whether the signer certificate was valid at the claimed signing time (null when unknown)
     * @param string       $revocation                    `GOOD`, `REVOKED`, `UNKNOWN` or `NOT_CHECKED`
     * @param string|null  $signingTime                   ISO 8601 signing time claimed by the signer (not a timestamp), or null
     * @param bool         $coversWholeDocument           Whether the signature's byte range covers the whole file
     * @param bool         $hasTimestamp                  Whether an RFC 3161 timestamp token is present (not validated)
     * @param string|null  $revokedAt                     ISO 8601 revocation time (only when `revocation` is `REVOKED`)
     */
    public function __construct(
        public readonly string $status,
        public readonly array $reasons,
        public readonly string $integrity,
        public readonly string $certificateChain,
        public readonly ?bool $certificateValidAtSigningTime,
        public readonly string $revocation,
        public readonly ?string $signingTime,
        public readonly bool $coversWholeDocument,
        public readonly bool $hasTimestamp,
        public readonly ?string $revokedAt = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $reasons = [];
        foreach ((is_array($data['reasons'] ?? null) ? $data['reasons'] : []) as $reason) {
            $reasons[] = (string) $reason;
        }

        return new self(
            status: (string) ($data['status'] ?? ''),
            reasons: $reasons,
            integrity: (string) ($data['integrity'] ?? ''),
            certificateChain: (string) ($data['certificateChain'] ?? ''),
            certificateValidAtSigningTime: isset($data['certificateValidAtSigningTime'])
                ? (bool) $data['certificateValidAtSigningTime']
                : null,
            revocation: (string) ($data['revocation'] ?? ''),
            signingTime: isset($data['signingTime']) ? (string) $data['signingTime'] : null,
            coversWholeDocument: (bool) ($data['coversWholeDocument'] ?? false),
            hasTimestamp: (bool) ($data['hasTimestamp'] ?? false),
            revokedAt: isset($data['revokedAt']) ? (string) $data['revokedAt'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $result = [
            'status' => $this->status,
            'reasons' => $this->reasons,
            'integrity' => $this->integrity,
            'certificateChain' => $this->certificateChain,
            'certificateValidAtSigningTime' => $this->certificateValidAtSigningTime,
            'revocation' => $this->revocation,
            'signingTime' => $this->signingTime,
            'coversWholeDocument' => $this->coversWholeDocument,
            'hasTimestamp' => $this->hasTimestamp,
        ];

        if ($this->revokedAt !== null) {
            $result['revokedAt'] = $this->revokedAt;
        }

        return $result;
    }
}
