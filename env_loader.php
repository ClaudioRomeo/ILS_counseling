<?php
declare(strict_types=1);

/**
 * Lightweight .env loader to populate $_ENV and $_SERVER without external deps.
 * Supports simple KEY=VALUE pairs and continuation lines for values that wrap.
 */
function loadEnvironment(string $envPath): void
{
    if (!is_file($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        return;
    }

    $currentKey = null;
    $currentValue = '';

    foreach ($lines as $line) {
        $trimmed = trim($line);

        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        if (strpos($trimmed, '=') !== false) {
            if ($currentKey !== null) {
                persistEnvValue($currentKey, $currentValue);
            }

            [$key, $value] = explode('=', $trimmed, 2);
            $currentKey = trim($key);
            $currentValue = ltrim($value);
        } elseif ($currentKey !== null) {
            // Handle wrapped values across multiple lines (e.g. long API keys).
            $currentValue .= trim($trimmed);
        }
    }

    if ($currentKey !== null) {
        persistEnvValue($currentKey, $currentValue);
    }
}

function persistEnvValue(string $key, string $value): void
{
    $cleanValue = trim($value, " \t\n\r\0\x0B\"'");
    putenv("$key=$cleanValue");
    $_ENV[$key] = $cleanValue;
    $_SERVER[$key] = $cleanValue;
}
