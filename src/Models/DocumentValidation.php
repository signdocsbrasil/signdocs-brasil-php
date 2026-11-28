<?php

declare(strict_types=1);

namespace SignDocsBrasil\Api\Models;

/**
 * Document-level ICP-Brasil validation summary, returned as the top-level
 * `validation` of `POST /v1/verify/document` only when the request set
 * `validate: true`.
 *
 * Enum-like fields are plain strings so that values added by the server in
 * the future never break deserialization.
 */
final class DocumentValidation
{
    /**
     * @param string       $status                     `VALID`, `INVALID` or `INDETERMINATE`
     * @param list<string> $reasons                    Open set of reason codes (e.g. `NO_SIGNATURES`, `MODIFIED_AFTER_LAST_SIGNATURE`)
     * @param int          $validSignatures            Number of signatures validated as VALID
     * @param int          $invalidSignatures          Number of signatures validated as INVALID
     * @param int          $indeterminateSignatures    Number of signatures validated as INDETERMINATE
     * @param bool         $modifiedAfterLastSignature Whether bytes were appended after the last signature
     * @param bool         $revocationChecked          Whether CRL revocation checking was performed
     */
    public function __construct(
        public readonly string $status,
        public readonly array $reasons,
        public readonly int $validSignatures,
        public readonly int $invalidSignatures,
        public readonly int $indeterminateSignatures,
        public readonly bool $modifiedAfterLastSignature,
        public readonly bool $revocationChecked,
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
            validSignatures: (int) ($data['validSignatures'] ?? 0),
            invalidSignatures: (int) ($data['invalidSignatures'] ?? 0),
            indeterminateSignatures: (int) ($data['indeterminateSignatures'] ?? 0),
            modifiedAfterLastSignature: (bool) ($data['modifiedAfterLastSignature'] ?? false),
            revocationChecked: (bool) ($data['revocationChecked'] ?? false),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'reasons' => $this->reasons,
            'validSignatures' => $this->validSignatures,
            'invalidSignatures' => $this->invalidSignatures,
            'indeterminateSignatures' => $this->indeterminateSignatures,
            'modifiedAfterLastSignature' => $this->modifiedAfterLastSignature,
            'revocationChecked' => $this->revocationChecked,
        ];
    }
}
