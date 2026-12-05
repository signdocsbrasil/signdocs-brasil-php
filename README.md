# signdocs-brasil-php

SDK oficial em PHP para a API SignDocs Brasil: assinatura eletrônica e digital de documentos com ICP-Brasil, certificado digital, biometria, OTP e trilha de evidências.

Official PHP SDK for the SignDocs Brasil e-signature API.

## Requisitos

- PHP 8.1+
- Dependências: `guzzlehttp/guzzle`, `firebase/php-jwt`

## Instalação

```bash
composer require signdocs-brasil/signdocs-brasil-php
```

## Início Rápido

```php
use SignDocsBrasil\Api\SignDocsBrasilClient;
use SignDocsBrasil\Api\Config;
use SignDocsBrasil\Api\Models\CreateTransactionRequest;
use SignDocsBrasil\Api\Models\Policy;
use SignDocsBrasil\Api\Models\Signer;

$client = new SignDocsBrasilClient(new Config(
    clientId: 'seu_client_id',
    clientSecret: 'seu_client_secret',
));

$tx = $client->transactions->create(new CreateTransactionRequest(
    purpose: 'DOCUMENT_SIGNATURE',
    policy: new Policy(profile: 'CLICK_ONLY'),
    signer: new Signer(
        name: 'João Silva',
        email: 'joao@example.com',
        userExternalId: 'user-001',
    ),
    document: ['content' => $pdfBase64, 'filename' => 'contrato.pdf'],
));

echo $tx->transactionId . ' ' . $tx->status;
```

### Private Key JWT (ES256)

```php
$client = new SignDocsBrasilClient(new Config(
    clientId: 'seu_client_id',
    privateKey: file_get_contents('./private-key.pem'),
    kid: 'seu-key-id',
));
```

## Recursos Disponíveis

| Recurso | Métodos |
|---------|---------|
| `$client->transactions` | `create`, `list`, `get`, `cancel`, `finalize`, `listAutoPaginate` |
| `$client->documents` | `upload`, `presign`, `confirm`, `download` |
| `$client->steps` | `list`, `start`, `complete` |
| `$client->signing` | `prepare`, `complete` |
| `$client->evidence` | `get` |
| `$client->verification` | `verify`, `downloads` |
| `$client->users` | `enroll` |
| `$client->webhooks` | `register`, `list`, `delete`, `test` |
| `$client->signingSessions` | `create`, `getStatus`, `cancel`, `link`, `resendInvite`, `list`, `waitForCompletion` |
| `$client->envelopes` | `create`, `get`, `addSession`, `combinedStamp` |
| `$client->documentGroups` | `combinedStamp` |
| `$client->health` | `check`, `history` |

## Envelopes (Múltiplos Signatários)

```php
use SignDocsBrasil\Api\Models\AddEnvelopeSessionRequest;
use SignDocsBrasil\Api\Models\CreateEnvelopeRequest;
use SignDocsBrasil\Api\Models\Owner;
use SignDocsBrasil\Api\Models\Policy;
use SignDocsBrasil\Api\Models\Signer;

$envelope = $client->envelopes->create(new CreateEnvelopeRequest(
    signingMode: 'SEQUENTIAL',
    totalSigners: 2,
    document: ['content' => base64_encode(file_get_contents('contrato.pdf')), 'filename' => 'contrato.pdf'],
    // Com owner, cada signatário recebe o convite por e-mail (se o e-mail dele for diferente do seu).
    owner: new Owner(email: 'voce@suaempresa.com.br', name: 'Sua Empresa'),
));

$joao = $client->envelopes->addSession($envelope->envelopeId, new AddEnvelopeSessionRequest(
    signer: new Signer(name: 'João Silva', userExternalId: 'cliente-123', email: 'joao@example.com', cpf: '12345678909'),
    policy: new Policy(profile: 'CLICK_ONLY'),
    signerIndex: 1,
));

$maria = $client->envelopes->addSession($envelope->envelopeId, new AddEnvelopeSessionRequest(
    signer: new Signer(name: 'Maria Santos', userExternalId: 'cliente-456', email: 'maria@example.com', cpf: '98765432100'),
    policy: new Policy(profile: 'CLICK_ONLY'),
    signerIndex: 2,
));

// Em SEQUENTIAL, o convite da Maria só sai depois que o João assinar.
var_dump($joao->inviteSent, $maria->inviteSent);
```

`$session->url` e `$session->clientSecret` dão acesso à assinatura daquele signatário: entregue-os
só a ele e não grave em logs.

Em tenants com confidencialidade entre signatários habilitada, nenhum signatário vê os demais e
omitir o campo equivale a ligá-la; para desligar num envelope, passe
`signerConfidentiality: false` no `CreateEnvelopeRequest`. Sem a habilitação, `true` devolve 403.

## Canais de entrega

A SignDocs entrega o link por e-mail, WhatsApp ou Telegram — escolha por signatário em `deliverVia`. WhatsApp e Telegram são habilitados sob demanda; fale com o time comercial. WhatsApp exige `signer.phone` em E.164; Telegram exige `signer.cpf` e só alcança quem já registrou o CPF no bot da SignDocs. O OTP pode ir por `email`, `sms`, `whatsapp` ou `telegram` (`otpChannel`), independentemente do canal do link. Cada envio por WhatsApp ou Telegram consome a cota de mensagens do tenant; esgotada, a API responde 429.

```php
use SignDocsBrasil\Api\Models\CreateSigningSessionRequest;

$session = $client->signingSessions->create(new CreateSigningSessionRequest(
    purpose: 'DOCUMENT_SIGNATURE',
    policy: new Policy(profile: 'CLICK_ONLY'),
    signer: new Signer(
        name: 'João Silva',
        userExternalId: 'user-001',
        phone: '+5511999998888',
        cpf: '12345678901',
    ),
    document: ['content' => $pdfBase64, 'filename' => 'contrato.pdf'],
    deliverVia: ['whatsapp'],
));

var_dump($session->whatsappInviteSent); // true quando a Meta aceitou a mensagem
```

## Configuração Avançada

### Guzzle Client customizado

Injete um `GuzzleHttp\Client` customizado (ex: para proxying, middleware ou métricas). Desde a
2.4.1 ele também faz a requisição de token (`/oauth2/token`), então proxy e TLS valem para tudo:

```php
use GuzzleHttp\Client as GuzzleClient;

$guzzle = new GuzzleClient(['proxy' => 'http://proxy:8080']);

$client = new SignDocsBrasilClient(new Config(
    clientId: 'seu_client_id',
    clientSecret: 'seu_client_secret',
    guzzle: $guzzle,
));
```

### Escopos concedidos

A API concede só os escopos que a credencial tem, que podem ser menos do que os pedidos:

```php
$client->grantedScopes(); // ['transactions:read', 'transactions:write'] ou null se não informado
```

### Logging

O SDK aceita qualquer logger PSR-3 (`Psr\Log\LoggerInterface`). São logados apenas: método HTTP, path, status code e duração. Headers de autorização, corpos de request/response e tokens nunca são logados.

```php
use Monolog\Logger;
use Monolog\Handler\StreamHandler;

$logger = new Logger('signdocs');
$logger->pushHandler(new StreamHandler('php://stdout'));

$client = new SignDocsBrasilClient(new Config(
    clientId: 'seu_client_id',
    clientSecret: 'seu_client_secret',
    logger: $logger,
));
```

### Timeout por requisição

Todas as operações aceitam `$timeout` (em segundos) como parâmetro opcional, que sobrescreve o timeout padrão do client:

```php
$tx = $client->transactions->get('tx_123', timeout: 5);
```

## Documentação

Para guias completos de integração com exemplos passo-a-passo de todos os fluxos de assinatura, veja a [documentação completa da API](https://docs.signdocs.com.br).
