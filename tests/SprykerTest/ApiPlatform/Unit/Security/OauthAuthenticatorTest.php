<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\ApiPlatform\Unit\Security;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Spryker\ApiPlatform\Security\ApiUserProvider;
use Spryker\ApiPlatform\Security\OauthAuthenticator;
use Spryker\Client\Oauth\OauthClientInterface;
use SprykerTest\ApiPlatform\ApiUnitTester;
use Symfony\Component\HttpFoundation\Request;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group ApiPlatform
 * @group Unit
 * @group Security
 * @group OauthAuthenticatorTest
 * Add your own group annotations below this line
 */
class OauthAuthenticatorTest extends Unit
{
    protected const string HEADER_AUTHORIZATION = 'Authorization';

    protected const string BEARER_TOKEN = 'Bearer expired-or-foreign-token';

    protected ApiUnitTester $tester;

    /**
     * @return array<string, array{string, bool}>
     */
    public static function bearerRequestPathProvider(): array
    {
        return [
            'identity provider list' => ['/identity-providers', false],
            'identity provider list with trailing slash' => ['/identity-providers/', false],
            'identity provider by identifier' => ['/identity-providers/sso_api_keycloak', false],
            'identity provider authorization request' => ['/identity-providers/sso_api_keycloak/authorization-requests', false],
            'identity provider access token' => ['/identity-providers/sso_api_keycloak/access-tokens', false],
            'password access token' => ['/access-tokens', false],
            'path that only shares the prefix' => ['/identity-providers-archive', true],
            'other path under the identity provider' => ['/identity-providers/sso_api_keycloak/users', true],
            'customer resource' => ['/customers/DE--21', true],
        ];
    }

    /**
     * A sign-in request is anonymous by design: a stale bearer header the client still sends must not make it fail.
     */
    #[DataProvider('bearerRequestPathProvider')]
    public function testGivenABearerHeaderWhenTheRequestPathIsCheckedThenOnlyNonSignInPathsAreAuthenticated(string $path, bool $expectedIsSupported): void
    {
        // Arrange
        $request = Request::create($path);
        $request->headers->set(static::HEADER_AUTHORIZATION, static::BEARER_TOKEN);

        // Act
        $isSupported = $this->createOauthAuthenticator()->supports($request);

        // Assert
        $this->assertSame($expectedIsSupported, $isSupported);
    }

    public function testGivenNoBearerHeaderWhenACustomerPathIsCheckedThenItIsNotAuthenticated(): void
    {
        // Act
        $isSupported = $this->createOauthAuthenticator()->supports(Request::create('/customers/DE--21'));

        // Assert
        $this->assertFalse($isSupported);
    }

    protected function createOauthAuthenticator(): OauthAuthenticator
    {
        return new OauthAuthenticator($this->createMock(OauthClientInterface::class), new ApiUserProvider());
    }
}
