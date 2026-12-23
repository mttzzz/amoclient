<?php

namespace mttzzz\AmoClient\Tests\Support;

use mttzzz\AmoClient\Traits\PhoneTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Поле «Телефон» без сети и без amo: удаление номера, как бы его ни записали. Номера выдуманные. */
class PhoneTraitTest extends TestCase
{
    /** @return array<string, array{0: int|string, 1: list<string>}> */
    public static function removals(): array
    {
        return [
            'числом' => [375290000001, ['029 000-00-02', 'нет номера']],
            'строкой, как в поле' => ['+375 29 000-00-01', ['029 000-00-02', 'нет номера']],
            'строкой из цифр' => ['375290000001', ['029 000-00-02', 'нет номера']],
            'с нулём впереди' => ['0290000002', ['+375 (29) 000-00-01', 'нет номера']],
            'такого номера нет' => ['375290000009', ['+375 (29) 000-00-01', '029 000-00-02', 'нет номера']],
            'в запросе ни одной цифры' => ['', ['+375 (29) 000-00-01', '029 000-00-02', 'нет номера']],
        ];
    }

    /** @param  list<string>  $left */
    #[DataProvider('removals')]
    public function test_phone_delete_compares_digits(int|string $phone, array $left): void
    {
        $entity = new class
        {
            use PhoneTrait;

            /** @var array<int, array<string, mixed>> */
            public array $custom_fields_values = [];
        };
        $entity->phoneSet(['+375 (29) 000-00-01', '029 000-00-02', 'нет номера']);

        $this->assertSame($left, $entity->phoneDelete($phone)->phoneList());
    }
}
