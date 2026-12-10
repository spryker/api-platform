<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\ApiPlatform\Unit\Test;

use Codeception\Test\Unit;
use SprykerTest\ApiPlatform\Test\AbstractApiTestCase;
use SprykerTest\ApiPlatform\Test\TestMode;
use SprykerTest\ApiPlatform\Test\TestModeConfiguration;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group ApiPlatform
 * @group Unit
 * @group Test
 * @group TestModeConfigurationTest
 * Add your own group annotations below this line
 */
class TestModeConfigurationTest extends Unit
{
    protected const string PACKAGE_CONFIG_FILE = '/project/tests/_data/GlueStorefront/packages/security.php';

    protected TestMode $suiteMode;

    protected function setUp(): void
    {
        parent::setUp();

        // Capture the suite-level mode so tearDown can restore it. The shared
        // Testify kernel keys its container cache on this mode; leaving it
        // flipped would force a host-lane recompile that fails on config/Glue.
        $this->suiteMode = TestModeConfiguration::getTestMode();
    }

    protected function tearDown(): void
    {
        TestModeConfiguration::reset();
        TestModeConfiguration::setTestMode($this->suiteMode);
        parent::tearDown();
    }

    public function testGivenNoConfigWhenReadingFlagsThenDefaultsPreserveCurrentBehaviour(): void
    {
        // Arrange — clear fast-path flags without disturbing the suite mode
        TestModeConfiguration::reset();
        TestModeConfiguration::setTestMode($this->suiteMode);

        // Act & Assert — defaults must equal today's hardcoded behaviour
        $this->assertTrue(TestModeConfiguration::isDebug());
        $this->assertFalse(TestModeConfiguration::isBootOnce());
        $this->assertFalse(TestModeConfiguration::isReuseApplicationContainer());
    }

    public function testGivenFastPathSetWhenReadingFlagsThenOptInValuesReturned(): void
    {
        // Arrange
        TestModeConfiguration::setDebug(false);
        TestModeConfiguration::setBootOnce(true);
        TestModeConfiguration::setReuseApplicationContainer(true);

        // Act & Assert
        $this->assertFalse(TestModeConfiguration::isDebug());
        $this->assertTrue(TestModeConfiguration::isBootOnce());
        $this->assertTrue(TestModeConfiguration::isReuseApplicationContainer());
    }

    public function testGivenNoAdditionalBundlesWhenReadingThemThenTheListIsEmpty(): void
    {
        // Arrange
        TestModeConfiguration::reset();

        // Act
        $additionalBundles = TestModeConfiguration::getAdditionalBundles();

        // Assert
        $this->assertSame([], $additionalBundles);
    }

    public function testGivenAdditionalBundlesWhenTheTestKernelBundlesAreReadThenTheyAreAddedAfterTheApplicationBundles(): void
    {
        // Arrange
        $applicationBundles = AbstractApiTestCase::getTestKernelBundles();
        TestModeConfiguration::setAdditionalBundles([TwigBundle::class]);

        // Act
        $testKernelBundles = AbstractApiTestCase::getTestKernelBundles();

        // Assert
        $this->assertSame([...$applicationBundles, TwigBundle::class], $testKernelBundles);
    }

    public function testGivenAnAdditionalBundleTheApplicationAlreadyRegistersWhenTheTestKernelBundlesAreReadThenItIsListedOnce(): void
    {
        // Arrange
        $applicationBundles = AbstractApiTestCase::getTestKernelBundles();
        TestModeConfiguration::setAdditionalBundles([SecurityBundle::class]);

        // Act
        $testKernelBundles = AbstractApiTestCase::getTestKernelBundles();

        // Assert
        $this->assertContains(SecurityBundle::class, $applicationBundles);
        $this->assertSame($applicationBundles, $testKernelBundles);
    }

    public function testGivenAdditionalBundlesWhenResetThenTheListIsEmpty(): void
    {
        // Arrange
        TestModeConfiguration::setAdditionalBundles([TwigBundle::class]);

        // Act
        TestModeConfiguration::reset();

        // Assert
        $this->assertSame([], TestModeConfiguration::getAdditionalBundles());
    }

    public function testGivenPackageConfigFilesWhenResetThenTheListIsEmpty(): void
    {
        // Arrange
        TestModeConfiguration::setPackageConfigFiles([static::PACKAGE_CONFIG_FILE]);

        // Act
        TestModeConfiguration::reset();

        // Assert
        $this->assertSame([], TestModeConfiguration::getPackageConfigFiles());
    }

    public function testGivenNoKernelAdditionsWhenReadingTheKernelAdditionsKeyThenItIsEmpty(): void
    {
        // Arrange
        TestModeConfiguration::reset();

        // Act
        $kernelAdditionsKey = TestModeConfiguration::getKernelAdditionsKey();

        // Assert
        $this->assertSame('', $kernelAdditionsKey);
    }

    public function testGivenAdditionalBundlesOrPackageConfigFilesWhenReadingTheKernelAdditionsKeyThenEachSetHasItsOwnKey(): void
    {
        // Arrange
        TestModeConfiguration::reset();
        TestModeConfiguration::setAdditionalBundles([TwigBundle::class]);
        $bundlesKey = TestModeConfiguration::getKernelAdditionsKey();
        TestModeConfiguration::setPackageConfigFiles([static::PACKAGE_CONFIG_FILE]);

        // Act
        $bundlesAndPackagesKey = TestModeConfiguration::getKernelAdditionsKey();

        // Assert
        $this->assertNotSame('', $bundlesKey);
        $this->assertNotSame('', $bundlesAndPackagesKey);
        $this->assertNotSame($bundlesKey, $bundlesAndPackagesKey);
    }
}
