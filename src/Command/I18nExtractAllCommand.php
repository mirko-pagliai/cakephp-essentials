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
use function Cake\I18n\__d as __d;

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
                command: I18nExtractCommand::class,
                args: [...$commonArgs, '--exclude-plugins', '--merge=yes'],
                io: $io,
            ) ?? self::CODE_SUCCESS,
        ];

        foreach (Plugin::appPlugins() as $pluginName => $pluginPath) {
            // The extractor writes one file for each domain, so it writes to a temporary directory that it creates
            $output = sys_get_temp_dir() . DS . uniqid('i18n_extract_', true);

            $results[] = $this->executeCommand(
                command: I18nExtractCommand::class,
                args: [...$commonArgs, "--plugin={$pluginName}", '--merge=no', "--output={$output}"],
                io: $io,
            ) ?? self::CODE_SUCCESS;

            $this->movePotFile(output: $output, pluginName: $pluginName, pluginPath: $pluginPath);
        }

        $failure = array_find(
            array: $results,
            callback: static fn(int $result): bool => $result !== self::CODE_SUCCESS,
        );

        return $failure ?? self::CODE_SUCCESS;
    }

    /**
     * Moves the `.pot` file of the plugin's own domain into the plugin locales and removes the temporary directory.
     *
     * The files of the other domains found in the temporary directory are discarded.
     *
     * @param string $output Temporary directory the extractor wrote to
     * @param string $pluginName Plugin name
     * @param string $pluginPath Plugin path, with or without the trailing directory separator
     * @return void
     */
    protected function movePotFile(string $output, string $pluginName, string $pluginPath): void
    {
        if (!is_dir($output)) {
            return;
        }

        $potFile = $output . DS . Inflector::underscore($pluginName) . '.pot';
        if (is_file($potFile)) {
            $localesPath = rtrim($pluginPath, DS) . DS . 'resources' . DS . 'locales' . DS;

            if (!is_dir($localesPath)) {
                mkdir($localesPath, 0777, true);
            }

            rename(from: $potFile, to: $localesPath . basename($potFile));
        }

        $files = array_diff(scandir($output) ?: [], ['.', '..']);
        $files = array_map(
            callback: static fn(string $file): string => $output . DS . $file,
            array: $files,
        );
        array_map('unlink', $files);
        rmdir($output);
    }
}
