<?php

namespace Tests\Feature\Payments;

use Stripe\HttpClient\ClientInterface;

/**
 * Stands in for Stripe's server, so that the tests also check what the shop sends.
 */
class FakeStripe implements ClientInterface
{
    /** @var list<array{string, string, array<string, mixed>, list<string>}> */
    public array $requests = [];

    public string $status = 'open';

    public bool $isDown = false;

    public bool $isRefunded = false;

    public function __construct(private readonly int $total) {}

    /**
     * @param  string  $method
     * @param  string  $absUrl
     * @param  array<int, string>  $headers
     * @param  array<string, mixed>  $params
     * @param  bool  $hasFile
     * @param  string  $apiMode
     * @param  int|null  $maxNetworkRetries
     * @return array{string, int, array<string, string>}
     */
    public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null): array
    {
        $path = (string) parse_url($absUrl, PHP_URL_PATH);
        $this->requests[] = [strtoupper($method), $path, $params, array_values($headers)];

        if ($this->isDown) {
            return ['{"error":{"message":"Down","type":"api_error"}}', 500, []];
        }

        if (str_ends_with($path, '/expire')) {
            if ($this->status !== 'open') {
                return ['{"error":{"message":"Not open","type":"invalid_request_error"}}', 400, []];
            }

            $this->status = 'expired';
        }

        if ($path === '/v1/refunds') {
            if ($this->isRefunded) {
                return ['{"error":{"message":"Refunded","type":"invalid_request_error","code":"charge_already_refunded"}}', 400, []];
            }

            $this->isRefunded = true;

            return ['{"id":"re_1","object":"refund","status":"succeeded"}', 200, []];
        }

        return [(string) json_encode($this->session()), 200, []];
    }

    /** @return array<string, mixed> */
    public function session(): array
    {
        return [
            'id' => 'cs_test_1',
            'object' => 'checkout.session',
            'status' => $this->status,
            'payment_status' => $this->status === 'complete' ? 'paid' : 'unpaid',
            'amount_total' => $this->total,
            'url' => $this->status === 'open' ? 'https://checkout.stripe.com/c/pay/cs_test_1' : null,
            'payment_intent' => $this->status === 'complete' ? 'pi_1' : null,
        ];
    }
}
