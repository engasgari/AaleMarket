<?php

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\DTOs\MeliPayamakSendResult;
use Illuminate\Support\Facades\Log;
use Melipayamak\MelipayamakApi;
use RuntimeException;
use Throwable;

class MeliPayamakService
{
    public function isEnabled(): bool
    {
        return (bool) config('services.melipayamak.enabled', false);
    }

    public function isPatternApproved(): bool
    {
        return (bool) config('services.melipayamak.pattern_approved', false);
    }

    public function isTestMode(): bool
    {
        return (bool) config('services.melipayamak.test_mode', true);
    }

    public function credentialsConfigured(): bool
    {
        return filled(config('services.melipayamak.username'))
            && filled(config('services.melipayamak.api_key'));
    }

    public function soapAvailable(): bool
    {
        return extension_loaded('soap');
    }

    public function patternVariableCount(): int
    {
        return max(1, (int) config('services.melipayamak.pattern_variable_count', 2));
    }

    public function bodyId(): string
    {
        return (string) config('services.melipayamak.pattern_code', '');
    }

    public function orderPatternCode(): string
    {
        return $this->namedPatternCode('order');
    }

    public function isOrderPatternConfigured(): bool
    {
        return $this->orderPatternCode() !== '';
    }

    /**
     * True when env forces approval, or Melipayamak reports BodyStatus=1 for the order pattern.
     */
    public function isOrderPatternReady(): bool
    {
        return $this->isNamedPatternReady('order');
    }

    /**
     * @param  'order'|'order_paid'|'order_shipped'  $name
     */
    public function namedPatternCode(string $name): string
    {
        $key = match ($name) {
            'order' => 'order_pattern_code',
            'order_paid' => 'order_paid_pattern_code',
            'order_shipped' => 'order_shipped_pattern_code',
            default => throw new RuntimeException('نام الگوی پیامک پشتیبانی نمی‌شود.'),
        };

        return trim((string) config('services.melipayamak.'.$key, ''));
    }

    /**
     * @param  'order'|'order_paid'|'order_shipped'  $name
     */
    public function isNamedPatternReady(string $name): bool
    {
        $bodyId = $this->namedPatternCode($name);
        if ($bodyId === '') {
            return false;
        }

        $approvedKey = match ($name) {
            'order' => 'order_pattern_approved',
            'order_paid' => 'order_paid_pattern_approved',
            'order_shipped' => 'order_shipped_pattern_approved',
        };

        if ((bool) config('services.melipayamak.'.$approvedKey, false)) {
            return true;
        }

        return $this->isBodyApproved($bodyId);
    }

    /**
     * Check Melipayamak shared-service body approval (BodyStatus=1).
     * Result is cached briefly to avoid hammering the provider on every order.
     */
    public function isBodyApproved(string $bodyId): bool
    {
        $bodyId = trim($bodyId);
        if ($bodyId === '') {
            return false;
        }

        $cacheKey = 'melipayamak.body_approved.'.$bodyId;
        $cached = cache()->get($cacheKey);
        if (is_bool($cached)) {
            return $cached;
        }

        try {
            if (! $this->credentialsConfigured() || ! class_exists(MelipayamakApi::class)) {
                return false;
            }

            $username = (string) config('services.melipayamak.username');
            $apiKey = (string) config('services.melipayamak.api_key');
            $api = new MelipayamakApi($username, $apiKey);
            $raw = $api->sms()->getBodies('', '1');
            $decoded = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : null);
            $rows = is_array($decoded) ? ($decoded['Data'] ?? []) : [];
            $approved = false;

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $id = (string) ($row['BodyID'] ?? $row['bodyId'] ?? $row['BodyId'] ?? '');
                if ($id === $bodyId) {
                    $approved = (int) ($row['BodyStatus'] ?? 0) === 1;
                    break;
                }
            }

            cache()->put($cacheKey, $approved, now()->addMinutes($approved ? 60 : 5));

            return $approved;
        } catch (Throwable $e) {
            Log::warning('MeliPayamak body approval check failed', [
                'body_id' => $bodyId,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Build pattern token list for the configured variable count.
     *
     * @return list<string>
     */
    public function buildPatternTokens(string $otp): array
    {
        $count = $this->patternVariableCount();

        if ($count === 1) {
            return [$otp];
        }

        if ($count === 2) {
            return [
                $otp,
                (string) config('services.melipayamak.pattern_second_value', 'ورود امن'),
            ];
        }

        throw new RuntimeException('تعداد متغیرهای الگوی پیامک پشتیبانی نمی‌شود. فقط ۱ یا ۲ متغیر مجاز است.');
    }

    public function assertReadyToSend(bool $requireApproval = true): void
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('سرویس ملی‌پیامک غیرفعال است.');
        }

        if (! $this->credentialsConfigured()) {
            throw new RuntimeException('نام کاربری یا API Key ملی‌پیامک تنظیم نشده است.');
        }

        if ($this->bodyId() === '') {
            throw new RuntimeException('کد الگوی (Body ID) ملی‌پیامک تنظیم نشده است.');
        }

        if ($requireApproval && ! $this->isPatternApproved()) {
            throw new RuntimeException('الگوی پیامک هنوز تأیید نشده است. ارسال واقعی مسدود است.');
        }

        if ($this->patternVariableCount() > 1 && ! $this->soapAvailable()) {
            throw new RuntimeException('برای الگوی چندمتغیره، افزونه PHP SOAP باید فعال باشد.');
        }
    }

    /**
     * Send OTP via patterned SMS. Uses SOAP when multiple variables are configured.
     */
    public function sendOtpPattern(string $mobile, string $otp): MeliPayamakSendResult
    {
        $tokens = $this->buildPatternTokens($otp);

        if (count($tokens) !== $this->patternVariableCount()) {
            throw new RuntimeException('تعداد متغیرهای الگو با تنظیمات سازگار نیست.');
        }

        if (! $this->isPatternApproved()) {
            Log::info('MeliPayamak OTP blocked: pattern not approved', [
                'mobile' => $this->maskMobile($mobile),
                'body_id' => $this->bodyId(),
                'variable_count' => count($tokens),
            ]);

            if ($this->isTestMode()) {
                return new MeliPayamakSendResult(
                    success: true,
                    message: 'ارسال واقعی انجام نشد؛ الگو تأیید نشده است (حالت آزمایشی).',
                    providerResponse: null,
                    simulated: true,
                );
            }

            throw new RuntimeException('الگوی پیامک هنوز تأیید نشده است. ارسال واقعی مسدود است.');
        }

        $this->assertReadyToSend(requireApproval: true);

        try {
            $response = $this->dispatchPattern($mobile, $tokens);

            $success = $this->isSuccessfulProviderResponse($response);

            Log::info('MeliPayamak pattern send completed', [
                'mobile' => $this->maskMobile($mobile),
                'body_id' => $this->bodyId(),
                'success' => $success,
                'transport' => $this->patternVariableCount() > 1 ? 'soap' : 'rest',
            ]);

            return new MeliPayamakSendResult(
                success: $success,
                message: $success
                    ? 'پیامک با موفقیت به ارائه‌دهنده ارسال شد.'
                    : 'پاسخ ارائه‌دهنده ناموفق بود: '.(string) $response,
                providerResponse: $response,
                simulated: false,
                providerMessageId: is_scalar($response) ? (string) $response : null,
            );
        } catch (Throwable $e) {
            Log::error('MeliPayamak pattern send failed', [
                'mobile' => $this->maskMobile($mobile),
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException('ارسال پیامک از طریق ملی‌پیامک ناموفق بود.', 0, $e);
        }
    }

    /**
     * Send a shared-service (خدماتی) patterned SMS with an explicit body id.
     *
     * @param  list<string>  $tokens
     */
    public function sendSharedPattern(string $mobile, string $bodyId, array $tokens): MeliPayamakSendResult
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('سرویس ملی‌پیامک غیرفعال است.');
        }

        if (! $this->credentialsConfigured()) {
            throw new RuntimeException('نام کاربری یا API Key ملی‌پیامک تنظیم نشده است.');
        }

        $bodyId = trim($bodyId);
        if ($bodyId === '') {
            throw new RuntimeException('کد الگوی پیامک تنظیم نشده است.');
        }

        if ($tokens === []) {
            throw new RuntimeException('متغیرهای الگوی پیامک خالی است.');
        }

        try {
            $response = $this->dispatchPattern($mobile, $tokens, $bodyId);
            $success = $this->isSuccessfulProviderResponse($response);
            $errorHint = $success ? null : $this->describeProviderErrorCode($response);

            Log::info('MeliPayamak shared pattern send completed', [
                'mobile' => $this->maskMobile($mobile),
                'body_id' => $bodyId,
                'success' => $success,
                'provider_code' => is_scalar($response) ? (string) $response : null,
            ]);

            return new MeliPayamakSendResult(
                success: $success,
                message: $success
                    ? 'پیامک با موفقیت به ارائه‌دهنده ارسال شد.'
                    : ($errorHint ?: ('پاسخ ارائه‌دهنده ناموفق بود: '.(string) $response)),
                providerResponse: $response,
                simulated: false,
                providerMessageId: $success && is_scalar($response) ? (string) $response : null,
            );
        } catch (Throwable $e) {
            Log::error('MeliPayamak shared pattern send failed', [
                'mobile' => $this->maskMobile($mobile),
                'body_id' => $bodyId,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException('ارسال پیامک الگویی از طریق ملی‌پیامک ناموفق بود.', 0, $e);
        }
    }

    /**
     * Order awaiting-payment notification via shared-service pattern (works for blacklisted numbers).
     */
    public function sendOrderAwaitingPaymentPattern(string $mobile, string $orderNumber, string $amountLabel): MeliPayamakSendResult
    {
        return $this->sendNamedOrderPattern('order', $mobile, [$orderNumber, $amountLabel]);
    }

    public function sendOrderPaidPattern(string $mobile, string $orderNumber, string $amountLabel): MeliPayamakSendResult
    {
        return $this->sendNamedOrderPattern('order_paid', $mobile, [$orderNumber, $amountLabel]);
    }

    public function sendOrderShippedPattern(string $mobile, string $orderNumber, string $dispatchToken = 'آله'): MeliPayamakSendResult
    {
        $token = $orderNumber;
        if ($dispatchToken !== '' && $dispatchToken !== 'آله') {
            $token .= ' '.$dispatchToken;
        }

        return $this->sendNamedOrderPattern('order_shipped', $mobile, [$token]);
    }

    /**
     * @param  'order'|'order_paid'|'order_shipped'  $name
     * @param  list<string>  $tokens
     */
    public function sendNamedOrderPattern(string $name, string $mobile, array $tokens): MeliPayamakSendResult
    {
        $bodyId = $this->namedPatternCode($name);
        if ($bodyId === '') {
            throw new RuntimeException('الگوی پیامک «'.$name.'» تنظیم نشده است.');
        }

        if (! $this->isNamedPatternReady($name)) {
            Log::warning('MeliPayamak named pattern not approved yet', [
                'mobile' => $this->maskMobile($mobile),
                'pattern' => $name,
                'body_id' => $bodyId,
            ]);

            return new MeliPayamakSendResult(
                success: false,
                message: 'الگوی پیامک هنوز توسط ملی‌پیامک تأیید نشده است (کد '.$bodyId.').',
                providerResponse: null,
                simulated: false,
            );
        }

        return $this->sendSharedPattern($mobile, $bodyId, $tokens);
    }

    /**
     * @param  list<string>  $tokens
     */
    protected function dispatchPattern(string $mobile, array $tokens, ?string $bodyId = null): mixed
    {
        $username = (string) config('services.melipayamak.username');
        $apiKey = (string) config('services.melipayamak.api_key');
        $bodyId = trim((string) ($bodyId ?? $this->bodyId()));

        $api = new MelipayamakApi($username, $apiKey);

        // Multi-variable patterns require SOAP SendByBaseNumber (array $text).
        // REST BaseServiceNumber does not reliably accept PHP arrays.
        if (count($tokens) > 1) {
            if (! $this->soapAvailable()) {
                throw new RuntimeException('افزونه SOAP برای ارسال الگوی چندمتغیره لازم است.');
            }

            $sms = $api->sms('soap');

            return $sms->sendByBaseNumber($tokens, $mobile, $bodyId);
        }

        $driver = (string) config('services.melipayamak.driver', 'soap');
        $sms = $driver === 'rest' ? $api->sms() : $api->sms('soap');

        return $sms->sendByBaseNumber($tokens[0], $mobile, $bodyId);
    }

    public function fromNumber(): string
    {
        $configured = trim((string) config('services.melipayamak.from', config('aale.sms.melipayamak.from', '')));
        if ($configured !== '') {
            return $configured;
        }

        // Auto-discover the account's dedicated sender line when MELIPAYAMAK_FROM is empty.
        try {
            if (! $this->credentialsConfigured() || ! class_exists(MelipayamakApi::class)) {
                return '';
            }

            $cacheKey = 'melipayamak.default_from';
            $cached = cache()->get($cacheKey);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }

            $username = (string) config('services.melipayamak.username');
            $apiKey = (string) config('services.melipayamak.api_key');
            $api = new MelipayamakApi($username, $apiKey);
            $raw = $api->users()->getNumbers();
            $number = '';

            if (is_object($raw) && isset($raw->string)) {
                $number = is_array($raw->string) ? (string) ($raw->string[0] ?? '') : (string) $raw->string;
            } elseif (is_array($raw)) {
                $number = (string) ($raw['string'][0] ?? $raw['string'] ?? $raw[0] ?? '');
            } elseif (is_string($raw)) {
                $number = $raw;
            }

            $number = trim($number);
            if ($number !== '') {
                cache()->put($cacheKey, $number, now()->addDay());
            }

            return $number;
        } catch (Throwable $e) {
            Log::warning('MeliPayamak from-number discovery failed', [
                'error' => $e->getMessage(),
            ]);

            return '';
        }
    }

    /**
     * Send a free-text transactional SMS (requires a dedicated sender line).
     */
    public function sendText(string $mobile, string $message): MeliPayamakSendResult
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('سرویس ملی‌پیامک غیرفعال است.');
        }

        if (! $this->credentialsConfigured()) {
            throw new RuntimeException('نام کاربری یا API Key ملی‌پیامک تنظیم نشده است.');
        }

        $from = $this->fromNumber();
        $text = trim($message);

        if ($text === '') {
            throw new RuntimeException('متن پیامک خالی است.');
        }

        if ($from === '') {
            Log::warning('MeliPayamak text SMS simulated: MELIPAYAMAK_FROM is empty', [
                'mobile' => $this->maskMobile($mobile),
                'message_preview' => mb_substr($text, 0, 120),
            ]);

            // Do not block checkout/order flows when the dedicated line is not configured yet.
            return new MeliPayamakSendResult(
                success: true,
                message: 'ارسال واقعی انجام نشد؛ شماره خط فرستنده (MELIPAYAMAK_FROM) تنظیم نشده است.',
                providerResponse: null,
                simulated: true,
            );
        }

        try {
            $username = (string) config('services.melipayamak.username');
            $apiKey = (string) config('services.melipayamak.api_key');
            $driver = (string) config('services.melipayamak.driver', 'soap');

            $api = new MelipayamakApi($username, $apiKey);
            $sms = $driver === 'rest' ? $api->sms() : $api->sms('soap');
            $response = $sms->send($mobile, $from, $text);

            // REST returns JSON string with Value; SOAP may return scalar/recId.
            if (is_string($response)) {
                $decoded = json_decode($response, true);
                if (is_array($decoded) && array_key_exists('Value', $decoded)) {
                    $response = $decoded['Value'];
                }
            }

            $success = $this->isSuccessfulProviderResponse($response);
            $errorHint = $success ? null : $this->describeProviderErrorCode($response);

            Log::info('MeliPayamak text SMS completed', [
                'mobile' => $this->maskMobile($mobile),
                'success' => $success,
                'from' => $from,
                'provider_code' => is_scalar($response) ? (string) $response : null,
            ]);

            return new MeliPayamakSendResult(
                success: $success,
                message: $success
                    ? 'پیامک با موفقیت به ارائه‌دهنده ارسال شد.'
                    : ($errorHint ?: ('پاسخ ارائه‌دهنده ناموفق بود: '.(string) $response)),
                providerResponse: $response,
                simulated: false,
                providerMessageId: $success && is_scalar($response) ? (string) $response : null,
            );
        } catch (Throwable $e) {
            Log::error('MeliPayamak text SMS failed', [
                'mobile' => $this->maskMobile($mobile),
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException('ارسال پیامک متنی از طریق ملی‌پیامک ناموفق بود.', 0, $e);
        }
    }

    public function diagnose(): array
    {
        return [
            'enabled' => $this->isEnabled(),
            'credentials_configured' => $this->credentialsConfigured(),
            'from' => $this->fromNumber() !== '' ? $this->fromNumber() : null,
            'pattern_code' => $this->bodyId() !== '' ? $this->bodyId() : null,
            'pattern_approved' => $this->isPatternApproved(),
            'pattern_variable_count' => $this->patternVariableCount(),
            'pattern_second_value_set' => filled(config('services.melipayamak.pattern_second_value')),
            'driver' => config('services.melipayamak.driver'),
            'test_mode' => $this->isTestMode(),
            'soap_loaded' => $this->soapAvailable(),
            'sdk_installed' => class_exists(MelipayamakApi::class),
        ];
    }

    public function maskMobile(string $mobile): string
    {
        if (strlen($mobile) < 7) {
            return '***';
        }

        return substr($mobile, 0, 4).'***'.substr($mobile, -2);
    }

    /**
     * Melipayamak success returns a long numeric recId (typically 10+ digits).
     * Small positive integers (0–20…) are documented provider error codes
     * (e.g. 11 = not sent / blacklisted) and must not be treated as success.
     */
    public function isSuccessfulProviderResponse(mixed $response): bool
    {
        if ($response === null || $response === false || $response === '') {
            return false;
        }

        if (is_bool($response)) {
            return false;
        }

        if (is_numeric($response) || (is_string($response) && preg_match('/^-?\d+(\.\d+)?$/', trim($response)) === 1)) {
            $trimmed = ltrim(trim((string) $response), '+');

            if ($trimmed === '' || str_starts_with($trimmed, '-')) {
                return false;
            }

            // Drop fractional part if any; recId is an integer string.
            $digits = explode('.', $trimmed, 2)[0];

            // Provider docs: successful send returns a recId of ~10+ digits.
            // Codes like 1, 2, 11 are short error/status codes.
            return strlen($digits) >= 10;
        }

        return false;
    }

    public function describeProviderErrorCode(mixed $response): ?string
    {
        if (! is_numeric($response) && ! (is_string($response) && preg_match('/^-?\d+$/', trim($response)) === 1)) {
            return null;
        }

        return match ((int) $response) {
            -5 => 'تعداد/ترتیب متغیرهای پترن با متن تأییدشده هم‌خوانی ندارد.',
            -4 => 'کد پترن معتبر نیست یا هنوز توسط ملی‌پیامک تأیید نشده است.',
            -1 => 'دسترسی وب‌سرویس خدماتی غیرفعال است.',
            0 => 'نام کاربری یا رمز عبور ملی‌پیامک اشتباه است.',
            2 => 'اعتبار پنل ملی‌پیامک کافی نیست.',
            3 => 'محدودیت ارسال روزانه ملی‌پیامک.',
            5 => 'شماره فرستنده (خط اختصاصی) معتبر نیست.',
            7 => 'متن پیامک حاوی کلمات فیلترشده است.',
            9 => 'ارسال از خطوط عمومی از طریق وب‌سرویس مجاز نیست.',
            10 => 'کاربر پنل ملی‌پیامک فعال نیست.',
            11 => 'پیامک ارسال نشد (معمولاً گیرنده در بلک‌لیست مخابرات است یا خط تبلیغاتی اجازه ارسال ندارد).',
            12 => 'مدارک پنل ملی‌پیامک کامل نیست.',
            14 => 'وجود لینک در متن پیامک برای این خط مجاز نیست.',
            default => null,
        };
    }
}
