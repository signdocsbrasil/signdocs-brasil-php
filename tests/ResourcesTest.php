<?php

declare(strict_types=1);

namespace SignDocsBrasil\Api\Tests;

use PHPUnit\Framework\TestCase;
use SignDocsBrasil\Api\Errors\ApiException;
use SignDocsBrasil\Api\Errors\BadRequestException;
use SignDocsBrasil\Api\Errors\ConflictException;
use SignDocsBrasil\Api\Errors\NotFoundException;
use SignDocsBrasil\Api\Errors\ProblemDetail;
use SignDocsBrasil\Api\Errors\UnprocessableEntityException;
use SignDocsBrasil\Api\HttpClient;
use SignDocsBrasil\Api\Models\ConfirmDocumentRequest;
use SignDocsBrasil\Api\Models\CreateTransactionRequest;
use SignDocsBrasil\Api\Models\EnrollUserRequest;
use SignDocsBrasil\Api\Models\Policy;
use SignDocsBrasil\Api\Models\PresignRequest;
use SignDocsBrasil\Api\Models\RegisterWebhookRequest;
use SignDocsBrasil\Api\Models\Signer;
use SignDocsBrasil\Api\Models\UploadDocumentRequest;

final class ResourcesTest extends TestCase
{
    private function mockHttp(): HttpClient
    {
        return $this->createMock(HttpClient::class);
    }

    private function mockTransaction(array $overrides = []): array
    {
        return array_merge([
            'tenantId' => 'ten_1',
            'transactionId' => 'tx_1',
            'status' => 'DRAFT',
            'purpose' => 'electronic_signature',
            'policy' => ['profile' => 'CLICK_ONLY'],
            'signer' => ['name' => 'Test', 'userExternalId' => 'ext_1'],
            'steps' => [],
            'expiresAt' => '2024-12-31T23:59:59Z',
            'createdAt' => '2024-01-01T00:00:00Z',
            'updatedAt' => '2024-01-01T00:00:00Z',
        ], $overrides);
    }

    public function testDocumentsUpload(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('POST', '/v1/transactions/tx_1/document', $this->anything())
            ->willReturn([
                'transactionId' => 'tx_1',
                'documentHash' => 'sha256-abc',
                'status' => 'DOCUMENT_UPLOADED',
                'uploadedAt' => '2024-01-01T00:00:00Z',
            ]);

        $docs = new \SignDocsBrasil\Api\Resources\DocumentsResource($http);
        $docs->upload('tx_1', new UploadDocumentRequest(content: 'base64data'));
    }

    public function testDocumentsPresign(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('POST', '/v1/transactions/tx_1/document/presign', $this->anything())
            ->willReturn([
                'uploadUrl' => 'https://s3/upload',
                'uploadToken' => 'tok_abc',
                's3Key' => 'uploads/doc.pdf',
                'expiresIn' => 3600,
                'contentType' => 'application/pdf',
                'instructions' => 'PUT file to uploadUrl',
            ]);

        $docs = new \SignDocsBrasil\Api\Resources\DocumentsResource($http);
        $docs->presign('tx_1', new PresignRequest(contentType: 'application/pdf', filename: 'contract.pdf'));
    }

    public function testDocumentsDownload(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('GET', '/v1/transactions/tx_1/download')
            ->willReturn([
                'transactionId' => 'tx_1',
                'documentHash' => 'sha256-abc',
                'originalUrl' => 'https://s3/original',
                'signedUrl' => 'https://s3/signed',
                'expiresIn' => 3600,
            ]);

        $docs = new \SignDocsBrasil\Api\Resources\DocumentsResource($http);
        $docs->download('tx_1');
    }

    public function testCancelEnvelopePostsToTheEnvelopeEndpoint(): void
    {
        // Must hit the envelope's own cancel route — cancelling the member
        // sessions one by one leaves the envelope itself ACTIVE.
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('POST', '/v1/envelopes/env_1/cancel', ['reason' => 'owner_cancelled'])
            ->willReturn([
                'envelopeId' => 'env_1',
                'status' => 'CANCELLED',
                'cancelledCount' => 2,
                'preservedSignedCount' => 0,
                'cancelledSessions' => [],
            ]);

        $envelopes = new \SignDocsBrasil\Api\Resources\EnvelopesResource($http);
        $resp = $envelopes->cancel('env_1', 'owner_cancelled');
        $this->assertSame(2, $resp->cancelledCount);
    }

    public function testCancelEnvelopeWithoutAReasonSendsAnEmptyBody(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('POST', '/v1/envelopes/env_1/cancel', [])
            ->willReturn(['envelopeId' => 'env_1', 'status' => 'CANCELLED']);

        $envelopes = new \SignDocsBrasil\Api\Resources\EnvelopesResource($http);
        $envelopes->cancel('env_1');
    }

    public function testHealthCheckNoAuth(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('GET', '/health', null, null, [], true)
            ->willReturn([
                'status' => 'healthy',
                'version' => '1.0.0',
                'timestamp' => '2024-01-01T00:00:00Z',
            ]);

        $health = new \SignDocsBrasil\Api\Resources\HealthResource($http);
        $health->check();
    }

    public function testHealthHistoryNoAuth(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('GET', '/health/history', null, null, [], true)
            ->willReturn(['entries' => []]);

        $health = new \SignDocsBrasil\Api\Resources\HealthResource($http);
        $health->history();
    }

    public function testWebhooksRegister(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('POST', '/v1/webhooks', $this->anything())
            ->willReturn([
                'webhookId' => 'wh_1',
                'url' => 'https://example.com/hook',
                'secret' => 'whsec_123',
                'events' => ['TRANSACTION.COMPLETED'],
                'status' => 'ACTIVE',
                'createdAt' => '2024-01-01T00:00:00Z',
            ]);

        $webhooks = new \SignDocsBrasil\Api\Resources\WebhooksResource($http);
        $webhooks->register(new RegisterWebhookRequest(url: 'https://example.com/hook', events: ['TRANSACTION.COMPLETED']));
    }

    public function testWebhooksList(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('GET', '/v1/webhooks')
            ->willReturn([
                ['webhookId' => 'wh_1', 'url' => 'https://a.com', 'events' => [], 'status' => 'ACTIVE', 'createdAt' => '2024-01-01T00:00:00Z'],
                ['webhookId' => 'wh_2', 'url' => 'https://b.com', 'events' => [], 'status' => 'ACTIVE', 'createdAt' => '2024-01-01T00:00:00Z'],
            ]);

        $webhooks = new \SignDocsBrasil\Api\Resources\WebhooksResource($http);
        $webhooks->list();
    }

    public function testWebhooksDelete204(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('DELETE', '/v1/webhooks/wh_1')
            ->willReturn(null);

        $webhooks = new \SignDocsBrasil\Api\Resources\WebhooksResource($http);
        $webhooks->delete('wh_1');
    }

    public function testWebhooksTest(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('POST', '/v1/webhooks/wh_1/test')
            ->willReturn([
                'deliveryId' => 'dlv_1',
                'status' => 'delivered',
                'statusCode' => 200,
            ]);

        $webhooks = new \SignDocsBrasil\Api\Resources\WebhooksResource($http);
        $webhooks->test('wh_1');
    }

    public function testUsersEnrollPUT(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('PUT', '/v1/users/ext_1/enrollment', $this->anything())
            ->willReturn([
                'userExternalId' => 'ext_1',
                'enrollmentHash' => 'sha256-enroll',
                'enrollmentVersion' => 1,
                'enrollmentSource' => 'BANK_PROVIDED',
                'enrolledAt' => '2024-01-01T00:00:00Z',
                'cpf' => '12345678901',
                'faceConfidence' => 0.98,
            ]);

        $users = new \SignDocsBrasil\Api\Resources\UsersResource($http);
        $users->enroll('ext_1', new EnrollUserRequest(image: 'base64data', cpf: '12345678901'));
    }

    public function testVerificationVerifyNoAuth(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('GET', '/v1/verify/ev_1', null, null, [], true)
            ->willReturn([
                'evidenceId' => 'ev_1',
                'transactionId' => 'tx_1',
                'status' => 'COMPLETED',
                'purpose' => 'DOCUMENT_SIGNATURE',
                'signer' => ['displayName' => 'Test User'],
            ]);

        $verification = new \SignDocsBrasil\Api\Resources\VerificationResource($http);
        $verification->verify('ev_1');
    }

    public function testVerificationDownloadsNoAuth(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('GET', '/v1/verify/ev_1/downloads', null, null, [], true)
            ->willReturn([
                'evidenceId' => 'ev_1',
                'downloads' => [
                    'evidencePack' => ['url' => 'https://example.com/pack.p7m', 'expiresIn' => 3600],
                ],
            ]);

        $verification = new \SignDocsBrasil\Api\Resources\VerificationResource($http);
        $verification->downloads('ev_1');
    }

    public function testSigningSessionsLinkPostsWithoutIdempotencyKey(): void
    {
        // Minting a link is not a metered create. A key would let a retry
        // replay a URL that has already been consumed instead of issuing the
        // fresh one the caller asked for.
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('POST', '/v1/signing-sessions/ss_1/link')
            ->willReturn([
                'sessionId' => 'ss_1',
                'transactionId' => 'tx_1',
                'url' => 'https://sign.signdocs.com.br/s/ss_1?cs=abc',
                'expiresAt' => '2026-08-27T12:00:00.000Z',
                'expiresIn' => 3600,
            ]);
        $http->expects($this->never())->method('requestWithIdempotency');

        $sessions = new \SignDocsBrasil\Api\Resources\SigningSessionsResource($http);
        $link = $sessions->link('ss_1');

        $this->assertSame('https://sign.signdocs.com.br/s/ss_1?cs=abc', $link->url);
        $this->assertSame(3600, $link->expiresIn);
        $this->assertSame('tx_1', $link->transactionId);
    }

    public function testSigningSessionsResendInvitePostsNoBodyAndLeavesTheKeyToTheClient(): void
    {
        // No key here means the client mints one, shared by its automatic retries.
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('requestWithIdempotency')
            ->with('POST', '/v1/signing-sessions/ss_1/resend-invite', null, null)
            ->willReturn([
                'sessionId' => 'ss_1',
                'transactionId' => 'tx_1',
                'to' => 'signer@example.com',
                'resentAt' => '2026-11-04T12:00:00.000Z',
            ]);

        $sessions = new \SignDocsBrasil\Api\Resources\SigningSessionsResource($http);
        $result = $sessions->resendInvite('ss_1');

        $this->assertSame('tx_1', $result->transactionId);
        $this->assertSame('signer@example.com', $result->to);
        $this->assertSame('2026-11-04T12:00:00.000Z', $result->resentAt);
        $this->assertNull($result->whatsappInviteSent);
        $this->assertNull($result->telegramInviteSent);
    }

    public function testSigningSessionsResendInviteSendsChannelsAndKeepsTelegramFalse(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('requestWithIdempotency')
            ->with('POST', '/v1/signing-sessions/ss_1/resend-invite', ['deliverVia' => ['whatsapp', 'telegram']], 'idem-1')
            ->willReturn([
                'sessionId' => 'ss_1',
                'transactionId' => 'tx_1',
                'whatsappInviteSent' => true,
                'telegramInviteSent' => false,
                'resentAt' => '2026-11-04T12:00:00.000Z',
            ]);

        $sessions = new \SignDocsBrasil\Api\Resources\SigningSessionsResource($http);
        $result = $sessions->resendInvite(
            'ss_1',
            new \SignDocsBrasil\Api\Models\ResendSigningInviteRequest(['whatsapp', 'telegram']),
            'idem-1',
        );

        $this->assertNull($result->to);
        $this->assertTrue($result->whatsappInviteSent);
        $this->assertFalse($result->telegramInviteSent);
    }

    public function testSigningSessionsResendInviteSendsEmptyChannelList(): void
    {
        // Dropping it would silently resend on the default channels instead of the 400.
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('requestWithIdempotency')
            ->with('POST', '/v1/signing-sessions/ss_1/resend-invite', ['deliverVia' => []])
            ->willReturn(['sessionId' => 'ss_1', 'transactionId' => 'tx_1', 'resentAt' => '2026-11-04T12:00:00.000Z']);

        $sessions = new \SignDocsBrasil\Api\Resources\SigningSessionsResource($http);
        $sessions->resendInvite('ss_1', new \SignDocsBrasil\Api\Models\ResendSigningInviteRequest([]));
    }

    public function testSigningSessionsResendInvitePropagatesConflict(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('requestWithIdempotency')
            ->willThrowException(new ConflictException(new ProblemDetail(
                type: 'about:blank',
                title: 'Conflict',
                status: 409,
                detail: 'Aguarde 42s antes de reenviar',
            )));

        $sessions = new \SignDocsBrasil\Api\Resources\SigningSessionsResource($http);

        $this->expectException(ConflictException::class);
        $sessions->resendInvite('ss_1');
    }

    public function testSigningSessionsLinkPropagatesConflict(): void
    {
        // A completed session cannot be linked — 409 must surface, not become
        // an unusable link.
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->willThrowException(new ConflictException(new ProblemDetail(
                type: 'about:blank',
                title: 'Conflict',
                status: 409,
                detail: 'Session cannot be linked in status: COMPLETED',
            )));

        $sessions = new \SignDocsBrasil\Api\Resources\SigningSessionsResource($http);

        $this->expectException(ConflictException::class);
        $sessions->link('ss_done');
    }

    public function testEnvelopesAddSessionSendsIdempotencyKey(): void
    {
        // addSession went unkeyed while the client retries {429, 500, 503}, so a
        // 500 became a second signer, a second quota charge and a second
        // invitation — and this response carries the only copy of clientSecret.
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('requestWithIdempotency')
            ->with(
                'POST',
                '/v1/envelopes/env_1/sessions',
                $this->anything(),
                'idem-signer-1',
            )
            ->willReturn([
                'sessionId' => 'ss_1',
                'transactionId' => 'tx_1',
                'signerIndex' => 1,
                'status' => 'ACTIVE',
                'url' => 'https://sign/s/ss_1',
                'clientSecret' => 'ss_secret_1',
                'expiresAt' => '2026-09-01T00:00:00.000Z',
            ]);

        $envelopes = new \SignDocsBrasil\Api\Resources\EnvelopesResource($http);
        $session = $envelopes->addSession(
            'env_1',
            new \SignDocsBrasil\Api\Models\AddEnvelopeSessionRequest(
                signerIndex: 1,
                signer: new \SignDocsBrasil\Api\Models\Signer(
                    name: 'A', userExternalId: 'u1', cpf: '52998224725',
                ),
                policy: new \SignDocsBrasil\Api\Models\Policy(profile: 'CLICK_ONLY'),
            ),
            'idem-signer-1',
        );

        $this->assertSame('ss_1', $session->sessionId);
    }

    public function testVerificationVerifyDocumentAuthenticated(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('requestWithIdempotency')
            ->with('POST', '/v1/verify/document', ['content' => 'JVBERi0xLjQK', 'filename' => 'contract.pdf'])
            ->willReturn([
                'signed' => true,
                'signatureCount' => 1,
                'signatures' => [
                    [
                        'method' => 'byte_range_scan',
                        'type' => 'pkcs7',
                        'subFilter' => 'adbe.pkcs7.detached',
                        'filter' => 'Adobe.PPKLite',
                        'confidence' => 1.0,
                    ],
                ],
                'checkedAt' => '2024-11-15T00:00:00.000Z',
            ]);

        $verification = new \SignDocsBrasil\Api\Resources\VerificationResource($http);
        $response = $verification->verifyDocument(
            new \SignDocsBrasil\Api\Models\VerifyDocumentRequest(content: 'JVBERi0xLjQK', filename: 'contract.pdf'),
        );

        $this->assertTrue($response->signed);
        $this->assertSame(1, $response->signatureCount);
        $this->assertCount(1, $response->signatures);
        $this->assertSame('pkcs7', $response->signatures[0]->type);
        $this->assertSame('adbe.pkcs7.detached', $response->signatures[0]->subFilter);
        $this->assertSame(1.0, $response->signatures[0]->confidence);
        $this->assertSame('2024-11-15T00:00:00.000Z', $response->checkedAt);
    }

    public function testVerificationVerifyDocumentAcceptsArrayBody(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('requestWithIdempotency')
            ->with('POST', '/v1/verify/document', ['content' => 'JVBERi0xLjQK'])
            ->willReturn([
                'signed' => false,
                'signatureCount' => 0,
                'signatures' => [],
                'checkedAt' => '2024-11-15T00:00:00.000Z',
            ]);

        $verification = new \SignDocsBrasil\Api\Resources\VerificationResource($http);
        $response = $verification->verifyDocument(['content' => 'JVBERi0xLjQK']);

        $this->assertFalse($response->signed);
        $this->assertSame(0, $response->signatureCount);
        $this->assertSame([], $response->signatures);
    }

    public function testVerifyDocumentRequestOmitsValidationFlagsWhenUnset(): void
    {
        $request = new \SignDocsBrasil\Api\Models\VerifyDocumentRequest(content: 'JVBERi0xLjQK');

        $this->assertSame(['content' => 'JVBERi0xLjQK'], $request->toArray());
        $this->assertArrayNotHasKey('validate', $request->toArray());
        $this->assertArrayNotHasKey('checkRevocation', $request->toArray());
    }

    public function testVerifyDocumentRequestSendsOnlyTheFlagsThatWereSet(): void
    {
        $onlyValidate = new \SignDocsBrasil\Api\Models\VerifyDocumentRequest(content: 'JVBERi0xLjQK', validate: true);
        $this->assertSame(['content' => 'JVBERi0xLjQK', 'validate' => true], $onlyValidate->toArray());

        $both = new \SignDocsBrasil\Api\Models\VerifyDocumentRequest(
            content: 'JVBERi0xLjQK',
            validate: true,
            checkRevocation: false,
        );
        $this->assertSame(
            ['content' => 'JVBERi0xLjQK', 'validate' => true, 'checkRevocation' => false],
            $both->toArray(),
        );

        $explicitFalse = new \SignDocsBrasil\Api\Models\VerifyDocumentRequest(content: 'JVBERi0xLjQK', validate: false);
        $this->assertSame(['content' => 'JVBERi0xLjQK', 'validate' => false], $explicitFalse->toArray());

        $roundTrip = \SignDocsBrasil\Api\Models\VerifyDocumentRequest::fromArray($both->toArray());
        $this->assertTrue($roundTrip->validate);
        $this->assertFalse($roundTrip->checkRevocation);
    }

    public function testVerificationVerifyDocumentWithValidation(): void
    {
        $sample = json_decode(
            '{"signed":true,"signatureCount":1,"signatures":[{"method":"pkcs7_signature","type":"pkcs7","subFilter":"adbe.pkcs7.detached","confidence":1,"validation":{"status":"VALID","reasons":[],"integrity":"VALID","certificateChain":"ICP_BRASIL","certificateValidAtSigningTime":true,"revocation":"GOOD","signingTime":"2026-10-05T20:20:19.000Z","coversWholeDocument":false,"hasTimestamp":true}}],"validation":{"status":"VALID","reasons":[],"validSignatures":1,"invalidSignatures":0,"indeterminateSignatures":0,"modifiedAfterLastSignature":false,"revocationChecked":true},"checkedAt":"2026-11-27T22:10:00.000Z"}',
            true,
        );

        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('requestWithIdempotency')
            ->with('POST', '/v1/verify/document', ['content' => 'JVBERi0xLjQK', 'validate' => true, 'checkRevocation' => true])
            ->willReturn($sample);

        $verification = new \SignDocsBrasil\Api\Resources\VerificationResource($http);
        $response = $verification->verifyDocument(
            new \SignDocsBrasil\Api\Models\VerifyDocumentRequest(
                content: 'JVBERi0xLjQK',
                validate: true,
                checkRevocation: true,
            ),
        );

        $this->assertSame('2026-11-27T22:10:00.000Z', $response->checkedAt);

        $sig = $response->signatures[0]->validation;
        $this->assertInstanceOf(\SignDocsBrasil\Api\Models\SignatureValidation::class, $sig);
        $this->assertSame('VALID', $sig->status);
        $this->assertSame([], $sig->reasons);
        $this->assertSame('VALID', $sig->integrity);
        $this->assertSame('ICP_BRASIL', $sig->certificateChain);
        $this->assertTrue($sig->certificateValidAtSigningTime);
        $this->assertSame('GOOD', $sig->revocation);
        $this->assertNull($sig->revokedAt);
        $this->assertSame('2026-10-05T20:20:19.000Z', $sig->signingTime);
        $this->assertFalse($sig->coversWholeDocument);
        $this->assertTrue($sig->hasTimestamp);

        $doc = $response->validation;
        $this->assertInstanceOf(\SignDocsBrasil\Api\Models\DocumentValidation::class, $doc);
        $this->assertSame('VALID', $doc->status);
        $this->assertSame([], $doc->reasons);
        $this->assertSame(1, $doc->validSignatures);
        $this->assertSame(0, $doc->invalidSignatures);
        $this->assertSame(0, $doc->indeterminateSignatures);
        $this->assertFalse($doc->modifiedAfterLastSignature);
        $this->assertTrue($doc->revocationChecked);

        // Round-trips back to the wire shape.
        $this->assertEquals($sample, $response->toArray());
    }

    public function testSignatureValidationRevokedAndUnknownValues(): void
    {
        $sig = \SignDocsBrasil\Api\Models\SignatureValidation::fromArray([
            'status' => 'INVALID',
            'reasons' => ['CERTIFICATE_REVOKED', 'SOME_FUTURE_REASON'],
            'integrity' => 'VALID',
            'certificateChain' => 'SOME_FUTURE_CHAIN_STATE',
            'certificateValidAtSigningTime' => null,
            'revocation' => 'REVOKED',
            'revokedAt' => '2026-01-01T00:00:00.000Z',
            'signingTime' => null,
            'coversWholeDocument' => true,
            'hasTimestamp' => false,
        ]);

        $this->assertSame('INVALID', $sig->status);
        $this->assertSame(['CERTIFICATE_REVOKED', 'SOME_FUTURE_REASON'], $sig->reasons);
        $this->assertSame('SOME_FUTURE_CHAIN_STATE', $sig->certificateChain);
        $this->assertNull($sig->certificateValidAtSigningTime);
        $this->assertNull($sig->signingTime);
        $this->assertSame('2026-01-01T00:00:00.000Z', $sig->revokedAt);
        $this->assertSame('2026-01-01T00:00:00.000Z', $sig->toArray()['revokedAt']);
    }

    public function testVerifyDocumentResponseWithoutValidationIsUnchanged(): void
    {
        $legacy = [
            'signed' => true,
            'signatureCount' => 1,
            'signatures' => [
                [
                    'method' => 'byte_range_scan',
                    'type' => 'pkcs7',
                    'confidence' => 1.0,
                    'subFilter' => 'adbe.pkcs7.detached',
                    'filter' => 'Adobe.PPKLite',
                ],
            ],
            'checkedAt' => '2024-11-15T00:00:00.000Z',
        ];

        $response = \SignDocsBrasil\Api\Models\VerifyDocumentResponse::fromArray($legacy);

        $this->assertNull($response->validation);
        $this->assertNull($response->signatures[0]->validation);
        $this->assertSame($legacy, $response->toArray());
    }

    public function testDocumentGroupsCombinedStamp(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('POST', '/v1/document-groups/grp_1/combined-stamp')
            ->willReturn([
                'groupId' => 'grp_1',
                'signerCount' => 2,
                'downloadUrl' => 'https://example.com/stamp.pdf',
                'expiresIn' => 3600,
            ]);

        $groups = new \SignDocsBrasil\Api\Resources\DocumentGroupsResource($http);
        $groups->combinedStamp('grp_1');
    }

    // ── Error path tests ────────────────────────────────────────────

    public function testTransactionsCreate400ThrowsBadRequest(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('requestWithIdempotency')
            ->willThrowException(new BadRequestException(new ProblemDetail(
                type: 'https://api.signdocs.com.br/errors/bad-request',
                title: 'Bad Request',
                status: 400,
                detail: 'Invalid policy profile',
            )));

        $resource = new \SignDocsBrasil\Api\Resources\TransactionsResource($http);

        $this->expectException(BadRequestException::class);
        $resource->create(new CreateTransactionRequest(
            purpose: 'DOCUMENT_SIGNATURE',
            policy: new Policy(profile: 'INVALID'),
            signer: new Signer(name: 'Test', userExternalId: 'ext_1'),
        ));
    }

    public function testTransactionsGet404ThrowsNotFound(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('GET', '/v1/transactions/tx-missing')
            ->willThrowException(new NotFoundException(new ProblemDetail(
                type: 'https://api.signdocs.com.br/errors/not-found',
                title: 'Not Found',
                status: 404,
                detail: 'Transaction tx-missing not found',
            )));

        $resource = new \SignDocsBrasil\Api\Resources\TransactionsResource($http);

        $this->expectException(NotFoundException::class);
        $resource->get('tx-missing');
    }

    public function testTransactionsCreate409ThrowsConflict(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('requestWithIdempotency')
            ->willThrowException(new ConflictException(new ProblemDetail(
                type: 'https://api.signdocs.com.br/errors/conflict',
                title: 'Conflict',
                status: 409,
                detail: 'Transaction already finalized',
            )));

        $resource = new \SignDocsBrasil\Api\Resources\TransactionsResource($http);

        $this->expectException(ConflictException::class);
        $resource->create(new CreateTransactionRequest(
            purpose: 'DOCUMENT_SIGNATURE',
            policy: new Policy(profile: 'CLICK_ONLY'),
            signer: new Signer(name: 'Test', userExternalId: 'ext_1'),
        ));
    }

    public function testDocumentsUpload422ThrowsUnprocessableEntity(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('POST', '/v1/transactions/tx_1/document', $this->anything())
            ->willThrowException(new UnprocessableEntityException(new ProblemDetail(
                type: 'https://api.signdocs.com.br/errors/unprocessable-entity',
                title: 'Unprocessable Entity',
                status: 422,
                detail: 'Document content is not valid base64',
            )));

        $resource = new \SignDocsBrasil\Api\Resources\DocumentsResource($http);

        $this->expectException(UnprocessableEntityException::class);
        $resource->upload('tx_1', new UploadDocumentRequest(content: 'invalid-base64!!!'));
    }

    public function testWebhooksRegister400ThrowsBadRequest(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('POST', '/v1/webhooks', $this->anything())
            ->willThrowException(new BadRequestException(new ProblemDetail(
                type: 'https://api.signdocs.com.br/errors/bad-request',
                title: 'Bad Request',
                status: 400,
                detail: 'Invalid webhook URL',
            )));

        $resource = new \SignDocsBrasil\Api\Resources\WebhooksResource($http);

        $this->expectException(BadRequestException::class);
        $resource->register(new RegisterWebhookRequest(url: 'not-a-url', events: ['TRANSACTION.COMPLETED']));
    }

    public function testDocumentsConfirm(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with(
                'POST',
                '/v1/transactions/tx_1/document/confirm',
                ['uploadToken' => 'tok_abc123def456'],
            )
            ->willReturn([
                'transactionId' => 'tx_1',
                'status' => 'DOCUMENT_UPLOADED',
                'documentHash' => 'sha256-abc',
            ]);

        $resource = new \SignDocsBrasil\Api\Resources\DocumentsResource($http);
        $result = $resource->confirm('tx_1', new ConfirmDocumentRequest(
            uploadToken: 'tok_abc123def456',
        ));

        $this->assertSame('DOCUMENT_UPLOADED', $result->status);
    }

    // ── Pagination edge cases ───────────────────────────────────────

    public function testTransactionsListEmptyFirstPage(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('GET', '/v1/transactions', null, $this->anything())
            ->willReturn([
                'transactions' => [],
                'count' => 0,
            ]);

        $resource = new \SignDocsBrasil\Api\Resources\TransactionsResource($http);
        $result = $resource->list();

        $this->assertSame([], $result->transactions);
        $this->assertSame(0, $result->count);
        $this->assertNull($result->nextToken);
    }

    public function testTransactionsListSinglePageNoNextToken(): void
    {
        $http = $this->mockHttp();
        $http->expects($this->once())
            ->method('request')
            ->with('GET', '/v1/transactions', null, $this->anything())
            ->willReturn([
                'transactions' => [
                    $this->mockTransaction(['transactionId' => 'tx_a']),
                    $this->mockTransaction(['transactionId' => 'tx_b']),
                ],
                'count' => 2,
            ]);

        $resource = new \SignDocsBrasil\Api\Resources\TransactionsResource($http);
        $result = $resource->list();

        $this->assertCount(2, $result->transactions);
        $this->assertSame(2, $result->count);
        $this->assertNull($result->nextToken);
        $this->assertSame('tx_a', $result->transactions[0]->transactionId);
        $this->assertSame('tx_b', $result->transactions[1]->transactionId);
    }
}
