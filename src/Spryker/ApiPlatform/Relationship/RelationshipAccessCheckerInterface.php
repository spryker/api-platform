<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\ApiPlatform\Relationship;

interface RelationshipAccessCheckerInterface
{
    /**
     * Tells whether the caller may read the target resource of a relationship through the URI variables the
     * relationship supplies. Evaluates the `security` of the read operation of the target resource, as API Platform
     * does for the route of that resource.
     *
     * @param array<string, mixed> $relationshipConfig One entry of the `api_platform.relationships` parameter.
     * @param array<string, mixed> $uriVariables
     * @param array<string, mixed> $context
     */
    public function isGranted(array $relationshipConfig, array $uriVariables, array $context): bool;
}
