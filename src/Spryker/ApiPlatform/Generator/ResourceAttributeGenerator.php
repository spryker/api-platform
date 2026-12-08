<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\ApiPlatform\Generator;

use ApiPlatform\Mcp\State\ToolProvider;
use ApiPlatform\Metadata\McpTool;
use Spryker\ApiPlatform\Schema\LinkSchemaKeys;
use Spryker\ApiPlatform\Schema\McpSchemaKeys;
use Spryker\ApiPlatform\Schema\McpToolDefinition;
use Spryker\ApiPlatform\Schema\McpToolSchemaResolver;
use Spryker\ApiPlatform\State\McpOperationToolProcessor;

/**
 * Generates the class-level #[ApiResource(...)] attribute for API Platform resource classes.
 *
 * Transforms resource-level schema configuration into ApiResource PHP attribute syntax,
 * including operations, provider/processor references, pagination, and descriptions.
 *
 * Input schema excerpt:
 * ```php
 * [
 *     'shortName' => 'customers',
 *     'operations' => [
 *         'Get' => ['validationGroups' => ['customers:read']],
 *         'Post' => ['validationGroups' => ['customers:create'], ...],
 *     ],
 *     'provider' => 'Spryker\Glue\Customer\Api\Storefront\Provider\CustomersStorefrontProvider',
 *     'processor' => 'Spryker\Glue\Customer\Api\Storefront\Processor\CustomersStorefrontProcessor',
 *     'description' => 'Customer profile management',
 *     'paginationItemsPerPage' => 10,
 * ]
 * ```
 *
 * Generated output:
 * ```php
 * #[ApiResource(
 *     operations: [
 *         new Get(),
 *         new Post(
 *             validationContext: ['groups' => ['customers:create']],
 *             openapi: new Operation(requestBody: new RequestBody(...))
 *         ),
 *     ],
 *     shortName: 'customers',
 *     provider: CustomersStorefrontProvider::class,
 *     processor: CustomersStorefrontProcessor::class,
 *     description: 'Customer profile management',
 *     paginationItemsPerPage: 10
 * )]
 * ```
 *
 * The `openapi` argument of every operation (tags, summary, parameters, responses, request body
 * examples for Post, Patch, Put) is delegated to {@see \Spryker\ApiPlatform\Generator\OpenApiOperationBuilder}.
 */
class ResourceAttributeGenerator
{
    protected const int OPERATION_PARAM_INDENT_LEVEL = 3;

    /**
     * @var array<string, string>
     */
    protected const array OPEN_API_MODEL_IMPORTS = [
        'new Operation(' => 'ApiPlatform\OpenApi\Model\Operation',
        'new Parameter(' => 'ApiPlatform\OpenApi\Model\Parameter',
        'new Example(' => 'ApiPlatform\OpenApi\Model\Example',
        'new Response(' => 'ApiPlatform\OpenApi\Model\Response',
        'new RequestBody(' => 'ApiPlatform\OpenApi\Model\RequestBody',
        'new MediaType(' => 'ApiPlatform\OpenApi\Model\MediaType',
        'new ArrayObject(' => 'ArrayObject',
    ];

    /**
     * @uses \Spryker\ApiPlatform\Contract\Coverage\SchemaTruthLoader::EXTRA_PROPERTY_DECLARED_RESPONSES
     */
    protected const string EXTRA_PROPERTY_DECLARED_RESPONSES = 'declaredResponses';

    /**
     * @uses \Spryker\ApiPlatform\Contract\Coverage\SchemaTruthLoader::EXTRA_PROPERTY_DECLARED_ERROR_CODES
     */
    protected const string EXTRA_PROPERTY_DECLARED_ERROR_CODES = 'declaredErrorCodes';

    /**
     * @uses \Spryker\ApiPlatform\Contract\Coverage\SchemaTruthLoader::EXTRA_PROPERTY_SHARED_ERROR_CODES
     */
    protected const string EXTRA_PROPERTY_SHARED_ERROR_CODES = 'sharedErrorCodes';

    /**
     * @uses \Spryker\ApiPlatform\Contract\Coverage\SchemaTruthLoader::EXTRA_PROPERTY_ERROR_MAPPINGS
     */
    protected const string EXTRA_PROPERTY_ERROR_MAPPINGS = 'errorMappings';

    protected const string SCHEMA_KEY_ERROR_MAPPINGS = 'errorMappings';

    /**
     * @uses \Spryker\ApiPlatform\Contract\Coverage\SchemaTruthLoader::EXTRA_PROPERTY_DECLARED_INCLUDES
     */
    protected const string EXTRA_PROPERTY_DECLARED_INCLUDES = 'declaredIncludes';

    protected const string SCHEMA_KEY_INCLUDES = 'includes';

    protected const string INCLUDE_KEY_RELATIONSHIP_NAME = 'relationshipName';

    /**
     * The operation types an include is demanded of when it names none: the reads.
     *
     * @var array<string>
     */
    protected const array DEFAULT_INCLUDED_ON_OPERATION_TYPES = ['Get', 'GetCollection'];

    /**
     * @uses \Spryker\ApiPlatform\Contract\Coverage\SchemaTruthLoader::EXTRA_PROPERTY_INTERNAL
     */
    protected const string EXTRA_PROPERTY_INTERNAL = 'internal';

    protected const string ANONYMOUS_CUSTOMER_SECURITY_SUFFIX = " or request.headers.has('X-Anonymous-Customer-Unique-Id')";

    public function __construct(
        protected OpenApiOperationBuilder $openApiOperationBuilder,
        protected DeclaredErrorCodeResolver $declaredErrorCodeResolver,
        protected McpToolSchemaResolver $mcpToolSchemaResolver,
    ) {
    }

    /**
     * @param array<string, mixed> $schema
     * @param array<string> $uses
     * @param array<string, string> $mcpToolInputClasses Keys are the MCP tool names.
     */
    public function generate(array $schema, array &$uses, array $mcpToolInputClasses = []): string
    {
        $operations = $schema['operations'] ?? [];
        $operationsParts = [];

        foreach ($operations as $type => $operation) {
            if (is_array($operation)) {
                $operationsParts[] = $this->generateOperationAttribute($schema, $type, $operation);
            }
        }

        $attributeParts = [];

        if ($operationsParts !== []) {
            $indent2 = $this->indent(2);
            $operationsContent = $indent2 . implode(",\n" . $indent2, $operationsParts);
            $attributeParts[] = sprintf("operations: [\n%s,\n%s]", $operationsContent, $this->indent(1));
        } elseif (array_key_exists('operations', $schema)) {
            $attributeParts[] = 'operations: []';
        }

        if (isset($schema['shortName']) && $schema['shortName'] !== '') {
            $attributeParts[] = sprintf("shortName: '%s'", $schema['shortName']);
        }

        if (isset($schema[SchemaKey::PROVIDER]) && $schema[SchemaKey::PROVIDER] !== '') {
            $providerShortName = $this->extractShortClassName($schema[SchemaKey::PROVIDER]);
            $attributeParts[] = sprintf('provider: %s::class', $providerShortName);
        }

        if (isset($schema[SchemaKey::PROCESSOR]) && $schema[SchemaKey::PROCESSOR] !== '') {
            $processorShortName = $this->extractShortClassName($schema[SchemaKey::PROCESSOR]);
            $attributeParts[] = sprintf('processor: %s::class', $processorShortName);
        }

        if (isset($schema['description']) && $schema['description'] !== '') {
            $description = addslashes($schema['description']);
            $attributeParts[] = sprintf("description: '%s'", $description);
        }

        if (isset($schema['paginationItemsPerPage'])) {
            $attributeParts[] = sprintf('paginationItemsPerPage: %d', $schema['paginationItemsPerPage']);
        }

        if (isset($schema['paginationEnabled'])) {
            $attributeParts[] = sprintf('paginationEnabled: %s', $schema['paginationEnabled'] ? 'true' : 'false');
        }

        if (isset($schema['paginationMaximumItemsPerPage'])) {
            $attributeParts[] = sprintf('paginationMaximumItemsPerPage: %d', $schema['paginationMaximumItemsPerPage']);
        }

        if (isset($schema['paginationClientEnabled'])) {
            $attributeParts[] = sprintf('paginationClientEnabled: %s', $schema['paginationClientEnabled'] ? 'true' : 'false');
        }

        if (isset($schema['paginationClientItemsPerPage'])) {
            $attributeParts[] = sprintf('paginationClientItemsPerPage: %s', $schema['paginationClientItemsPerPage'] ? 'true' : 'false');
        }

        if (isset($schema['security']) && is_string($schema['security'])) {
            $securityExpression = $schema['security'];

            if (!empty($schema['securityAnonymousAuthRequired'])) {
                $securityExpression .= static::ANONYMOUS_CUSTOMER_SECURITY_SUFFIX;
            }

            $escapedSecurity = str_replace("'", "\\'", $securityExpression);
            $attributeParts[] = sprintf("security: '%s'", $escapedSecurity);
        }

        if (isset($schema['securityMessage']) && is_string($schema['securityMessage'])) {
            $escapedSecurityMessage = str_replace("'", "\\'", $schema['securityMessage']);
            $attributeParts[] = sprintf("securityMessage: '%s'", $escapedSecurityMessage);
        }

        if (isset($schema['securityPostDenormalize']) && is_string($schema['securityPostDenormalize'])) {
            $escapedSecurityPostDenormalize = str_replace("'", "\\'", $schema['securityPostDenormalize']);
            $attributeParts[] = sprintf("securityPostDenormalize: '%s'", $escapedSecurityPostDenormalize);
        }

        if (isset($schema['securityPostDenormalizeMessage']) && is_string($schema['securityPostDenormalizeMessage'])) {
            $escapedSecurityPostDenormalizeMessage = str_replace("'", "\\'", $schema['securityPostDenormalizeMessage']);
            $attributeParts[] = sprintf("securityPostDenormalizeMessage: '%s'", $escapedSecurityPostDenormalizeMessage);
        }

        if (isset($schema['securityPostValidation']) && is_string($schema['securityPostValidation'])) {
            $escapedSecurityPostValidation = str_replace("'", "\\'", $schema['securityPostValidation']);
            $attributeParts[] = sprintf("securityPostValidation: '%s'", $escapedSecurityPostValidation);
        }

        if (isset($schema['securityPostValidationMessage']) && is_string($schema['securityPostValidationMessage'])) {
            $escapedSecurityPostValidationMessage = str_replace("'", "\\'", $schema['securityPostValidationMessage']);
            $attributeParts[] = sprintf("securityPostValidationMessage: '%s'", $escapedSecurityPostValidationMessage);
        }

        $extraProperties = [];

        if (isset($schema['securityCode']) && is_string($schema['securityCode'])) {
            $extraProperties['securityCode'] = $schema['securityCode'];
        }

        if (isset($schema['securityGetStatusCode']) && is_numeric($schema['securityGetStatusCode'])) {
            $extraProperties['securityGetStatusCode'] = (int)$schema['securityGetStatusCode'];
        }

        if (!empty($schema['securityBearerAuthRequired'])) {
            $extraProperties['securityBearerAuthRequired'] = true;
        }

        if (!empty($schema['securityAnonymousAuthRequired'])) {
            $extraProperties['securityAnonymousAuthRequired'] = true;
        }

        if (isset($schema['resourceAttributesClassName']) && is_string($schema['resourceAttributesClassName'])) {
            $extraProperties['resourceAttributesClassName'] = $schema['resourceAttributesClassName'];
        }

        if (isset($schema['includedSortPriority']) && is_numeric($schema['includedSortPriority'])) {
            $extraProperties['includedSortPriority'] = (int)$schema['includedSortPriority'];
        }

        if (isset($schema[LinkSchemaKeys::LINKS]) && is_array($schema[LinkSchemaKeys::LINKS]) && $schema[LinkSchemaKeys::LINKS] !== []) {
            $extraProperties[LinkSchemaKeys::LINKS] = $schema[LinkSchemaKeys::LINKS];
        }

        // The Zed error mappings the resource answers, which the contract coverage holds against
        // the codes its operations declare.
        if (isset($schema[static::SCHEMA_KEY_ERROR_MAPPINGS]) && is_array($schema[static::SCHEMA_KEY_ERROR_MAPPINGS]) && $schema[static::SCHEMA_KEY_ERROR_MAPPINGS] !== []) {
            $extraProperties[static::EXTRA_PROPERTY_ERROR_MAPPINGS] = array_values($schema[static::SCHEMA_KEY_ERROR_MAPPINGS]);
        }

        $declaredIncludes = $this->collectDeclaredIncludes($schema);
        if ($declaredIncludes !== []) {
            $extraProperties[static::EXTRA_PROPERTY_DECLARED_INCLUDES] = $declaredIncludes;
        }

        if ($extraProperties !== []) {
            $attributeParts[] = sprintf('extraProperties: %s', $this->formatArrayParameter($extraProperties));
        }

        if (isset($schema[SchemaKey::OPEN_API_CONTEXT]) && $schema[SchemaKey::OPEN_API_CONTEXT] !== []) {
            $attributeParts[] = sprintf('openapiContext: %s', $this->formatArrayParameter($schema[SchemaKey::OPEN_API_CONTEXT]));
        }

        $mcpTools = $this->mcpToolSchemaResolver->resolveTools($schema);

        if ($mcpTools !== []) {
            $attributeParts[] = $this->generateMcpParameter($schema, $mcpTools, $mcpToolInputClasses, $uses);
        }

        $this->addOperationUseStatements($operations, $uses, implode("\n", $operationsParts));

        if ($attributeParts === []) {
            return '#[ApiResource]';
        }

        $indent1 = $this->indent(1);
        $content = $indent1 . implode(",\n" . $indent1, $attributeParts);

        return sprintf("#[ApiResource(\n%s,\n)]", $content);
    }

    /**
     * Each declared include, mapped to the operation types of the resource it is demanded of: its
     * `includedOn`, or else every read the resource declares. The contract coverage reads it back,
     * because the relationships themselves never reach the generated class.
     *
     * @param array<string, mixed> $schema
     *
     * @return array<string, array<string>>
     */
    protected function collectDeclaredIncludes(array $schema): array
    {
        $includes = $schema[static::SCHEMA_KEY_INCLUDES] ?? null;
        if (!is_array($includes) || $includes === []) {
            return [];
        }

        $operationTypes = [];
        foreach ((array)($schema['operations'] ?? []) as $key => $operation) {
            $operationTypes[] = (string)(is_array($operation) ? ($operation['type'] ?? $key) : $key);
        }
        $readTypes = array_values(array_intersect(static::DEFAULT_INCLUDED_ON_OPERATION_TYPES, $operationTypes));

        $declaredIncludes = [];
        foreach ($includes as $include) {
            $relationshipName = is_array($include) ? ($include[static::INCLUDE_KEY_RELATIONSHIP_NAME] ?? null) : null;
            if (!is_string($relationshipName)) {
                continue;
            }

            $includedOn = $include[SchemaKey::INCLUDED_ON] ?? null;
            $declaredIncludes[$relationshipName] = is_array($includedOn)
                ? array_values(array_map('strval', $includedOn))
                : $readTypes;
        }

        return $declaredIncludes;
    }

    /**
     * @param array<string, mixed> $schema
     * @param array<string, \Spryker\ApiPlatform\Schema\McpToolDefinition> $mcpTools
     * @param array<string, string> $mcpToolInputClasses
     * @param array<string> $uses
     */
    protected function generateMcpParameter(array $schema, array $mcpTools, array $mcpToolInputClasses, array &$uses): string
    {
        $parts = [];

        foreach ($mcpTools as $toolName => $mcpToolDefinition) {
            $parameters = $this->buildMcpToolParameters($schema, $mcpToolDefinition, $mcpToolInputClasses, $uses);

            $parameterIndent = $this->indent(3);
            $parts[] = sprintf(
                "'%s' => new McpTool(\n%s,\n%s)",
                $this->escapeSingleQuoted((string)$toolName),
                $parameterIndent . implode(",\n" . $parameterIndent, $parameters),
                $this->indent(2),
            );
        }

        $uses[] = McpTool::class;
        $uses[] = ToolProvider::class;
        $uses[] = McpOperationToolProcessor::class;
        $itemIndent = $this->indent(2);

        return sprintf("mcp: [\n%s,\n%s]", $itemIndent . implode(",\n" . $itemIndent, $parts), $this->indent(1));
    }

    /**
     * @param array<string, mixed> $schema
     * @param array<string, string> $mcpToolInputClasses
     * @param array<string> $uses
     *
     * @return array<string>
     */
    protected function buildMcpToolParameters(array $schema, McpToolDefinition $mcpToolDefinition, array $mcpToolInputClasses, array &$uses): array
    {
        $toolName = $mcpToolDefinition->toolName;
        $operation = $mcpToolDefinition->operation;
        $tool = $mcpToolDefinition->tool;
        $operationType = (string)($operation[SchemaKey::TYPE] ?? $mcpToolDefinition->operationKey);

        $parameters = [sprintf("name: '%s'", $this->escapeSingleQuoted($toolName))];

        if (isset($tool[McpSchemaKeys::TITLE]) && is_string($tool[McpSchemaKeys::TITLE]) && $tool[McpSchemaKeys::TITLE] !== '') {
            $parameters[] = sprintf("title: '%s'", $this->escapeSingleQuoted($tool[McpSchemaKeys::TITLE]));
        }

        $description = $tool[McpSchemaKeys::DESCRIPTION] ?? $operation[SchemaKey::DESCRIPTION] ?? $schema[SchemaKey::DESCRIPTION] ?? null;

        if (is_string($description) && $description !== '') {
            $parameters[] = sprintf("description: '%s'", $this->escapeSingleQuoted($description));
        }

        if (isset($mcpToolInputClasses[$toolName])) {
            $uses[] = $mcpToolInputClasses[$toolName];
            $parameters[] = sprintf('input: %s::class', $this->extractShortClassName($mcpToolInputClasses[$toolName]));
        }

        $parameters[] = 'provider: ToolProvider::class';
        $parameters[] = 'processor: McpOperationToolProcessor::class';

        foreach ($this->resolveMcpToolSecurity($schema, $operation) as $parameter => $value) {
            $parameters[] = sprintf("%s: '%s'", $parameter, $this->escapeSingleQuoted($value));
        }

        $structuredContent = $tool[McpSchemaKeys::STRUCTURED_CONTENT] ?? false;
        $parameters[] = sprintf('%s: %s', McpSchemaKeys::STRUCTURED_CONTENT, $structuredContent === true ? 'true' : 'false');

        if (isset($tool[McpSchemaKeys::ANNOTATIONS]) && is_array($tool[McpSchemaKeys::ANNOTATIONS]) && $tool[McpSchemaKeys::ANNOTATIONS] !== []) {
            $parameters[] = sprintf('%s: %s', McpSchemaKeys::ANNOTATIONS, $this->formatMcpAnnotations($tool[McpSchemaKeys::ANNOTATIONS]));
        }

        $parameters[] = sprintf('extraProperties: %s', $this->formatArrayParameter([
            McpOperationToolProcessor::EXTRA_PROPERTY_SOURCE_OPERATION => array_filter([
                McpOperationToolProcessor::SOURCE_OPERATION_TYPE => $operationType,
                McpOperationToolProcessor::SOURCE_OPERATION_URI_TEMPLATE => $operation[SchemaKey::URI_TEMPLATE] ?? null,
                McpOperationToolProcessor::SOURCE_OPERATION_QUERY_PARAMETER_NAMES => $this->resolveRenamedQueryParameterNames($operation),
            ], static fn (mixed $value): bool => $value !== null && $value !== []),
        ]));

        return $parameters;
    }

    /**
     * @param array<string, mixed> $operation
     *
     * @return array<string, string> Keys are the tool argument names, values are the query parameter names.
     */
    protected function resolveRenamedQueryParameterNames(array $operation): array
    {
        $queryParameterNames = [];

        foreach ($this->mcpToolSchemaResolver->resolveQueryParameters($operation) as $argumentName => $parameter) {
            if ($argumentName !== $parameter['name']) {
                $queryParameterNames[$argumentName] = (string)$parameter['name'];
            }
        }

        return $queryParameterNames;
    }

    /**
     * @param array<string, mixed> $schema
     * @param array<string, mixed> $operation
     *
     * @return array<string, string>
     */
    protected function resolveMcpToolSecurity(array $schema, array $operation): array
    {
        if (isset($operation[SchemaKey::SECURITY]) && is_string($operation[SchemaKey::SECURITY])) {
            return array_filter([
                'security' => $operation[SchemaKey::SECURITY],
                'securityMessage' => is_string($operation['securityMessage'] ?? null) ? $operation['securityMessage'] : null,
            ], static fn (?string $value): bool => $value !== null);
        }

        if (!isset($schema[SchemaKey::SECURITY]) || !is_string($schema[SchemaKey::SECURITY])) {
            return [];
        }

        $security = $schema[SchemaKey::SECURITY];

        if (!empty($schema['securityAnonymousAuthRequired'])) {
            $security .= static::ANONYMOUS_CUSTOMER_SECURITY_SUFFIX;
        }

        return array_filter([
            'security' => $security,
            'securityMessage' => is_string($schema['securityMessage'] ?? null) ? $schema['securityMessage'] : null,
        ], static fn (?string $value): bool => $value !== null);
    }

    /**
     * @param array<string, mixed> $annotations
     */
    protected function formatMcpAnnotations(array $annotations): string
    {
        $parts = [];

        foreach ($annotations as $key => $value) {
            $formattedValue = is_bool($value) ? var_export($value, true) : sprintf("'%s'", $this->escapeSingleQuoted((string)$value));
            $parts[] = sprintf("'%s' => %s", $this->escapeSingleQuoted((string)$key), $formattedValue);
        }

        return '[' . implode(', ', $parts) . ']';
    }

    protected function escapeSingleQuoted(string $value): string
    {
        return str_replace(['\\', "'"], ['\\\\', "\\'"], $value);
    }

    protected function extractShortClassName(string $fullyQualifiedClassName): string
    {
        $parts = explode('\\', $fullyQualifiedClassName);

        return end($parts);
    }

    /**
     * @param array<string, mixed> $operation
     *
     * @return array<string, mixed>
     */
    protected function buildOperationParameters(array $operation, int $indentLevel): array
    {
        $parameters = [];

        if (isset($operation['uriTemplate']) && is_string($operation['uriTemplate'])) {
            $parameters['uriTemplate'] = $operation['uriTemplate'];
        }

        if (isset($operation['uriVariables']) && is_array($operation['uriVariables'])) {
            $parameters['uriVariables'] = $this->buildUriVariablesParameter($operation['uriVariables'], $indentLevel);
        }

        if (isset($operation['requirements']) && is_array($operation['requirements']) && $operation['requirements'] !== []) {
            $parameters['requirements'] = $operation['requirements'];
        }

        if (isset($operation['security']) && is_string($operation['security'])) {
            $parameters['security'] = $operation['security'];
        }

        if (isset($operation['securityMessage']) && is_string($operation['securityMessage'])) {
            $parameters['securityMessage'] = $operation['securityMessage'];
        }

        if (isset($operation['description']) && is_string($operation['description'])) {
            $parameters['description'] = $operation['description'];
        }

        if (isset($operation['securityPostDenormalize']) && is_string($operation['securityPostDenormalize'])) {
            $parameters['securityPostDenormalize'] = $operation['securityPostDenormalize'];
        }

        if (isset($operation['securityPostDenormalizeMessage']) && is_string($operation['securityPostDenormalizeMessage'])) {
            $parameters['securityPostDenormalizeMessage'] = $operation['securityPostDenormalizeMessage'];
        }

        if (isset($operation['securityPostValidation']) && is_string($operation['securityPostValidation'])) {
            $parameters['securityPostValidation'] = $operation['securityPostValidation'];
        }

        if (isset($operation['securityPostValidationMessage']) && is_string($operation['securityPostValidationMessage'])) {
            $parameters['securityPostValidationMessage'] = $operation['securityPostValidationMessage'];
        }

        if (isset($operation[SchemaKey::PROVIDER]) && is_string($operation[SchemaKey::PROVIDER])) {
            $parameters['provider'] = $operation[SchemaKey::PROVIDER];
        }

        if (isset($operation[SchemaKey::PROCESSOR]) && is_string($operation[SchemaKey::PROCESSOR])) {
            $parameters['processor'] = $operation[SchemaKey::PROCESSOR];
        }

        if (isset($operation[SchemaKey::CONTROLLER]) && is_string($operation[SchemaKey::CONTROLLER])) {
            $parameters['controller'] = $operation[SchemaKey::CONTROLLER];
        }

        if (array_key_exists('output', $operation)) {
            $parameters['output'] = $operation['output'];
        }

        if (array_key_exists('deserialize', $operation) && is_bool($operation['deserialize'])) {
            $parameters['deserialize'] = $operation['deserialize'];
        }

        if (isset($operation[SchemaKey::INPUT_FORMATS]) && is_array($operation[SchemaKey::INPUT_FORMATS]) && $operation[SchemaKey::INPUT_FORMATS] !== []) {
            $parameters['inputFormats'] = $operation[SchemaKey::INPUT_FORMATS];
        }

        if (isset($operation['normalizationContext']) && is_array($operation['normalizationContext'])) {
            $parameters['normalizationContext'] = $operation['normalizationContext'];
        }

        if (isset($operation['denormalizationContext']) && is_array($operation['denormalizationContext'])) {
            $parameters['denormalizationContext'] = $operation['denormalizationContext'];
        }

        $parameters = $this->addResponseParameters($operation, $parameters);

        if (array_key_exists('read', $operation) && is_bool($operation['read'])) {
            $parameters['read'] = $operation['read'];
        }

        $extraProperties = is_array($operation[SchemaKey::EXTRA_PROPERTIES] ?? null) ? $operation[SchemaKey::EXTRA_PROPERTIES] : [];

        if (($operation[SchemaKey::INTERNAL] ?? null) === true) {
            $extraProperties[static::EXTRA_PROPERTY_INTERNAL] = true;
        }

        if ($extraProperties !== []) {
            $parameters['extraProperties'] = $extraProperties;
        }

        return $parameters;
    }

    /**
     * @param array<string, mixed> $operation
     * @param array<string, mixed> $parameters
     *
     * @return array<string, mixed>
     */
    protected function addResponseParameters(array $operation, array $parameters): array
    {
        if (isset($operation['status']) && is_int($operation['status'])) {
            $parameters['status'] = $operation['status'];
        }

        if (isset($operation[SchemaKey::HEADERS]) && is_array($operation[SchemaKey::HEADERS]) && $operation[SchemaKey::HEADERS] !== []) {
            $parameters['headers'] = $operation[SchemaKey::HEADERS];
        }

        return $parameters;
    }

    /**
     * @param array<string, mixed> $parameters
     */
    protected function formatOperationParameters(array $parameters, int $indentLevel): string
    {
        if ($parameters === []) {
            return '';
        }

        $parts = [];
        $indent = $this->indent($indentLevel);

        foreach ($parameters as $key => $value) {
            if (($key === 'uriVariables' || $key === 'openapi') && is_string($value)) {
                $parts[] = sprintf('%s: %s', $key, $value);

                continue;
            }

            if (($key === 'provider' || $key === 'processor' || $key === 'controller') && is_string($value)) {
                $shortName = $this->extractShortClassName($value);
                $parts[] = sprintf('%s: %s::class', $key, $shortName);

                continue;
            }

            if (is_string($value)) {
                $escapedValue = str_replace("'", "\\'", $value);
                $parts[] = sprintf("%s: '%s'", $key, $escapedValue);

                continue;
            }

            if (is_bool($value)) {
                $parts[] = sprintf('%s: %s', $key, $value ? 'true' : 'false');

                continue;
            }

            if (is_int($value) || is_float($value)) {
                $parts[] = sprintf('%s: %s', $key, $value);

                continue;
            }

            if (is_array($value)) {
                $parts[] = sprintf('%s: %s', $key, $this->formatArrayParameter($value));
            }
        }

        return $indent . implode(",\n" . $indent, $parts);
    }

    /**
     * @param array<string, mixed> $array
     */
    protected function formatArrayParameter(array $array): string
    {
        $parts = [];

        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $formattedValue = $this->formatArrayParameter($value);
                $parts[] = sprintf("'%s' => %s", $key, $formattedValue);

                continue;
            }

            if (is_string($value)) {
                $parts[] = sprintf("'%s' => '%s'", $key, str_replace("'", "\\'", $value));

                continue;
            }

            $parts[] = sprintf("'%s' => %s", $key, json_encode($value));
        }

        return '[' . implode(', ', $parts) . ']';
    }

    /**
     * @param array<string, mixed> $uriVariables
     * @param int $keyIndentLevel The indent level of the uriVariables key
     */
    protected function buildUriVariablesParameter(array $uriVariables, int $keyIndentLevel): string
    {
        if ($uriVariables === []) {
            return '[]';
        }

        $parts = [];
        $itemIndent = $this->indent($keyIndentLevel + 1);
        $linkParamIndent = $this->indent($keyIndentLevel + 2);

        foreach ($uriVariables as $variableName => $config) {
            $linkParameters = $this->buildLinkParameters($variableName, $config ?? []);
            $linkParamsContent = $linkParamIndent . implode(",\n" . $linkParamIndent, $linkParameters);
            $linkCode = sprintf("new Link(\n%s,\n%s)", $linkParamsContent, $itemIndent);
            $parts[] = sprintf("'%s' => %s", $variableName, $linkCode);
        }

        $content = $itemIndent . implode(",\n" . $itemIndent, $parts);

        return sprintf("[\n%s,\n%s]", $content, $this->indent($keyIndentLevel));
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return array<string>
     */
    protected function buildLinkParameters(string $variableName, array $config): array
    {
        $linkParameters = [];

        $linkParameters[] = sprintf("parameterName: '%s'", $variableName);

        if (isset($config['fromProperty']) && is_string($config['fromProperty'])) {
            $linkParameters[] = sprintf("fromProperty: '%s'", $config['fromProperty']);
        }

        if (isset($config['fromClass']) && is_string($config['fromClass'])) {
            $linkParameters[] = sprintf('fromClass: %s::class', $this->extractShortClassName($config['fromClass']));
        }

        if (isset($config['toProperty']) && is_string($config['toProperty'])) {
            $linkParameters[] = sprintf("toProperty: '%s'", $config['toProperty']);
        }

        if (isset($config['identifiers']) && is_array($config['identifiers'])) {
            $identifiersList = implode("', '", $config['identifiers']);
            $linkParameters[] = sprintf("identifiers: ['%s']", $identifiersList);
        }

        return $linkParameters;
    }

    /**
     * @param array<string, mixed> $schema
     * @param array<string, mixed> $operation
     */
    protected function generateOperationAttribute(array $schema, string $type, array $operation): string
    {
        $operationClass = $operation['type'] ?? $type;
        $baseParameters = $this->buildOperationParameters($operation, static::OPERATION_PARAM_INDENT_LEVEL);

        if (isset($operation['name'])) {
            $baseParameters = array_merge(['name' => $operation['name']], $baseParameters);
        }

        if (isset($operation['validationGroups']) && is_array($operation['validationGroups'])) {
            $validationGroups = $operation['validationGroups'];
            $baseParameters['validationContext'] = ['groups' => $validationGroups];
        }

        $baseParameters = $this->addDeclaredErrorCodesExtraProperty($schema, $operation, $operationClass, $baseParameters);

        if (($operation[SchemaKey::OPEN_API] ?? null) === false) {
            $baseParameters['openapi'] = false;
            $baseParameters['extraProperties'] = $this->addDeclaredResponsesExtraProperty(
                $operation,
                is_array($baseParameters['extraProperties'] ?? null) ? $baseParameters['extraProperties'] : [],
            );

            if ($baseParameters['extraProperties'] === []) {
                unset($baseParameters['extraProperties']);
            }

            return $this->formatOperationAttribute($operationClass, $baseParameters);
        }

        $openApiOperation = $this->openApiOperationBuilder->generateOpenApiOperation(
            $schema,
            $operation,
            $operationClass,
            $this->determineTagsForOperation($schema, $operation),
            static::OPERATION_PARAM_INDENT_LEVEL,
        );

        if ($openApiOperation !== '') {
            $baseParameters['openapi'] = $openApiOperation;
        }

        return $this->formatOperationAttribute($operationClass, $baseParameters);
    }

    /**
     * `openapi: false` and "here are the statuses I answer" are not contradictory statements, but
     * API Platform's `openapi` argument holds either `false` or an Operation object, never both. A
     * hidden operation would therefore lose its declared responses entirely, and the contract
     * coverage gate would report both a missing declaration and a stale test claim for every test
     * that correctly pins the legacy status. The statuses ride in `extraProperties` instead, which
     * API Platform ignores and {@see \Spryker\ApiPlatform\Contract\Coverage\SchemaTruthLoader}
     * reads back.
     *
     * @param array<string, mixed> $operation
     * @param array<string, mixed> $extraProperties
     *
     * @return array<string, mixed>
     */
    protected function addDeclaredResponsesExtraProperty(array $operation, array $extraProperties): array
    {
        $responses = $operation[SchemaKey::OPEN_API_CONTEXT][SchemaKey::RESPONSES] ?? null;

        if (!is_array($responses) || $responses === []) {
            return $extraProperties;
        }

        $statuses = array_map(
            static fn (int|string $status): int => (int)$status,
            array_keys($responses),
        );
        sort($statuses);

        $extraProperties[static::EXTRA_PROPERTY_DECLARED_RESPONSES] = array_values(array_unique($statuses));

        return $extraProperties;
    }

    /**
     * The codes each error status declares ride in `extraProperties` on every operation, hidden or
     * not: `OpenApi\Model\Response` has no slot a generated attribute could fill with them, and the
     * contract coverage reads them back from there -
     * {@see \Spryker\ApiPlatform\Contract\Coverage\SchemaTruthLoader::declaredErrorCodes()}. The API's shared
     * codes of those statuses ride apart, so the coverage accepts them without owing a test for them.
     *
     * @param array<string, mixed> $schema
     * @param array<string, mixed> $operation
     * @param array<string, mixed> $parameters
     *
     * @return array<string, mixed>
     */
    protected function addDeclaredErrorCodesExtraProperty(array $schema, array $operation, string $operationClass, array $parameters): array
    {
        $declaredErrorCodes = $this->declaredErrorCodeResolver->resolve(
            $schema,
            $operation,
            sprintf('%s %s (%s)', (string)($schema[SchemaKey::SHORT_NAME] ?? ''), $operationClass, (string)($schema[SchemaKey::SOURCE_FILE] ?? '')),
        );

        if ($declaredErrorCodes === []) {
            return $parameters;
        }

        $extraProperties = is_array($parameters['extraProperties'] ?? null) ? $parameters['extraProperties'] : [];
        $extraProperties[static::EXTRA_PROPERTY_DECLARED_ERROR_CODES] = array_map(
            static fn (array $codes): array => array_map('strval', array_keys($codes)),
            $declaredErrorCodes,
        );

        $sharedErrorCodes = $this->declaredErrorCodeResolver->resolveSharedErrorCodes($declaredErrorCodes);

        if ($sharedErrorCodes !== []) {
            $extraProperties[static::EXTRA_PROPERTY_SHARED_ERROR_CODES] = array_map(
                static fn (array $codes): array => array_map('strval', array_keys($codes)),
                $sharedErrorCodes,
            );
        }

        $parameters['extraProperties'] = $extraProperties;

        return $parameters;
    }

    /**
     * @param array<string, mixed> $parameters
     */
    protected function formatOperationAttribute(string $operationClass, array $parameters): string
    {
        if ($parameters === []) {
            return sprintf('new %s()', $operationClass);
        }

        $parametersString = $this->formatOperationParameters($parameters, static::OPERATION_PARAM_INDENT_LEVEL);

        return sprintf("new %s(\n%s,\n%s)", $operationClass, $parametersString, $this->indent(2));
    }

    /**
     * @param array<string, mixed> $schema
     * @param array<string, mixed> $operation
     *
     * @return array<string>|null
     */
    protected function determineTagsForOperation(array $schema, array $operation): ?array
    {
        if (isset($operation['tags']) && is_array($operation['tags'])) {
            return $operation['tags'];
        }

        if (isset($schema['tags']) && is_array($schema['tags'])) {
            return $schema['tags'];
        }

        return null;
    }

    /**
     * @param array<string, mixed> $operations
     * @param array<string> $uses
     */
    protected function addOperationUseStatements(array $operations, array &$uses, string $operationsContent): void
    {
        $needsLinkImport = false;
        $needsRequestBodyImport = false;

        $typeImportMap = [
            'Get' => 'ApiPlatform\Metadata\Get',
            'GetCollection' => 'ApiPlatform\Metadata\GetCollection',
            'Post' => 'ApiPlatform\Metadata\Post',
            'Put' => 'ApiPlatform\Metadata\Put',
            'Patch' => 'ApiPlatform\Metadata\Patch',
            'Delete' => 'ApiPlatform\Metadata\Delete',
        ];

        $addedTypes = [];

        foreach ($operations as $operation) {
            if (!is_array($operation)) {
                continue;
            }

            $operationType = $operation['type'] ?? '';

            if (isset($typeImportMap[$operationType]) && !isset($addedTypes[$operationType])) {
                $uses[] = $typeImportMap[$operationType];
                $addedTypes[$operationType] = true;
            }

            if (isset($operation['uriVariables'])) {
                $needsLinkImport = true;
            }

            if (isset($operation[SchemaKey::OPEN_API_CONTEXT][SchemaKey::REQUEST_BODY])) {
                $needsRequestBodyImport = true;
            }
        }

        if ($needsLinkImport) {
            $uses[] = 'ApiPlatform\Metadata\Link';
        }

        foreach (static::OPEN_API_MODEL_IMPORTS as $instantiation => $fullyQualifiedClassName) {
            if (str_contains($operationsContent, $instantiation) && !in_array($fullyQualifiedClassName, $uses, true)) {
                $uses[] = $fullyQualifiedClassName;
            }
        }

        if ($needsRequestBodyImport) {
            $uses[] = 'ApiPlatform\OpenApi\Model\RequestBody';
            $uses[] = 'ArrayObject';
        }

        $this->collectOperationServiceUseStatements($operations, $uses);
    }

    /**
     * @param array<string, mixed> $operations
     * @param array<string> $uses
     */
    protected function collectOperationServiceUseStatements(array $operations, array &$uses): void
    {
        $collected = [];

        foreach ($operations as $operation) {
            foreach (['provider', 'processor', 'controller'] as $serviceKey) {
                if (!isset($operation[$serviceKey]) || !is_string($operation[$serviceKey])) {
                    continue;
                }

                $serviceFqcn = $operation[$serviceKey];

                if (!str_contains($serviceFqcn, '\\') || isset($collected[$serviceFqcn])) {
                    continue;
                }

                $collected[$serviceFqcn] = true;
                $uses[] = $serviceFqcn;
            }
        }
    }

    protected function indent(int $level): string
    {
        return str_repeat('    ', $level);
    }
}
