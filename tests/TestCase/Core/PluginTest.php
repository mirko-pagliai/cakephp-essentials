<?php
declare(strict_types=1);

namespace Cake\Essentials\Test\TestCase\Core;

use Cake\Core\Configure;
use Cake\Essentials\Core\Plugin;
use Cake\TestSuite\TestCase;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;

/**
 * PluginTest.
 */
#[CoversClass(Plugin::class)]
class PluginTest extends TestCase
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function setUp(): void
    {
        parent::setUp();

        $this->loadPlugins(['TestPlugin', 'Cake/Essentials']);
    }

    /**
     * @link \Cake\Essentials\Core\Plugin::appPlugins()
     */
    #[Test]
    public function testAppPlugins(): void
    {
        $this->assertSame(['TestPlugin' => APP . 'plugins' . DS . 'TestPlugin' . DS], Plugin::appPlugins());
    }

    /**
     * Tests for the `appPlugins()` method, when no plugins path is configured.
     *
     * @link \Cake\Essentials\Core\Plugin::appPlugins()
     */
    #[Test]
    public function testAppPluginsWithoutPluginsPaths(): void
    {
        Configure::write('App.paths.plugins', []);

        $this->assertSame([], Plugin::appPlugins());
    }
}
