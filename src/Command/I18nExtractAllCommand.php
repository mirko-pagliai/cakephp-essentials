<?php
declare(strict_types=1);

namespace Cake\Essentials\Command;

use Cake\Command\Command;
use Cake\Command\I18nExtractCommand;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Essentials\Core\Plugin;
use Cake\Utility\Inflector;

/**
 * Extracts the `.pot` files of the application and of all the plugins that live in the application plugins path.
 *
 * Each plugin keeps only the `.pot` file of its own translation domain, which is the underscored plugin name.
 */
class I18nExtractAllCommand extends Command
{
    /**
     * @inheritDoc
     */
    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser->setDescription(__d(
            'cake/essentials',
            'Extracts the `.pot` files of the application and of all its plugins, one domain file for each plugin.',
        ));
    }

    /**
     * @inheritDoc
     */
    public function execute(Arguments $args, ConsoleIo $io): ?int
    {
        // Quiet mode is also non-interactive, so the extraction never asks questions
        $commonArgs = ['-q', '--extract-core=no', '--overwrite'];

        $results = [
            $this->executeCommand(
                I18nExtractCommand::class,
                [...$commonArgs, '--exclude-plugins', '--merge=yes'],
                $io,
            ) ?? self::CODE_SUCCESS,
        ];

        foreach (Plugin::appPlugins() as $pluginName => $pluginPath) {
            // The extractor writes one file for each domain, so it writes to a temporary directory
            $output = sys_get_temp_dir() . DS . uniqid('i18n_extract_', true);
            mkdir($output, 0777, true);

            $results[] = $this->executeCommand(
                I18nExtractCommand::class,
                [...$commonArgs, "--plugin=$pluginName", '--merge=no', "--output=$output"],
                $io,
            ) ?? self::CODE_SUCCESS;

            // Only the file of the plugin's own domain is kept
            $potFile = $output . DS . Inflector::underscore($pluginName) . '.pot';
            if (is_file($potFile)) {
                $localesPath = $pluginPath . 'resources' . DS . 'locales' . DS;
                if (!is_dir($localesPath)) {
                    mkdir($localesPath, 0777, true);
                }

                rename($potFile, $localesPath . basename($potFile));
            }

            // Removes the files of the other domains and then the temporary directory
            array_map(unlink(...), glob($output . DS . '*') ?: []);
            rmdir($output);
        }

        $failure = array_find($results, static fn(int $result): bool => $result !== self::CODE_SUCCESS);

        return $failure ?? self::CODE_SUCCESS;
    }
}
