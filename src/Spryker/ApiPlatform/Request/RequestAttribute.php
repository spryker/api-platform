<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\ApiPlatform\Request;

/**
 * Single source of truth for the `Request::$attributes` keys read and written across the API
 * applications. Reference these constants instead of repeating the literals — the keys are a
 * contract between components that never call each other, so a typo in one of them fails
 * silently as a missing attribute rather than as an error.
 *
 * The `_api_*` keys are owned by API Platform and mirrored here for discoverability; the rest
 * are Spryker's own.
 */
class RequestAttribute
{
    /**
     * The resolved locale name (e.g. `de_DE`). Also what Symfony itself reads for `$request->getLocale()`.
     */
    public const string LOCALE = '_locale';

    /**
     * @see \Generated\Shared\Transfer\LocaleTransfer
     */
    public const string LOCALE_TRANSFER = 'LocaleTransfer';

    /**
     * @see \Generated\Shared\Transfer\StoreTransfer
     */
    public const string STORE_TRANSFER = 'StoreTransfer';

    /**
     * @see \Generated\Shared\Transfer\CustomerTransfer
     */
    public const string CUSTOMER_TRANSFER = 'CustomerTransfer';

    /**
     * Set by API Platform once a request is matched to a resource. Its presence is the canonical
     * test for "this request is handled by API Platform".
     */
    public const string API_RESOURCE_CLASS = '_api_resource_class';

    /**
     * @see \ApiPlatform\Metadata\Operation
     */
    public const string API_OPERATION = '_api_operation';

    public const string API_OPERATION_NAME = '_api_operation_name';

    public const string API_URI_VARIABLES = '_api_uri_variables';

    public const string API_INCLUDED = '_api_included';

    public const string ROUTE_PARAMS = '_route_params';

    /**
     * The links that API Platform writes to the `Link` response header.
     *
     * @see \Psr\Link\EvolvableLinkProviderInterface
     */
    public const string API_PLATFORM_LINKS = '_api_platform_links';

    /**
     * @see \Spryker\ApiPlatform\EventSubscriber\McpAccessDeniedSubscriber
     */
    public const string MCP_ACCESS_DENIED = '_spryker_mcp_access_denied';

    /**
     * The HTTP status code a provider or processor answers with a response body, instead of an exception.
     *
     * @see \Spryker\ApiPlatform\State\McpOperationToolProcessor
     */
    public const string RESPONSE_STATUS_CODE = '_spryker_response_status_code';

    /**
     * Marks a request forwarded by the GlueApplication proxy to the API Platform kernel.
     */
    public const string API_PLATFORM_REQUEST = 'api-platform-request';

    /**
     * Relationships resolved for the current request, keyed by relationship name.
     */
    public const string RESOLVED_RELATIONSHIPS = '_spryker_resolved_relationships';

    /**
     * Relationships resolved per collection item, keyed by item identifier.
     */
    public const string PER_ITEM_RELATIONSHIPS = '_spryker_per_item_relationships';

    /**
     * @see \Generated\Shared\Transfer\PaginationTransfer
     */
    public const string PAGINATION = '_spryker_api_platform_pagination';

    /**
     * @see \Spryker\ApiPlatform\ResponseTransform\CollectionMetaTransform
     */
    public const string COLLECTION_META = '_spryker_collection_meta';

    public const string CUSTOMER_ACCESS_DENIED = '_customer_access_denied';

    /**
     * Set by the permission voter in `enforce` mode when an ownership declaration names the response for the refusal:
     * an array of `status` (int), `code` (string) and `detail` (string).
     */
    public const string SECURITY_OWNERSHIP_DENIAL = '_security_ownership_denial';

    /**
     * Set by the permission voter in `enforce` mode when a list operation is restricted to ownership scopes:
     * the `list<string>` of scopes the result may contain.
     */
    public const string SECURITY_GRANTED_OWNERSHIP_SCOPES = '_security_granted_ownership_scopes';

    /**
     * The constraints the synthesized validation errors of the response stand for.
     *
     * @see \Spryker\ApiPlatform\Validation\SynthesizedViolation
     */
    public const string SYNTHESIZED_VIOLATIONS = '_spryker_synthesized_violations';
}
