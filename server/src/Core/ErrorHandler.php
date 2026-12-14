<?php
declare(strict_types=1);
namespace NexSports\Core;

final class ErrorHandler
{
    public static function register(): void
    {
        set_exception_handler(static function (\Throwable $e): void {
            if ($e instanceof ProviderException) {
                Response::error('PROVIDER_UNAVAILABLE', $e->getMessage(), $e->status, ['provider' => $e->provider]);
                return;
            }
            error_log('[nex-sports] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            $debug = (getenv('APP_DEBUG') === 'true');
            Response::error('INTERNAL_ERROR', $debug ? $e->getMessage() : 'An internal error occurred.', 500);
        });
    }
}
