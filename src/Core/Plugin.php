<?php
declare(strict_types=1);

namespace Cake\Essentials\Core;

use Cake\Core\App;
use Cake\Core\Plugin as CakePlugin;
use Cake\Core\PluginInterface;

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

        /**
         * Gets all plugins, filtered by the application plugins path.
         */
        $plugins = array_filter(
            array: iterator_to_array(static::getCollection()),
            callback: static fn(PluginInterface $plugin): bool => array_any(
                array: $pluginsPaths,
                callback: static fn(string $path): bool => str_starts_with(
                    haystack: $plugin->getPath(),
                    needle: $path,
                ),
            ),
        );

        return array_combine(
            keys: array_map(callback: static fn(PluginInterface $plugin): string => $plugin->getName(), array: $plugins),
            values: array_map(callback: static fn(PluginInterface $plugin): string => $plugin->getPath(), array: $plugins),
        );
    }
}
