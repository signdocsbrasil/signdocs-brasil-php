<?php

declare(strict_types=1);

namespace SignDocsBrasil\Api\Resources;

use SignDocsBrasil\Api\HttpClient;
use SignDocsBrasil\Api\Models\EnvelopeVerificationResponse;
use SignDocsBrasil\Api\Models\VerificationDownloadsResponse;
use SignDocsBrasil\Api\Models\VerificationResponse;
use SignDocsBrasil\Api\Models\VerifyDocumentRequest;
use SignDocsBrasil\Api\Models\VerifyDocumentResponse;

final class VerificationResource
{
    public function __construct(
        private readonly HttpClient $http,
    ) {
    }

    /**
     * Verify an evidence package by its ID.
     *
     * GET /v1/verify/{evidenceId} (no authentication required)
     */
    public function verify(string $evidenceId, ?int $timeout = null): VerificationResponse
    {
        $data = $this->http->request(
            'GET',
            "/v1/verify/{$evidenceId}",
            noAuth: true,
            timeout: $timeout,
        );

        return VerificationResponse::fromArray($data ?? []);
    }

    /**
     * Get download URLs for an evidence package.
     *
     * GET /v1/verify/{evidenceId}/downloads (no authentication required)
     */
    public function downloads(string $evidenceId, ?int $timeout = null): VerificationDownloadsResponse
    {
        $data = $this->http->request(
            'GET',
            "/v1/verify/{$evidenceId}/downloads",
            noAuth: true,
            timeout: $timeout,
        );

        return VerificationDownloadsResponse::fromArray($data ?? []);
    }

    /**
     * Verify a multi-signer envelope by its ID. Returns the envelope status,
     * signers list (each with an `evidenceId` for drill-down), and consolidated
     * download URLs. For non-PDF envelopes signed with digital certificates,
     * the consolidated `.p7s` containing every signer's `SignerInfo` is exposed
     * via `$response->downloads['consolidatedSignature']`.
     *
     * GET /v1/verify/envelope/{envelopeId} (no authentication required)
     */
    public function verifyEnvelope(string $envelopeId, ?int $timeout = null): EnvelopeVerificationResponse
    {
        $data = $this->http->request(
            'GET',
            "/v1/verify/envelope/{$envelopeId}",
            noAuth: true,
            timeout: $timeout,
        );

        return EnvelopeVerificationResponse::fromArray($data ?? []);
    }

    /**
     * Inspect a PDF for embedded signatures and report what was detected.
     *
     * POST /v1/verify/document
     *
     * Unlike the other verification methods, this endpoint is AUTHENTICATED
     * (a Bearer JWT is sent) and requires the `verification:write` scope.
     * It is production-credentials-only at runtime — the SDK does not enforce
     * that, but HML credentials will be rejected by the API.
     *
     * ICP-Brasil validation: set `validate: true` (and optionally
     * `checkRevocation: false`) to get `signatures[]->validation` and a
     * top-level `validation` summary. `validate` is contracted separately —
     * tenants without it get a 403 — and it consumes the `signatureValidations`
     * quota instead of `verification`. A certificate that expired AFTER
     * signing still yields VALID; only proven revocation, tampering or a
     * non-ICP chain yield INVALID; an unreachable CRL yields INDETERMINATE.
     * The response never contains signer identity.
     *
     * @param VerifyDocumentRequest|array<string, mixed> $request Base64 PDF content (and optional filename, validate, checkRevocation)
     */
    public function verifyDocument(
        VerifyDocumentRequest|array $request,
        ?string $idempotencyKey = null,
        ?int $timeout = null,
    ): VerifyDocumentResponse {
        $body = $request instanceof VerifyDocumentRequest ? $request->toArray() : $request;

        // Metered, and the answer is a pure function of the PDF — an unkeyed
        // retry pays the verification quota twice for an identical result.
        $data = $this->http->requestWithIdempotency(
            'POST',
            '/v1/verify/document',
            $body,
            idempotencyKey: $idempotencyKey,
            timeout: $timeout,
        );

        return VerifyDocumentResponse::fromArray($data ?? []);
    }
}
