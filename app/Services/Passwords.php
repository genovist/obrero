<?php

namespace App\Services;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Rules for usernames, passwords and recovery codes.
 * Passwords: at least 8 characters, no common ones, not the username. No other
 * rules (symbols, capitals), so they stay easy to remember and type on a cheap phone.
 */
class Passwords
{
    /** Common passwords, refused everywhere a password is chosen (lowercased, spaces removed). */
    public const COMMON = [
        '12345678', '123456789', '1234567890', '87654321', '11111111', '00000000', '12341234', '11223344',
        'password', 'password1', 'password123', 'passw0rd', 'qwertyuiop', 'qwerty123', 'abcd1234', 'abc12345',
        'iloveyou', 'iloveyou1', 'mahalkita', 'mahalko', 'iloveu123', 'princess', 'sunshine', 'welcome1',
        'obrero123', 'obrero1234', 'obreros123', 'obreros1234', 'victorias', 'victorias1', 'negros123', 'philippines', 'pilipinas',
        'jesus123', 'godisgood', 'letmein1', 'trabaho123', 'trabahador',
    ];

    /** Letters without look-alikes (no 0/O, 1/I/L), so a code can be read out by phone. */
    private const CODE_CHARS = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function usernameRules(?int $ignoreId = null): array
    {
        return [
            'required', 'string', 'min:3', 'max:20', 'regex:/^[a-z0-9._]+$/', 'not_regex:/^\d+$/',
            Rule::unique('users', 'username')->ignore($ignoreId),
        ];
    }

    public static function usernameMessages(): array
    {
        return [
            'username.regex' => 'Use only small letters, numbers, dots or underscores. No spaces.',
            'username.not_regex' => 'Add at least one letter, so it is not mixed up with a mobile number.',
            'username.unique' => 'Someone already uses that username. Try adding numbers, like juan.delacruz82.',
            'username.min' => 'Your username needs at least 3 characters.',
        ];
    }

    public static function normalizeUsername(?string $username): string
    {
        return mb_strtolower(trim((string) $username));
    }

    /** Laravel rules for a new password; the caller also checks isWeak(). */
    public static function rules(): array
    {
        return ['required', 'string', 'confirmed', 'max:72', Password::min(8)];
    }

    public static function messages(): array
    {
        return [
            'password.min' => 'Your password needs at least 8 characters.',
            'password.confirmed' => 'The two passwords are not the same.',
        ];
    }

    public static function isWeak(string $password, ?string $username = null): bool
    {
        $plain = mb_strtolower(preg_replace('/\s+/', '', $password));

        if (in_array($plain, self::COMMON, true) || count(array_unique(mb_str_split($plain))) < 3) {
            return true;
        }

        return $username !== null && $username !== '' && str_contains($plain, mb_strtolower($username));
    }

    /** A one-time recovery code like K7QX-M2PA-9RTD, shown once at sign-up. */
    public static function makeRecoveryCode(): string
    {
        return implode('-', array_map(fn () => self::randomChars(4), range(1, 3)));
    }

    /** Recovery codes are compared without dashes or spaces, in capitals. */
    public static function normalizeCode(?string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
    }

    /** A temporary password staff read out to the person, like obreros-K7QX-M2PA. */
    public static function makeTemporary(): string
    {
        return 'obreros-'.self::randomChars(4).'-'.self::randomChars(4);
    }

    private static function randomChars(int $length): string
    {
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= self::CODE_CHARS[random_int(0, strlen(self::CODE_CHARS) - 1)];
        }

        return $out;
    }
}
