<?php
declare(strict_types=1);
namespace NexSports\Core;

final class Response
{
    public static function json(mixed $data, int $status = 200, array $meta = []): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => $status < 400,
            'data' => $data,
            'meta' => array_merge([
                'total' => is_array($data) ? count($data) : 1,
                'last_updated' => gmdate('c'),
                'source' => 'nex-sports-api',
            ], $meta),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public static function success(mixed $data, array $meta = [], int $status = 200): void
    {
        self::json($data, $status, $meta);
    }

    public static function error(string $code, string $message, int $status = 400, array $extra = []): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error' => array_merge(['code' => $code, 'message' => $message], $extra),
            'meta' => ['last_updated' => gmdate('c')],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public static function raw(string $body, string $contentType, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: ' . $contentType);
        echo $body;
    }
}
