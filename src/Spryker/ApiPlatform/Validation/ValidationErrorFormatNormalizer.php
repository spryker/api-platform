<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\ApiPlatform\Validation;

use Spryker\ApiPlatform\Validation\Trait\ValidationMessageTranslationTrait;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Splits single-error validation responses (where all violations are concatenated
 * with newlines in one detail string) into separate error objects with code 901
 * and "property => message" format, matching the old REST API behavior.
 */
class ValidationErrorFormatNormalizer
{
    use ValidationMessageTranslationTrait;

    protected const string ERROR_CODE_VALIDATION = '901';

    protected const string MESSAGE_TEMPLATE_FIELD_MISSING = 'This field is missing.';

    /**
     * Matches a validation detail that begins with a `property: ` prefix, where the property may be a
     * plain name, a Symfony bracket path (`parent[child][0]`) or a dotted cascade path (`parent.child`).
     */
    protected const string REGEX_DETAIL_PROPERTY_PREFIX = '/^(?<path>(?:\w+|\[[^\]\n]*\])(?:\[[^\]\n]*\]|\.\w+)*): /';

    protected const string REGEX_GROUP_PATH = 'path';

    public function __construct(protected TranslatorInterface $translator)
    {
    }

    /**
     * Returns the split errors, or null when the errors are not a single concatenated validation detail.
     *
     * @param array<int, array<string, mixed>> $errors
     * @param array<string>|null $submittedFields
     *
     * @return array<int, array<string, mixed>>|null
     */
    public function normalize(array $errors, ?array $submittedFields): ?array
    {
        if (!$this->isConcatenatedPropertyDetail($errors)) {
            return null;
        }

        $lines = array_filter(explode("\n", $errors[0]['detail']), static fn (string $line): bool => $line !== '');
        $normalizedErrors = [];

        foreach ($lines as $line) {
            $normalizedErrors[] = [
                'code' => static::ERROR_CODE_VALIDATION,
                'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'detail' => $this->formatDetailLine($line, $submittedFields),
            ];
        }

        return $normalizedErrors;
    }

    /**
     * @param array<int, array<string, mixed>> $errors
     */
    protected function isConcatenatedPropertyDetail(array $errors): bool
    {
        if (count($errors) !== 1) {
            return false;
        }

        $detail = $errors[0]['detail'] ?? null;

        return is_string($detail) && preg_match(static::REGEX_DETAIL_PROPERTY_PREFIX, $detail) === 1;
    }

    /**
     * @param array<string>|null $submittedFields
     */
    protected function formatDetailLine(string $line, ?array $submittedFields): string
    {
        if (!preg_match(static::REGEX_DETAIL_PROPERTY_PREFIX, $line, $matches)) {
            return $line;
        }

        $fieldName = $this->normalizePropertyPath($matches[static::REGEX_GROUP_PATH]);
        $message = substr($line, strlen($matches[0]));

        if ($this->isUnsubmittedTopLevelField($fieldName, $submittedFields)) {
            $message = $this->translateValidationMessage(static::MESSAGE_TEMPLATE_FIELD_MISSING);
        }

        return $fieldName . ' => ' . $message;
    }

    /**
     * @param array<string>|null $submittedFields
     */
    protected function isUnsubmittedTopLevelField(string $fieldName, ?array $submittedFields): bool
    {
        return $submittedFields !== null && !str_contains($fieldName, '.') && !in_array($fieldName, $submittedFields, true);
    }

    /**
     * Converts Symfony Validator's bracket property-path notation to Spryker's dot notation.
     * Examples:
     *  - `parent` → `parent`
     *  - `parent[child]` → `parent.child`
     *  - `parent[items][0][sku]` → `parent.items.0.sku`
     */
    protected function normalizePropertyPath(string $propertyPath): string
    {
        return rtrim(str_replace(['[', ']'], ['.', ''], $propertyPath), '.');
    }

    protected function getTranslator(): TranslatorInterface
    {
        return $this->translator;
    }
}
