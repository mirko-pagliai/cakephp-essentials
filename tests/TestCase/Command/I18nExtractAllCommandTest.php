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
use PHPUnit\Framework\Attributes\CoversClass;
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
    public function setUp(): void
    {
        parent::setUp();

        $this->loadPlugins(['TestPlugin']);
    }

    /**
     * Tests for the `execute()` method.
     *
     * @link \Cake\Essentials\Command\I18nExtractAllCommand::execute()
     */
    #[Test]
    public function testExecute(): void
    {
        $output = '';

        /** @var \Cake\Essentials\Command\I18nExtractAllCommand&\Mockery\MockInterface $command */
        $command = Mockery::mock(I18nExtractAllCommand::class . '[executeCommand,movePotFile]');
        $command->shouldAllowMockingProtectedMethods();

        $command
            ->shouldReceive('executeCommand')
            ->with(
                I18nExtractCommand::class,
                ['-q', '--extract-core=no', '--overwrite', '--exclude-plugins', '--merge=yes'],
                Mockery::type(ConsoleIo::class),
            )
            ->once()
            ->andReturn(CommandInterface::CODE_SUCCESS);

        $command
            ->shouldReceive('executeCommand')
            ->with(
                I18nExtractCommand::class,
                Mockery::on(
                    static fn(array $args): bool => array_slice($args, 0, -1) === [
                        '-q',
                        '--extract-core=no',
                        '--overwrite',
                        '--plugin=TestPlugin',
                        '--merge=no',
                    ] && str_starts_with(end($args), '--output=' . sys_get_temp_dir()),
                ),
                Mockery::type(ConsoleIo::class),
            )
            ->once()
            ->andReturnUsing(static function (string $class, array $args) use (&$output): ?int {
                $output = substr((string)end($args), strlen('--output='));

                return null;
            });

        $command
            ->shouldReceive('movePotFile')
            ->with(Mockery::type('string'), 'TestPlugin', APP . 'plugins' . DS . 'TestPlugin' . DS)
            ->once()
            ->andReturnUsing(function (string $receivedOutput) use (&$output): void {
                $this->assertSame($output, $receivedOutput);
            });

        $this->_out = new StubConsoleOutput();
        $this->_err = new StubConsoleOutput();
        $this->_exitCode = $command->run(argv: [], io: new ConsoleIo($this->_out, $this->_err));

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
        $command->shouldReceive('movePotFile')->once();

        $command
            ->shouldReceive('executeCommand')
            ->with(
                I18nExtractCommand::class,
                Mockery::on(static fn(array $args): bool => in_array('--exclude-plugins', $args, true)),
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
}
