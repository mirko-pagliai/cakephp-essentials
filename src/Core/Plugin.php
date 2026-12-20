<?php
declare(strict_types=1);

namespace Cake\Essentials\Core;

use Cake\Core\App;
use Cake\Core\Plugin as CakePlugin;

/**
 * Plugin.
 *
 * Extends the CakePHP `Plugin` class with additional methods.
 */
class Plugin extends CakePlugin
{
    /**
     * Returns the loaded plugins that are located in the application plugins path.
     *
     * The plugins installed in `vendor` are not returned.
     *
     * @return array<string, string> The paths of the plugins, indexed by plugin name.
     */
    public static function appPlugins(): array
    {
        $pluginsPaths = App::path('plugins');

        $plugins = [];

        foreach (static::getCollection() as $plugin) {
            $pluginPath = $plugin->getPath();

            if (array_any($pluginsPaths, static fn(string $path): bool => str_starts_with($pluginPath, $path))) {
                $plugins[$plugin->getName()] = $pluginPath;
            }
        }

        return $plugins;
    }
}
