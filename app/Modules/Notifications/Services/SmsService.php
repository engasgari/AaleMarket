<?php

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\Contracts\SmsDriverInterface;
use App\Modules\Notifications\Models\SmsLog;
use App\Modules\Notifications\Services\Sms\LogSmsDriver;
use App\Modules\Notifications\Services\Sms\MeliPayamakSmsDriver;
use App\Modules\Orders\Models\Order;
use Illuminate\Support\Facades\Log;
use Throwable;

class SmsService
{
    public function __construct(
        private readonly MeliPayamakService $meliPayamak,
    ) {}

    public function driver(?string $name = null): SmsDriverInterface
    {
        $driver = $name ?: config('aale.sms.driver', 'melipayamak');

        return match ($driver) {
            'melipayamak' => app(MeliPayamakSmsDriver::class),
            default => app(LogSmsDriver::class),
        };
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function send(string $mobile, string $message, array $meta = []): bool
    {
        $mobile = $this->normalizeMobile($mobile);
        $meta = array_merge($meta, [
            'message_preview' => mb_substr(trim($message), 0, 180),
        ]);

        try {
            if ($this->driver() instanceof MeliPayamakSmsDriver) {
                $result = $this->meliPayamak->sendText($mobile, $message);
                $this->logSms(
                    $mobile,
                    $result->simulated ? 'simulated' : ($result->success ? 'sent' : 'failed'),
                    array_merge($meta, [
                        'provider_message_id' => $result->providerMessageId,
                        'simulated' => $result->simulated,
                        'error' => $result->success ? null : $result->message,
                    ]),
                );

                return $result->success;
            }

            $ok = $this->driver()->send($mobile, $message, $meta);
            $this->logSms($mobile, $ok ? 'sent' : 'failed', $meta);

            return $ok;
        } catch (Throwable $e) {
            Log::error('SMS send exception', [
                'mobile' => $this->meliPayamak->maskMobile($mobile),
                'error' => $e->getMessage(),
            ]);
            $this->logSms($mobile, 'failed', array_merge($meta, ['error' => $e->getMessage()]));

            return false;
        }
    }

    public function sendOtp(string $mobile, string $otpCode): bool
    {
        $mobile = $this->normalizeMobile($mobile);

        try {
            $result = $this->meliPayamak->sendOtpPattern($mobile, $otpCode);

            $this->logSms($mobile, $result->simulated ? 'simulated' : ($result->success ? 'sent' : 'failed'), [
                'template' => 'otp',
                'provider_message_id' => $result->providerMessageId,
                'simulated' => $result->simulated,
                'error' => $result->success ? null : $result->message,
            ]);

            return $result->success;
        } catch (Throwable $e) {
            Log::error('OTP SMS exception', [
                'mobile' => $this->meliPayamak->maskMobile($mobile),
                'error' => $e->getMessage(),
            ]);
            $this->logSms($mobile, 'failed', [
                'template' => 'otp',
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Notify customer that the order was registered and is awaiting payment.
     * Prefers Melipayamak shared-service pattern (reaches blacklisted numbers like OTP).
     */
    public function sendOrderAwaitingPayment(Order $order): bool
    {
        $amount = number_format((int) $order->total_amount);

        return $this->sendOrderLifecycleSms(
            $order,
            template: 'order_awaiting_payment',
            patternName: 'order',
            tokens: [(string) $order->order_number, $amount],
            textFallback: fn (): string => "سفارش {$order->order_number} مبلغ {$amount}؛ در انتظار پرداخت.",
        );
    }

    /**
     * Notify customer that payment was confirmed.
     */
    public function sendOrderPaid(Order $order): bool
    {
        $amount = number_format((int) $order->total_amount);

        return $this->sendOrderLifecycleSms(
            $order,
            template: 'order_paid',
            patternName: 'order_paid',
            tokens: [(string) $order->order_number, $amount],
            textFallback: fn (): string => "پرداخت سفارش {$order->order_number} مبلغ {$amount} تایید شد.",
        );
    }

    /**
     * Notify customer that the order was shipped (includes post tracking / courier phone).
     *
     * Approved Melipayamak shipped patterns only expose {0} (provider rejects patterns
     * that end with a variable), so tracking/courier is packed into the first token.
     */
    public function sendOrderShipped(Order $order): bool
    {
        $order->loadMissing('shippingMethod');
        $dispatch = $order->shippingDispatchSmsToken();
        $token = (string) $order->order_number;
        if ($dispatch !== '' && $dispatch !== 'آله') {
            $token .= ' '.$dispatch;
        }

        return $this->sendOrderLifecycleSms(
            $order,
            template: 'order_shipped',
            patternName: 'order_shipped',
            tokens: [$token],
            textFallback: fn (): string => "سفارش {$token} ارسال شد. فروشگاه آله",
        );
    }

    /**
     * @param  list<string>  $tokens
     * @param  callable(): string  $textFallback
     */
    private function sendOrderLifecycleSms(
        Order $order,
        string $template,
        string $patternName,
        array $tokens,
        callable $textFallback,
    ): bool {
        $order->loadMissing(['address', 'user']);

        $mobile = $order->address?->recipient_mobile
            ?: $order->user?->mobile;

        if (! filled($mobile)) {
            Log::warning("Order {$template} SMS skipped: no mobile", [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
            ]);

            return false;
        }

        $mobile = $this->normalizeMobile((string) $mobile);
        $meta = [
            'template' => $template,
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'total_amount' => (int) $order->total_amount,
        ];

        $bodyId = $this->meliPayamak->namedPatternCode($patternName);
        if ($bodyId !== '') {
            try {
                $result = $this->meliPayamak->sendNamedOrderPattern($patternName, $mobile, $tokens);

                $this->logSms(
                    $mobile,
                    $result->success ? 'sent' : 'failed',
                    array_merge($meta, [
                        'channel' => 'pattern',
                        'body_id' => $bodyId,
                        'provider_message_id' => $result->providerMessageId,
                        'error' => $result->success ? null : $result->message,
                        'message_preview' => 'pattern:'.implode('/', $tokens),
                    ]),
                );

                return $result->success;
            } catch (Throwable $e) {
                Log::error("Order {$template} pattern SMS failed", [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
                $this->logSms($mobile, 'failed', array_merge($meta, [
                    'channel' => 'pattern',
                    'error' => $e->getMessage(),
                ]));

                return false;
            }
        }

        return $this->send($mobile, $textFallback(), $meta);
    }

    public function normalizeMobile(string $mobile): string
    {
        $mobile = preg_replace('/\D+/', '', $mobile) ?: '';

        if (str_starts_with($mobile, '98') && strlen($mobile) === 12) {
            $mobile = '0'.substr($mobile, 2);
        }

        if (str_starts_with($mobile, '9') && strlen($mobile) === 10) {
            $mobile = '0'.$mobile;
        }

        return $mobile;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function logSms(string $mobile, string $status, array $meta = []): void
    {
        try {
            SmsLog::query()->create([
                'mobile' => $mobile,
                'driver' => config('aale.sms.driver', 'melipayamak'),
                'template' => $meta['template'] ?? null,
                'status' => $status,
                'provider_message_id' => $meta['provider_message_id'] ?? null,
                'error_message' => $meta['error'] ?? null,
                'meta' => collect($meta)->except(['code', 'otp', 'password', 'token', 'api_key'])->all(),
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Logging must never break the main flow.
        }
    }
}
