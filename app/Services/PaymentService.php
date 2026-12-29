<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function createOrder(array $data): Payment
    {
        $key = (string) config('services.razorpay.key');
        $secret = (string) config('services.razorpay.secret');
        if ($key === '' || $secret === '') {
            throw ValidationException::withMessages([
                'payment' => 'Configure Razorpay test credentials before creating an order.',
            ]);
        }

        $amountPaise = (int) round((float) $data['amount'] * 100);
        $response = Http::withBasicAuth($key, $secret)
            ->acceptJson()
            ->timeout(15)
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => $amountPaise,
                'currency' => 'INR',
                'receipt' => 'hrpay-'.bin2hex(random_bytes(8)),
            ]);

        $orderId = $response->json('id');
        if ($response->failed() || !is_string($orderId) || $orderId === '') {
            Log::warning('Razorpay order creation failed', ['status' => $response->status()]);
            throw ValidationException::withMessages([
                'payment' => 'Razorpay could not create the order. Verify test credentials and try again.',
            ]);
        }

        return Payment::create([
            'amount' => $data['amount'],
            'note' => $data['note'],
            'order_id' => $orderId,
            'status' => 'created',
        ]);
    }

    public function verify(array $data): Payment
    {
        $payment = Payment::where('order_id', $data['razorpay_order_id'])->first();
        if (!$payment) {
            throw ValidationException::withMessages([
                'payment' => 'The payment order was not found.',
            ]);
        }

        if ($payment->status === 'paid') {
            if ($payment->payment_id !== $data['razorpay_payment_id']) {
                throw ValidationException::withMessages([
                    'payment' => 'This order is already associated with a different payment.',
                ]);
            }

            return $payment;
        }

        $secret = (string) config('services.razorpay.secret');
        $key = (string) config('services.razorpay.key');
        if ($key === '' || $secret === '') {
            throw ValidationException::withMessages([
                'payment' => 'Razorpay credentials are not configured.',
            ]);
        }

        $expected = hash_hmac(
            'sha256',
            $data['razorpay_order_id'].'|'.$data['razorpay_payment_id'],
            $secret
        );
        if (!hash_equals($expected, $data['razorpay_signature'])) {
            throw ValidationException::withMessages([
                'payment' => 'Razorpay signature verification failed.',
            ]);
        }

        $staleVerification = now()->subMinutes(5);
        $claimed = Payment::whereKey($payment->id)
            ->where(function ($query) use ($staleVerification) {
                $query->where('status', 'created')
                    ->orWhere(function ($query) use ($staleVerification) {
                        $query->where('status', 'verifying')
                            ->where('updated_at', '<=', $staleVerification);
                    });
            })
            ->update(['status' => 'verifying', 'updated_at' => now()]);
        if ($claimed !== 1) {
            $payment->refresh();
            if ($payment->status === 'paid' && $payment->payment_id === $data['razorpay_payment_id']) {
                return $payment;
            }

            throw ValidationException::withMessages([
                'payment' => 'This payment order is already being verified or is no longer payable.',
            ]);
        }

        $verified = false;
        try {
            $paymentResponse = Http::withBasicAuth($key, $secret)
                ->acceptJson()
                ->timeout(15)
                ->get('https://api.razorpay.com/v1/payments/'.rawurlencode($data['razorpay_payment_id']));

            if ($paymentResponse->failed()
                || $paymentResponse->json('order_id') !== $payment->order_id
                || (int) $paymentResponse->json('amount') !== (int) round((float) $payment->amount * 100)
                || $paymentResponse->json('currency') !== 'INR'
                || !in_array($paymentResponse->json('status'), ['authorized', 'captured'], true)) {
                Log::warning('Razorpay payment could not be verified against provider', [
                    'status' => $paymentResponse->status(),
                ]);
                throw ValidationException::withMessages([
                    'payment' => 'Razorpay could not confirm this payment. The order remains unpaid.',
                ]);
            }

            if ($paymentResponse->json('status') === 'authorized') {
                $captureResponse = Http::withBasicAuth($key, $secret)
                    ->acceptJson()
                    ->timeout(15)
                    ->post('https://api.razorpay.com/v1/payments/'.rawurlencode($data['razorpay_payment_id']).'/capture', [
                        'amount' => (int) round((float) $payment->amount * 100),
                        'currency' => 'INR',
                    ]);

                if ($captureResponse->failed() || $captureResponse->json('status') !== 'captured') {
                    Log::warning('Razorpay payment capture failed', ['status' => $captureResponse->status()]);
                    throw ValidationException::withMessages([
                        'payment' => 'Razorpay could not capture this payment. The order remains unpaid.',
                    ]);
                }
            }

            $updated = Payment::whereKey($payment->id)
                ->where('status', 'verifying')
                ->update([
                    'status' => 'paid',
                    'payment_id' => $data['razorpay_payment_id'],
                ]);
            if ($updated !== 1) {
                throw ValidationException::withMessages([
                    'payment' => 'Payment verification state changed unexpectedly. Check the order status before retrying.',
                ]);
            }

            $verified = true;
            return $payment->refresh();
        } finally {
            if (!$verified) {
                Payment::whereKey($payment->id)
                    ->where('status', 'verifying')
                    ->update(['status' => 'created']);
            }
        }
    }
}
