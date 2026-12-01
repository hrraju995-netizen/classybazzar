<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class OtpService
{
    /**
     * Generate and dispatch a 6-digit OTP via email or Bangladesh SMS gateway.
     *
     * @return array{channel: string, destination: string, expiresIn: int}
     */
    public function send(string $identifier, string $channel): array
    {
        $cleanIdentifier = $channel === 'email'
            ? mb_strtolower(trim($identifier))
            : $this->normalizePhone($identifier);

        // Prevent rapid-fire spam (cooldown: 30 seconds)
        $recent = DB::table('otp_codes')
            ->where('identifier', $cleanIdentifier)
            ->where('channel', $channel)
            ->where('created_at', '>=', now()->subSeconds(30))
            ->exists();

        if ($recent) {
            throw ValidationException::withMessages([
                'identifier' => 'Please wait 30 seconds before requesting another OTP code.',
            ]);
        }

        $code = (string) random_int(100000, 999999);
        $siteName = (string) Setting::get('site.name', 'Classy Bazar');

        if ($channel === 'email') {
            $this->sendEmailOtp($cleanIdentifier, $code, $siteName);
        } else {
            $this->sendSmsOtp($cleanIdentifier, $code, $siteName);
        }

        // Invalidate older unverified codes for this identifier
        DB::table('otp_codes')
            ->where('identifier', $cleanIdentifier)
            ->where('channel', $channel)
            ->whereNull('verified_at')
            ->delete();

        DB::table('otp_codes')->insert([
            'identifier' => $cleanIdentifier,
            'channel' => $channel,
            'code' => $code,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
            'verified_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'channel' => $channel,
            'destination' => $this->maskDestination($cleanIdentifier, $channel),
            'expiresIn' => 600,
        ];
    }

    /**
     * Verify a 6-digit OTP code for an email or phone number.
     */
    public function verify(string $identifier, string $channel, string $code): bool
    {
        $cleanIdentifier = $channel === 'email'
            ? mb_strtolower(trim($identifier))
            : $this->normalizePhone($identifier);
        $cleanCode = preg_replace('/\D/', '', strtr($code, [
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        ]));

        if (strlen((string) $cleanCode) !== 6) {
            return false;
        }

        $record = DB::table('otp_codes')
            ->where('identifier', $cleanIdentifier)
            ->where('channel', $channel)
            ->whereNull('verified_at')
            ->orderByDesc('id')
            ->first();

        if (! $record) {
            return false;
        }

        if (now()->greaterThan($record->expires_at) || (int) $record->attempts >= 5) {
            return false;
        }

        if (! hash_equals((string) $record->code, (string) $cleanCode)) {
            DB::table('otp_codes')
                ->where('id', $record->id)
                ->increment('attempts');

            return false;
        }

        DB::table('otp_codes')
            ->where('id', $record->id)
            ->update([
                'verified_at' => now(),
                'updated_at' => now(),
            ]);

        return true;
    }

    protected function sendEmailOtp(string $email, string $code, string $siteName): void
    {
        $subject = "{$code} is your {$siteName} verification code";
        $html = <<<HTML
        <div style="font-family: Inter, Arial, sans-serif; max-width: 520px; margin: 0 auto; padding: 24px; border: 1px solid #e5e7eb; border-radius: 12px; background: #ffffff;">
            <h2 style="margin: 0 0 8px; color: #111827; font-size: 20px;">Verify your account on {$siteName}</h2>
            <p style="margin: 0 0 18px; color: #4b5563; font-size: 14px; line-height: 1.5;">
                Use the following 6-digit One-Time Password (OTP) to complete your verification. This code expires in 10 minutes.
            </p>
            <div style="background: #fff7ed; border: 1px dashed #fb923c; border-radius: 10px; padding: 16px; text-align: center; margin-bottom: 18px;">
                <span style="font-size: 30px; font-weight: 800; letter-spacing: 6px; color: #ea580c;">{$code}</span>
            </div>
            <p style="margin: 0; color: #9ca3af; font-size: 12px;">
                If you did not request this verification code, you can safely ignore this email.
            </p>
        </div>
        HTML;

        try {
            Mail::html($html, function ($message) use ($email, $subject, $siteName) {
                $fromAddress = config('mail.from.address') ?: ('noreply@' . parse_url((string) config('app.url'), PHP_URL_HOST));
                $message->to($email)
                    ->from($fromAddress, $siteName)
                    ->subject($subject);
            });
        } catch (\Throwable $e) {
            // Fallback to native PHP mail() if Laravel mailer hits transport configuration issue on shared hosting
            $domain = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'classybazarbd.com';
            $headers = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: {$siteName} <noreply@{$domain}>\r\n";
            if (! @mail($email, $subject, $html, $headers)) {
                throw ValidationException::withMessages([
                    'identifier' => 'Unable to send verification email right now. Please check the email address or try again shortly.',
                ]);
            }
        }
    }

    protected function sendSmsOtp(string $phone, string $code, string $siteName): void
    {
        $provider = (string) Setting::get('auth.sms_provider', 'bulksmsbd');
        $apiKey = trim((string) Setting::get('auth.sms_api_key', ''));
        $senderId = trim((string) Setting::get('auth.sms_sender_id', ''));
        $customUrl = trim((string) Setting::get('auth.sms_custom_url', ''));

        $message = "Your {$siteName} OTP code is {$code}. Valid for 10 minutes.";
        $bdPhone = str_starts_with($phone, '88') ? $phone : '88' . $phone;

        if ($provider === 'custom') {
            if ($customUrl === '') {
                throw ValidationException::withMessages([
                    'phone' => 'SMS Gateway URL is not configured yet in Admin -> Auth, Google & OTP. Please sign up using Email OTP instead.',
                ]);
            }
            $url = str_replace(
                ['{phone}', '{number}', '{message}', '{otp}'],
                [urlencode($bdPhone), urlencode($phone), urlencode($message), urlencode($code)],
                $customUrl
            );
            $res = Http::timeout(15)->get($url);
            if ($res->failed()) {
                throw ValidationException::withMessages([
                    'phone' => 'SMS gateway failed to send OTP. Please try again or use Email signup.',
                ]);
            }

            return;
        }

        if ($apiKey === '') {
            throw ValidationException::withMessages([
                'phone' => 'Phone SMS OTP gateway API key is not set yet in Admin -> Auth, Google & OTP. Please sign up with Email OTP or configure your SMS API Key.',
            ]);
        }

        if ($provider === 'greenweb') {
            $res = Http::timeout(15)->asForm()->post('http://api.greenweb.com.bd/api.php', [
                'token' => $apiKey,
                'to' => $phone,
                'message' => $message,
            ]);
        } elseif ($provider === 'mimsms') {
            $res = Http::timeout(15)->get('https://esms.mimsms.com/smsapi', [
                'api_key' => $apiKey,
                'type' => 'text',
                'contacts' => $bdPhone,
                'senderid' => $senderId,
                'msg' => $message,
            ]);
        } else {
            // Default: BulkSMSBD (bulksmsbd.net)
            $res = Http::timeout(15)->get('http://bulksmsbd.net/api/smsapi', [
                'api_key' => $apiKey,
                'type' => 'text',
                'number' => $bdPhone,
                'senderid' => $senderId,
                'message' => $message,
            ]);
        }

        if ($res->failed()) {
            throw ValidationException::withMessages([
                'phone' => 'Could not deliver SMS OTP right now. Please verify your mobile number or use Email OTP.',
            ]);
        }
    }

    public function normalizePhone(string $value): string
    {
        $ascii = strtr($value, [
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        ]);
        $digits = preg_replace('/\D/', '', $ascii);

        return (string) preg_replace('/^88(?=01)/', '', (string) $digits);
    }

    protected function maskDestination(string $identifier, string $channel): string
    {
        if ($channel === 'email' && str_contains($identifier, '@')) {
            [$local, $domain] = explode('@', $identifier, 2);
            $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

            return $visible . '***@' . $domain;
        }

        return substr($identifier, 0, 3) . '*****' . substr($identifier, -3);
    }
}
