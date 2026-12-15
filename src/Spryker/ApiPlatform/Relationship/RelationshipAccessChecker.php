<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\ApiPlatform\Relationship;

use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use ApiPlatform\Metadata\ResourceAccessCheckerInterface;
use Spryker\ApiPlatform\Metadata\CodeBucketResolverTrait;
use Spryker\ApiPlatform\Request\RequestAttribute;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class RelationshipAccessChecker implements RelationshipAccessCheckerInterface
{
    use CodeBucketResolverTrait;

    public const string CONFIG_KEY_TARGET_RESOURCE_CLASS = 'target_resource_class';

    public const string CONFIG_KEY_TARGET_URI_TEMPLATE = 'target_uri_template';

    protected const string CONTEXT_KEY_REQUEST = 'request';

    protected const string EXPRESSION_VARIABLE_OBJECT = 'object';

    protected const string EXPRESSION_VARIABLE_REQUEST = 'request';

    protected const string URI_TEMPLATE_FORMAT_SUFFIX = '{._format}';

    public function __construct(
        protected ResourceMetadataCollectionFactoryInterface $resourceMetadataCollectionFactory,
        protected RequestStack $requestStack,
        protected ?ResourceAccessCheckerInterface $resourceAccessChecker = null,
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $relationshipConfig
     * @param array<string, mixed> $uriVariables
     * @param array<string, mixed> $context
     */
    public function isGranted(array $relationshipConfig, array $uriVariables, array $context): bool
    {
        $targetResourceClass = $relationshipConfig[static::CONFIG_KEY_TARGET_RESOURCE_CLASS] ?? null;

        if (!is_string($targetResourceClass) || $this->resourceAccessChecker === null) {
            return true;
        }

        $targetUriTemplate = $relationshipConfig[static::CONFIG_KEY_TARGET_URI_TEMPLATE] ?? null;
        $operations = $this->findTargetOperations(
            $this->resolveCodeBucketResourceClass($targetResourceClass),
            is_string($targetUriTemplate) ? $targetUriTemplate : null,
            $uriVariables,
        );
        $evaluatedSecurityExpressions = [];

        foreach ($operations as $operation) {
            $security = (string)$operation->getSecurity();

            if ($security === '' || isset($evaluatedSecurityExpressions[$security])) {
                continue;
            }

            $evaluatedSecurityExpressions[$security] = true;

            if (!$this->isOperationGranted($operation, $security, $uriVariables, $context)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, mixed> $uriVariables
     * @param array<string, mixed> $context
     */
    protected function isOperationGranted(HttpOperation $operation, string $security, array $uriVariables, array $context): bool
    {
        $resourceAccessChecker = $this->resourceAccessChecker;

        if ($resourceAccessChecker === null) {
            return true;
        }

        $expressionVariables = [static::EXPRESSION_VARIABLE_OBJECT => null] + $uriVariables;
        $parentRequest = $context[static::CONTEXT_KEY_REQUEST] ?? $this->requestStack->getCurrentRequest();

        if (!$parentRequest instanceof Request) {
            return $this->evaluateSecurity($resourceAccessChecker, $operation, $security, $expressionVariables);
        }

        $targetRequest = $this->createTargetRequest($parentRequest, $operation, $uriVariables);
        $expressionVariables[static::EXPRESSION_VARIABLE_REQUEST] = $targetRequest;

        $this->requestStack->push($targetRequest);

        try {
            return $this->evaluateSecurity($resourceAccessChecker, $operation, $security, $expressionVariables);
        } finally {
            $this->requestStack->pop();
        }
    }

    /**
     * @param array<string, mixed> $expressionVariables
     */
    protected function evaluateSecurity(
        ResourceAccessCheckerInterface $resourceAccessChecker,
        HttpOperation $operation,
        string $security,
        array $expressionVariables,
    ): bool {
        /** @phpstan-ignore argument.type (URI variables are expression variables, as in API Platform's AccessCheckerProvider) */
        return $resourceAccessChecker->isGranted((string)$operation->getClass(), $security, $expressionVariables);
    }

    /**
     * @param array<string, mixed> $uriVariables
     */
    protected function createTargetRequest(Request $parentRequest, HttpOperation $operation, array $uriVariables): Request
    {
        $targetRequest = $parentRequest->duplicate();

        $targetRequest->attributes->add($uriVariables);
        $targetRequest->attributes->set(RequestAttribute::API_OPERATION, $operation);
        $targetRequest->attributes->set(RequestAttribute::API_OPERATION_NAME, $operation->getName());
        $targetRequest->attributes->set(RequestAttribute::API_RESOURCE_CLASS, $operation->getClass());
        $targetRequest->attributes->set(RequestAttribute::API_URI_VARIABLES, $uriVariables);
        $targetRequest->attributes->set(RequestAttribute::ROUTE_PARAMS, $uriVariables);

        return $targetRequest;
    }

    /**
     * @param array<string, mixed> $uriVariables
     *
     * @return list<\ApiPlatform\Metadata\HttpOperation>
     */
    protected function findTargetOperations(string $targetResourceClass, ?string $targetUriTemplate, array $uriVariables): array
    {
        $readOperations = $this->getReadOperations($targetResourceClass);

        if ($targetUriTemplate !== null) {
            $operations = $this->filterOperationsByUriTemplate($readOperations, $targetUriTemplate);

            if ($operations !== []) {
                return $operations;
            }
        }

        $operations = $this->filterOperationsByUriVariableNames($readOperations, array_keys($uriVariables));

        return $operations !== [] ? $operations : $readOperations;
    }

    /**
     * @param list<\ApiPlatform\Metadata\HttpOperation> $operations
     *
     * @return list<\ApiPlatform\Metadata\HttpOperation>
     */
    protected function filterOperationsByUriTemplate(array $operations, string $uriTemplate): array
    {
        $uriTemplate = $this->normalizeUriTemplate($uriTemplate);

        return array_values(array_filter(
            $operations,
            fn (HttpOperation $operation): bool => $this->normalizeUriTemplate((string)$operation->getUriTemplate()) === $uriTemplate,
        ));
    }

    /**
     * @param list<\ApiPlatform\Metadata\HttpOperation> $operations
     * @param array<int|string> $uriVariableNames
     *
     * @return list<\ApiPlatform\Metadata\HttpOperation>
     */
    protected function filterOperationsByUriVariableNames(array $operations, array $uriVariableNames): array
    {
        sort($uriVariableNames);

        return array_values(array_filter(
            $operations,
            function (HttpOperation $operation) use ($uriVariableNames): bool {
                $operationUriVariableNames = array_keys($operation->getUriVariables() ?? []);
                sort($operationUriVariableNames);

                return $operationUriVariableNames === $uriVariableNames;
            },
        ));
    }

    protected function normalizeUriTemplate(string $uriTemplate): string
    {
        return str_replace(static::URI_TEMPLATE_FORMAT_SUFFIX, '', $uriTemplate);
    }

    /**
     * @return list<\ApiPlatform\Metadata\HttpOperation>
     */
    protected function getReadOperations(string $resourceClass): array
    {
        $readOperations = [];

        foreach ($this->resourceMetadataCollectionFactory->create($resourceClass) as $apiResource) {
            foreach ($apiResource->getOperations() ?? [] as $operation) {
                if ($operation instanceof Get || $operation instanceof GetCollection) {
                    $readOperations[] = $operation;
                }
            }
        }

        return $readOperations;
    }

    protected function resolveCodeBucketResourceClass(string $resourceClass): string
    {
        $codeBucket = $this->getCurrentCodeBucket();

        if ($codeBucket === '') {
            return $resourceClass;
        }

        $codeBucketResourceClass = $this->buildCodeBucketClassName($resourceClass, $codeBucket);

        return class_exists($codeBucketResourceClass) ? $codeBucketResourceClass : $resourceClass;
    }
}
