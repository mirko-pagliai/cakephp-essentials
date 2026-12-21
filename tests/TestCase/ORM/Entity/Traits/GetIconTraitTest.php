<?php
declare(strict_types=1);

namespace Cake\Essentials\Test\TestCase\ORM\Entity\Traits;

use Cake\Essentials\ORM\Entity\EntityWithIconsInterface;
use Cake\Essentials\ORM\Entity\Traits\GetIconTrait;
use Cake\ORM\Entity;
use Cake\TestSuite\TestCase;
use Override;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * GetIconTraitTest.
 */
#[CoversTrait(GetIconTrait::class)]
class GetIconTraitTest extends TestCase
{
    protected EntityWithIconsInterface $Entity;

    /**
     * @inheritDoc
     */
    #[Override]
    protected function setUp(): void
    {
        $this->Entity = new class extends Entity implements EntityWithIconsInterface {
            use GetIconTrait;

            #[Override]
            public static function getStaticIcon(): string
            {
                return 'house';
            }
        };
    }

    /**
     * @link \Cake\Essentials\ORM\Entity\Traits\GetIconTrait::getIcon()
     */
    #[Test]
    public function testGetIcon(): void
    {
        $result = $this->Entity->getIcon();
        $this->assertSame('house', $result);
    }

    /**
     * Tests for the `getIcon()` method with the `getStaticIcon()` method returning an array.
     *
     * @link \Cake\Essentials\ORM\Entity\Traits\GetIconTrait::getIcon()
     */
    #[Test]
    public function testGetIconWithArray(): void
    {
        // The `getStaticIcon()` methods returns an array
        $Entity = new class extends Entity implements EntityWithIconsInterface {
            use GetIconTrait;

            #[Override]
            public static function getStaticIcon(): array
            {
                return [
                    'name' => 'bullseye',
                    'namespace' => 'fas',
                    'prefix' => 'fa',
                ];
            }
        };

        $result = $Entity->getIcon();
        $this->assertSame([
            'name' => 'bullseye',
            'namespace' => 'fas',
            'prefix' => 'fa',
        ], $result);

        // The `getStaticIcon()` methods returns an array with `namespace` key is `null`
        $Entity = new class extends Entity implements EntityWithIconsInterface {
            use GetIconTrait;

            #[Override]
            public static function getStaticIcon(): array
            {
                return [
                    'name' => 'bullseye',
                    'namespace' => null,
                    'prefix' => 'fa',
                ];
            }
        };

        $result = $Entity->getIcon();
        $this->assertSame([
            'name' => 'bullseye',
            'namespace' => null,
            'prefix' => 'fa',
        ], $result);

        // The `getStaticIcon()` methods returns an array without `prefix` and `namespace` keys
        $Entity = new class extends Entity implements EntityWithIconsInterface {
            use GetIconTrait;

            #[Override]
            public static function getStaticIcon(): array
            {
                return [
                    'name' => 'bullseye',
                ];
            }
        };

        $result = $Entity->getIcon();
        $this->assertSame([
            'name' => 'bullseye',
        ], $result);
    }

    /**
     * @param array<string>|string $icon
     *
     * @link \Cake\Essentials\ORM\Entity\Traits\GetIconTrait::getIcon()
     */
    #[Test]
    #[TestWith(['book'])]
    #[TestWith([['name' => 'bullseye', 'namespace' => 'fas', 'prefix' => 'fa']])]
    public function testGetIconWithIconProperty(array|string $icon): void
    {
        $this->Entity->set('icon', $icon);

        $result = $this->Entity->getIcon();
        $this->assertSame($icon, $result);
    }

    /**
     * Tests for the `getIcon()` method with invalid icon property value.
     *
     * In this case, the `icon` property has been set. But since it is invalid, it still returns the `getStaticIcon()`
     *  value.
     *
     * @link \Cake\Essentials\ORM\Entity\Traits\GetIconTrait::getIcon()
     */
    #[Test]
    #[TestWith([''])]
    #[TestWith([[]])]
    #[TestWith([null])]
    #[TestWith([false])]
    public function testGetIconWithInvalidIconProperty(mixed $invalidPropertyValue): void
    {
        $this->Entity->set('icon', $invalidPropertyValue);

        $result = $this->Entity->getIcon();
        $this->assertSame('house', $result);
    }
}
