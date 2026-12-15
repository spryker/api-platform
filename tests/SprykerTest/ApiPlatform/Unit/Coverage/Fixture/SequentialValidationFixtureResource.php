<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\ApiPlatform\Unit\Coverage\Fixture;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PositiveOrZero;
use Symfony\Component\Validator\Constraints\Sequentially;
use Symfony\Component\Validator\Constraints\Type;

#[ApiResource(
    operations: [
        new Patch(
            uriTemplate: '/sequential-values/{reference}',
            openapi: new Operation(
                responses: [
                    '200' => new OpenApiResponse(description: 'Values updated.'),
                    '422' => new OpenApiResponse(description: 'Invalid value.'),
                ],
            ),
            validationContext: ['groups' => ['sequential-values:update']],
        ),
    ],
    shortName: 'sequential-values',
)]
class SequentialValidationFixtureResource
{
    #[ApiProperty(identifier: true)]
    public ?string $reference = null;

    #[Sequentially(constraints: [new Type(type: 'numeric', groups: ['sequential-values:update']), new PositiveOrZero(groups: ['sequential-values:update'])], groups: ['sequential-values:update'])]
    public ?string $value = null;

    /**
     * @var array<string, mixed>
     */
    #[All(constraints: [new Sequentially(constraints: [new Type(type: 'numeric', groups: ['sequential-values:update']), new PositiveOrZero(groups: ['sequential-values:update'])], groups: ['sequential-values:update'])], groups: ['sequential-values:update'])]
    public array $valueMap = [];

    /**
     * @var array<int, mixed>
     */
    #[All(constraints: [new Collection(fields: ['item' => [new Sequentially(constraints: [new NotBlank(groups: ['sequential-values:update']), new Type(type: 'numeric', groups: ['sequential-values:update']), new GreaterThanOrEqual(value: 0, groups: ['sequential-values:update'])], groups: ['sequential-values:update'])]], allowExtraFields: true, groups: ['sequential-values:update'])], groups: ['sequential-values:update'])]
    public array $rows = [];
}
