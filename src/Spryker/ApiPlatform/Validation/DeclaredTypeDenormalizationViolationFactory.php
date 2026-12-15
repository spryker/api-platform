<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\ApiPlatform\Validation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\DenormalizationViolationFactoryInterface;
use ApiPlatform\Validator\Exception\ValidationException;
use Spryker\ApiPlatform\Validation\Trait\ValidationMessageTranslationTrait;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Exception\PartialDenormalizationException;
use Symfony\Component\Validator\Constraints\Type;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Contracts\Translation\TranslatorInterface;

class DeclaredTypeDenormalizationViolationFactory implements DenormalizationViolationFactoryInterface
{
    use ValidationMessageTranslationTrait;

    protected const string PLACEHOLDER_TYPE = '{{ type }}';

    protected const string TYPE_SEPARATOR = '|';

    protected const string VALIDATION_CONTEXT_GROUPS = 'groups';

    public function __construct(
        protected DenormalizationViolationFactoryInterface $decorated,
        protected TranslatorInterface $translator,
        protected ValidationConstraintReader $validationConstraintReader,
    ) {
    }

    public function handle(NotNormalizableValueException|PartialDenormalizationException $exception, Operation $operation): void
    {
        try {
            $this->decorated->handle($exception, $operation);
        } catch (ValidationException $validationException) {
            throw new ValidationException($this->renderDeclaredTypes($validationException->getConstraintViolationList(), $operation));
        }
    }

    /**
     * @param iterable<\Symfony\Component\Validator\ConstraintViolationInterface> $violations
     */
    protected function renderDeclaredTypes(iterable $violations, Operation $operation): ConstraintViolationList
    {
        $renderedViolations = new ConstraintViolationList();

        foreach ($violations as $violation) {
            $renderedViolations->add($this->renderDeclaredType($violation, $operation));
        }

        return $renderedViolations;
    }

    protected function renderDeclaredType(ConstraintViolationInterface $violation, Operation $operation): ConstraintViolationInterface
    {
        $typeConstraint = $this->findTypeConstraint($violation, $operation);

        if ($typeConstraint === null) {
            return $violation;
        }

        $declaredType = implode(static::TYPE_SEPARATOR, (array)$typeConstraint->type);

        return new ConstraintViolation(
            $this->translateValidationMessage($typeConstraint->message, [static::PLACEHOLDER_TYPE => $declaredType]),
            $typeConstraint->message,
            $violation->getParameters(),
            $violation->getRoot(),
            $violation->getPropertyPath(),
            $violation->getInvalidValue(),
            $violation->getPlural(),
            $violation->getCode(),
            $typeConstraint,
            $violation->getCause(),
        );
    }

    protected function findTypeConstraint(ConstraintViolationInterface $violation, Operation $operation): ?Type
    {
        $constraint = $violation->getConstraint();

        if (!$constraint instanceof Type) {
            return null;
        }

        if ($this->hasDeclaredType($constraint)) {
            return $constraint;
        }

        return $this->findDeclaredTypeConstraint($operation, $violation->getPropertyPath());
    }

    protected function findDeclaredTypeConstraint(Operation $operation, string $propertyPath): ?Type
    {
        $resourceClass = $operation->getClass();

        if ($resourceClass === null) {
            return null;
        }

        foreach ($this->validationConstraintReader->getConstraintsForGroups($resourceClass, $propertyPath, $this->getValidationGroups($operation)) as $constraint) {
            if ($constraint instanceof Type && $this->hasDeclaredType($constraint)) {
                return $constraint;
            }
        }

        return null;
    }

    /**
     * @return array<string>
     */
    protected function getValidationGroups(Operation $operation): array
    {
        $validationGroups = ($operation->getValidationContext() ?? [])[static::VALIDATION_CONTEXT_GROUPS] ?? [];

        return is_array($validationGroups) ? array_values(array_filter($validationGroups, 'is_string')) : [];
    }

    protected function hasDeclaredType(Type $typeConstraint): bool
    {
        return (array)$typeConstraint->type !== [];
    }

    protected function getTranslator(): TranslatorInterface
    {
        return $this->translator;
    }
}
