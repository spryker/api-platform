<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\ApiPlatform\Unit\Generator;

use ApiPlatform\Mcp\State\ToolProvider;
use ApiPlatform\Metadata\McpTool;
use Codeception\Test\Unit;
use Spryker\ApiPlatform\Configuration\ApiPlatformConfig;
use Spryker\ApiPlatform\Generator\DeclaredErrorCodeResolver;
use Spryker\ApiPlatform\Generator\MediaType\MediaTypeFormatterRegistry;
use Spryker\ApiPlatform\Generator\OpenApiOperationBuilder;
use Spryker\ApiPlatform\Generator\ResourceAttributeGenerator;
use Spryker\ApiPlatform\Schema\McpToolSchemaResolver;
use Spryker\ApiPlatform\State\McpOperationToolProcessor;
use SprykerTest\ApiPlatform\ApiUnitTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group ApiPlatform
 * @group Unit
 * @group Generator
 * @group ResourceAttributeGeneratorTest
 * Add your own group annotations below this line
 */
class ResourceAttributeGeneratorTest extends Unit
{
    protected ApiUnitTester $tester;

    public function testGivenOperationWithUriVariablesWhenGeneratingThenIncludesLinkWithParameterName(): void
    {
        // Arrange
        $schema = [
            'name' => 'CustomerAddress',
            'shortName' => 'customer-address',
            'operations' => [
                'GetCollection' => [
                    'type' => 'GetCollection',
                    'uriTemplate' => '/customers/{customerReference}/addresses',
                    'uriVariables' => [
                        'customerReference' => [
                            'toProperty' => 'customer',
                            'fromClass' => 'CustomersStorefrontResource',
                        ],
                    ],
                    'description' => 'Retrieve all addresses for the authenticated customer',
                ],
            ],
        ];
        $uses = [];
        $generator = $this->createResourceAttributeGenerator();

        // Act
        $result = $generator->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString('new GetCollection(', $result);
        $this->assertStringContainsString("uriTemplate: '/customers/{customerReference}/addresses'", $result);
        $this->assertStringContainsString('uriVariables: [', $result);
        $this->assertStringContainsString("'customerReference' => new Link(", $result);
        $this->assertStringContainsString("parameterName: 'customerReference'", $result);
        $this->assertStringContainsString("toProperty: 'customer'", $result);
        $this->assertStringContainsString('fromClass: CustomersStorefrontResource::class', $result);
    }

    public function testGivenOperationWithMultipleUriVariablesWhenGeneratingThenIncludesAllLinks(): void
    {
        // Arrange
        $schema = [
            'name' => 'OrderItem',
            'shortName' => 'order-item',
            'operations' => [
                'Get' => [
                    'type' => 'Get',
                    'uriTemplate' => '/customers/{customerReference}/orders/{orderReference}/items/{itemId}',
                    'uriVariables' => [
                        'customerReference' => [
                            'toProperty' => 'customer',
                            'fromClass' => 'CustomersStorefrontResource',
                        ],
                        'orderReference' => [
                            'toProperty' => 'order',
                            'fromClass' => 'OrdersStorefrontResource',
                        ],
                    ],
                ],
            ],
        ];
        $uses = [];
        $generator = $this->createResourceAttributeGenerator();

        // Act
        $result = $generator->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("'customerReference' => new Link(", $result);
        $this->assertStringContainsString("parameterName: 'customerReference'", $result);
        $this->assertStringContainsString("'orderReference' => new Link(", $result);
        $this->assertStringContainsString("parameterName: 'orderReference'", $result);
    }

    public function testGivenOperationWithUriVariablesWhenGeneratingThenAddsLinkUseStatement(): void
    {
        // Arrange
        $schema = [
            'name' => 'CustomerAddress',
            'shortName' => 'customer-address',
            'operations' => [
                'Get' => [
                    'type' => 'Get',
                    'uriVariables' => [
                        'customerReference' => [
                            'toProperty' => 'customer',
                            'fromClass' => 'CustomersStorefrontResource',
                        ],
                    ],
                ],
            ],
        ];
        $uses = [];
        $generator = $this->createResourceAttributeGenerator();

        // Act
        $generator->generate($schema, $uses);

        // Assert
        $this->assertContains('ApiPlatform\Metadata\Link', $uses);
    }

    public function testGivenOperationWithFromPropertyWhenGeneratingThenIncludesFromProperty(): void
    {
        // Arrange
        $schema = [
            'name' => 'Test',
            'shortName' => 'test',
            'operations' => [
                'Get' => [
                    'type' => 'Get',
                    'uriVariables' => [
                        'customerId' => [
                            'fromProperty' => 'customerReference',
                            'toProperty' => 'customer',
                            'fromClass' => 'CustomersStorefrontResource',
                        ],
                    ],
                ],
            ],
        ];
        $uses = [];
        $generator = $this->createResourceAttributeGenerator();

        // Act
        $result = $generator->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("fromProperty: 'customerReference'", $result);
    }

    public function testGivenParameterWithNamedExamplesWhenGeneratingThenIncludesExamplesAndOmitsSingleExample(): void
    {
        // Arrange
        $schema = [
            'name' => 'Order',
            'shortName' => 'orders',
            'operations' => [
                'GetCollection' => [
                    'type' => 'GetCollection',
                    'openapiContext' => [
                        'parameters' => [
                            [
                                'name' => 'orderReference',
                                'in' => 'query',
                                'example' => 'DE--1234',
                                'examples' => [
                                    'single' => ['summary' => 'Exact match', 'value' => 'DE--1234'],
                                    'multiple' => ['summary' => 'Comma-separated', 'description' => 'Several references.', 'value' => 'DE--1234,DE--1235'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
        $uses = [];
        $generator = $this->createResourceAttributeGenerator();

        // Act
        $result = $generator->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("new Parameter(name: 'orderReference', in: 'query', examples: new ArrayObject(['single' => new Example(summary: 'Exact match', value: 'DE--1234'), 'multiple' => new Example(summary: 'Comma-separated', description: 'Several references.', value: 'DE--1234,DE--1235')]))", $result);
        $this->assertStringNotContainsString("example: 'DE--1234'", $result);
        $this->assertContains('ApiPlatform\OpenApi\Model\Example', $uses);
        $this->assertContains('ArrayObject', $uses);
    }

    public function testGivenGetCollectionWithOpenapiContextParametersWhenGeneratingThenIncludesParametersSummaryAndResponses(): void
    {
        // Arrange
        $schema = [
            'name' => 'Customer',
            'shortName' => 'customers',
            'operations' => [
                'GetCollection' => [
                    'type' => 'GetCollection',
                    'openapiContext' => [
                        'summary' => 'List customers',
                        'parameters' => [
                            [
                                'name' => 'sort',
                                'in' => 'query',
                                'required' => false,
                                'description' => 'Sort field.',
                                'schema' => ['type' => 'string', 'enum' => ['email', '-email']],
                                'example' => '-email',
                            ],
                        ],
                        'responses' => [
                            200 => ['description' => 'Customers returned.'],
                            400 => ['description' => 'Unsupported sort field.'],
                        ],
                    ],
                ],
            ],
        ];
        $uses = [];
        $generator = $this->createResourceAttributeGenerator();

        // Act
        $result = $generator->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("summary: 'List customers'", $result);
        $this->assertStringContainsString("new Parameter(name: 'sort', in: 'query', description: 'Sort field.', required: false, schema: ['type' => 'string', 'enum' => ['email', '-email']], example: '-email')", $result);
        $this->assertStringContainsString("200 => new Response(description: 'Customers returned.')", $result);
        $this->assertStringContainsString("400 => new Response(description: 'Unsupported sort field.')", $result);
        $this->assertStringNotContainsString('requestBody:', $result);
        $this->assertContains('ApiPlatform\OpenApi\Model\Operation', $uses);
        $this->assertContains('ApiPlatform\OpenApi\Model\Parameter', $uses);
        $this->assertContains('ApiPlatform\OpenApi\Model\Response', $uses);
    }

    public function testGivenGetOperationWithoutOpenapiContextWhenGeneratingThenNoOpenApiOperationIsEmitted(): void
    {
        // Arrange
        $schema = [
            'name' => 'Customer',
            'shortName' => 'customers',
            'tags' => [],
            'operations' => [
                'Get' => ['type' => 'Get'],
            ],
        ];
        $uses = [];
        $generator = $this->createResourceAttributeGenerator();

        // Act
        $result = $generator->generate($schema, $uses);

        // Assert
        $this->assertStringNotContainsString('openapi:', $result);
        $this->assertNotContains('ApiPlatform\OpenApi\Model\Operation', $uses);
    }

    public function testGivenSchemaWithCustomTagsWhenGeneratingGetOperationThenIncludesTagsInOpenApiOperation(): void
    {
        // Arrange
        $schema = [
            'name' => 'Customer',
            'shortName' => 'customers',
            'tags' => ['User Management', 'V2'],
            'operations' => [
                'Get' => [],
            ],
        ];
        $uses = [];
        $generator = $this->createResourceAttributeGenerator();

        // Act
        $result = $generator->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString('new Get(', $result);
        $this->assertStringContainsString('openapi: new Operation(', $result);
        $this->assertStringContainsString("tags: ['User Management', 'V2']", $result);
        $this->assertContains('ApiPlatform\OpenApi\Model\Operation', $uses);
    }

    public function testGivenOperationWithOpenapiFalseWhenGeneratingThenOperationIsHiddenFromDocumentation(): void
    {
        // Arrange
        $schema = [
            'name' => 'CustomerAddress',
            'shortName' => 'customer-address',
            'tags' => ['Customer'],
            'operations' => [
                'getCustomerAddressesWithoutReference' => [
                    'type' => 'GetCollection',
                    'name' => 'getCustomerAddressesWithoutReference',
                    'uriTemplate' => '/customers/addresses',
                    'openapi' => false,
                ],
            ],
        ];
        $uses = [];
        $generator = $this->createResourceAttributeGenerator();

        // Act
        $result = $generator->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString('openapi: false', $result);
        $this->assertStringNotContainsString('new Operation(', $result);
        $this->assertNotContains('ApiPlatform\OpenApi\Model\Operation', $uses);
    }

    public function testGivenOperationWithNormalizationContextGenIdFalseWhenGeneratingThenIncludesNormalizationContextParameter(): void
    {
        // Arrange
        $schema = [
            'name' => 'Tokens',
            'shortName' => 'tokens',
            'operations' => [
                'Post' => [
                    'type' => 'Post',
                    'normalizationContext' => ['gen_id' => false],
                ],
            ],
        ];
        $uses = [];
        $generator = $this->createResourceAttributeGenerator();

        // Act
        $result = $generator->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("normalizationContext: ['gen_id' => false]", $result);
    }

    public function testGivenOperationWithDenormalizationContextWhenGeneratingThenIncludesDenormalizationContextParameter(): void
    {
        // Arrange
        $schema = [
            'name' => 'Customers',
            'shortName' => 'customers',
            'operations' => [
                'Patch' => [
                    'type' => 'Patch',
                    'denormalizationContext' => [
                        'groups' => ['customers:write'],
                        'disable_json_schema_serializer_groups' => false,
                    ],
                ],
            ],
        ];
        $uses = [];
        $generator = $this->createResourceAttributeGenerator();

        // Act
        $result = $generator->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString('denormalizationContext:', $result);
        $this->assertStringContainsString("'customers:write'", $result);
        $this->assertStringContainsString("'disable_json_schema_serializer_groups' => false", $result);
    }

    public function testGivenOperationWithoutOutputWhenGeneratingThenDoesNotIncludeOutputParameter(): void
    {
        // Arrange
        $schema = [
            'name' => 'Customer',
            'shortName' => 'customers',
            'operations' => [
                'Get' => [
                    'type' => 'Get',
                ],
            ],
        ];
        $uses = [];
        $generator = $this->createResourceAttributeGenerator();

        // Act
        $result = $generator->generate($schema, $uses);

        // Assert
        $this->assertStringNotContainsString('output:', $result);
    }

    public function testGivenPaginationEnabledWhenGeneratingThenIncludesPaginationEnabled(): void
    {
        // Arrange
        $schema = ['name' => 'Customer', 'shortName' => 'customers', 'paginationEnabled' => true, 'operations' => []];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString('paginationEnabled: true', $result);
    }

    public function testGivenPaginationMaximumItemsPerPageWhenGeneratingThenIncludesPaginationMaximumItemsPerPage(): void
    {
        // Arrange
        $schema = ['name' => 'Customer', 'shortName' => 'customers', 'paginationMaximumItemsPerPage' => 100, 'operations' => []];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString('paginationMaximumItemsPerPage: 100', $result);
    }

    public function testGivenPaginationClientEnabledWhenGeneratingThenIncludesPaginationClientEnabled(): void
    {
        // Arrange
        $schema = ['name' => 'Customer', 'shortName' => 'customers', 'paginationClientEnabled' => true, 'operations' => []];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString('paginationClientEnabled: true', $result);
    }

    public function testGivenPaginationClientItemsPerPageWhenGeneratingThenIncludesPaginationClientItemsPerPage(): void
    {
        // Arrange
        $schema = ['name' => 'Customer', 'shortName' => 'customers', 'paginationClientItemsPerPage' => true, 'operations' => []];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString('paginationClientItemsPerPage: true', $result);
    }

    public function testGivenResourceLevelSecurityWhenGeneratingThenIncludesSecurityInApiResourceAttribute(): void
    {
        // Arrange
        $schema = [
            'name' => 'Customer',
            'shortName' => 'customers',
            'security' => "is_granted('ROLE_USER')",
            'operations' => [],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("security: 'is_granted(\\'ROLE_USER\\')'", $result);
    }

    public function testGivenResourceLevelSecurityFieldsWhenGeneratingThenIncludesAllSecurityFieldsInApiResourceAttribute(): void
    {
        // Arrange
        $schema = [
            'name' => 'Customer',
            'shortName' => 'customers',
            'security' => "is_granted('ROLE_USER')",
            'securityMessage' => 'Access denied',
            'securityPostDenormalize' => "is_granted('ROLE_ADMIN')",
            'securityPostDenormalizeMessage' => 'Admin only',
            'securityPostValidation' => "is_granted('ROLE_SUPER_ADMIN')",
            'securityPostValidationMessage' => 'Super admin only',
            'operations' => [],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("security: 'is_granted(\\'ROLE_USER\\')'", $result);
        $this->assertStringContainsString("securityMessage: 'Access denied'", $result);
        $this->assertStringContainsString("securityPostDenormalize: 'is_granted(\\'ROLE_ADMIN\\')'", $result);
        $this->assertStringContainsString("securityPostDenormalizeMessage: 'Admin only'", $result);
        $this->assertStringContainsString("securityPostValidation: 'is_granted(\\'ROLE_SUPER_ADMIN\\')'", $result);
        $this->assertStringContainsString("securityPostValidationMessage: 'Super admin only'", $result);
    }

    public function testGivenResourceLevelOpenapiContextWhenGeneratingThenIncludesOpenapiContext(): void
    {
        // Arrange
        $schema = [
            'name' => 'Customer',
            'shortName' => 'customers',
            'openapiContext' => ['summary' => 'Customer resource'],
            'operations' => [],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("openapiContext: ['summary' => 'Customer resource']", $result);
    }

    public function testGivenOperationLevelProcessorWhenGeneratingThenIncludesProcessorInOperation(): void
    {
        // Arrange
        $schema = [
            'name' => 'Customer',
            'shortName' => 'customers',
            'operations' => [
                'Post' => [
                    'type' => 'Post',
                    'processor' => 'Spryker\Glue\Customer\Api\Processor\CustomersProcessor',
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString('processor: CustomersProcessor::class', $result);
        $this->assertContains('Spryker\Glue\Customer\Api\Processor\CustomersProcessor', $uses);
    }

    public function testGivenGetOperationDeclaresResponsesWhenGeneratingThenResponsesAppearDespiteNoRequestBody(): void
    {
        // Arrange
        $schema = [
            'name' => 'Stores',
            'shortName' => 'stores',
            'tags' => ['stores'],
            'operations' => [
                'Get' => [
                    'type' => 'Get',
                    'openapiContext' => [
                        'responses' => [
                            200 => ['description' => 'OK.'],
                            404 => ['description' => 'Not found.'],
                        ],
                    ],
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString(
            "200 => new Response(description: 'OK.')",
            $result,
        );
        $this->assertStringContainsString("404 => new Response(description: 'Not found.')", $result);
        $this->assertContains('ApiPlatform\OpenApi\Model\Response', $uses);
    }

    public function testGivenGetOperationDeclaresResponsesWithoutTagsWhenGeneratingThenOpenApiOperationIsStillEmitted(): void
    {
        // Arrange
        $schema = [
            'name' => 'Stores',
            'shortName' => 'stores',
            'operations' => [
                'Delete' => [
                    'type' => 'Delete',
                    'openapiContext' => [
                        'responses' => [
                            204 => ['description' => 'Deleted.'],
                        ],
                    ],
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("204 => new Response(description: 'Deleted.')", $result);
        $this->assertStringNotContainsString('tags:', $result);
        $this->assertContains('ApiPlatform\OpenApi\Model\Operation', $uses);
        $this->assertContains('ApiPlatform\OpenApi\Model\Response', $uses);
    }

    public function testGivenGetOperationDeclaresNoResponsesWhenGeneratingThenResponseImportIsNotAdded(): void
    {
        // Arrange
        $schema = [
            'name' => 'Stores',
            'shortName' => 'stores',
            'tags' => ['stores'],
            'operations' => [
                'Get' => [
                    'type' => 'Get',
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringNotContainsString('responses:', $result);
        $this->assertNotContains('ApiPlatform\OpenApi\Model\Response', $uses);
    }

    public function testGivenGetOperationDeclaresParametersWhenGeneratingThenTheyAppearAlongsideTheParameterImport(): void
    {
        // Arrange
        $schema = [
            'name' => 'CmsPages',
            'shortName' => 'cms-pages',
            'operations' => [
                'GetCollection' => [
                    'type' => 'GetCollection',
                    'openapiContext' => [
                        'parameters' => [
                            [
                                'name' => 'q',
                                'in' => 'query',
                                'required' => false,
                                'schema' => ['type' => 'string'],
                            ],
                        ],
                    ],
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("parameters: [\n", $result);
        $this->assertStringContainsString(
            "new Parameter(name: 'q', in: 'query', required: false, schema: ['type' => 'string']),",
            $result,
        );
        $this->assertContains('ApiPlatform\OpenApi\Model\Operation', $uses);
        $this->assertContains('ApiPlatform\OpenApi\Model\Parameter', $uses);
    }

    public function testGivenAnOperationDeclaringAControllerWhenGeneratingThenItIsReferencedByClassAndImported(): void
    {
        // Arrange
        $schema = [
            'name' => 'WishlistItems',
            'shortName' => 'wishlist-items',
            'operations' => [
                'Get' => [
                    'type' => 'Get',
                    'controller' => 'ApiPlatform\Symfony\Action\NotFoundAction',
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString('controller: NotFoundAction::class', $result);
        $this->assertContains('ApiPlatform\Symfony\Action\NotFoundAction', $uses);
    }

    public function testGivenAnOperationHiddenFromOpenApiWhenGeneratingThenOpenapiIsFalseAndItsDeclaredStatusesRideInExtraProperties(): void
    {
        // Arrange — an operation that is hidden but still declares responses. `openapi` holds either
        // `false` or an Operation object, never both, so the declared statuses travel as an extra
        // property the contract coverage gate can read back.
        $schema = [
            'name' => 'WishlistItems',
            'shortName' => 'wishlist-items',
            'tags' => ['wishlist-items'],
            'operations' => [
                'Get' => [
                    'type' => 'Get',
                    'openapi' => false,
                    'openapiContext' => [
                        'responses' => [
                            200 => ['description' => 'A single wishlist item.'],
                        ],
                    ],
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString('openapi: false', $result);
        $this->assertStringContainsString("extraProperties: ['declaredResponses' => ['0' => 200]]", $result);
        $this->assertStringNotContainsString('new Operation(', $result);
        $this->assertStringNotContainsString('responses:', $result);
        $this->assertNotContains('ApiPlatform\OpenApi\Model\Response as OpenApiResponse', $uses);
    }

    public function testGivenAHiddenOperationDeclaringNoResponsesWhenGeneratingThenNoExtraPropertiesAreEmitted(): void
    {
        // Arrange
        $schema = [
            'name' => 'WishlistItems',
            'shortName' => 'wishlist-items',
            'operations' => [
                'Get' => [
                    'type' => 'Get',
                    'openapi' => false,
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString('openapi: false', $result);
        $this->assertStringNotContainsString('extraProperties:', $result);
    }

    public function testGivenAnOperationDeclaringInputFormatsWhenGeneratingThenTheyAreRenderedAsTheInputFormatsParameter(): void
    {
        // Arrange
        $schema = [
            'name' => 'OauthToken',
            'shortName' => 'oauth-token',
            'operations' => [
                'Post' => [
                    'type' => 'Post',
                    'deserialize' => false,
                    'inputFormats' => ['form' => ['application/x-www-form-urlencoded']],
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("inputFormats: ['form' => ['0' => 'application/x-www-form-urlencoded']]", $result);
    }

    public function testGivenAnOperationDeclaringEmptyInputFormatsWhenGeneratingThenNoInputFormatsParameterIsEmitted(): void
    {
        // Arrange
        $schema = [
            'name' => 'OauthToken',
            'shortName' => 'oauth-token',
            'operations' => [
                'Post' => [
                    'type' => 'Post',
                    'inputFormats' => [],
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringNotContainsString('inputFormats:', $result);
    }

    public function testGivenAnOperationDeclaringHeadersWhenGeneratingThenTheyAreRenderedAsTheHeadersParameter(): void
    {
        // Arrange
        $schema = [
            'name' => 'IdentityProviderAccessTokens',
            'shortName' => 'identity-provider-access-tokens',
            'operations' => [
                'Post' => [
                    'type' => 'Post',
                    'headers' => ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache'],
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("headers: ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache']", $result);
    }

    public function testGivenAnOperationMarkedInternalWhenGeneratingThenTheFlagRidesInExtraProperties(): void
    {
        // Arrange
        $schema = [
            'name' => 'WishlistItems',
            'shortName' => 'wishlist-items',
            'operations' => [
                'Get' => [
                    'type' => 'Get',
                    'internal' => true,
                    'controller' => 'ApiPlatform\Symfony\Action\NotFoundAction',
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("extraProperties: ['internal' => true]", $result);
        $this->assertStringContainsString('controller: NotFoundAction::class', $result);
    }

    public function testGivenDeclaredCodesWhenGeneratingAVisibleOperationThenTheyRideInExtraProperties(): void
    {
        // Arrange
        $schema = [
            'name' => 'Carts',
            'shortName' => 'carts',
            'tags' => ['carts'],
            'operations' => [
                'Patch' => [
                    'type' => 'Patch',
                    'openapiContext' => [
                        'responses' => [
                            200 => ['description' => 'Updated.'],
                            422 => ['description' => 'Rejected.', 'codes' => ['3303', '3301']],
                        ],
                    ],
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("extraProperties: ['declaredErrorCodes' => ['422' => ['0' => '3301', '1' => '3303']]]", $result);
        $this->assertStringContainsString('new Operation(', $result);
    }

    public function testGivenStorefrontSharedErrorCodesWhenGeneratingThenTheyRideInExtraPropertiesApartFromTheDeclaredCodes(): void
    {
        // Arrange
        $schema = [
            'name' => 'Carts',
            'shortName' => 'carts',
            'tags' => ['carts'],
            'operations' => [
                'Get' => [
                    'type' => 'Get',
                    'openapiContext' => [
                        'responses' => [
                            200 => ['description' => 'Returned.'],
                            403 => ['description' => 'Forbidden.', 'codes' => ['802']],
                        ],
                    ],
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createStorefrontResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("extraProperties: ['declaredErrorCodes' => ['403' => ['0' => '802']], 'sharedErrorCodes' => ['403' => ['0' => '803']]]", $result);
    }

    public function testGivenDeclaredCodesWhenGeneratingAHiddenOperationThenTheyRideInExtraPropertiesNextToDeclaredResponses(): void
    {
        // Arrange
        $schema = [
            'name' => 'Carts',
            'shortName' => 'carts',
            'operations' => [
                'Get' => [
                    'type' => 'Get',
                    'openapi' => false,
                    'openapiContext' => [
                        'responses' => [
                            400 => ['description' => 'Missing id.', 'codes' => ['104']],
                        ],
                    ],
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("extraProperties: ['declaredErrorCodes' => ['400' => ['0' => '104']], 'declaredResponses' => ['0' => 400]]", $result);
    }

    public function testGivenErrorMappingsWhenGeneratingThenTheyRideInTheResourceExtraProperties(): void
    {
        // Arrange
        $schema = [
            'name' => 'Carts',
            'shortName' => 'carts',
            'errorMappings' => [
                ['source' => 'Spryker\\Glue\\CartsRestApi\\CartsRestApiConfig::getErrorIdentifierToRestErrorMapping', 'notAnswered' => ['1507' => 'Legacy merge only.']],
            ],
            'operations' => ['Get' => ['type' => 'Get']],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString(
            "extraProperties: ['errorMappings' => ['0' => ['source' => 'Spryker\\Glue\\CartsRestApi\\CartsRestApiConfig::getErrorIdentifierToRestErrorMapping', 'notAnswered' => ['1507' => 'Legacy merge only.']]]]",
            $result,
        );
    }

    public function testGivenIncludesWhenGeneratingThenEachRelationshipRidesInResourceExtraPropertiesWithItsGetOperations(): void
    {
        // Arrange
        $schema = [
            'name' => 'Carts',
            'shortName' => 'carts',
            'includes' => [['relationshipName' => 'items', 'targetResource' => 'CartItems']],
            'operations' => ['Get' => ['type' => 'Get'], 'GetCollection' => ['type' => 'GetCollection'], 'Post' => ['type' => 'Post']],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("extraProperties: ['declaredIncludes' => ['items' => ['0' => 'Get', '1' => 'GetCollection']]]", $result);
    }

    public function testGivenIncludedOnWhenGeneratingThenOnlyTheNamedOperationTypesAreListed(): void
    {
        // Arrange
        $schema = [
            'name' => 'Carts',
            'shortName' => 'carts',
            'includes' => [['relationshipName' => 'vouchers', 'targetResource' => 'Vouchers', 'includedOn' => ['Get']]],
            'operations' => ['Get' => ['type' => 'Get'], 'GetCollection' => ['type' => 'GetCollection']],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("extraProperties: ['declaredIncludes' => ['vouchers' => ['0' => 'Get']]]", $result);
    }

    public function testGivenOperationWithMcpWhenGeneratingThenTheToolRunsTheOperationWithTheGeneratedInput(): void
    {
        // Arrange
        $schema = [
            'name' => 'HealthCheck',
            'shortName' => 'health-check',
            'description' => 'Resource description',
            'operations' => [
                'GetCollection' => [
                    'type' => 'GetCollection',
                    'uriTemplate' => '/health-check',
                    'description' => 'Operation description',
                    'mcp' => [
                        'name' => 'health-check',
                        'title' => 'Health check',
                        'annotations' => ['readOnlyHint' => true],
                    ],
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses, ['health-check' => 'Generated\Api\Storefront\HealthCheck\HealthCheckMcpToolInput']);

        // Assert
        $this->assertStringContainsString("'health-check' => new McpTool(", $result);
        $this->assertStringContainsString("name: 'health-check'", $result);
        $this->assertStringContainsString("title: 'Health check'", $result);
        $this->assertStringContainsString("description: 'Operation description'", $result);
        $this->assertStringContainsString('input: HealthCheckMcpToolInput::class', $result);
        $this->assertStringContainsString('provider: ToolProvider::class', $result);
        $this->assertStringContainsString('processor: McpOperationToolProcessor::class', $result);
        $this->assertStringContainsString('structuredContent: false', $result);
        $this->assertStringContainsString("annotations: ['readOnlyHint' => true]", $result);
        $this->assertStringContainsString("extraProperties: ['mcpSourceOperation' => ['type' => 'GetCollection', 'uriTemplate' => '/health-check']]", $result);
        $this->assertContains(McpTool::class, $uses);
        $this->assertContains(ToolProvider::class, $uses);
        $this->assertContains(McpOperationToolProcessor::class, $uses);
        $this->assertContains('Generated\Api\Storefront\HealthCheck\HealthCheckMcpToolInput', $uses);
    }

    public function testGivenItemOperationWithShortFormMcpWhenGeneratingThenTheToolHasTheDefaultNameAndDescription(): void
    {
        // Arrange
        $schema = [
            'name' => 'Stores',
            'shortName' => 'stores',
            'description' => 'Resource description',
            'operations' => ['Get' => ['type' => 'Get', 'mcp' => true]],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("'stores-get' => new McpTool(", $result);
        $this->assertStringContainsString("description: 'Resource description'", $result);
        $this->assertStringContainsString('structuredContent: false', $result);
        $this->assertStringContainsString("extraProperties: ['mcpSourceOperation' => ['type' => 'Get']]", $result);
    }

    public function testGivenToolWithStructuredContentWhenGeneratingThenTheToolHasStructuredContent(): void
    {
        // Arrange
        $schema = [
            'name' => 'Stores',
            'shortName' => 'stores',
            'operations' => ['Get' => ['type' => 'Get', 'mcp' => ['structuredContent' => true]]],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString('structuredContent: true', $result);
    }

    public function testGivenToolWithBracketedQueryParametersWhenGeneratingThenTheSourceOperationMapsTheArgumentsToTheQueryNames(): void
    {
        // Arrange
        $schema = [
            'name' => 'Merchants',
            'shortName' => 'merchants',
            'operations' => [
                'GetCollection' => [
                    'type' => 'GetCollection',
                    'uriTemplate' => '/merchants',
                    'mcp' => true,
                    'openapiContext' => [
                        'parameters' => [
                            ['name' => 'page[limit]', 'in' => 'query'],
                            ['name' => 'locale', 'in' => 'query'],
                        ],
                    ],
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString("extraProperties: ['mcpSourceOperation' => ['type' => 'GetCollection', 'uriTemplate' => '/merchants', 'queryParameterNames' => ['pageLimit' => 'page[limit]']]]", $result);
    }

    public function testGivenOperationWithoutMcpWhenGeneratingThenNoToolIsGenerated(): void
    {
        // Arrange
        $schema = [
            'name' => 'Stores',
            'shortName' => 'stores',
            'operations' => ['Get' => ['type' => 'Get'], 'GetCollection' => ['type' => 'GetCollection', 'mcp' => false]],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringNotContainsString('mcp:', $result);
        $this->assertNotContains(McpTool::class, $uses);
    }

    /**
     * @dataProvider provideMcpToolSecurity
     *
     * @param array<string, mixed> $schema
     */
    public function testGivenSecuredOperationOrResourceWhenGeneratingThenTheToolCarriesTheSecurityOfTheOperation(
        array $schema,
        string $expectedSecurity,
        string $expectedSecurityMessage
    ): void {
        // Arrange
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $mcpPart = substr($result, (int)strpos($result, 'mcp: ['));
        $this->assertStringContainsString(sprintf('security: %s', $expectedSecurity), $mcpPart);
        $this->assertStringContainsString(sprintf("securityMessage: '%s'", $expectedSecurityMessage), $mcpPart);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function provideMcpToolSecurity(): array
    {
        return [
            'operation security' => [
                [
                    'name' => 'HealthCheck',
                    'shortName' => 'health-check',
                    'security' => "is_granted('ROLE_USER')",
                    'operations' => [
                        'GetCollection' => [
                            'type' => 'GetCollection',
                            'security' => "is_granted('ROLE_CUSTOMER')",
                            'securityMessage' => 'Customer only.',
                            'mcp' => true,
                        ],
                    ],
                ],
                "'is_granted(\\'ROLE_CUSTOMER\\')'",
                'Customer only.',
            ],
            'resource security with anonymous customers' => [
                [
                    'name' => 'Carts',
                    'shortName' => 'carts',
                    'security' => "is_granted('ROLE_CUSTOMER')",
                    'securityMessage' => 'Customer only.',
                    'securityAnonymousAuthRequired' => true,
                    'operations' => ['Get' => ['type' => 'Get', 'mcp' => true]],
                ],
                "'is_granted(\\'ROLE_CUSTOMER\\') or request.headers.has(\\'X-Anonymous-Customer-Unique-Id\\')'",
                'Customer only.',
            ],
        ];
    }

    public function testGivenMcpToolTextWithQuotesAndBackslashesWhenGeneratingThenTheGeneratedLiteralsAreEscapedForSingleQuotes(): void
    {
        // Arrange
        $text = <<<'TEXT'
        Use "storage" or 'search' in C:\path\
        TEXT;
        $expectedLiteral = <<<'PHP'
        'Use "storage" or \'search\' in C:\\path\\'
        PHP;
        $schema = [
            'name' => 'HealthCheck',
            'shortName' => 'health-check',
            'operations' => [
                'GetCollection' => [
                    'type' => 'GetCollection',
                    'mcp' => [
                        'description' => $text,
                        'annotations' => ['title' => $text, 'readOnlyHint' => true],
                    ],
                ],
            ],
        ];
        $uses = [];

        // Act
        $result = $this->createResourceAttributeGenerator()->generate($schema, $uses);

        // Assert
        $this->assertStringContainsString(sprintf('description: %s', $expectedLiteral), $result);
        $this->assertStringContainsString(sprintf("annotations: ['title' => %s, 'readOnlyHint' => true]", $expectedLiteral), $result);
    }

    protected function createStorefrontResourceAttributeGenerator(): ResourceAttributeGenerator
    {
        $mediaTypeFormatterRegistry = $this->createMock(MediaTypeFormatterRegistry::class);
        $mediaTypeFormatterRegistry->method('getFormattersForMediaTypes')->willReturn([]);
        $declaredErrorCodeResolver = new DeclaredErrorCodeResolver(new ApiPlatformConfig([], '', '', [ApiPlatformConfig::API_TYPE_STOREFRONT], false));

        return new ResourceAttributeGenerator(
            new OpenApiOperationBuilder($mediaTypeFormatterRegistry, [], $declaredErrorCodeResolver),
            $declaredErrorCodeResolver,
            new McpToolSchemaResolver(),
        );
    }

    protected function createResourceAttributeGenerator(): ResourceAttributeGenerator
    {
        $mediaTypeFormatterRegistry = $this->createMock(MediaTypeFormatterRegistry::class);
        $mediaTypeFormatterRegistry->method('getFormattersForMediaTypes')->willReturn([]);

        $this->tester->getContainer()->set(
            OpenApiOperationBuilder::class,
            new OpenApiOperationBuilder($mediaTypeFormatterRegistry, [], new DeclaredErrorCodeResolver()),
        );

        return $this->tester->getContainer()->get(ResourceAttributeGenerator::class);
    }
}
