<?php
declare(strict_types=1);

final class Config
{
    public static function baseUrl(): string
    {
        $configured = getenv('STUDIOFLOW_BASE_URL');
        return is_string($configured) && trim($configured) !== ''
            ? rtrim(trim($configured), '/')
            : 'http://localhost:8000';
    }
}
