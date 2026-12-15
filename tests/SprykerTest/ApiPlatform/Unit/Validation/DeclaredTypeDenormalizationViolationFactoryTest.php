<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\ApiPlatform\Unit\Validation;

use ApiPlatform\Metadata\Patch;
use ApiPlatform\State\DenormalizationViolationFactoryInterface;
use ApiPlatform\Validator\DenormalizationViolationFactory;
use ApiPlatform\Validator\Exception\ValidationException;
use Codeception\Test\Unit;
use Spryker\ApiPlatform\Validation\DeclaredTypeDenormalizationViolationFactory;
use Spryker\ApiPlatform\Validation\ValidationConstraintReader;
use SprykerTest\ApiPlatform\ApiUnitTester;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Sequentially;
use Symfony\Component\Validator\Constraints\Type;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Validation;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group ApiPlatform
 * @group Unit
 * @group Validation
 * @group DeclaredTypeDenormalizationViolationFactoryTest
 * Add your own group annotations below this line
 */
class DeclaredTypeDenormalizationViolationFactoryTest extends Unit
{
    protected const string NON_NUMERIC = 'abc';

    protected const string PROPERTY_NUMERIC_VALUE = 'numericValue';

    public const string MESSAGE_WHOLE_NUMBER = 'Provide a whole number.';

    public function testGivenATypeConstraintWithTheDefaultMessageWhenHandlingThenTheMessageNamesTheDeclaredType(): void
    {
        // Arrange
        $factory = $this->createFactory();

        // Act
        $violation = $this->handleTypeMismatch($factory, static::PROPERTY_NUMERIC_VALUE);

        // Assert
        $this->assertSame('This value should be of type numeric.', $violation->getMessage());
        $this->assertSame(static::PROPERTY_NUMERIC_VALUE, $violation->getPropertyPath());
        $this->assertInstanceOf(Type::class, $violation->getConstraint());
    }

    public function testGivenATypeConstraintWithItsOwnMessageWhenHandlingThenThatMessageIsKept(): void
    {
        // Arrange
        $factory = $this->createFactory();

        // Act
        $message = $this->handleTypeMismatch($factory, 'integerValue')->getMessage();

        // Assert
        $this->assertSame('This value should be of type integer.', $message);
    }

    public function testGivenATypeConstraintInsideSequentiallyWhenHandlingThenTheMessageNamesTheDeclaredType(): void
    {
        // Arrange
        $factory = $this->createFactory();

        // Act
        $violation = $this->handleTypeMismatch($factory, 'sequentialNumericValue');

        // Assert
        $this->assertSame('This value should be of type numeric.', $violation->getMessage());
        $this->assertInstanceOf(Type::class, $violation->getConstraint());
    }

    public function testGivenATypeConstraintWithItsOwnMessageInsideSequentiallyWhenHandlingThenThatMessageIsUsed(): void
    {
        // Arrange
        $factory = $this->createFactory();

        // Act
        $message = $this->handleTypeMismatch($factory, 'sequentialIntegerValue')->getMessage();

        // Assert
        $this->assertSame(static::MESSAGE_WHOLE_NUMBER, $message);
    }

    public function testGivenNoTypeConstraintWhenHandlingThenTheViolationIsLeftAsApiPlatformBuiltIt(): void
    {
        // Arrange
        $factory = $this->createFactory();

        // Act
        $message = $this->handleTypeMismatch($factory, 'requiredValue')->getMessage();

        // Assert
        $this->assertSame($this->handleTypeMismatch($this->createApiPlatformFactory(), 'requiredValue')->getMessage(), $message);
    }

    public function testGivenANullValueOnANotBlankPropertyWhenHandlingThenTheNotBlankViolationIsLeftAsApiPlatformBuiltIt(): void
    {
        // Arrange
        $factory = $this->createFactory();

        // Act
        $violation = $this->handleInvalidValue($factory, 'requiredValue', null);

        // Assert
        $this->assertInstanceOf(NotBlank::class, $violation->getConstraint());
        $this->assertSame($this->handleInvalidValue($this->createApiPlatformFactory(), 'requiredValue', null)->getMessage(), $violation->getMessage());
    }

    public function testGivenATypeConstraintOfAnotherValidationGroupWhenHandlingThenTheViolationIsLeftAsApiPlatformBuiltIt(): void
    {
        // Arrange
        $factory = $this->createFactory();

        // Act
        $message = $this->handleTypeMismatch($factory, 'otherGroupNumericValue')->getMessage();

        // Assert
        $this->assertSame($this->handleTypeMismatch($this->createApiPlatformFactory(), 'otherGroupNumericValue')->getMessage(), $message);
    }

    protected function createFactory(): DeclaredTypeDenormalizationViolationFactory
    {
        return new DeclaredTypeDenormalizationViolationFactory($this->createApiPlatformFactory(), new IdentityTranslator(), new ValidationConstraintReader());
    }

    protected function createApiPlatformFactory(): DenormalizationViolationFactory
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();

        return new DenormalizationViolationFactory($validator, new IdentityTranslator());
    }

    protected function handleTypeMismatch(DenormalizationViolationFactoryInterface $factory, string $property): ConstraintViolationInterface
    {
        return $this->handleInvalidValue($factory, $property, static::NON_NUMERIC);
    }

    protected function handleInvalidValue(
        DenormalizationViolationFactoryInterface $factory,
        string $property,
        mixed $invalidValue
    ): ConstraintViolationInterface {
        $resource = new class {
            #[Type(type: 'numeric', groups: [ApiUnitTester::VALIDATION_GROUP_UPDATE])]
            public ?int $numericValue = null;

            #[Type(type: 'integer', message: 'This value should be of type integer.', groups: [ApiUnitTester::VALIDATION_GROUP_UPDATE])]
            public ?int $integerValue = null;

            #[NotBlank(groups: [ApiUnitTester::VALIDATION_GROUP_UPDATE])]
            public ?int $requiredValue = null;

            #[Sequentially(constraints: [new NotBlank(groups: [ApiUnitTester::VALIDATION_GROUP_UPDATE]), new Type(type: 'numeric', groups: [ApiUnitTester::VALIDATION_GROUP_UPDATE])], groups: [ApiUnitTester::VALIDATION_GROUP_UPDATE])]
            public ?int $sequentialNumericValue = null;

            #[Sequentially(constraints: [new Type(type: 'integer', message: DeclaredTypeDenormalizationViolationFactoryTest::MESSAGE_WHOLE_NUMBER, groups: [ApiUnitTester::VALIDATION_GROUP_UPDATE])], groups: [ApiUnitTester::VALIDATION_GROUP_UPDATE])]
            public ?int $sequentialIntegerValue = null;

            #[NotBlank(groups: [ApiUnitTester::VALIDATION_GROUP_UPDATE])]
            #[Type(type: 'numeric', groups: [ApiUnitTester::VALIDATION_GROUP_CREATE])]
            public ?int $otherGroupNumericValue = null;
        };
        $operation = new Patch(class: get_class($resource), validationContext: ['groups' => [ApiUnitTester::VALIDATION_GROUP_UPDATE]]);
        $exception = NotNormalizableValueException::createForUnexpectedDataType('Unexpected type.', $invalidValue, ['int', 'null'], $property, true);

        try {
            $factory->handle($exception, $operation);
        } catch (ValidationException $validationException) {
            return $validationException->getConstraintViolationList()->get(0);
        }

        $this->fail('The factory raised no violation.');
    }
}
