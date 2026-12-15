<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\ApiPlatform\Unit\Relationship;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Operations;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\ResourceMetadataCollection;
use ApiPlatform\Metadata\ResourceAccessCheckerInterface;
use Codeception\Test\Unit;
use RuntimeException;
use Spryker\ApiPlatform\Relationship\RelationshipAccessChecker;
use SprykerTest\ApiPlatform\ApiUnitTester;
use stdClass;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group ApiPlatform
 * @group Unit
 * @group Relationship
 * @group RelationshipAccessCheckerTest
 * Add your own group annotations below this line
 */
class RelationshipAccessCheckerTest extends Unit
{
    protected const string TARGET_RESOURCE_CLASS = stdClass::class;

    protected const string SECURITY_CUSTOMER_ACCESS = "is_granted('CUSTOMER_ACCESS')";

    protected const string SECURITY_ROLE_CUSTOMER = "is_granted('ROLE_CUSTOMER')";

    protected const string URI_TEMPLATE_PRICES = '/concrete-products/{concreteProductSku}/concrete-product-prices';

    protected const string URI_VARIABLE_SKU = 'concreteProductSku';

    protected const string SKU = '066_23294028';

    protected const string PARENT_REQUEST_ATTRIBUTE = 'parentRequestAttribute';

    protected const string PARENT_REQUEST_ATTRIBUTE_VALUE = 'set on the current request';

    protected ApiUnitTester $tester;

    public function testGivenTargetOperationWithoutSecurityWhenCheckingThenAccessIsGrantedWithoutEvaluation(): void
    {
        // Arrange
        $resourceAccessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $resourceAccessChecker->expects($this->never())->method('isGranted');
        $checker = $this->createChecker([new GetCollection(uriTemplate: static::URI_TEMPLATE_PRICES)], $resourceAccessChecker, new RequestStack());

        // Act
        $isGranted = $checker->isGranted($this->createRelationshipConfig(), [static::URI_VARIABLE_SKU => static::SKU], ['request' => new Request()]);

        // Assert
        $this->assertTrue($isGranted);
    }

    public function testGivenTargetSecurityDeniesWhenCheckingThenAccessIsDenied(): void
    {
        // Arrange
        $resourceAccessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $resourceAccessChecker->expects($this->once())
            ->method('isGranted')
            ->with(static::TARGET_RESOURCE_CLASS, static::SECURITY_CUSTOMER_ACCESS, $this->anything())
            ->willReturn(false);
        $checker = $this->createChecker([$this->createPricesOperation()], $resourceAccessChecker, new RequestStack());

        // Act
        $isGranted = $checker->isGranted($this->createRelationshipConfig(), [static::URI_VARIABLE_SKU => static::SKU], ['request' => new Request()]);

        // Assert
        $this->assertFalse($isGranted);
    }

    public function testGivenSecuredTargetWhenCheckingThenTargetRequestIsCurrentDuringEvaluationOnly(): void
    {
        // Arrange
        $parentRequest = new Request();
        $requestStack = new RequestStack();
        $requestStack->push($parentRequest);
        $requestSeenByVoters = null;
        $resourceAccessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $resourceAccessChecker->method('isGranted')->willReturnCallback(
            function () use ($requestStack, &$requestSeenByVoters): bool {
                $requestSeenByVoters = $requestStack->getCurrentRequest();

                return true;
            },
        );
        $checker = $this->createChecker([$this->createPricesOperation()], $resourceAccessChecker, $requestStack);

        // Act
        $isGranted = $checker->isGranted($this->createRelationshipConfig(), [static::URI_VARIABLE_SKU => static::SKU], ['request' => $parentRequest]);

        // Assert
        $this->assertTrue($isGranted);
        $this->assertNotSame($parentRequest, $requestSeenByVoters);
        $this->assertSame(static::URI_TEMPLATE_PRICES, $requestSeenByVoters->attributes->get('_api_operation')->getUriTemplate());
        $this->assertSame([static::URI_VARIABLE_SKU => static::SKU], $requestSeenByVoters->attributes->get('_route_params'));
        $this->assertSame($parentRequest, $requestStack->getCurrentRequest());
        $this->assertFalse($parentRequest->attributes->has('_route_params'));
    }

    public function testGivenContextWithoutRequestWhenCheckingThenTargetRequestIsBuiltFromTheCurrentRequest(): void
    {
        // Arrange
        $parentRequest = new Request(attributes: [static::PARENT_REQUEST_ATTRIBUTE => static::PARENT_REQUEST_ATTRIBUTE_VALUE]);
        $requestStack = new RequestStack();
        $requestStack->push($parentRequest);
        $requestSeenByVoters = null;
        $resourceAccessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $resourceAccessChecker->method('isGranted')->willReturnCallback(
            function () use ($requestStack, &$requestSeenByVoters): bool {
                $requestSeenByVoters = $requestStack->getCurrentRequest();

                return true;
            },
        );
        $checker = $this->createChecker([$this->createPricesOperation()], $resourceAccessChecker, $requestStack);

        // Act
        $checker->isGranted($this->createRelationshipConfig(), [static::URI_VARIABLE_SKU => static::SKU], []);

        // Assert
        $this->assertNotSame($parentRequest, $requestSeenByVoters);
        $this->assertSame(static::PARENT_REQUEST_ATTRIBUTE_VALUE, $requestSeenByVoters->attributes->get(static::PARENT_REQUEST_ATTRIBUTE));
        $this->assertSame([static::URI_VARIABLE_SKU => static::SKU], $requestSeenByVoters->attributes->get('_route_params'));
        $this->assertSame($parentRequest, $requestStack->getCurrentRequest());
    }

    public function testGivenEvaluationThrowsWhenCheckingThenParentRequestIsCurrentAgain(): void
    {
        // Arrange
        $parentRequest = new Request();
        $requestStack = new RequestStack();
        $requestStack->push($parentRequest);
        $resourceAccessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $resourceAccessChecker->method('isGranted')->willThrowException(new RuntimeException('voter failed'));
        $checker = $this->createChecker([$this->createPricesOperation()], $resourceAccessChecker, $requestStack);

        $thrownException = null;

        // Act
        try {
            $checker->isGranted($this->createRelationshipConfig(), [static::URI_VARIABLE_SKU => static::SKU], ['request' => $parentRequest]);
        } catch (RuntimeException $exception) {
            $thrownException = $exception;
        }

        // Assert
        $this->assertNotNull($thrownException, 'The failure of the evaluation must not be swallowed.');
        $this->assertSame($parentRequest, $requestStack->getCurrentRequest());
    }

    public function testGivenRelationshipNamesUriTemplateWhenCheckingThenOnlyThatOperationIsEvaluated(): void
    {
        // Arrange
        $operations = [
            new GetCollection(uriTemplate: '/prices', class: static::TARGET_RESOURCE_CLASS, security: static::SECURITY_ROLE_CUSTOMER),
            $this->createPricesOperation(),
        ];
        $resourceAccessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $resourceAccessChecker->expects($this->once())
            ->method('isGranted')
            ->with(static::TARGET_RESOURCE_CLASS, static::SECURITY_CUSTOMER_ACCESS, $this->anything())
            ->willReturn(true);
        $checker = $this->createChecker($operations, $resourceAccessChecker, new RequestStack());

        // Act
        $isGranted = $checker->isGranted($this->createRelationshipConfig(static::URI_TEMPLATE_PRICES), [], ['request' => new Request()]);

        // Assert
        $this->assertTrue($isGranted);
    }

    public function testGivenNoUriTemplateWhenCheckingThenOperationWithTheSuppliedUriVariablesIsEvaluated(): void
    {
        // Arrange
        $operations = [
            new GetCollection(uriTemplate: '/prices', class: static::TARGET_RESOURCE_CLASS, security: static::SECURITY_ROLE_CUSTOMER),
            $this->createPricesOperation(),
        ];
        $resourceAccessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $resourceAccessChecker->expects($this->once())
            ->method('isGranted')
            ->with(static::TARGET_RESOURCE_CLASS, static::SECURITY_CUSTOMER_ACCESS, $this->anything())
            ->willReturn(true);
        $checker = $this->createChecker($operations, $resourceAccessChecker, new RequestStack());

        // Act
        $isGranted = $checker->isGranted($this->createRelationshipConfig(), [static::URI_VARIABLE_SKU => static::SKU], ['request' => new Request()]);

        // Assert
        $this->assertTrue($isGranted);
    }

    public function testGivenNoOperationMatchesWhenOneReadOperationDeniesThenAccessIsDenied(): void
    {
        // Arrange
        $operations = [
            new GetCollection(uriTemplate: '/prices', class: static::TARGET_RESOURCE_CLASS, security: static::SECURITY_ROLE_CUSTOMER),
            $this->createPricesOperation(),
        ];
        $resourceAccessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $resourceAccessChecker->method('isGranted')->willReturnCallback(
            fn (string $resourceClass, string $expression): bool => $expression !== static::SECURITY_ROLE_CUSTOMER,
        );
        $checker = $this->createChecker($operations, $resourceAccessChecker, new RequestStack());

        // Act
        $isGranted = $checker->isGranted($this->createRelationshipConfig(), ['unknownVariable' => 'value'], ['request' => new Request()]);

        // Assert
        $this->assertFalse($isGranted);
    }

    public function testGivenOnlyWriteOperationIsSecuredWhenCheckingThenAccessIsGranted(): void
    {
        // Arrange
        $operations = [
            new Post(uriTemplate: static::URI_TEMPLATE_PRICES, class: static::TARGET_RESOURCE_CLASS, security: static::SECURITY_ROLE_CUSTOMER),
            new GetCollection(uriTemplate: static::URI_TEMPLATE_PRICES, class: static::TARGET_RESOURCE_CLASS),
        ];
        $resourceAccessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $resourceAccessChecker->expects($this->never())->method('isGranted');
        $checker = $this->createChecker($operations, $resourceAccessChecker, new RequestStack());

        // Act
        $isGranted = $checker->isGranted($this->createRelationshipConfig(static::URI_TEMPLATE_PRICES), [], ['request' => new Request()]);

        // Assert
        $this->assertTrue($isGranted);
    }

    public function testGivenRelationshipWithoutTargetResourceClassWhenCheckingThenAccessIsGranted(): void
    {
        // Arrange
        $resourceMetadataCollectionFactory = $this->createMock(ResourceMetadataCollectionFactoryInterface::class);
        $resourceMetadataCollectionFactory->expects($this->never())->method('create');
        $checker = new RelationshipAccessChecker($resourceMetadataCollectionFactory, new RequestStack(), $this->createMock(ResourceAccessCheckerInterface::class));

        // Act
        $isGranted = $checker->isGranted(['relationship_name' => 'prices'], [], ['request' => new Request()]);

        // Assert
        $this->assertTrue($isGranted);
    }

    public function testGivenNoSecurityComponentWhenCheckingThenAccessIsGranted(): void
    {
        // Arrange
        $resourceMetadataCollectionFactory = $this->createMock(ResourceMetadataCollectionFactoryInterface::class);
        $checker = new RelationshipAccessChecker($resourceMetadataCollectionFactory, new RequestStack());

        // Act
        $isGranted = $checker->isGranted($this->createRelationshipConfig(), [], ['request' => new Request()]);

        // Assert
        $this->assertTrue($isGranted);
    }

    protected function createPricesOperation(): HttpOperation
    {
        return new Get(
            uriTemplate: static::URI_TEMPLATE_PRICES,
            uriVariables: [static::URI_VARIABLE_SKU => new Link()],
            class: static::TARGET_RESOURCE_CLASS,
            security: static::SECURITY_CUSTOMER_ACCESS,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function createRelationshipConfig(?string $targetUriTemplate = null): array
    {
        return [
            RelationshipAccessChecker::CONFIG_KEY_TARGET_RESOURCE_CLASS => static::TARGET_RESOURCE_CLASS,
            RelationshipAccessChecker::CONFIG_KEY_TARGET_URI_TEMPLATE => $targetUriTemplate,
        ];
    }

    /**
     * @param list<\ApiPlatform\Metadata\HttpOperation> $operations
     */
    protected function createChecker(
        array $operations,
        ResourceAccessCheckerInterface $resourceAccessChecker,
        RequestStack $requestStack,
    ): RelationshipAccessChecker {
        $resourceMetadataCollectionFactory = $this->createMock(ResourceMetadataCollectionFactoryInterface::class);
        $resourceMetadataCollectionFactory->method('create')->willReturn(new ResourceMetadataCollection(
            static::TARGET_RESOURCE_CLASS,
            [(new ApiResource())->withOperations(new Operations($operations))],
        ));

        return new RelationshipAccessChecker($resourceMetadataCollectionFactory, $requestStack, $resourceAccessChecker);
    }
}
