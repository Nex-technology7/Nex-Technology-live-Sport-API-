<?php
declare(strict_types=1);
namespace NexSports\Core;

final class OpenApiGenerator
{
    public function __construct(private array $endpoints, private string $baseUrl) {}

    public function document(): array
    {
        $paths = [];
        foreach ($this->endpoints as $e) {
            if (!($e['enabled'] ?? true)) { continue; }
            $path = str_replace('/api', '', (string)$e['endpoint']);
            $method = strtolower((string)$e['method']);
            $params = [];
            if (preg_match_all('/\{([a-zA-Z_]+)\}/', $path, $m)) {
                foreach ($m[1] as $name) {
                    $params[] = ['name' => $name, 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']];
                }
            }
            foreach (($e['parameters'] ?? []) as $name => $desc) {
                $params[] = ['name' => $name, 'in' => 'query', 'required' => false, 'description' => $desc, 'schema' => ['type' => 'string']];
            }
            $paths[$path][$method] = [
                'summary' => $e['name'],
                'description' => $e['description'] ?? '',
                'tags' => [$e['category']],
                'parameters' => $params,
                'responses' => [
                    '200' => ['description' => 'Success', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Envelope']]]],
                    '400' => ['description' => 'Invalid parameters'],
                    '404' => ['description' => 'Resource not found'],
                    '503' => ['description' => 'Provider or data unavailable'],
                ],
                'x-availability' => $e['availability'] ?? 'provider-dependent',
                'x-auth-required' => (bool)($e['auth'] ?? false),
            ];
        }
        ksort($paths);
        return [
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'Nex Sports API',
                'version' => '1.0.0',
                'description' => 'Free, open multi-sport data API by Nex Technology. Public sports endpoints require no API key and no registration. Data comes from real providers (TheSportsDB, OpenF1, Jolpica F1, NHL, MLB, optional API-Football) and is normalized into one consistent format.',
                'contact' => ['name' => 'Nex Technology'],
            ],
            'servers' => [['url' => $this->baseUrl . '/api']],
            'paths' => $paths,
            'components' => ['schemas' => ['Envelope' => [
                'type' => 'object',
                'properties' => [
                    'success' => ['type' => 'boolean'],
                    'data' => ['type' => 'array', 'items' => ['type' => 'object']],
                    'meta' => ['type' => 'object'],
                ],
            ]]],
        ];
    }

    public function yaml(): string
    {
        // Dependency-free YAML rendering of the generated document (JSON is valid YAML 1.2 subset via flow style is avoided; emit block YAML for top levels).
        $doc = $this->document();
        $out = "openapi: {$doc['openapi']}\ninfo:\n  title: {$doc['info']['title']}\n  version: {$doc['info']['version']}\nservers:\n  - url: {$doc['servers'][0]['url']}\npaths:\n";
        foreach ($doc['paths'] as $path => $methods) {
            $out .= "  $path:\n";
            foreach ($methods as $method => $op) {
                $out .= "    $method:\n      summary: " . json_encode($op['summary']) . "\n      tags: [" . implode(', ', $op['tags']) . "]\n";
            }
        }
        return $out;
    }
}
