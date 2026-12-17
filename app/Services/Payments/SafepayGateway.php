<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentGatewayException;
use Safepay\Checkout;

class SafepayGateway implements PaymentGateway
{
    public function __construct(
        private readonly SafepayClient $client
    ) {
    }

    /**
     * Create a hosted payment checkout session.
     */
    public function createCheckout(array $paymentData): array
    {
        $this->validatePaymentData($paymentData);

        $environment = config('services.safepay.environment');

        $expectedHost = match ($environment) {
            'sandbox' => 'sandbox.api.getsafepay.com',
            'production' => 'getsafepay.com',
            default => throw new PaymentGatewayException(
                'Invalid Safepay environment.'
            ),
        };

        $returnUrl = $paymentData['return_url'];
        $cancelUrl = $paymentData['cancel_url'];

        // Generate temporary authentication credentials.
        $passport = $this->client->createPassportToken();

        // Initialize the provider payment session.
        $tracker = $this->client->createTracker(
            $paymentData['amount_minor'],
            $paymentData['currency'],
            $paymentData['reference']
        );

        $providerReference = $tracker['token'];

        // Construct the hosted checkout URL.
        $checkoutUrl = Checkout::constructURL([
            'environment' => $environment,
            'tracker' => $providerReference,
            'tbt' => $passport,
            'source' => 'custom',
            'redirect_url' => $returnUrl,
            'cancel_url' => $cancelUrl,
        ]);

        // Ensure the customer is redirected only to Safepay.
        if (
            ! is_string($checkoutUrl) ||
            parse_url($checkoutUrl, PHP_URL_SCHEME) !== 'https' ||
            parse_url($checkoutUrl, PHP_URL_HOST) !== $expectedHost ||
            parse_url($checkoutUrl, PHP_URL_PATH) !== '/embedded'
        ) {
            throw new PaymentGatewayException(
                'Safepay generated an invalid checkout URL.'
            );
        }

        // Return a provider-independent checkout result.
        return [
            'gateway' => 'safepay',
            'reference' => $paymentData['reference'],
            'provider_reference' => $providerReference,
            'checkout_url' => $checkoutUrl,
            'amount_minor' => $paymentData['amount_minor'],
            'currency' => $paymentData['currency'],
            'status' => 'pending',
        ];
    }

    /**
     * Retrieve and verify the provider payment status.
     *
     * Expected payment information must originate from
     * trusted server-side payment records.
     */
    public function verifyPayment(array $paymentData): array
    {
        $reference = $paymentData['reference'] ?? null;
        $providerReference = $paymentData['provider_reference'] ?? null;
        $amount = $paymentData['amount_minor'] ?? null;
        $currency = $paymentData['currency'] ?? null;

        if (
            ! is_string($reference) ||
            trim($reference) === '' ||
            strlen($reference) > 100
        ) {
            throw new PaymentGatewayException(
                'A valid payment reference is required.'
            );
        }

        if (
            ! is_string($providerReference) ||
            ! preg_match('/^track_[a-zA-Z0-9-]+$/D', $providerReference)
        ) {
            throw new PaymentGatewayException(
                'A valid provider payment reference is required.'
            );
        }

        if (! is_int($amount) || $amount <= 0) {
            throw new PaymentGatewayException(
                'Payment amount must be a positive integer in minor units.'
            );
        }

        if (
            ! is_string($currency) ||
            ! in_array(
                $currency,
                config('payments.gateways.safepay.currencies', []),
                true
            )
        ) {
            throw new PaymentGatewayException(
                'The payment currency is not supported by Safepay.'
            );
        }

        $response = $this->client->fetchTracker($providerReference);

        $tracker = data_get($response, 'data.tracker');

        if (! is_array($tracker)) {
            throw new PaymentGatewayException(
                'Safepay returned an invalid payment verification response.'
            );
        }

        if (($tracker['token'] ?? null) !== $providerReference) {
            throw new PaymentGatewayException(
                'Safepay payment reference does not match.'
            );
        }

        if (
            ($tracker['environment'] ?? null) !==
            config('services.safepay.environment')
        ) {
            throw new PaymentGatewayException(
                'Safepay payment environment does not match.'
            );
        }

        if (($tracker['mode'] ?? null) !== 'payment') {
            throw new PaymentGatewayException(
                'Safepay tracker is not a regular payment.'
            );
        }

        $baseAmount = data_get(
            $tracker,
            'purchase_totals.base_amount.amount'
        );

        $baseCurrency = data_get(
            $tracker,
            'purchase_totals.base_amount.currency'
        );

        $quoteAmount = data_get(
            $tracker,
            'purchase_totals.quote_amount.amount'
        );

        $quoteCurrency = data_get(
            $tracker,
            'purchase_totals.quote_amount.currency'
        );

        if (
            $baseAmount !== $amount ||
            $quoteAmount !== $amount
        ) {
            throw new PaymentGatewayException(
                'Safepay payment amount does not match.'
            );
        }

        if (
            $baseCurrency !== $currency ||
            $quoteCurrency !== $currency
        ) {
            throw new PaymentGatewayException(
                'Safepay payment currency does not match.'
            );
        }

        $providerStatus = $tracker['state'] ?? null;

        if (
            ! is_string($providerStatus) ||
            trim($providerStatus) === ''
        ) {
            throw new PaymentGatewayException(
                'Safepay returned an invalid payment state.'
            );
        }

        $status = match ($providerStatus) {
            'TRACKER_STARTED' => 'pending',

            'TRACKER_AUTHORIZED',
            'TRACKER_ENROLLED' => 'processing',

            'TRACKER_ENDED' => 'completed_unconfirmed',

            'TRACKER_CANCELLED' => 'cancelled',

            'TRACKER_EXPIRED' => 'expired',

            'TRACKER_REFUNDED' => 'refunded',

            'TRACKER_PARTIAL_REFUND' => 'partially_refunded',

            'TRACKER_DISPUTED' => 'disputed',

            'TRACKER_VOIDED',
            'TRACKER_REVERSED' => 'reversed',

            default => 'unknown',
        };

        $paymentVerified = false;
        $financialDetails = null;

        if ($providerStatus === 'TRACKER_ENDED') {
            $financialDetails = $this->verifyCapturedPayment(
                reference: $reference,
                providerReference: $providerReference,
                amount: $amount,
                currency: $currency
            );

            $paymentVerified = true;
            $status = 'paid';
        }

        return [
            'gateway' => 'safepay',
            'reference' => $reference,
            'provider_reference' => $providerReference,
            'provider_status' => $providerStatus,
            'status' => $status,
            'amount_minor' => $baseAmount,
            'currency' => $baseCurrency,
            'environment' => $tracker['environment'],
            'payment_method' => $tracker['payment_method_kind'] ?? null,
            'details_verified' => true,
            'payment_verified' => $paymentVerified,
            'financial_details' => $financialDetails,
            'checked_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Refund a verified provider transaction.
     */
    public function refundPayment(array $refundData): array
    {
        throw new PaymentGatewayException(
            'Safepay refunds are not yet enabled.'
        );
    }

    /**
     * Independently confirm a captured Safepay payment.
     *
     * All expected values must originate from trusted
     * server-side payment records.
     */
    private function verifyCapturedPayment(
        string $reference,
        string $providerReference,
        int $amount,
        string $currency
    ): array {
        $report = $this->client->fetchPaymentReport(
            $providerReference
        );

        $data = $report['data'] ?? null;

        if (
            ($report['ok'] ?? null) !== true ||
            ! is_array($data)
        ) {
            throw new PaymentGatewayException(
                'Safepay returned an invalid financial report.'
            );
        }

        // Verify payment identity.
        if (($data['token'] ?? null) !== $providerReference) {
            throw new PaymentGatewayException(
                'Safepay financial report reference does not match.'
            );
        }

        if (
            ($data['environment'] ?? null) !==
            config('services.safepay.environment')
        ) {
            throw new PaymentGatewayException(
                'Safepay financial report environment does not match.'
            );
        }

        if (($data['mode'] ?? null) !== 'payment') {
            throw new PaymentGatewayException(
                'Safepay financial report mode is invalid.'
            );
        }

        if (($data['state'] ?? null) !== 'TRACKER_ENDED') {
            throw new PaymentGatewayException(
                'Safepay payment has not reached the required state.'
            );
        }

        // Verify merchant ownership.
        $merchantKey = config('services.safepay.api_key');

        if (
            ! is_string($merchantKey) ||
            trim($merchantKey) === '' ||
            data_get($data, 'client.api_key') !== $merchantKey
        ) {
            throw new PaymentGatewayException(
                'Safepay merchant identity does not match.'
            );
        }

        // Verify the original Domnex payment reference.
        if (
            data_get($data, 'metadata.order_id.value') !==
            $reference
        ) {
            throw new PaymentGatewayException(
                'Safepay internal payment reference does not match.'
            );
        }

        $charge = $data['charge'] ?? null;

        if (
            ! is_array($charge) ||
            ! is_string($charge['token'] ?? null) ||
            trim($charge['token']) === ''
        ) {
            throw new PaymentGatewayException(
                'Safepay charge information is missing.'
            );
        }

        if (($charge['tracker'] ?? null) !== $providerReference) {
            throw new PaymentGatewayException(
                'Safepay charge reference does not match.'
            );
        }

        $capture = $charge['capture'] ?? null;

        if (
            ! is_array($capture) ||
            ! is_string($capture['token'] ?? null) ||
            trim($capture['token']) === ''
        ) {
            throw new PaymentGatewayException(
                'Safepay payment capture is missing.'
            );
        }

        if (($capture['tracker'] ?? null) !== $providerReference) {
            throw new PaymentGatewayException(
                'Safepay capture reference does not match.'
            );
        }

        if (($capture['kind'] ?? null) !== 'PAYMENT') {
            throw new PaymentGatewayException(
                'Safepay capture type is invalid.'
            );
        }

        // Verify all relevant monetary values.
        $amountFields = [
            'purchase_totals.base_amount',
            'purchase_totals.quote_amount',
            'charge.amount',
            'charge.capture.totals',
            'charge.balance',
        ];

        foreach ($amountFields as $field) {
            $money = data_get($data, $field);

            if (
                ! is_array($money) ||
                ($money['amount'] ?? null) !== $amount ||
                ($money['currency'] ?? null) !== $currency
            ) {
                throw new PaymentGatewayException(
                    'Safepay financial amount or currency does not match.'
                );
            }
        }

        // Verify the successful payment attempt associated
        // with this specific capture.
        $captureAttempt = $capture['attempt'] ?? null;

        if (
            ! is_string($captureAttempt) ||
            trim($captureAttempt) === ''
        ) {
            throw new PaymentGatewayException(
                'Safepay capture attempt reference is missing.'
            );
        }

        $attempts = $data['attempts'] ?? null;

        if (! is_array($attempts)) {
            throw new PaymentGatewayException(
                'Safepay payment attempts are missing.'
            );
        }

        $successfulAttempt = collect($attempts)->contains(
            function ($attempt) use (
                $captureAttempt,
                $providerReference,
                $capture
            ) {
                return is_array($attempt) &&
                    ($attempt['token'] ?? null) === $captureAttempt &&
                    ($attempt['tracker'] ?? null) === $providerReference &&
                    ($attempt['is_success'] ?? null) === true &&
                    data_get($attempt, 'capture.token') ===
                        $capture['token'];
            }
        );

        if (! $successfulAttempt) {
            throw new PaymentGatewayException(
                'Safepay successful capture attempt could not be confirmed.'
            );
        }

        // Return only required financial information.
        return [
            'charge_reference' => $charge['token'],
            'capture_reference' => $capture['token'],

            'captured_amount_minor' =>
                $capture['totals']['amount'],

            'currency' =>
                $capture['totals']['currency'],

            'fee_amount_minor' =>
                data_get($charge, 'fees.amount'),

            'tax_amount_minor' =>
                data_get($charge, 'tax.amount'),

            'net_amount_minor' =>
                data_get($charge, 'net.amount'),

            'balance_amount_minor' =>
                data_get($charge, 'balance.amount'),
        ];
    }

    /**
     * Validate provider-independent payment information.
     */
    private function validatePaymentData(array $paymentData): void
    {
        $amount = $paymentData['amount_minor'] ?? null;

        if (! is_int($amount) || $amount <= 0) {
            throw new PaymentGatewayException(
                'Payment amount must be a positive integer in minor units.'
            );
        }

        $currency = $paymentData['currency'] ?? null;

        if (
            ! is_string($currency) ||
            ! in_array(
                $currency,
                config('payments.gateways.safepay.currencies', []),
                true
            )
        ) {
            throw new PaymentGatewayException(
                'The payment currency is not supported by Safepay.'
            );
        }

        $reference = $paymentData['reference'] ?? null;

        if (
            ! is_string($reference) ||
            trim($reference) === '' ||
            strlen($reference) > 100
        ) {
            throw new PaymentGatewayException(
                'A valid payment reference is required.'
            );
        }

        $this->validateReturnUrl(
            $paymentData['return_url'] ?? null
        );

        $this->validateReturnUrl(
            $paymentData['cancel_url'] ?? null
        );
    }

    /**
     * Reject invalid or external redirect destinations.
     */
    private function validateReturnUrl(mixed $url): void
    {
        if (
            ! is_string($url) ||
            ! filter_var($url, FILTER_VALIDATE_URL)
        ) {
            throw new PaymentGatewayException(
                'A valid payment return URL is required.'
            );
        }

        $appUrl = parse_url((string) config('app.url'));
        $returnUrl = parse_url($url);

        if (
            ! is_array($appUrl) ||
            ! is_array($returnUrl) ||
            isset($returnUrl['user']) ||
            isset($returnUrl['pass']) ||
            ($appUrl['host'] ?? null) !==
                ($returnUrl['host'] ?? null) ||
            ($appUrl['scheme'] ?? null) !==
                ($returnUrl['scheme'] ?? null) ||
            ($appUrl['port'] ?? null) !==
                ($returnUrl['port'] ?? null)
        ) {
            throw new PaymentGatewayException(
                'Payment return URL must belong to this application.'
            );
        }

        $localSandbox =
            app()->environment('local', 'testing') &&
            config('services.safepay.environment') === 'sandbox';

        $allowedSchemes = $localSandbox
            ? ['http', 'https']
            : ['https'];

        if (
            ! in_array(
                $returnUrl['scheme'] ?? null,
                $allowedSchemes,
                true
            )
        ) {
            throw new PaymentGatewayException(
                'Payment return URL uses an unsupported protocol.'
            );
        }
    }
}