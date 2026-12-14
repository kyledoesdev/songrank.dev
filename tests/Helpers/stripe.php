<?php

use App\Actions\Billing\HandleStripeWebhook;
use App\Enums\Billing\ProLicenseSource;
use App\Models\ProLicense;
use App\Models\User;
use Laravel\Cashier\Events\WebhookReceived;
use Stripe\Exception\ApiConnectionException;
use Stripe\Invoice;
use Stripe\StripeClient;

/*
| Stripe stand-ins. Cashier resolves its client from the container, so a bound
| client reaches every call the app makes. Nothing in the suite talks to the
| real API: any service a test does not stand in for fails the way Stripe does
| when it cannot be reached.
*/

/**
 * Bind a Stripe client whose services are the given stand-ins.
 *
 * @param  array<string, object>  $services  keyed by service name: `checkout`, `customers`, `invoices`
 */
function fakeStripeServices(array $services = []): void
{
    $client = new class(['api_key' => 'sk_test_songrank'], $services) extends StripeClient
    {
        /**
         * @param  array<string, object>  $stubs
         */
        public function __construct(array $config, private array $stubs)
        {
            parent::__construct($config);
        }

        public function getService($name)
        {
            return $this->stubs[$name] ?? unreachableStripeService();
        }
    };

    /*
     * bind(), not instance(): Cashier::stripe() resolves the client with build
     * parameters, and the container skips shared instances when any are given.
     */
    app()->bind(StripeClient::class, fn () => $client);
}

/**
 * A service whose every call fails as if Stripe could not be reached.
 */
function unreachableStripeService(): object
{
    return new class
    {
        public function __get(string $name): static
        {
            return $this;
        }

        public function __call(string $method, array $arguments): never
        {
            throw ApiConnectionException::factory('Stripe cannot be reached from the test suite.');
        }
    };
}

/**
 * Let fulfilment read the invoice it is handed. Without this, the suite's
 * unreachable Stripe sends every fulfilment down the invoice-capture path's
 * failure branch.
 */
function fakeStripeInvoices(): void
{
    $invoices = new class
    {
        public function retrieve(string $id, array $params = [], $opts = null): Invoice
        {
            return Invoice::constructFrom([
                'id' => $id,
                'object' => 'invoice',
                'hosted_invoice_url' => "https://invoice.stripe.com/i/{$id}",
                'invoice_pdf' => "https://pay.stripe.com/invoice/{$id}/pdf",
            ]);
        }
    };

    fakeStripeServices(['invoices' => $invoices]);
}

function pendingLicense(): ProLicense
{
    return ProLicense::factory()
        ->pending()
        ->for(User::factory())
        ->create(['source' => ProLicenseSource::PURCHASE]);
}

/**
 * @param  array<string, mixed>  $object
 */
function handleStripeEvent(string $type, array $object): void
{
    app(HandleStripeWebhook::class)(new WebhookReceived([
        'id' => 'evt_test_'.uniqid(),
        'type' => $type,
        'data' => ['object' => $object],
    ]));
}

/**
 * The shape Stripe sends for a completed one-off Checkout Session.
 *
 * @return array<string, mixed>
 */
function completedSession(string $uuid, int $tax = 0, string $country = 'US'): array
{
    return [
        'id' => 'cs_test_songrank',
        'object' => 'checkout.session',
        'mode' => 'payment',
        'payment_status' => 'paid',
        'status' => 'complete',
        'client_reference_id' => $uuid,
        'metadata' => ['pro_license_uuid' => $uuid],
        'payment_intent' => 'pi_test_songrank',
        'invoice' => 'in_test_songrank',
        'customer' => 'cus_test_songrank',
        'currency' => 'usd',
        'amount_subtotal' => 1000 - $tax,
        'amount_total' => 1000,
        'total_details' => ['amount_tax' => $tax, 'amount_discount' => 0],
        'customer_details' => [
            'email' => 'buyer@example.com',
            'address' => ['country' => $country],
        ],
    ];
}
