<?php
declare(strict_types=1);

namespace Cake\Essentials\Test\TestCase\Command;

use Cake\Command\I18nExtractCommand;
use Cake\Console\CommandInterface;
use Cake\Console\ConsoleIo;
use Cake\Console\TestSuite\ConsoleIntegrationTestTrait;
use Cake\Console\TestSuite\StubConsoleOutput;
use Cake\Essentials\Command\I18nExtractAllCommand;
use Cake\TestSuite\TestCase;
use Mockery;
use org\bovigo\vfs\vfsStream;
use org\bovigo\vfs\visitor\vfsStreamStructureVisitor;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * I18nExtractAllCommandTest.
 */
#[CoversClass(I18nExtractAllCommand::class)]
class I18nExtractAllCommandTest extends TestCase
{
    use ConsoleIntegrationTestTrait;

    /**
     * @inheritDoc
     */
    #[Override]
    public function setUp(): void
    {
        parent::setUp();

        $this->loadPlugins(['TestPlugin']);
    }

    /**
     * @return iterable<string, array{list<string>, list<string>, string}>
     */
    public static function providerExecute(): iterable
    {
        yield 'default options' => [
            [],
            ['-q', '--extract-core=no', '--overwrite'],
            '--merge=yes',
        ];

        yield 'overridden options' => [
            ['--extract-core=yes', '--no-location', '--merge=no'],
            ['-q', '--extract-core=yes', '--overwrite', '--no-location'],
            '--merge=no',
        ];
    }

    /**
     * Tests for the `execute()` method.
     *
     * @param list<string> $argv Command line arguments
     * @param list<string> $commonArgs Arguments expected for every extraction
     * @param string $appMerge `--merge` argument expected for the application extraction
     * @link \Cake\Essentials\Command\I18nExtractAllCommand::execute()
     */
    #[Test]
    #[DataProvider('providerExecute')]
    public function testExecute(array $argv, array $commonArgs, string $appMerge): void
    {
        $output = '';

        /** @var \Cake\Essentials\Command\I18nExtractAllCommand&\Mockery\MockInterface $command */
        $command = Mockery::mock(I18nExtractAllCommand::class . '[executeCommand,movePotFile]');
        $command->shouldAllowMockingProtectedMethods();

        $command
            ->shouldReceive('executeCommand')
            ->once()
            ->with(
                I18nExtractCommand::class,
                [...$commonArgs, $appMerge],
                Mockery::type(ConsoleIo::class),
            )
            ->andReturn(CommandInterface::CODE_SUCCESS);

        $command
            ->shouldReceive('executeCommand')
            ->once()
            ->with(
                I18nExtractCommand::class,
                Mockery::on(
                    static fn(array $args): bool => array_slice($args, 0, -1) === [
                        ...$commonArgs,
                        '--plugin=TestPlugin',
                        '--merge=no',
                    ] && str_starts_with(end($args), '--output=' . sys_get_temp_dir()),
                ),
                Mockery::type(ConsoleIo::class),
            )
            ->andReturnUsing(static function (string $class, array $args) use (&$output): ?int {
                $output = substr((string)end($args), strlen('--output='));

                return null;
            });

        $command
            ->shouldReceive('movePotFile')
            ->once()
            ->with(Mockery::type('string'), 'TestPlugin', APP . 'plugins' . DS . 'TestPlugin' . DS)
            ->andReturnUsing(function (string $receivedOutput) use (&$output): void {
                $this->assertSame($output, $receivedOutput);
            });

        $this->_out = new StubConsoleOutput();
        $this->_err = new StubConsoleOutput();
        $this->_exitCode = $command->run(argv: $argv, io: new ConsoleIo($this->_out, $this->_err));

        $this->assertExitSuccess();
        $this->assertErrorEmpty();
    }

    /**
     * Tests for the `execute()` method, when an executed command fails.
     *
     * @link \Cake\Essentials\Command\I18nExtractAllCommand::execute()
     */
    #[Test]
    #[TestWith([CommandInterface::CODE_ERROR, CommandInterface::CODE_SUCCESS])]
    #[TestWith([CommandInterface::CODE_SUCCESS, CommandInterface::CODE_ERROR])]
    public function testExecuteOnFailure(int $appResult, int $pluginResult): void
    {
        /** @var \Cake\Essentials\Command\I18nExtractAllCommand&\Mockery\MockInterface $command */
        $command = Mockery::mock(I18nExtractAllCommand::class . '[executeCommand,movePotFile]');
        $command->shouldAllowMockingProtectedMethods();

        $command
            ->shouldReceive('movePotFile')
            ->once();

        $command
            ->shouldReceive('executeCommand')
            ->with(
                I18nExtractCommand::class,
                Mockery::on(static fn(array $args): bool => !in_array('--plugin=TestPlugin', $args, true)),
                Mockery::type(ConsoleIo::class),
            )
            ->once()
            ->andReturn($appResult);

        $command
            ->shouldReceive('executeCommand')
            ->with(
                I18nExtractCommand::class,
                Mockery::on(static fn(array $args): bool => in_array('--plugin=TestPlugin', $args, true)),
                Mockery::type(ConsoleIo::class),
            )
            ->once()
            ->andReturn($pluginResult);

        $this->_out = new StubConsoleOutput();
        $this->_err = new StubConsoleOutput();
        $this->_exitCode = $command->run(argv: [], io: new ConsoleIo($this->_out, $this->_err));

        $this->assertExitError();
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function providerMovePotFile(): iterable
    {
        yield 'plugin without locales' => [
            ['output' => ['test_plugin.pot' => 'new', 'default.pot' => 'other'], 'plugin' => []],
            ['plugin' => ['resources' => ['locales' => ['test_plugin.pot' => 'new']]]],
        ];

        yield 'existing pot file is overwritten' => [
            [
                'output' => ['test_plugin.pot' => 'new'],
                'plugin' => ['resources' => ['locales' => ['test_plugin.pot' => 'old']]],
            ],
            ['plugin' => ['resources' => ['locales' => ['test_plugin.pot' => 'new']]]],
        ];

        yield 'only files of other domains' => [
            ['output' => ['default.pot' => 'x', 'schedules.pot' => 'y'], 'plugin' => []],
            ['plugin' => []],
        ];

        yield 'output directory missing' => [
            ['plugin' => []],
            ['plugin' => []],
        ];
    }

    /**
     * Tests for the `movePotFile()` method.
     *
     * @param array<string, mixed> $structure Virtual file system before the call
     * @param array<string, mixed> $expected Virtual file system after the call
     * @link \Cake\Essentials\Command\I18nExtractAllCommand::movePotFile()
     */
    #[Test]
    #[DataProvider('providerMovePotFile')]
    public function testMovePotFile(array $structure, array $expected): void
    {
        vfsStream::setup('root', null, $structure);

        $command = new class extends I18nExtractAllCommand {
            #[Override]
            public function movePotFile(string $output, string $pluginName, string $pluginPath): void
            {
                parent::movePotFile($output, $pluginName, $pluginPath);
            }
        };
        $command->movePotFile(
            output: vfsStream::url('root/output'),
            pluginName: 'TestPlugin',
            pluginPath: vfsStream::url('root/plugin'),
        );

        $visitor = new vfsStreamStructureVisitor();
        vfsStream::inspect($visitor);
        $this->assertSame(['root' => $expected], $visitor->getStructure());
    }
}
