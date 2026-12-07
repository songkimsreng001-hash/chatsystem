<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AllowedFrontendCallbackUrl implements ValidationRule
{
    public function __construct(private readonly string $expectedPath)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!self::isAllowed($value, [$this->expectedPath])) {
            $fail('The :attribute must be an approved frontend callback URL.');
        }
    }

    public static function isAllowed(mixed $url, array $allowedPaths): bool
    {
        if (!is_string($url)) {
            return false;
        }

        $frontend = parse_url(config('app.frontend_url'));
        $callback = parse_url($url);
        if (!is_array($frontend) || !is_array($callback)) {
            return false;
        }

        $frontendScheme = strtolower($frontend['scheme'] ?? '');
        $callbackScheme = strtolower($callback['scheme'] ?? '');
        $frontendHost = strtolower($frontend['host'] ?? '');
        $callbackHost = strtolower($callback['host'] ?? '');

        if (
            !in_array($frontendScheme, ['http', 'https'], true)
            || $callbackScheme !== $frontendScheme
            || $callbackHost === ''
            || $callbackHost !== $frontendHost
            || self::port($frontend) !== self::port($callback)
            || isset($callback['user'])
            || isset($callback['pass'])
            || isset($callback['query'])
            || isset($callback['fragment'])
        ) {
            return false;
        }

        $basePath = rtrim($frontend['path'] ?? '', '/');
        $callbackPath = rtrim($callback['path'] ?? '', '/');
        if ($basePath !== '') {
            if (!str_starts_with($callbackPath, $basePath . '/')) {
                return false;
            }

            $callbackPath = substr($callbackPath, strlen($basePath));
        }

        return in_array($callbackPath, $allowedPaths, true);
    }

    private static function port(array $url): int
    {
        if (isset($url['port'])) {
            return $url['port'];
        }

        return strtolower($url['scheme'] ?? '') === 'https' ? 443 : 80;
    }
}
