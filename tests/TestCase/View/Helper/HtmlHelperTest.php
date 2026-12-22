<?php
declare(strict_types=1);

namespace Cake\Essentials\Test\TestCase\View\Helper;

use ArrayObject;
use Cake\Essentials\View\Helper\HtmlHelper;
use Cake\TestSuite\TestCase;
use Cake\View\View;
use Generator;
use InvalidArgumentException;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * HtmlHelperTest.
 */
#[CoversClass(HtmlHelper::class)]
class HtmlHelperTest extends TestCase
{
    protected HtmlHelper $Html;

    /**
     * @inheritDoc
     */
    #[Override]
    protected function setUp(): void
    {
        $this->Html = new HtmlHelper(new View());
    }

    /**
     * @link \Cake\Essentials\View\Helper\HtmlHelper::__call()
     */
    #[Test]
    #[TestWith(['h1'])]
    #[TestWith(['span'])]
    public function testCallMagicMethodPositionalAndNamedArguments(string $tag): void
    {
        $expected = sprintf('<%s class="custom-class">My text</%s>', $tag, $tag);
        $options = ['class' => 'custom-class'];

        //With positional arguments
        $result = $this->Html->{$tag}('My text', $options);
        $this->assertSame($expected, $result);

        //With named arguments
        $result = $this->Html->{$tag}(text: 'My text', options: $options);
        $this->assertSame($expected, $result);

        //Only `optional` is named
        $result = $this->Html->{$tag}('My text', options: $options);
        $this->assertSame($expected, $result);

        $expected = sprintf('<%s><i style="color: red" class="bi bi-home"></i> My text</%s>', $tag, $tag);
        $result = $this->Html->{$tag}('My text', options: ['icon' => ['name' => 'home', 'style' => 'color: red']]);
        $this->assertSame($expected, $result);
    }

    /**
     * @link \Cake\Essentials\View\Helper\HtmlHelper::__call()
     */
    #[Test]
    #[TestWith(['code'])]
    #[TestWith(['em'])]
    #[TestWith(['kbd'])]
    #[TestWith(['h1'])]
    #[TestWith(['h2'])]
    #[TestWith(['h3'])]
    #[TestWith(['h4'])]
    #[TestWith(['h5'])]
    #[TestWith(['h6'])]
    #[TestWith(['pre'])]
    #[TestWith(['small'])]
    #[TestWith(['span'])]
    #[TestWith(['strong'])]
    #[TestWith(['title'])]
    #[TestWith(['var'])]
    public function testCallMagicMethodWithAllDefinedTags(string $tag): void
    {
        $expected = "<{$tag}>My text</{$tag}>";
        $result = $this->Html->{$tag}('My text');
        $this->assertSame($expected, $result);

        $expected = "<{$tag}>0</{$tag}>";
        $result = $this->Html->{$tag}('0');
        $this->assertSame($expected, $result);
    }

    /**
     * Tests for the `__call()` magic method, for `underline`.
     *
     * @link \Cake\Essentials\View\Helper\HtmlHelper::__call()
     */
    #[Test]
    public function testCallMagicMethodWithUnderline(): void
    {
        $expected = '<u>My text</u>';
        $result = $this->Html->underline('My text');
        $this->assertSame($expected, $result);
    }

    /**
     * @link \Cake\Essentials\View\Helper\HtmlHelper::__call()
     */
    #[Test]
    public function testCallMagicMethodTooFewArguments(): void
    {
        $this->expectExceptionMessageIs('Too few arguments for `' . $this->Html::class . '::h1()`, 0 passed and at least 1 expected');
        $this->Html->h1();
    }

    /**
     * @link \Cake\Essentials\View\Helper\HtmlHelper::__call()
     */
    #[Test]
    public function testCallMagicMethodTooManyArguments(): void
    {
        $this->expectExceptionMessageIs('Too many arguments for `' . $this->Html::class . '::h1()`, 3 passed and at most 2 expected');
        // @phpstan-ignore-next-line
        $this->Html->h1('My text', [], 'noExistingArgument');
    }

    /**
     * @param string $expectedIcon
     * @param array<string, mixed> $options
     *
     * @link \Cake\Essentials\View\Helper\HtmlHelper::buildIcon()
     */
    #[Test]
    #[TestWith(['', []])]
    #[TestWith(['<i class="bi bi-house"></i>', ['icon' => 'house']])]
    #[TestWith(['<i class="bi bi-house"></i>', ['icon' => ['name' => 'house']]])]
    #[TestWith(['<i class="fs-5 bi bi-house"></i>', ['icon' => ['name' => 'house', 'class' => 'fs-5']]])]
    #[TestWith(['', ['icon' => null]])]
    #[TestWith(['', ['icon' => false]])]
    #[TestWith(['', ['icon' => []]])]
    public function testBuildIcon(string $expectedIcon, array $options): void
    {
        $result = $this->Html->buildIcon($options);
        $this->assertSame($expectedIcon, $result);
    }

    /**
     * @link \Cake\Essentials\View\Helper\HtmlHelper::buildIcon()
     */
    #[Test]
    public function testBuildIconWithMissingName(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Missing icon `name` value');
        $this->Html->buildIcon(['icon' => ['size' => 'lg']]);
    }

    /**
     * @param string $expectedTitle
     * @param string $title
     * @param array<string, mixed> $options
     *
     * @link \Cake\Essentials\View\Helper\HtmlHelper::addIconToTitle()
     */
    #[Test]
    #[TestWith(['Title', 'Title'])]
    #[TestWith(['Title', 'Title', ['icon' => null]])]
    #[TestWith(['Title', 'Title', ['icon' => false]])]
    #[TestWith(['Title', 'Title', ['icon' => []]])]
    #[TestWith(['<i class="bi bi-home"></i> Title', 'Title', ['icon' => 'home']])]
    #[TestWith(['<i class="bi bi-home"></i> Title', 'Title', ['icon' => ['name' => 'home']]])]
    #[TestWith(['<i class="fs-5 bi bi-home"></i> Title', 'Title', ['icon' => ['name' => 'home', 'class' => 'fs-5']]])]
    #[TestWith(['<i class="bi bi-home"></i>', '', ['icon' => 'home']])]
    #[TestWith(['<i class="fs-5 bi bi-home"></i>', '', ['icon' => ['name' => 'home', 'class' => 'fs-5']]])]
    public function testAddIconToTitle(string $expectedTitle, string $title, array $options = []): void
    {
        [$resultTitle, $resultOptions] = $this->Html->addIconToTitle(title: $title, options: $options);

        $this->assertSame($expectedTitle, $resultTitle);

        //The `icon` option has been consumed
        unset($options['icon']);
        $this->assertSame($options, $resultOptions);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @link \Cake\Essentials\View\Helper\HtmlHelper::addPopover()
     */
    #[Test]
    #[TestWith([['popover' => 'First<br />Second']])]
    #[TestWith([['popover' => ['First', 'Second']]])]
    #[TestWith([['data-bs-content' => 'something-else', 'popover' => 'First<br />Second', 'data-bs-toggle' => 'something-else']])]
    public function testAddPopover(array $options): void
    {
        $expected = [
            'data-bs-content' => 'First<br />Second',
            'data-bs-html' => 'true',
            'data-bs-trigger' => 'focus',
            'data-bs-toggle' => 'popover',
            'role' => 'button',
            'tabindex' => 0,
        ];
        $result = $this->Html->addPopover(options: $options);
        $this->assertSame($expected, $result);
    }

    /**
     * @link \Cake\Essentials\View\Helper\HtmlHelper::addPopover()
     */
    #[Test]
    public function testAddPopoverWithNoPopoverOption(): void
    {
        $options = ['class' => 'custom-class'];
        $result = $this->Html->addPopover($options);
        $this->assertSame($options, $result);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @link \Cake\Essentials\View\Helper\HtmlHelper::addTooltip()
     */
    #[Test]
    #[TestWith([['tooltip' => 'First<br />Second']])]
    #[TestWith([['tooltip' => ['First', 'Second']]])]
    public function testAddTooltip(array $options): void
    {
        $expected = [
            'data-bs-html' => 'true',
            'data-bs-title' => 'First<br />Second',
            'data-bs-trigger' => 'hover',
            'tooltip' => 'true',
        ];
        $result = $this->Html->addTooltip(options: $options);
        $this->assertSame($expected, $result);
    }

    /**
     * @link \Cake\Essentials\View\Helper\HtmlHelper::addTooltip()
     */
    #[Test]
    public function testAddTooltipWithNoTooltipOption(): void
    {
        $options = ['class' => 'custom-class'];
        $result = $this->Html->addTooltip($options);
        $this->assertSame($options, $result);
    }

    /**
     * @param string $expectedAbbr
     * @param string $text
     * @param string $title
     * @param array<string, mixed> $options
     *
     * @link \Cake\Essentials\View\Helper\HtmlHelper::abbr()
     */
    #[Test]
    #[TestWith(['<abbr class="initialism">My text</abbr>', 'My text', ''])]
    #[TestWith(['<abbr class="initialism" title="A title">My text</abbr>', 'My text', 'A title'])]
    #[TestWith(['<abbr class="my-custom-class">My text</abbr>', 'My text', '', ['class' => 'my-custom-class']])]
    #[TestWith(['<abbr title="Good title" class="initialism">My text</abbr>', 'My text', 'Good title', ['title' => 'Bad title']])]
    #[TestWith(['<abbr title="Good title" class="initialism">My text</abbr>', 'My text', '', ['title' => 'Good title']])]
    public function testAbbr(string $expectedAbbr, string $text, string $title, array $options = []): void
    {
        $result = $this->Html->abbr(text: $text, title: $title, options: $options);
        $this->assertSame($expectedAbbr, $result);
    }

    /**
     * @param string $expectedButton
     * @param string $text
     * @param array<string, mixed> $options
     *
     * @link \Cake\Essentials\View\Helper\HtmlHelper::button()
     */
    #[Test]
    #[TestWith(['<button type="button" class="btn">My text</button>'])]
    #[TestWith(['<button type="button" class="btn"></button>', ''])]
    #[TestWith(['<button class="btn" type="button">My text</button>', 'My text', ['class' => 'btn']])]
    #[TestWith(['<button class="btn btn-primary" type="button">My text</button>', 'My text', ['class' => 'btn btn-primary']])]
    #[TestWith(['<button class="btn-primary btn" type="button">My text</button>', 'My text', ['class' => 'btn-primary']])]
    #[TestWith(['<button type="reset" class="btn">My text</button>', 'My text', ['type' => 'reset']])]
    public function testButton(string $expectedButton, string $text = 'My text', array $options = []): void
    {
        $result = $this->Html->button(text: $text, options: $options);
        $this->assertSame($expectedButton, $result);
    }

    /**
     * @link \Cake\Essentials\View\Helper\HtmlHelper::flushDiv()
     */
    #[Test]
    public function testFlushDiv(): void
    {
        $list = [
            'First string',
            'Second string',
        ];

        $expected = '<div class="list-group list-group-flush">' .
            '<div class="list-group-item">First string</div>' .
            '<div class="list-group-item">Second string</div>' .
            '</div>';
        $result = $this->Html->flushDiv(list: $list);
        $this->assertSame($expected, $result);

        //Same result with a Traversable
        $result = $this->Html->flushDiv(list: new ArrayObject($list));
        $this->assertSame($expected, $result);

        //With custom classes (for wrapper and items)
        $expected = '<div class="custom-wrapper-class list-group list-group-flush">' .
            '<div class="custom-item-class list-group-item">First string</div>' .
            '<div class="custom-item-class list-group-item">Second string</div>' .
            '</div>';
        $result = $this->Html->flushDiv(
            list: $list,
            options: ['class' => 'custom-wrapper-class'],
            itemOptions: ['class' => 'custom-item-class'],
        );
        $this->assertSame($expected, $result);
    }

    public static function imageProvider(): Generator
    {
        yield [
            '<img src="/path/to/image.png?k=v" class="img-fluid" alt="image.png">',
            '/path/to/image.png?k=v',
        ];

        yield [
            '<img src="/path/to/image.png?k=v" alt="my-custom-alt" class="my-custom-class">',
            '/path/to/image.png?k=v',
            ['alt' => 'my-custom-alt', 'class' => 'my-custom-class'],
        ];

        yield [
            '<img src="/path/to/image.png?k=v" data-bs-html="true" data-bs-title="My tooltip" data-bs-trigger="hover" tooltip="true" class="img-fluid">',
            '/path/to/image.png?k=v',
            ['tooltip' => 'My tooltip', 'alt' => false],
        ];

        yield [
            '<img src="https://example.com" class="img-fluid">',
            'https://example.com',
        ];
    }

    /**
     * @param string $expectedImage
     * @param string $path
     * @param array<string, mixed> $options
     *
     * @link \Cake\Essentials\View\Helper\HtmlHelper::image()
     */
    #[Test]
    #[DataProvider('imageProvider')]
    public function testImage(string $expectedImage, string $path, array $options = []): void
    {
        $result = $this->Html->image($path, $options);
        $this->assertSame($expectedImage, $result);
    }

    /**
     * Tests that `link()` builds the link with its default options.
     *
     * @param string $expectedLink
     * @param string $title
     * @param array<string, mixed> $options
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\HtmlHelper::link()
     */
    #[Test]
    #[TestWith(['<a href="#url" title="Title">Title</a>', 'Title'])]
    #[TestWith(['<a href="#url" title="Title"><span>Title</span></a>', '<span>Title</span>', ['escapeTitle' => false]])]
    #[TestWith(['<a href="#url" title="Title" class="text-decoration-none"><i class="bi bi-home"></i> Title</a>', 'Title', ['icon' => 'home']])]
    #[TestWith(['<a href="#url" title="Attribute title">Title</a>', 'Title', ['title' => 'Attribute title']])]
    public function testLink(string $expectedLink, string $title, array $options = []): void
    {
        $result = $this->Html->link(title: $title, url: '#url', options: $options);
        $this->assertSame($expectedLink, $result);
    }

    /**
     * Tests that `link()` escapes the title, with or without an icon.
     *
     * @param array<string, mixed> $options
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\HtmlHelper::link()
     */
    #[Test]
    #[TestWith([[]])]
    #[TestWith([['icon' => 'house']])]
    #[TestWith([['escapeTitle' => true]])]
    #[TestWith([['escape' => true]])]
    public function testLinkEscapesTitle(array $options): void
    {
        $result = $this->Html->link(title: '<script>x</script>', url: '#url', options: $options);
        $this->assertStringNotContainsString('<script>', $result);
        $this->assertStringContainsString('&lt;script&gt;x&lt;/script&gt;</a>', $result);
    }

    /**
     * Tests that `link()` keeps an HTML title, without escaping the `title` attribute twice.
     *
     * @param array<string, mixed> $options
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\HtmlHelper::link()
     */
    #[Test]
    #[TestWith([['escapeTitle' => false]])]
    #[TestWith([['escape' => false]])]
    public function testLinkWithHtmlTitle(array $options): void
    {
        $result = $this->Html->link(title: '<em>A &amp; B</em>', url: '#url', options: $options);
        $this->assertStringContainsString('title="A &amp; B"', $result);
        $this->assertStringContainsString('<em>A &amp; B</em></a>', $result);
        $this->assertStringNotContainsString('&amp;amp;', $result);
    }

    /**
     * Tests that `link()` escapes the URL and the attributes.
     *
     * @param string $url
     * @param array<string, mixed> $options
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\HtmlHelper::link()
     */
    #[Test]
    #[TestWith(['/a"><script>'])]
    #[TestWith(['#url', ['title' => '"><script>']])]
    #[TestWith(['#url', ['data-value' => '"><script>']])]
    #[TestWith(['#url', ['confirm' => '"><script>']])]
    public function testLinkEscapesAttributes(string $url, array $options = []): void
    {
        $result = $this->Html->link(title: 'Title', url: $url, options: $options);
        $this->assertStringNotContainsString('<script>', $result);
    }

    /**
     * Tests that `link()` with no URL uses the title as URL, escaping it only once.
     *
     * @param string $expected
     * @param string $title
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\HtmlHelper::link()
     */
    #[Test]
    #[TestWith(['href="/a?x=1&amp;y=2"', '/a?x=1&y=2'])]
    #[TestWith(['&lt;script&gt;</a>', '/a<script>'])]
    public function testLinkWithoutUrl(string $expected, string $title): void
    {
        $result = $this->Html->link(title: $title);
        $this->assertStringContainsString($expected, $result);
        $this->assertStringNotContainsString('<script>', $result);
    }

    /**
     * @link \Cake\Essentials\View\Helper\HtmlHelper::link()
     */
    #[Test]
    public function testLinkWithPopover(): void
    {
        $expected = 'data-bs-content="My popover" data-bs-html="true" data-bs-trigger="focus" data-bs-toggle="popover" role="button" tabindex="0"';
        $result = $this->Html->link(title: 'Title', url: '#url', options: ['popover' => 'My popover']);
        $this->assertStringContainsString($expected, $result);
    }

    /**
     * @link \Cake\Essentials\View\Helper\HtmlHelper::link()
     */
    #[Test]
    public function testLinkWithTooltip(): void
    {
        $expected = 'data-bs-html="true" data-bs-title="My tooltip" data-bs-trigger="hover" tooltip="true"';
        $result = $this->Html->link(title: 'Title', url: '#url', options: ['tooltip' => 'My tooltip']);
        $this->assertStringContainsString($expected, $result);
    }

    /**
     * @link \Cake\Essentials\View\Helper\HtmlHelper::link()
     */
    #[Test]
    public function testLinkWithTitleAsArray(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('`$title` as array is not supported');
        $this->Html->link(['controller' => 'Pages', 'action' => 'index']);
    }

    /**
     * @link \Cake\Essentials\View\Helper\HtmlHelper::scriptStart()
     */
    #[Test]
    public function testScriptStart(): void
    {
        /**
         * By default and if not set, the `block` option is `true`.
         */
        $this->Html->scriptStart();
        echo 'ehi';
        $result = $this->Html->scriptEnd();
        $this->assertNull($result);

        /**
         * The remaining behaviors are as expected.
         */
        $this->Html->scriptStart(['block' => false]);
        echo 'ehi';
        $result = $this->Html->scriptEnd();
        $this->assertSame('<script>ehi</script>', $result);

        $this->Html->scriptStart(['block' => true]);
        echo 'ehi';
        $result = $this->Html->scriptEnd();
        $this->assertNull($result);
    }

    /**
     * @param string $expectedTag
     * @param array<string, mixed> $options
     *
     * @link \Cake\Essentials\View\Helper\HtmlHelper::tag()
     */
    #[Test]
    #[TestWith(['<span>My text</span>'])]
    #[TestWith(['<span><i class="bi bi-home"></i> My text</span>', ['icon' => 'home']])]
    #[TestWith(['<span data-bs-html="true" data-bs-title="My tooltip" data-bs-trigger="hover" tooltip="true">My text</span>', ['tooltip' => 'My tooltip']])]
    public function testTag(string $expectedTag, array $options = []): void
    {
        $result = $this->Html->tag(name: 'span', text: 'My text', options: $options);
        $this->assertSame($expectedTag, $result);
    }

    /**
     * Tests that `tag()` escapes only the text, not the icon, when the `escape` option is `true`.
     *
     * @param string $expectedTag
     * @param array<string, mixed> $options
     *
     * @link \Cake\Essentials\View\Helper\HtmlHelper::tag()
     */
    #[Test]
    #[TestWith(['<span>&lt;b&gt;Text&lt;/b&gt;</span>', ['escape' => true]])]
    #[TestWith(['<span><i class="bi bi-home"></i> &lt;b&gt;Text&lt;/b&gt;</span>', ['escape' => true, 'icon' => 'home']])]
    #[TestWith(['<span><b>Text</b></span>', ['escape' => false]])]
    #[TestWith(['<span><i class="bi bi-home"></i> <b>Text</b></span>', ['escape' => false, 'icon' => 'home']])]
    #[TestWith(['<span><b>Text</b></span>'])]
    public function testTagEscapesText(string $expectedTag, array $options = []): void
    {
        $result = $this->Html->tag(name: 'span', text: '<b>Text</b>', options: $options);
        $this->assertSame($expectedTag, $result);
    }

    /**
     * Tests that `button()` and the magic tag methods keep the icon when the `escape` option is `true`.
     *
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\HtmlHelper::button()
     * @link \Cake\Essentials\View\Helper\HtmlHelper::__call()
     */
    #[Test]
    public function testButtonAndMagicTagsEscapeTextButKeepIcon(): void
    {
        $options = ['escape' => true, 'icon' => 'home'];

        $result = $this->Html->button('<b>Text</b>', $options);
        $this->assertSame('<button type="button" class="btn"><i class="bi bi-home"></i> &lt;b&gt;Text&lt;/b&gt;</button>', $result);

        $result = $this->Html->span('<b>Text</b>', $options);
        $this->assertSame('<span><i class="bi bi-home"></i> &lt;b&gt;Text&lt;/b&gt;</span>', $result);
    }

    /**
     * Tests that `tag()` with no text builds an empty element.
     *
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\HtmlHelper::tag()
     */
    #[Test]
    public function testTagWithoutText(): void
    {
        $this->assertSame('<div></div>', $this->Html->tag('div'));
    }
}
