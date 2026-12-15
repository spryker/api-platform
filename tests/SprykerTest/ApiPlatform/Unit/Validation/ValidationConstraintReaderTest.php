<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\ApiPlatform\Unit\Validation;

use Codeception\Test\Unit;
use Spryker\ApiPlatform\Validation\ValidationConstraintReader;
use SprykerTest\ApiPlatform\ApiUnitTester;
use Symfony\Component\Validator\Constraints\GreaterThan;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Sequentially;
use Symfony\Component\Validator\Constraints\Type;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group ApiPlatform
 * @group Unit
 * @group Validation
 * @group ValidationConstraintReaderTest
 * Add your own group annotations below this line
 */
class ValidationConstraintReaderTest extends Unit
{
    public function testGivenConstraintsInsideSequentiallyWhenReadingThenTheNestedConstraintsAreReturnedInOrder(): void
    {
        // Arrange
        $reader = new ValidationConstraintReader();

        // Act
        $constraints = $reader->getConstraintsForGroups(get_class($this->createResource()), 'sequentialValue', [ApiUnitTester::VALIDATION_GROUP_CREATE]);

        // Assert
        $this->assertSame([NotBlank::class, Type::class, GreaterThan::class], array_map('get_class', $constraints));
    }

    public function testGivenSequentiallyOfAnotherGroupWhenReadingThenItsConstraintsAreSkipped(): void
    {
        // Arrange
        $reader = new ValidationConstraintReader();

        // Act
        $constraints = $reader->getConstraintsForGroups(get_class($this->createResource()), 'sequentialValue', [ApiUnitTester::VALIDATION_GROUP_UPDATE]);

        // Assert
        $this->assertSame([], $constraints);
    }

    protected function createResource(): object
    {
        return new class {
            #[Sequentially(constraints: [new NotBlank(groups: [ApiUnitTester::VALIDATION_GROUP_CREATE]), new Type(type: 'numeric', groups: [ApiUnitTester::VALIDATION_GROUP_CREATE]), new GreaterThan(value: 0, groups: [ApiUnitTester::VALIDATION_GROUP_CREATE])], groups: [ApiUnitTester::VALIDATION_GROUP_CREATE])]
            public ?int $sequentialValue = null;
        };
    }
}
