<?php

namespace mttzzz\AmoClient\Tests\Support;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use mttzzz\AmoClient\Exceptions\UnreadableDateException;
use mttzzz\AmoClient\Traits\CustomFieldTrait;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** Поля с датой: о значении, которое датой не является, узнаёт обработчик исключений приложения, и только он. */
class CustomFieldDateTest extends TestCase
{
    private const FIELD = 7;

    /** @return array<string, array{0: string, 1: ?string, 2: int|string}> тип поля, что пишется вместо негодного значения, что вместо 15.03.1990 */
    public static function dateFields(): array
    {
        return [
            'дата' => ['date', null, 637459200],
            'дата и время' => ['date_time', null, 637459200],
            'день рождения' => ['birthday', '2000-01-01T00:00:00+03:00', '1990-03-15T00:00:00+00:00'],
        ];
    }

    #[DataProvider('dateFields')]
    public function test_only_a_value_that_is_not_a_date_is_reported_once_and_without_the_value(string $type, ?string $fallback, int|string $date): void
    {
        Exceptions::fake();
        Http::fake();

        $this->assertSame([['field_id' => self::FIELD, 'values' => [['value' => $date]]]], $this->write($type, '15.03.1990'));
        Exceptions::assertNothingReported();

        $this->assertSame([['field_id' => self::FIELD, 'values' => [['value' => $fallback]]]], $this->write($type, 'не помню точно'));

        Exceptions::assertReportedCount(1);
        Exceptions::assertReported(fn (UnreadableDateException $e): bool => $e->fieldId === self::FIELD
            && $e->fieldType === $type
            && ! str_contains($e->getMessage(), 'не помню')
            && $e->getPrevious() === null);
        Http::assertNothingSent();
    }

    /** @return array<int, array<string, mixed>> */
    private function write(string $type, string $value): array
    {
        $entity = new class($type, new PendingRequest)
        {
            use CustomFieldTrait;

            /** @var array<int, array<string, mixed>> */
            public array $custom_fields_values = [];

            public function __construct(string $type, protected PendingRequest $http)
            {
                $this->cf = [7 => $type];
            }
        };

        return $entity->setCF(self::FIELD, $value)->custom_fields_values;
    }
}
