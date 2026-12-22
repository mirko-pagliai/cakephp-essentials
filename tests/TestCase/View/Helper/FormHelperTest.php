<?php
declare(strict_types=1);

namespace Cake\Essentials\Test\TestCase\View\Helper;

use Cake\Core\Configure;
use Cake\Essentials\View\Helper\FormHelper;
use Cake\Essentials\View\Helper\HtmlHelper;
use Cake\TestSuite\TestCase;
use Cake\View\View;
use Mockery;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;

/**
 * FormHelperTest.
 */
#[CoversClass(FormHelper::class)]
#[UsesClass(HtmlHelper::class)]
class FormHelperTest extends TestCase
{
    protected FormHelper $Form;

    /**
     * @inheritDoc
     */
    #[Override]
    protected function setUp(): void
    {
        $this->Form = new FormHelper(new View());
    }

    /**
     * @link \Cake\Essentials\View\Helper\FormHelper::button()
     */
    #[Test]
    public function testButton(): void
    {
        $expected = '<button class="btn btn-primary" type="submit"><i class="bi bi-home"></i> My button</button>';
        $result = $this->Form->button(title: 'My button', options: ['icon' => 'home']);
        $this->assertSame($expected, $result);
    }

    /**
     * @param string $expectedClass
     * @param array<string, mixed> $options
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::button()
     */
    #[Test]
    #[TestWith(['btn btn-primary'])]
    #[TestWith(['btn btn-success', ['type' => 'submit']])]
    #[TestWith(['btn btn-primary', ['type' => 'reset']])]
    #[TestWith(['custom-class btn btn-secondary', ['class' => 'custom-class', 'type' => 'submit']])]
    public function testButtonWithClassAndType(string $expectedClass, array $options = []): void
    {
        $result = $this->Form->button(title: 'My button', options: $options);
        $this->assertStringContainsString('class="' . $expectedClass . '"', $result);
    }

    /**
     * @param string $expectedContains
     * @param array<string>|string $help
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::control()
     */
    #[Test]
    #[TestWith(['<div id="myfield-help" class="form-text">A help text</div>', 'A help text'])]
    #[TestWith(['<div id="myfield-help" class="form-text"><div>First</div><div>Second</div></div>', ['First', 'Second']])]
    public function testControlWithHelp(string $expectedContains, array|string $help): void
    {
        $result = $this->Form->control(fieldName: 'myField', options: compact('help'));
        $this->assertStringContainsString($expectedContains, $result);
    }

    /**
     * @link \Cake\Essentials\View\Helper\FormHelper::control()
     */
    #[Test]
    public function testControlWithDateTypeAndDefaultAsNow(): void
    {
        $result = $this->Form->control(fieldName: 'myField', options: ['default' => 'now', 'type' => 'date']);
        $this->assertMatchesRegularExpression('/value="\d{4}\-\d{2}\-\d{2}"/', $result);
    }

    /**
     * @link \Cake\Essentials\View\Helper\FormHelper::control()
     */
    #[Test]
    public function testControlWithDatetimeTypeAndDefaultAsNow(): void
    {
        $result = $this->Form->control(fieldName: 'myField', options: ['default' => 'now', 'type' => 'datetime']);
        $this->assertMatchesRegularExpression('/value="\d{4}\-\d{2}\-\d{2}T\d{2}:\d{2}:00"/', $result);
    }

    /**
     * @link \Cake\Essentials\View\Helper\FormHelper::control()
     */
    #[Test]
    public function testControlWithSwitchType(): void
    {
        $expected = [
            'div' => ['class' => 'form-check form-switch checkbox'],
            ['input' => ['type' => 'hidden', 'name' => 'myField', 'value' => '0']],
            ['input' => ['type' => 'checkbox', 'name' => 'myField', 'value' => '1', 'id' => 'myfield', 'class' => 'form-check-input']],
            'label' => ['class' => 'form-check-label', 'for' => 'myfield'],
            'My Field',
            '/label',
            '/div',
        ];
        $result = $this->Form->control(fieldName: 'myField', options: ['type' => 'switch']);
        $this->assertHtml($expected, $result);
    }

    /**
     * @link \Cake\Essentials\View\Helper\FormHelper::control()
     */
    #[Test]
    public function testControlForEscapeOption(): void
    {
        $result = $this->Form->control(fieldName: 'myField', options: [
            'help' => '<code>Code!</code>',
            'type' => 'switch',
        ]);
        $this->assertStringContainsString('<code>Code!</code>', $result);
    }

    /**
     * Tests that `control()` escapes values and option texts by default.
     *
     * @param array<string, mixed> $options
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::control()
     */
    #[Test]
    #[TestWith([['value' => '"><script>']])]
    #[TestWith([['type' => 'textarea', 'value' => '</textarea><script>']])]
    #[TestWith([['options' => ['a' => '</option><script>']]])]
    public function testControlEscapesByDefault(array $options): void
    {
        $result = $this->Form->control(fieldName: 'myField', options: $options);
        $this->assertStringNotContainsString('<script>', $result);
        $this->assertStringContainsString('&lt;script&gt;', $result);
    }

    /**
     * Tests for the `control()` method with `date` type and `appendNowButton` option.
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::control()
     */
    #[Test]
    public function testControlWithDateTypeAndAppendNowButton(): void
    {
        $expected = '<button class="btn btn-primary btn-sm text-nowrap" onclick="event.preventDefault(); this.previousElementSibling.value = currentLocalDate();" type="button"><i class="bi bi-clock"></i> Today</button>';
        $result = $this->Form->control(fieldName: 'myField', options: [
            'appendNowButton' => true,
            'type' => 'date',
        ]);
        $this->assertStringContainsString($expected, $result);
    }

    /**
     * Tests for the `control()` method with `datetime` type and `appendNowButton` option
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::control()
     */
    #[Test]
    public function testControlWithDatetimeTypeAndAppendNowButton(): void
    {
        $expected = '<button class="btn btn-primary btn-sm text-nowrap" onclick="event.preventDefault(); this.previousElementSibling.value = currentLocalDatetime();" type="button"><i class="bi bi-clock"></i> Now</button>';
        $result = $this->Form->control(fieldName: 'myField', options: [
            'appendNowButton' => true,
            'type' => 'datetime',
        ]);
        $this->assertStringContainsString($expected, $result);
    }

    /**
     * @param string $expectedDatetime
     * @param array<string, mixed> $options
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::dateTime()
     */
    #[Test]
    #[TestWith(['<input type="datetime-local" name="datetime" step="60" class="form-control" value="">'])]
    #[TestWith(['<input type="datetime-local" name="datetime" class="form-control" value="">', ['step' => null]])]
    public function testDatetime(string $expectedDatetime, array $options = []): void
    {
        $result = $this->Form->datetime(fieldName: 'datetime', options: $options);
        $this->assertSame($expectedDatetime, $result);
    }

    /**
     * @link \Cake\Essentials\View\Helper\FormHelper::deleteLink()
     */
    #[Test]
    public function testDeleteLink(): void
    {
        /** @var \Mockery\MockInterface&\Cake\Essentials\View\Helper\FormHelper $FormHelper */
        $FormHelper = Mockery::mock(FormHelper::class . '[postLink]', [new View()]);
        $FormHelper->shouldReceive('postLink')
            ->with(
                'My link',
                '#',
                [
                    'confirm' => 'Are you sure you want to delete this item?',
                    'method' => 'delete',
                ],
            )
            ->once();

        $FormHelper->deleteLink('My link', '#');
    }

    /**
     * @link \Cake\Essentials\View\Helper\FormHelper::postLink()
     */
    #[Test]
    public function testPostLink(): void
    {
        $expected = [
            'form' => ['name', 'method' => 'post', 'hidden' => 'hidden', 'action' => '#url'],
            'input' => ['type' => 'hidden', 'name' => '_method', 'value' => 'POST'],
            '/form',
            'a' => ['href' => '#', 'class' => 'text-decoration-none', 'onclick', 'title' => 'Title'],
            'i' => ['class' => 'bi bi-home'],
            '/i',
            'Title',
            '/a',
        ];

        /**
         * @todo to be removed when CakePHP is >= 5.4
         */
        if (version_compare(Configure::version(), '5.4', '<')) {
            $expected['form'] = ['name', 'method' => 'post', 'style' => 'display:none;', 'action' => '#url'];
            $expected['a'] = ['href' => '#', 'onclick', 'class' => 'text-decoration-none', 'title' => 'Title'];
        }

        $result = $this->Form->postLink(title: 'Title', url: '#url', options: ['icon' => 'home']);
        $this->assertHtml($expected, $result);
    }

    /**
     * Tests that `button()` escapes the title, unless the `escapeTitle` option is `false`.
     *
     * @param string $expectedTitle
     * @param array<string, mixed> $options
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::button()
     */
    #[Test]
    #[TestWith(['&lt;em&gt;A&lt;/em&gt;'])]
    #[TestWith(['<i class="bi bi-home"></i> &lt;em&gt;A&lt;/em&gt;', ['icon' => 'home']])]
    #[TestWith(['<em>A</em>', ['escapeTitle' => false]])]
    #[TestWith(['<i class="bi bi-home"></i> <em>A</em>', ['icon' => 'home', 'escapeTitle' => false]])]
    public function testButtonEscapesTitle(string $expectedTitle, array $options = []): void
    {
        $result = $this->Form->button(title: '<em>A</em>', options: $options);
        $this->assertStringContainsString('>' . $expectedTitle . '</button>', $result);
    }

    /**
     * Tests that `postLink()` and `deleteLink()` escape the title only once, also with an icon.
     *
     * @param string $method
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::deleteLink()
     */
    #[Test]
    #[TestWith(['postLink'])]
    #[TestWith(['deleteLink'])]
    public function testPostLinksEscapeTitle(string $method): void
    {
        $result = $this->Form->{$method}('A & <script>', '/a', ['icon' => 'home']);
        $this->assertStringNotContainsString('<script>', $result);
        $this->assertStringNotContainsString('&amp;amp;', $result);
        $this->assertStringContainsString('<i class="bi bi-home"></i> A &amp; &lt;script&gt;</a>', $result);
    }

    /**
     * Tests that `postLink()` keeps an HTML title when the `escapeTitle` option is `false`.
     *
     * @return void
     *
     * @link \Cake\View\Helper\FormHelper::postLink()
     */
    #[Test]
    public function testPostLinkWithHtmlTitle(): void
    {
        $result = $this->Form->postLink(title: '<em>A</em>', url: '/a', options: ['escapeTitle' => false]);
        $this->assertStringContainsString('<em>A</em></a>', $result);
    }

    /**
     * Tests that `control()` adds the icon to the label, for every kind of input.
     *
     * @param string $expectedText
     * @param array<string, mixed> $options
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::control()
     */
    #[Test]
    #[TestWith(['My Field', []])]
    #[TestWith(['My Field', ['type' => 'textarea']])]
    #[TestWith(['My Field', ['type' => 'select', 'options' => ['a' => 'A']]])]
    #[TestWith(['My Field', ['type' => 'checkbox']])]
    #[TestWith(['My Field', ['type' => 'switch']])]
    #[TestWith(['My Field', ['type' => 'radio', 'options' => ['a' => 'A']]])]
    #[TestWith(['My Field', ['type' => 'date', 'appendNowButton' => true]])]
    #[TestWith(['Custom', ['label' => 'Custom']])]
    #[TestWith(['Custom', ['label' => ['text' => 'Custom']]])]
    public function testControlWithIcon(string $expectedText, array $options): void
    {
        $result = $this->Form->control(fieldName: 'myField', options: ['icon' => 'person'] + $options);
        $this->assertStringContainsString('<i class="bi bi-person"></i> ' . $expectedText . '</label>', $result);
        $this->assertStringNotContainsString(' icon="', $result);
    }

    /**
     * Tests that `control()` accepts the icon as array and as option of the label.
     *
     * @param array<string, mixed> $options
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::control()
     */
    #[Test]
    #[TestWith([['icon' => ['name' => 'person', 'class' => 'fs-5']]])]
    #[TestWith([['label' => ['icon' => ['name' => 'person', 'class' => 'fs-5']]]])]
    public function testControlWithIconAsArrayOrLabelOption(array $options): void
    {
        $result = $this->Form->control(fieldName: 'myField', options: $options);
        $this->assertStringContainsString('<i class="fs-5 bi bi-person"></i> My Field</label>', $result);
    }

    /**
     * Tests that, with a nested input, the icon is placed between the input and the text.
     *
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::label()
     */
    #[Test]
    public function testControlWithIconAndNestedInput(): void
    {
        $result = $this->Form->control(fieldName: 'myField', options: ['icon' => 'person', 'nestedInput' => true, 'type' => 'checkbox']);
        $this->assertMatchesRegularExpression('/<input type="checkbox"[^>]*><i class="bi bi-person"><\/i> My Field<\/label>/', $result);
    }

    /**
     * Tests that the label text and attributes are still escaped when there is an icon.
     *
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::label()
     */
    #[Test]
    public function testControlWithIconEscapesLabel(): void
    {
        $label = ['text' => '<script>', 'title' => '"><script>'];
        $result = $this->Form->control(fieldName: 'myField', options: ['icon' => 'person'] + compact('label'));
        $this->assertStringContainsString('<i class="bi bi-person"></i> &lt;script&gt;</label>', $result);
        $this->assertStringNotContainsString('<script>', $result);
    }

    /**
     * Tests that the icon is ignored when there is no label.
     *
     * @param array<string, mixed> $options
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::control()
     */
    #[Test]
    #[TestWith([['label' => false]])]
    #[TestWith([['type' => 'checkbox', 'label' => false]])]
    #[TestWith([['type' => 'hidden']])]
    public function testControlWithIconAndNoLabel(array $options): void
    {
        $result = $this->Form->control(fieldName: 'myField', options: ['icon' => 'person'] + $options);
        $this->assertStringNotContainsString('bi-person', $result);
        $this->assertStringNotContainsString(' icon="', $result);
    }

    /**
     * Tests that, for the `button` type, the icon is added to the button and not to the label.
     *
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::control()
     */
    #[Test]
    public function testControlWithIconAndButtonType(): void
    {
        $result = $this->Form->control(fieldName: 'save', options: ['icon' => 'house', 'type' => 'button']);
        $this->assertStringContainsString('<i class="bi bi-house"></i> save</button>', $result);
        $this->assertStringContainsString('<label class="form-label" for="save">Save</label>', $result);
    }

    /**
     * Tests that `label()` supports the `icon` option and does not add the icon to the following labels.
     *
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::label()
     */
    #[Test]
    public function testLabelWithIcon(): void
    {
        $result = $this->Form->label(fieldName: 'myField', options: ['icon' => 'person']);
        $this->assertSame('<label for="myfield"><i class="bi bi-person"></i> My Field</label>', $result);

        $result = $this->Form->label(fieldName: 'myField');
        $this->assertSame('<label for="myfield">My Field</label>', $result);
    }

    /**
     * Tests that `radio()` escapes the labels, unless the `escape` option is `false`.
     *
     * @param string $expectedLabel
     * @param array<string, mixed> $attributes
     * @return void
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::radio()
     */
    #[Test]
    #[TestWith(['&lt;em&gt;First&lt;/em&gt;'])]
    #[TestWith(['<em>First</em>', ['escape' => false]])]
    public function testRadio(string $expectedLabel, array $attributes = []): void
    {
        $result = $this->Form->radio(fieldName: 'myField', options: ['first' => '<em>First</em>'], attributes: $attributes);
        $this->assertStringContainsString('<label class="form-check-label" for="myfield-first">' . $expectedLabel . '</label>', $result);
    }

    /**
     * @link \Cake\Essentials\View\Helper\FormHelper::select()
     */
    #[Test]
    public function testSelectContainsEmptyValue(): void
    {
        $result = $this->Form->select(fieldName: 'select', options: []);
        $this->assertStringContainsString('<option value="">', $result);
        $this->assertStringContainsString('select an option', $result);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::select()
     */
    #[Test]
    #[TestWith([['default' => 'a']])]
    #[TestWith([['value' => 'a']])]
    #[TestWith([['multiple' => true]])]
    #[TestWith([['empty' => false]])]
    #[TestWith([['empty' => null]])]
    public function testSelectNotContainsEmptyValue(array $options): void
    {
        $result = $this->Form->select(fieldName: 'select', attributes: $options);
        $this->assertStringNotContainsString('<option value="">', $result);
        $this->assertStringNotContainsString('select an option', $result);
    }

    /**
     * @param string $expectedButton
     * @param array<string, mixed> $options
     *
     * @link \Cake\Essentials\View\Helper\FormHelper::submit()
     */
    #[Test]
    #[TestWith(['<input type="submit" class="btn btn-success" value="">'])]
    #[TestWith(['<input type="submit" class="btn btn-primary" value="">', ['class' => 'btn btn-primary']])]
    #[TestWith(['<input type="submit" class="custom-class btn btn-secondary" value="">', ['class' => 'custom-class']])]
    public function testSubmit(string $expectedButton, array $options = []): void
    {
        $expectedButton = '<div class="submit">' . $expectedButton . '</div>';
        $result = $this->Form->submit(caption: '', options: $options);
        $this->assertSame($expectedButton, $result);
    }
}
