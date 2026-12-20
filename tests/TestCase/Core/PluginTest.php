<?php
declare(strict_types=1);

namespace Cake\Essentials\Test\TestCase\Core;

use Cake\Core\BasePlugin;
use Cake\Core\Configure;
use Cake\Essentials\Core\Plugin;
use Cake\TestSuite\TestCase;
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
    public function setUp(): void
    {
        parent::setUp();

        $pluginsPath = TMP . 'app' . DS . 'plugins' . DS;
        Configure::write('App.paths.plugins', [$pluginsPath]);

        $collection = Plugin::getCollection();
        $collection->add(new BasePlugin(['name' => 'FooBar', 'path' => $pluginsPath . 'FooBar' . DS]));
        $collection->add(new BasePlugin(['name' => 'Vendored', 'path' => TMP . 'app' . DS . 'vendor' . DS]));
    }

    /**
     * @inheritDoc
     */
    public function tearDown(): void
    {
        Plugin::getCollection()->remove('FooBar');
        Plugin::getCollection()->remove('Vendored');
        Configure::delete('App.paths.plugins');

        parent::tearDown();
    }

    /**
     * @link \Cake\Essentials\Core\Plugin::appPlugins()
     */
    #[Test]
    public function testAppPlugins(): void
    {
        $this->assertSame(['FooBar' => TMP . 'app' . DS . 'plugins' . DS . 'FooBar' . DS], Plugin::appPlugins());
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
