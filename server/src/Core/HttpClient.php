<?php
declare(strict_types=1);
namespace NexSports\Core;

final class ProviderException extends \RuntimeException
{
    public function __construct(string $message, public string $provider = '', public int $status = 503)
    {
        parent::__construct($message);
    }
}

final class HttpClient
{
    public function getJson(string $url, array $headers = [], string $provider = ''): mixed
    {
        $attempt = 0;
        $lastError = '';
        while ($attempt < 3) {
            $attempt++;
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTPHEADER => array_merge(['Accept: application/json', 'User-Agent: NexSportsAPI/1.0 (+https://nex-sports-api.vercel.app)'], $headers),
            ]);
            $body = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            if ($body !== false && $code >= 200 && $code < 300) {
                $decoded = json_decode((string)$body, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    return $decoded;
                }
                $lastError = 'invalid JSON from provider';
            } elseif ($code === 429) {
                throw new ProviderException('Provider rate limit reached. Please retry shortly.', $provider, 429);
            } else {
                $lastError = $err !== '' ? $err : "HTTP $code";
            }
            if ($attempt < 3) {
                usleep((int)(250000 * (2 ** ($attempt - 1)))); // exponential backoff
            }
        }
        throw new ProviderException("Provider request failed: $lastError", $provider, 503);
    }
}
