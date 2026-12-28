<?php

namespace Hgabka\SettingsBundle\Api;

use Hgabka\NodeBundle\Api\OpenApi\OpenApiProviderInterface;

/**
 * The endpoints of the settings bundle in the OpenAPI description of the node bundle.
 */
final readonly class SettingApiDescription implements OpenApiProviderInterface
{
    private const array STRING = ['type' => 'string'];

    private const array INTEGER = ['type' => 'integer'];

    private const array BOOLEAN = ['type' => 'boolean'];

    private const array NULLABLE_STRING = ['type' => ['string', 'null']];

    public function getOperations(): array
    {
        return [
            'hgabka_settings_api_redirects' => $this->operation('Every redirect', 'RedirectList'),
            'hgabka_settings_api_resolve' => $this->operation('Where an address goes (404: no redirect)', 'RedirectTarget', [
                ['name' => 'path', 'required' => true, 'schema' => self::STRING],
                ['name' => 'host', 'schema' => self::STRING],
            ]),
            'hgabka_settings_api_settings' => $this->operation('The public settings', 'Settings', [['name' => 'locale', 'schema' => self::STRING]]),
        ];
    }

    public function getSchemas(): array
    {
        return [
            'RedirectList' => $this->object(['redirects' => $this->listOf($this->object(['origin' => self::STRING, 'target' => self::NULLABLE_STRING, 'permanent' => self::BOOLEAN, 'domain' => self::NULLABLE_STRING]))]),
            'RedirectTarget' => $this->object(['path' => self::STRING, 'target' => self::STRING, 'permanent' => self::BOOLEAN, 'status' => self::INTEGER]),
            'Settings' => $this->object(['locale' => self::STRING, 'settings' => ['type' => 'object', 'description' => 'name => value']]),
        ];
    }

    /**
     * @param list<array<string, mixed>> $parameters
     *
     * @return array<string, mixed>
     */
    private function operation(string $summary, string $schema, array $parameters = []): array
    {
        return [
            'summary' => $summary,
            'tags' => ['settings'],
            'parameters' => $parameters,
            'responses' => ['200' => ['description' => 'OK', 'content' => ['application/json' => ['schema' => $this->ref($schema)]]]],
        ];
    }

    /**
     * @param array<string, mixed> $properties
     * @param list<string>         $optional
     *
     * @return array<string, mixed>
     */
    private function object(array $properties, array $optional = []): array
    {
        return ['type' => 'object', 'required' => array_values(array_diff(array_keys($properties), $optional)), 'properties' => $properties];
    }

    /**
     * @param array<string, mixed> $items
     *
     * @return array<string, mixed>
     */
    private function listOf(array $items): array
    {
        return ['type' => 'array', 'items' => $items];
    }

    /**
     * @return array{'$ref': string}
     */
    private function ref(string $schema): array
    {
        return ['$ref' => '#/components/schemas/' . $schema];
    }
}
