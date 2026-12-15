<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use ApiPlatform\JsonApi\State\JsonApiProvider;
use ApiPlatform\JsonApi\Util\ResourceLinkageResolver;
use ApiPlatform\Serializer\Filter\PropertyFilter;
use ApiPlatform\Serializer\SerializerContextBuilder;
use ApiPlatform\State\DenormalizationViolationFactoryInterface;
use ApiPlatform\State\ErrorProvider;
use Spryker\ApiPlatform\Cache\ApiResourceCacheWarmer;
use Spryker\ApiPlatform\Command\ApiCollectionsReportCommand;
use Spryker\ApiPlatform\Command\ApiDebugCommand;
use Spryker\ApiPlatform\Command\ApiGenerateCommand;
use Spryker\ApiPlatform\Configuration\ApiPlatformConfig;
use Spryker\ApiPlatform\Error\JsonApiErrorResponseFactory;
use Spryker\ApiPlatform\EventSubscriber\AcceptHeaderFallbackSubscriber;
use Spryker\ApiPlatform\EventSubscriber\AcceptLanguageLocaleSubscriber;
use Spryker\ApiPlatform\EventSubscriber\BackendAcceptLanguageLocaleSubscriber;
use Spryker\ApiPlatform\EventSubscriber\ContentTypeHeaderFallbackSubscriber;
use Spryker\ApiPlatform\EventSubscriber\ETagResponseSubscriber;
use Spryker\ApiPlatform\EventSubscriber\GlueApiExceptionSubscriber;
use Spryker\ApiPlatform\EventSubscriber\JsonApiContentTypeCleanupSubscriber;
use Spryker\ApiPlatform\EventSubscriber\JsonApiRequestValidatorSubscriber;
use Spryker\ApiPlatform\EventSubscriber\JsonApiResponseBodySubscriber;
use Spryker\ApiPlatform\EventSubscriber\MessengerInMemoryTraySubscriber;
use Spryker\ApiPlatform\EventSubscriber\OAuthExceptionSubscriber;
use Spryker\ApiPlatform\EventSubscriber\PathNormalizationRequestSubscriber;
use Spryker\ApiPlatform\Generator\CanonicalObjectRegistry;
use Spryker\ApiPlatform\Generator\ClassGenerator;
use Spryker\ApiPlatform\Generator\ConstraintFormatter;
use Spryker\ApiPlatform\Generator\DeclaredErrorCodeResolver;
use Spryker\ApiPlatform\Generator\FqcnConstraintResolver;
use Spryker\ApiPlatform\Generator\McpToolInputClassGenerator;
use Spryker\ApiPlatform\Generator\MediaType\MediaTypeFormatterRegistry;
use Spryker\ApiPlatform\Generator\NestedObjectClassGenerator;
use Spryker\ApiPlatform\Generator\NestedObjectValidationLifter;
use Spryker\ApiPlatform\Generator\OpenApiOperationBuilder;
use Spryker\ApiPlatform\Generator\PropertyAttributeGenerator;
use Spryker\ApiPlatform\Generator\RelationshipPhpDocGenerator;
use Spryker\ApiPlatform\Generator\ResourceAttributeGenerator;
use Spryker\ApiPlatform\Generator\ResourceGenerator;
use Spryker\ApiPlatform\Generator\ResourceGeneratorInterface;
use Spryker\ApiPlatform\Generator\ResourceNameTagGenerator;
use Spryker\ApiPlatform\Generator\Template\PhpTemplateRenderer;
use Spryker\ApiPlatform\Generator\UseStatementCollector;
use Spryker\ApiPlatform\Generator\ValidationAttributeGenerator;
use Spryker\ApiPlatform\Metadata\Property\NestedObjectPropertyMetadataFactory;
use Spryker\ApiPlatform\Metadata\ResourceClassIndexProvider;
use Spryker\ApiPlatform\Metadata\ResourceClassIndexProviderInterface;
use Spryker\ApiPlatform\OpenApi\ErrorResponse\ApiPlatformErrorSchemaRemover;
use Spryker\ApiPlatform\OpenApi\ErrorResponse\DefaultErrorResponseAdder;
use Spryker\ApiPlatform\OpenApi\ErrorResponse\ErrorResponseBuilder;
use Spryker\ApiPlatform\OpenApi\ErrorResponse\ErrorResponseDocumenter;
use Spryker\ApiPlatform\OpenApi\ErrorResponse\GlueApiErrorSchema;
use Spryker\ApiPlatform\OpenApi\ErrorResponse\OperationMetadataResolver;
use Spryker\ApiPlatform\OpenApi\ErrorResponse\PathItemOperationAccessor;
use Spryker\ApiPlatform\OpenApi\ErrorResponse\ProviderNotFoundErrorResolver;
use Spryker\ApiPlatform\OpenApi\ErrorResponse\RequestAttributesResolver;
use Spryker\ApiPlatform\OpenApi\ErrorResponse\SchemaReferenceResolver;
use Spryker\ApiPlatform\OpenApi\FormatTransformer\JsonApiFormatTransformer;
use Spryker\ApiPlatform\OpenApi\Normalizer\EmptyRelationshipNormalizer;
use Spryker\ApiPlatform\OpenApi\Normalizer\IdNormalizer;
use Spryker\ApiPlatform\OpenApi\Normalizer\LinksPositionNormalizer;
use Spryker\ApiPlatform\OpenApi\Normalizer\ResourceLinksNormalizer;
use Spryker\ApiPlatform\OpenApi\Normalizer\SelfLinkNormalizer;
use Spryker\ApiPlatform\Processor\RelationshipProcessor;
use Spryker\ApiPlatform\Provider\RelationshipProvider;
use Spryker\ApiPlatform\Relationship\ApiPlatformRelationshipResolver;
use Spryker\ApiPlatform\Relationship\ApiPlatformRelationshipResolverInterface;
use Spryker\ApiPlatform\Relationship\RelationshipAccessChecker;
use Spryker\ApiPlatform\ResponseTransform\CollectionMetaTransform;
use Spryker\ApiPlatform\ResponseTransform\JsonApiRelationshipNormalizerTransform;
use Spryker\ApiPlatform\ResponseTransform\JsonApiResolvedRelationshipTransform;
use Spryker\ApiPlatform\ResponseTransform\PaginationLinksTransform;
use Spryker\ApiPlatform\ResponseTransform\RelativeLinkTransform;
use Spryker\ApiPlatform\Schema\Directory\ApiDirectoryLocator;
use Spryker\ApiPlatform\Schema\Finder\SchemaFinder;
use Spryker\ApiPlatform\Schema\Finder\SchemaFinderInterface;
use Spryker\ApiPlatform\Schema\Loader\YamlSchemaLoader;
use Spryker\ApiPlatform\Schema\McpToolSchemaResolver;
use Spryker\ApiPlatform\Schema\Merger\SchemaMerger;
use Spryker\ApiPlatform\Schema\Merger\SchemaMergerInterface;
use Spryker\ApiPlatform\Schema\Object\CanonicalObjectDefinitionResolver;
use Spryker\ApiPlatform\Schema\Object\Finder\ObjectSchemaFinder;
use Spryker\ApiPlatform\Schema\Object\Finder\ObjectSchemaFinderInterface;
use Spryker\ApiPlatform\Schema\Object\Loader\ObjectSchemaLoader;
use Spryker\ApiPlatform\Schema\Object\Loader\ObjectSchemaLoaderInterface;
use Spryker\ApiPlatform\Schema\Parser\SchemaParser;
use Spryker\ApiPlatform\Schema\Parser\SchemaParserInterface;
use Spryker\ApiPlatform\Schema\Report\CollectionInventoryBuilder;
use Spryker\ApiPlatform\Schema\Validation\Collector\ExcludedValidationRuleCollector;
use Spryker\ApiPlatform\Schema\Validation\Finder\ValidationSchemaFinder;
use Spryker\ApiPlatform\Schema\Validation\Finder\ValidationSchemaFinderInterface;
use Spryker\ApiPlatform\Schema\Validation\Loader\ValidationSchemaLoader;
use Spryker\ApiPlatform\Schema\Validation\Loader\ValidationSchemaLoaderInterface;
use Spryker\ApiPlatform\Schema\Validation\Mapper\ValidationGroupMapper;
use Spryker\ApiPlatform\Schema\Validation\Mapper\ValidationGroupMapperInterface;
use Spryker\ApiPlatform\Schema\Validation\Merger\ValidationSchemaMerger;
use Spryker\ApiPlatform\Schema\Validation\Merger\ValidationSchemaMergerInterface;
use Spryker\ApiPlatform\Schema\Validator\PreMergeValidator;
use Spryker\ApiPlatform\Schema\Validator\PreMergeValidatorInterface;
use Spryker\ApiPlatform\Schema\Validator\Rules\ErrorCodesValidationRule;
use Spryker\ApiPlatform\Schema\Validator\Rules\ErrorMappingsValidationRule;
use Spryker\ApiPlatform\Schema\Validator\Rules\LinksValidationRule;
use Spryker\ApiPlatform\Schema\Validator\Rules\McpValidationRule;
use Spryker\ApiPlatform\Schema\Validator\Rules\MergeValidationRule;
use Spryker\ApiPlatform\Schema\Validator\Rules\OperationTypeReferenceValidationRule;
use Spryker\ApiPlatform\Schema\Validator\Rules\PaginationValidationRule;
use Spryker\ApiPlatform\Schema\Validator\Rules\ProcessorValidationRule;
use Spryker\ApiPlatform\Schema\Validator\Rules\PropertyValidationRule;
use Spryker\ApiPlatform\Schema\Validator\Rules\ProviderValidationRule;
use Spryker\ApiPlatform\Schema\Validator\Rules\RelationshipValidationRule;
use Spryker\ApiPlatform\Schema\Validator\Rules\ResourceNameValidationRule;
use Spryker\ApiPlatform\Schema\Validator\Rules\ResourceNamingValidationRule;
use Spryker\ApiPlatform\Schema\Validator\Rules\SchemaCompletenessValidationRule;
use Spryker\ApiPlatform\Schema\Validator\Rules\SecurityExpressionValidationRule;
use Spryker\ApiPlatform\Schema\Validator\SchemaValidator;
use Spryker\ApiPlatform\Schema\Validator\SchemaValidatorInterface;
use Spryker\ApiPlatform\Security\AccessDeniedErrorResponseBuilder;
use Spryker\ApiPlatform\Serializer\Denormalizer\WriteOnlyOperationDenormalizer;
use Spryker\ApiPlatform\Serializer\Encoder\CXmlEncoder;
use Spryker\ApiPlatform\Serializer\Normalizer\CXmlNormalizer;
use Spryker\ApiPlatform\Serializer\TranslatingConstraintViolationListNormalizer;
use Spryker\ApiPlatform\State\Request\CollectionQueryReader;
use Spryker\ApiPlatform\State\Request\CollectionQueryReaderInterface;
use Spryker\ApiPlatform\State\TranslatingErrorProvider;
use Spryker\ApiPlatform\Translation\ApiCsvFileLoader;
use Spryker\ApiPlatform\Validation\BoolValidationErrorAugmenter;
use Spryker\ApiPlatform\Validation\Constraint\StrictBooleanValidator;
use Spryker\ApiPlatform\Validation\DeclaredTypeDenormalizationViolationFactory;
use Spryker\ApiPlatform\Validation\DenormalizationErrorMatcher;
use Spryker\ApiPlatform\Validation\NestedObjectDenormalizationViolationFactory;
use Spryker\ApiPlatform\Validation\NestedObjectValidationErrorAugmenter;
use Spryker\ApiPlatform\Validation\NumericValidationErrorAugmenter;
use Spryker\ApiPlatform\Validation\ValidationConstraintReader;
use Spryker\ApiPlatform\Validation\ValidationErrorFormatNormalizer;
use Spryker\Zed\Locale\Business\LocaleFacade;
use Spryker\Zed\Locale\Business\LocaleFacadeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Security\Core\Authorization\ExpressionLanguage as SecurityExpressionLanguage;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
        ->autowire()
        ->autoconfigure();

    // Configuration
    $services->set(ApiPlatformConfig::class)
        ->arg('$sourceDirectories', param('spryker_api_platform.source_directories'))
        ->arg('$cacheDir', param('spryker_api_platform.cache_dir'))
        ->arg('$generatedDir', param('spryker_api_platform.generated_dir'))
        ->arg('$apiTypes', param('spryker_api_platform.api_types'))
        ->arg('$debug', param('spryker_api_platform.debug'))
        ->arg('$excludedPathFragments', param('spryker_api_platform.excluded_path_fragments'))
        ->arg('$canonicalObjectSearchDirectories', param('spryker_api_platform.canonical_object_search_directories'));

    // Schema Loaders
    $services->set(YamlSchemaLoader::class)
        ->tag('spryker_api_platform.schema_loader');

    $services->set(ApiDirectoryLocator::class);

    // Schema Finder
    $services->set(SchemaFinderInterface::class, SchemaFinder::class);

    // Validation Schema Infrastructure
    $services->set(ValidationSchemaFinderInterface::class, ValidationSchemaFinder::class);

    $services->set(ValidationSchemaLoaderInterface::class, ValidationSchemaLoader::class);

    $services->set(ValidationSchemaMergerInterface::class, ValidationSchemaMerger::class);

    $services->set(ValidationGroupMapperInterface::class, ValidationGroupMapper::class);

    // Schema Parser PreMergeValidator
    $services->set(PreMergeValidatorInterface::class, PreMergeValidator::class);

    // Generator: Tag Generator
    $services->set(ResourceNameTagGenerator::class);

    // Schema Parser
    $services->set(SchemaParserInterface::class, SchemaParser::class);

    // Object Schema Finder
    $services->set(ObjectSchemaFinderInterface::class, ObjectSchemaFinder::class);

    // Object Schema Loader
    $services->set(ObjectSchemaLoaderInterface::class, ObjectSchemaLoader::class);

    // Object Schema: Canonical Object Definition Resolver
    $services->set(CanonicalObjectDefinitionResolver::class);

    // Validation Rules
    $services->set(ResourceNameValidationRule::class)
        ->tag('spryker_api_platform.validation_rule.post_merge');

    $services->set(ResourceNamingValidationRule::class)
        ->tag('spryker_api_platform.validation_rule.post_merge');

    $services->set(ProviderValidationRule::class)
        ->tag('spryker_api_platform.validation_rule.post_merge');

    $services->set(ProcessorValidationRule::class)
        ->tag('spryker_api_platform.validation_rule.post_merge');

    $services->set(PaginationValidationRule::class)
        ->tag('spryker_api_platform.validation_rule.post_merge');

    $services->set(PropertyValidationRule::class)
        ->tag('spryker_api_platform.validation_rule.post_merge');

    $services->set(SchemaCompletenessValidationRule::class)
        ->tag('spryker_api_platform.validation_rule.post_merge');

    $services->set(SecurityExpressionValidationRule::class)
        ->tag('spryker_api_platform.validation_rule.post_merge');

    $services->set(ErrorCodesValidationRule::class)
        ->tag('spryker_api_platform.validation_rule.post_merge');

    $services->set(ErrorMappingsValidationRule::class)
        ->tag('spryker_api_platform.validation_rule.post_merge');

    $services->set(OperationTypeReferenceValidationRule::class)
        ->tag('spryker_api_platform.validation_rule.post_merge');

    $services->set(RelationshipValidationRule::class)
        ->tag('spryker_api_platform.validation_rule.post_merge');

    $services->set(LinksValidationRule::class)
        ->tag('spryker_api_platform.validation_rule.post_merge');

    $services->set(McpToolSchemaResolver::class);

    $services->set(McpValidationRule::class)
        ->tag('spryker_api_platform.validation_rule.post_merge');

    $services->set(MergeValidationRule::class);

    // Dependencies: Security-aware ExpressionLanguage auto-registers is_granted() and other security functions
    $services->set(ExpressionLanguage::class, SecurityExpressionLanguage::class);

    $services->set(PropertyAccessorInterface::class)
        ->factory([PropertyAccess::class, 'createPropertyAccessor']);

    $services->set(Filesystem::class);

    // Schema Validator
    $services->set(SchemaValidatorInterface::class, SchemaValidator::class)
        ->arg('$postMergeRules', tagged_iterator('spryker_api_platform.validation_rule.post_merge'))
        ->arg('$mergeValidationRule', service(MergeValidationRule::class));

    // Schema Merger
    $services->set(SchemaMergerInterface::class, SchemaMerger::class);

    // Generator: Template Renderer
    $services->set(PhpTemplateRenderer::class);

    // Generator: Property Attribute Generator
    $services->set(PropertyAttributeGenerator::class);

    // Generator: Constraint Formatter
    $services->set(ConstraintFormatter::class);

    // Generator: Fully qualified class name Constraint Resolver
    $services->set(FqcnConstraintResolver::class);

    // Generator: Validation Attribute Generator
    $services->set(ValidationAttributeGenerator::class);

    // Generator: Media Type Formatter Registry
    // Those can be used to manipulate a specific media type output e.g. change the formatting of `application/vnd.ai+json`
    $services->set(MediaTypeFormatterRegistry::class)
        ->arg('$formatters', tagged_iterator('spryker_api_platform.media_type_formatter'));

    // Generator: OpenApi Operation Builder
    $services->set(OpenApiOperationBuilder::class)
        ->arg('$formatterRegistry', service(MediaTypeFormatterRegistry::class))
        ->arg('$apiPlatformFormats', param('api_platform.formats'));

    // Generator: Declared Error Code Resolver
    $services->set(DeclaredErrorCodeResolver::class);

    // Generator: Resource Attribute Generator
    $services->set(ResourceAttributeGenerator::class);

    // Generator: Use Statement Collector
    $services->set(UseStatementCollector::class);

    // Generator: Relationship PHPDoc Generator
    $services->set(RelationshipPhpDocGenerator::class);

    // Generator: Nested Object Class Generator
    $services->set(NestedObjectClassGenerator::class);

    $services->set(McpToolInputClassGenerator::class);

    // Generator: lifts an object property's Collection field validation onto its value-object class.
    $services->set(NestedObjectValidationLifter::class);

    // Generator: Canonical Object Registry (pre-pass that generates one shared value-object class
    // per resolved `*.object.yml` definition into `Generated\Api\{ApiType}\`).
    $services->set(CanonicalObjectRegistry::class);

    $services->set(ExcludedValidationRuleCollector::class);

    // Generator: Class Generator
    $services->set(ClassGenerator::class);

    // Generator: Resource Generator
    $services->set(ResourceGenerator::class)
        ->arg('$loaders', tagged_iterator('spryker_api_platform.schema_loader'));

    $services->alias(ResourceGeneratorInterface::class, ResourceGenerator::class);

    // Cache Warmer
    $services->set(ApiResourceCacheWarmer::class)
        ->tag('kernel.cache_warmer');

    // OpenAPI Format Transformers
    $services->set(JsonApiFormatTransformer::class)
        ->tag('spryker_api_platform.format_transformer');

    // OpenAPI error responses (the decorator itself is registered by ApiPlatformDecoratorPass)
    $services->set(GlueApiErrorSchema::class);

    $services->set(ProviderNotFoundErrorResolver::class);

    $services->set(OperationMetadataResolver::class);

    $services->set(ErrorResponseBuilder::class)
        ->arg('$formats', param('api_platform.formats'));

    $services->set(SchemaReferenceResolver::class);

    $services->set(PathItemOperationAccessor::class);

    $services->set(RequestAttributesResolver::class);

    $services->set(DefaultErrorResponseAdder::class);

    $services->set(ApiPlatformErrorSchemaRemover::class);

    $services->set(ErrorResponseDocumenter::class)
        ->arg('$errorFormats', param('api_platform.error_formats'));

    // Console Commands
    $services->set(ApiGenerateCommand::class)
        ->public()
        ->tag('console.command');

    $services->alias('console.command.api_generate', ApiGenerateCommand::class)
        ->public();

    $services->set(ApiDebugCommand::class)
        ->public()
        ->arg('$loaders', tagged_iterator('spryker_api_platform.schema_loader'))
        ->tag('console.command');

    $services->alias('console.command.api_debug', ApiDebugCommand::class)
        ->public();

    $services->set(CollectionInventoryBuilder::class);

    $services->set(ApiCollectionsReportCommand::class)
        ->public()
        ->arg('$loaders', tagged_iterator('spryker_api_platform.schema_loader'))
        ->tag('console.command');

    $services->alias('console.command.api_collections_report', ApiCollectionsReportCommand::class)
        ->public();

    // Drive API Platform's error rendering off the single spryker_api_platform.debug
    // signal (= %kernel.debug%) instead of a hard-coded environment name. In debug it
    // shows full exception messages instead of "Internal Server Error"; in production
    // ($debug = false) both services fall back to API Platform's default behaviour, which
    // matches their own `$debug = false` constructor defaults. This keeps every debug gate
    // — the GlueApiExceptionSubscriber last-resort guard included — flipped by one flag.
    $services->set('api_platform.state.error_provider', ErrorProvider::class)
        ->arg('$debug', param('spryker_api_platform.debug'))
        ->arg('$resourceClassResolver', service('api_platform.resource_class_resolver'))
        ->arg('$resourceMetadataCollectionFactory', service('api_platform.metadata.resource.metadata_collection_factory'))
        ->tag('api_platform.state_provider', ['key' => 'api_platform.state.error_provider']);

    $services->set('api_platform.serializer.context_builder', SerializerContextBuilder::class)
        ->arg(0, service('api_platform.metadata.resource.metadata_collection_factory'))
        ->arg('$debug', param('spryker_api_platform.debug'));

    // Add ETag response header when providers store etag value in request attributes
    $services->set(ETagResponseSubscriber::class);

    // Convert GlueApiException to JSON:API error response with Glue error codes.
    // Reads validation constraints declared as property attributes; shared by the exception
    // subscriber and the nested-object augmenter so constraint reading is not duplicated.
    $services->set(ValidationConstraintReader::class);

    // Pure transformer that augments present-but-empty nested value-object validation errors.
    $services->set(NestedObjectValidationErrorAugmenter::class);

    $services->set(StrictBooleanValidator::class);

    // The collaborators the exception subscriber delegates building and augmenting Glue errors to.
    $services->set(JsonApiErrorResponseFactory::class);
    $services->set(AccessDeniedErrorResponseBuilder::class);
    $services->set(DenormalizationErrorMatcher::class);
    $services->set(ValidationErrorFormatNormalizer::class);
    $services->set(NumericValidationErrorAugmenter::class);
    $services->set(BoolValidationErrorAugmenter::class);
    $services->set(RelativeLinkTransform::class);

    // In production ($debug = false) the last-resort guard sanitises uncaught throwables
    // to a generic 500; in debug it steps aside so traces reach the error renderer.
    $services->set(GlueApiExceptionSubscriber::class)
        ->arg('$debug', param('spryker_api_platform.debug'))
        ->arg('$logger', service('logger'))
        ->arg(
            '$isMethodNotAllowedStatusEnabled',
            param('spryker_api_platform.is_method_not_allowed_status_enabled'),
        );

    // Convert OAuthServerException to HttpException with correct status code
    $services->set(OAuthExceptionSubscriber::class);

    // Collapse consecutive slashes in the request path before routing for legacy test-helper BC
    $services->set(PathNormalizationRequestSubscriber::class);

    $services->set(MessengerInMemoryTraySubscriber::class);

    // Restore legacy Glue behavior of accepting requests without an Accept header
    // by setting `Accept: application/vnd.api+json` before content negotiation runs.
    $services->set(AcceptHeaderFallbackSubscriber::class);

    // Restore legacy Glue behavior of accepting body-bearing requests without a
    // Content-Type header by defaulting it to `application/vnd.api+json` before
    // content negotiation runs (otherwise DeserializeProvider returns 415).
    $services->set(ContentTypeHeaderFallbackSubscriber::class);

    // Replays the legacy ControllerBeforeAction + RestUserValidator plugin chains for endpoints
    // migrated to API Platform so that `getRestUserValidatorPlugins()`-registered plugins (MFA,
    // Authorization, project-level customizations) keep working without per-endpoint porting.
    // Classes live in the GlueApplication module — registered by string FQCN so api-platform's
    // composer manifest stays free of a glue-application dependency.
    $services->set(
        'Spryker\\Glue\\GlueApplication\\Compatibility\\RequestBuilder\\SyntheticRestRequestBuilder',
    );
    $services->alias(
        'Spryker\\Glue\\GlueApplication\\Compatibility\\RequestBuilder\\SyntheticRestRequestBuilderInterface',
        'Spryker\\Glue\\GlueApplication\\Compatibility\\RequestBuilder\\SyntheticRestRequestBuilder',
    );
    $services->set('Spryker\\Glue\\GlueApplication\\Compatibility\\EventSubscriber\\GlueRestPluginStackSubscriber');
    $services->set(
        'Spryker\\Glue\\GlueApplication\\Compatibility\\Transfer\\NullCollectionNormalizer',
    );
    $services->alias(
        'Spryker\\Glue\\GlueApplication\\Compatibility\\Transfer\\NullCollectionNormalizerInterface',
        'Spryker\\Glue\\GlueApplication\\Compatibility\\Transfer\\NullCollectionNormalizer',
    );

    // Validate JSON:API request body (type field, resource ID presence)
    $services->set(JsonApiRequestValidatorSubscriber::class);

    // Strip charset and fix self-link query string order
    $services->set(JsonApiContentTypeCleanupSubscriber::class);

    // Normalize relationship keys (camelCase to kebab-case) and IRI IDs to entity IDs
    $services->set(JsonApiRelationshipNormalizerTransform::class);

    $services->set(ResourceClassIndexProvider::class)
        ->arg('$resourceClassIndex', param('spryker_api_platform.resource_class_index'));

    $services->alias(ResourceClassIndexProviderInterface::class, ResourceClassIndexProvider::class);

    // Inject resolver-based relationship data into JSON:API responses
    $services->set(JsonApiResolvedRelationshipTransform::class)
        ->arg('$normalizer', service('serializer'));

    // Add pagination links (first, last, prev, next) for resources with internal pagination
    $services->set(PaginationLinksTransform::class);

    // Add the members a provider set via addCollectionMeta() to the top-level meta of a collection
    $services->set(CollectionMetaTransform::class);

    // Single-pass orchestrator: decodes the JSON:API body once, applies the four transforms above
    // in order (-257 -> -258 -> -259, then collection meta) and encodes once.
    $services->set(JsonApiResponseBodySubscriber::class);

    // Locale resolution from Accept-Language header (storefront: negotiated against the current store)
    $services->set(AcceptLanguageLocaleSubscriber::class);

    // Locale resolution from Accept-Language header (backend: negotiated against the configured
    // locales, since a Backend API request has no store context). The facade below is only ever
    // instantiated for it — ApiTypeServiceFilterPass removes this subscriber from a storefront
    // container, and an unreferenced definition is dropped when the container is compiled.
    $services->set(BackendAcceptLanguageLocaleSubscriber::class);

    // Reads a module's `data/translation/Api/<locale>.csv`; ApiTranslationResourcePass points the
    // translator at those files for the `validators` domain.
    $services->set(ApiCsvFileLoader::class)
        ->tag('translation.loader', ['alias' => ApiCsvFileLoader::FORMAT]);
    $services->set(LocaleFacadeInterface::class, LocaleFacade::class);

    $services->set(CollectionQueryReaderInterface::class, CollectionQueryReader::class);

    // Translate error messages using Spryker glossary
    $services->set(TranslatingErrorProvider::class)
        ->autoconfigure(false)
        ->decorate('api_platform.state.error_provider')
        ->arg('$decorated', service('.inner'));

    $services->set(TranslatingConstraintViolationListNormalizer::class)
        ->autoconfigure(false)
        ->decorate('api_platform.jsonapi.normalizer.constraint_violation_list', null, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE)
        ->arg('$decorated', service('.inner'));

    // Relationship system (?include)
    // Note: api_platform.relationships parameter and scoped locators are populated by RelationshipConfigurationPass.
    // Empty service locators are provided as defaults so the service is valid before the compiler pass runs.
    // RelationshipConfigurationPass replaces these with scoped locators containing the actual provider/resolver services.
    $services->set(ApiPlatformRelationshipResolver::class)
        ->arg('$relationships', param('api_platform.relationships'))
        ->arg('$providerLocator', service_locator([]))
        ->arg('$resolverLocator', service_locator([]))
        ->arg('$iriConverterLocator', service_locator(['iriConverter' => service('api_platform.iri_converter')]))
        ->arg('$relationshipAccessChecker', service(RelationshipAccessChecker::class));

    $services->set(RelationshipAccessChecker::class)
        ->args([
            service('api_platform.metadata.resource.metadata_collection_factory'),
            service('request_stack'),
            service('api_platform.security.resource_access_checker')->nullOnInvalid(),
        ]);

    $services->alias(ApiPlatformRelationshipResolverInterface::class, ApiPlatformRelationshipResolver::class);

    // Sparse fieldsets: enables ?fields[resourceType]=attr1,attr2 for JSON:API
    $services->set('spryker.api_platform.filter.property', PropertyFilter::class)
        ->arg('$parameterName', 'fields')
        ->arg('$overrideDefaultProperties', true)
        ->arg('$whitelist', null)
        ->arg('$nameConverter', service('api_platform.name_converter')->nullOnInvalid())
        ->tag('api_platform.filter');

    // Enable API Platform's JsonApiProvider to parse ?include= parameter
    $jsonApiProvider = $services->set(JsonApiProvider::class)
        ->decorate('api_platform.state_provider.locator')
        ->arg('$decorated', service('.inner'))
        ->arg('$orderParameterName', 'order');

    if (class_exists(ResourceLinkageResolver::class)) {
        $services->set(ResourceLinkageResolver::class)
            ->arg('$resourceClassResolver', service('api_platform.resource_class_resolver'));

        $jsonApiProvider
            ->arg('$propertyNameCollectionFactory', service('api_platform.metadata.property.name_collection_factory'))
            ->arg('$propertyMetadataFactory', service('api_platform.metadata.property.metadata_factory'))
            ->arg('$resourceMetadataCollectionFactory', service('api_platform.metadata.resource.metadata_collection_factory'))
            ->arg('$resourceLinkageResolver', service(ResourceLinkageResolver::class));
    }

    if (interface_exists(DenormalizationViolationFactoryInterface::class)) {
        $services->set(NestedObjectDenormalizationViolationFactory::class)
            ->autoconfigure(false)
            ->decorate('api_platform.state.denormalization_violation_factory', null, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE)
            ->arg('$decorated', service('.inner'));

        $services->set(DeclaredTypeDenormalizationViolationFactory::class)
            ->autoconfigure(false)
            ->decorate('api_platform.state.denormalization_violation_factory', null, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE)
            ->arg('$decorated', service('.inner'));
    }

    $services->set(RelationshipProvider::class)
        ->autoconfigure(false)
        ->decorate(JsonApiProvider::class)
        ->arg('$decorated', service('.inner'))
        ->arg('$relationshipResolver', service(ApiPlatformRelationshipResolverInterface::class))
        ->arg('$iriConverterLocator', service_locator(['iriConverter' => service('api_platform.iri_converter')]));

    $services->set(RelationshipProcessor::class)
        ->autoconfigure(false)
        ->decorate('api_platform.state_processor.locator')
        ->arg('$decorated', service('.inner'))
        ->arg('$relationshipResolver', service(ApiPlatformRelationshipResolverInterface::class));

    /**
     * We want a specific format for the JSON:API response.
     *
     * All normalizer will be executed and each one ensures it can only be executed once.
     */

    /**
     * This normalizer ensures that we have the identifier in the id field and not the IRI for backwards compatibility reasons.
     * The order (priority) is important!
     */
    $services->set(IdNormalizer::class)
        ->arg('$identifiersExtractor', service('api_platform.api.identifiers_extractor'))
        ->arg('$propertyNameCollectionFactory', service('api_platform.metadata.property.name_collection_factory'))
        ->arg('$propertyMetadataFactory', service('api_platform.metadata.property.metadata_factory'))
        ->arg('$logger', service('logger'))
        ->tag('serializer.normalizer', ['priority' => 64]);

    /**
     * This normalizer ensures that we always have a link to the resource as self link available.
     * The order (priority) is important!
     */
    $services->set(SelfLinkNormalizer::class)
        ->tag('serializer.normalizer', ['priority' => 63]);

    /**
     * Runs inside SelfLinkNormalizer so `links.self` is still written last.
     */
    $services->set(ResourceLinksNormalizer::class)
        ->arg('$urlGenerator', service('router'))
        ->arg('$logger', service('logger'))
        ->tag('serializer.normalizer', ['priority' => 62]);

    /**
     * This normalizer ensures that we do not have empty relations kept.
     */
    $services->set(EmptyRelationshipNormalizer::class)
        ->tag('serializer.normalizer');

    /**
     * This normalizer ensures that links of other related resources are at the end.
     */
    $services->set(LinksPositionNormalizer::class)
        ->tag('serializer.normalizer');

    $services->set(CXmlNormalizer::class)
        ->autoconfigure(false)
        ->decorate('api_platform.serializer.normalizer.item');

    $services->set(CXmlEncoder::class)
        ->autoconfigure(false)
        ->decorate('serializer.encoder.xml');

    /**
     * Pre-populates `OBJECT_TO_POPULATE` for write-only operations (`read: false`) when the
     * JSON:API request body carries `data.id`. Without this decorator the JSON:API
     * ItemNormalizer would try to resolve `data.id` as an IRI and fail with a 400 error,
     * because write-only resources have no Get operation that could resolve the IRI.
     *
     * Both JSON:API item services are decorated because api-platform moved denormalization
     * out of the normalizer: up to 4.3 `api_platform.jsonapi.normalizer.item` handled both
     * directions, while 4.4 added `api_platform.jsonapi.denormalizer.item` at the higher
     * priority -889 and deprecated `ItemNormalizer::denormalize()`. Decorating only one of
     * them leaves the write-only path unguarded on the other version.
     *
     * `IGNORE_ON_INVALID_REFERENCE` skips registration when the inner service does not
     * exist — the JSON:API bundle is not loaded in unit/functional test kernels, and the
     * denormalizer service is absent before 4.4 — which would otherwise fail at compile time.
     */
    $services->set(WriteOnlyOperationDenormalizer::class)
        ->autoconfigure(false)
        ->decorate('api_platform.jsonapi.normalizer.item', null, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE)
        ->arg('$decorated', service('.inner'));

    $services->set(WriteOnlyOperationDenormalizer::class . '.denormalizer', WriteOnlyOperationDenormalizer::class)
        ->autoconfigure(false)
        ->decorate('api_platform.jsonapi.denormalizer.item', null, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE)
        ->arg('$decorated', service('.inner'));

    // Surface the native type of generated nested value-object properties so API Platform
    // denormalizes writable ones into their value object instead of assigning the raw array.
    // Priority 0 beats the cached decorator's -10, so this runs inside the metadata cache.
    $services->set(NestedObjectPropertyMetadataFactory::class)
        ->decorate('api_platform.metadata.property.metadata_factory', null, 0)
        ->arg('$decorated', service('.inner'));
};
