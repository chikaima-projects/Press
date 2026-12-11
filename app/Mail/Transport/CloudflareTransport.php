<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;

/**
 * Sends mail through Cloudflare Email Sending's REST API (send_raw): the
 * full MIME message Symfony built, plus the envelope sender and recipients.
 * Sending only; Cloudflare Email Routing handles incoming mail separately.
 *
 * @see https://developers.cloudflare.com/api/resources/email_sending/methods/send_raw/
 */
final class CloudflareTransport extends AbstractTransport
{
    public const ENDPOINT = 'https://api.cloudflare.com/client/v4/accounts/%s/email/sending/send_raw';

    public function __construct(
        private readonly string $accountId,
        #[\SensitiveParameter]
        private readonly string $apiToken,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if ($this->accountId === '' || $this->apiToken === '') {
            throw new TransportException('Cloudflare email needs an account ID and an API token (Site Settings › Email Clients).');
        }

        $envelope = $message->getEnvelope();

        $response = Http::withToken($this->apiToken)
            ->acceptJson()
            ->timeout(20)
            ->post(sprintf(self::ENDPOINT, rawurlencode($this->accountId)), [
                'from' => $envelope->getSender()->getAddress(),
                'recipients' => array_map(fn (Address $address): string => $address->getAddress(), $envelope->getRecipients()),
                'mime_message' => $message->toString(),
            ]);

        if (! $response->successful() || $response->json('success') !== true) {
            $error = $response->json('errors.0.message') ?? $response->reason();

            throw new TransportException("Cloudflare could not send the email ({$response->status()}: {$error}).");
        }

        $messageId = $response->json('result.message_id');

        if (is_string($messageId) && $messageId !== '') {
            $message->setMessageId(trim($messageId, '<>'));
        }
    }

    public function __toString(): string
    {
        return 'cloudflare';
    }
}
