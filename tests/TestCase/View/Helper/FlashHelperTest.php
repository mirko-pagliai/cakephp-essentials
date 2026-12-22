<?php
declare(strict_types=1);

namespace Cake\Essentials\Test\TestCase\View\Helper;

use Cake\Essentials\View\Helper\AlertHelper;
use Cake\Essentials\View\Helper\FlashHelper;
use Cake\Essentials\View\Helper\HtmlHelper;
use Cake\TestSuite\TestCase;
use Cake\View\View;
use Generator;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use UnexpectedValueException;

/**
 * FlashHelperTest.
 */
#[CoversClass(FlashHelper::class)]
#[UsesClass(AlertHelper::class)]
#[UsesClass(HtmlHelper::class)]
class FlashHelperTest extends TestCase
{
    protected FlashHelper $Flash;

    /**
     * @inheritDoc
     */
    #[Override]
    protected function setUp(): void
    {
        $View = new View();
        $View->helpers()->set('Html', new HtmlHelper($View));
        $View->helpers()->set('Alert', new AlertHelper($View));

        $this->Flash = new FlashHelper($View);
    }

    /**
     * @link \Cake\Essentials\View\Helper\FlashHelper::render()
     */
    #[Test]
    public function testRender(): void
    {
        $this->Flash->getView()->getRequest()->getSession()->write('Flash', [
            'flash' => [
                'message' => 'My flash message',
                'key' => 'flash',
                'element' => 'flash/success',
                'params' => [
                    'class' => 'my-custom-class',
                    'icon' => ['name' => 'house', 'class' => 'fs-6'],
                ],
            ],
        ]);
        $expected = '<div class="my-custom-class d-print-none alert alert-success border-0 d-flex align-items-baseline" role="alert">' .
            '<div class="alert-icon me-2"><i class="fs-6 bi bi-house"></i></div>' .
            '<div class="alert-text">My flash message</div>' .
            '</div>';
        $result = $this->Flash->render();
        $this->assertSame($expected, $result);
    }

    /**
     * Tests that `render()` escapes the message, unless the `escape` param is `false`.
     *
     * @param string $expectedText
     * @param array<string, mixed> $params
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\FlashHelper::render()
     */
    #[Test]
    #[TestWith(['&lt;script&gt;x()&lt;/script&gt; &amp; &quot;q&quot;', []])]
    #[TestWith(['&lt;script&gt;x()&lt;/script&gt; &amp; &quot;q&quot;', ['escape' => true]])]
    #[TestWith(['<script>x()</script> & "q"', ['escape' => false]])]
    public function testRenderEscapesMessage(string $expectedText, array $params): void
    {
        $this->Flash->getView()->getRequest()->getSession()->write('Flash', [
            'flash' => [
                'message' => '<script>x()</script> & "q"',
                'key' => 'flash',
                'element' => 'flash/success',
                'params' => $params,
            ],
        ]);
        $result = $this->Flash->render();
        $this->assertStringContainsString('<div class="alert-text">' . $expectedText . '</div></div>', (string)$result);
        $this->assertStringStartsWith('<div class="d-print-none alert alert-success', (string)$result);
        $this->assertStringNotContainsString('escape=', (string)$result);
    }

    /**
     * Tests that `render()` escapes every message of the stack.
     *
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\FlashHelper::render()
     */
    #[Test]
    public function testRenderEscapesEveryMessageOfTheStack(): void
    {
        $message = ['key' => 'flash', 'element' => 'flash/error', 'params' => []];
        $this->Flash->getView()->getRequest()->getSession()->write('Flash', [
            'flash' => [['message' => '<b>First</b>'] + $message, ['message' => '<i>Second</i>'] + $message],
        ]);
        $result = (string)$this->Flash->render();
        $this->assertStringContainsString('&lt;b&gt;First&lt;/b&gt;', $result);
        $this->assertStringContainsString('&lt;i&gt;Second&lt;/i&gt;', $result);
        $this->assertStringNotContainsString('<b>', $result);
        $this->assertStringNotContainsString('<i>', $result);
    }

    /**
     * @link \Cake\Essentials\View\Helper\FlashHelper::render()
     */
    #[Test]
    public function testRenderWithEmptyFlashMessages(): void
    {
        $this->assertNull($this->Flash->render());
    }

    /**
     * @link \Cake\Essentials\View\Helper\FlashHelper::render()
     */
    #[Test]
    #[TestWith(['alert-primary', 'default'])]
    #[TestWith(['alert-dark', 'dark'])]
    #[TestWith(['alert-danger', 'error'])]
    #[TestWith(['alert-info', 'info'])]
    #[TestWith(['alert-warning', 'warning'])]
    public function testRenderWithDefaultClasses(string $expectedClass, string $type): void
    {
        $this->Flash->getView()->getRequest()->getSession()->write('Flash', [
            'flash' => [
                'message' => '',
                'key' => 'flash',
                'element' => 'flash/' . $type,
                'params' => [],
            ],
        ]);
        /** @var non-empty-string $result */
        $result = $this->Flash->render();
        $this->assertStringContainsString($expectedClass, $result);
    }

    public static function providerTestRenderDefaultIcons(): Generator
    {
        $View = new View();
        $View->helpers()->set('Html', new HtmlHelper($View));
        $Alert = new AlertHelper($View);

        /** @var array<string, string> $defaultIcons */
        $defaultIcons = $Alert->getConfigOrFail('icon');

        yield [$Alert->Html->icon($defaultIcons['success']), 'success'];
        yield [$Alert->Html->icon($defaultIcons['danger']), 'error'];
        yield [$Alert->Html->icon($defaultIcons['warning']), 'warning'];
    }

    /**
     * @link \Cake\Essentials\View\Helper\FlashHelper::render()
     */
    #[Test]
    #[DataProvider('providerTestRenderDefaultIcons')]
    public function testRenderWithDefaultIcons(string $expectedIconClasses, string $type): void
    {
        $this->Flash->getView()->getRequest()->getSession()->write('Flash', [
            'flash' => [
                'message' => '',
                'key' => 'flash',
                'element' => 'flash/' . $type,
                'params' => [],
            ],
        ]);
        /** @var non-empty-string $result */
        $result = $this->Flash->render();
        $this->assertStringContainsString($expectedIconClasses, $result);
    }

    /**
     * @link \Cake\Essentials\View\Helper\FlashHelper::render()
     */
    #[Test]
    public function testRenderWithInvalidKey(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessageIs('Value for flash setting key "invalidKey" must be an array');
        $this->Flash->getView()->getRequest()->getSession()->write('Flash', ['invalidKey' => 'invalid']);
        $this->Flash->render('invalidKey');
    }
}
