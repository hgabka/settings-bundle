<?php

namespace Hgabka\SettingsBundle\Tests\Model;

use Hgabka\SettingsBundle\Model\AbstractTranslatedEnumSettingType;
use DateTimeZone;
use ReflectionClass;
use Hgabka\UtilsBundle\Form\Type\TranslatedEnumType;
use PHPUnit\Framework\TestCase;

class AbstractTranslatedEnumSettingTypeTest extends TestCase
{
    public function testItIsAbstractSoItCanNotBeInstantiated(): void
    {
        $this->assertTrue(new ReflectionClass(AbstractTranslatedEnumSettingType::class)->isAbstract());
    }

    public function testASubclassUsesTheTranslatedEnumFormType(): void
    {
        $type = new class() extends AbstractTranslatedEnumSettingType {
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
