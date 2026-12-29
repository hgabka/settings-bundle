<?php

namespace Hgabka\SettingsBundle\Tests\Model;

use DateTimeZone;
use Hgabka\SettingsBundle\Model\AbstractTranslatedEnumSettingType;
use Hgabka\UtilsBundle\Form\Type\TranslatedEnumType;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * @coversNothing
 */
class AbstractTranslatedEnumSettingTypeTest extends TestCase
{
    public function testItIsAbstractSoItCanNotBeInstantiated(): void
    {
        $this->assertTrue(new ReflectionClass(AbstractTranslatedEnumSettingType::class)->isAbstract());
    }

    public function testASubclassUsesTheTranslatedEnumFormType(): void
    {
        $type = new class extends AbstractTranslatedEnumSettingType {
            protected ?string $enumClass = DateTimeZone::class;

            public function getId(): string
            {
                return 'tz';
            }

            public function getName(): string
            {
                return 'Time zone';
            }
        };

        $this->assertSame(TranslatedEnumType::class, $type->getFormType());
        $this->assertSame(['class' => DateTimeZone::class, 'placeholder' => ''], $type->getFormTypeOptions());
    }
}
