<?php

// the interface of the node bundle, which is not a dependency of this bundle: for the tests and the static analysis

namespace Hgabka\NodeBundle\Api\OpenApi;

interface OpenApiProviderInterface
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public function getOperations(): array;

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getSchemas(): array;
}
