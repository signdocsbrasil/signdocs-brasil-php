<?php

declare(strict_types=1);

namespace SignDocsBrasil\Api\Models;

final class VerifyDocumentRequest
{
    /**
     * @param string      $content  Base64-encoded PDF content to inspect for signatures
     * @param string|null $filename        Original filename
     * @param bool|null   $validate        When true, validate each signature against ICP-Brasil
     *                                     (integrity, chain, certificate validity at signing time,
     *                                     CRL revocation). Omitted from the body when null.
     * @param bool|null   $checkRevocation Whether to check CRL revocation (server default true).
     *                                     Only allowed together with `validate: true` (400 otherwise).
     *                                     Omitted from the body when null.
     */
    public function __construct(
        public readonly string $content,
        public readonly ?string $filename = null,
        public readonly ?bool $validate = null,
        public readonly ?bool $checkRevocation = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            content: (string) ($data['content'] ?? ''),
            filename: isset($data['filename']) ? (string) $data['filename'] : null,
            validate: isset($data['validate']) ? (bool) $data['validate'] : null,
            checkRevocation: isset($data['checkRevocation']) ? (bool) $data['checkRevocation'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $result = ['content' => $this->content];

        if ($this->filename !== null) {
            $result['filename'] = $this->filename;
        }
        if ($this->validate !== null) {
            $result['validate'] = $this->validate;
        }
        if ($this->checkRevocation !== null) {
            $result['checkRevocation'] = $this->checkRevocation;
        }

        return $result;
    }
}
