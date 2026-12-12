<?php
/**
 * Data Validation and Sanitization Utilities
 */

class Validator
{
    public static function required(mixed $value): bool
    {
        if (is_null($value)) return false;
        if (is_string($value) && trim($value) === '') return false;
        if (is_array($value) && empty($value)) return false;
        return true;
    }

    public static function email(string $email): bool
    {
        return (bool)filter_var(trim($email), FILTER_VALIDATE_EMAIL);
    }

    public static function phone(string $phone): bool
    {
        $clean = preg_replace('/[^\d+]/', '', $phone);
        return strlen($clean) >= 7 && strlen($clean) <= 20;
    }

    public static function positiveNumber(mixed $value, bool $allowZero = false): bool
    {
        $num = filter_var($value, FILTER_VALIDATE_FLOAT);
        if ($num === false) return false;
        return $allowZero ? ($num >= 0) : ($num > 0);
    }

    public static function date(string $date, string $format = 'Y-m-d'): bool
    {
        $d = DateTime::createFromFormat($format, trim($date));
        return $d && $d->format($format) === trim($date);
    }

    public static function inArray(mixed $value, array $allowed): bool
    {
        return in_array($value, $allowed, true);
    }

    public static function length(string $value, int $min, int $max): bool
    {
        $len = mb_strlen(trim($value));
        return $len >= $min && $len <= $max;
    }

    public static function sanitizeText(?string $input): string
    {
        return trim(strip_tags((string)($input ?? '')));
    }
}
