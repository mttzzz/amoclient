<?php

namespace mttzzz\AmoClient\Exceptions;

use InvalidArgumentException;

/**
 * Значение, которое пишут в поле amo с датой, датой не является, и `setCF()` кладёт вместо него пустое (`date`, `date_time`) или
 * 2000-01-01 (`birthday`). Уходит в `report()`: куда дальше, решает приложение. Самого значения в тексте нет — это данные клиента.
 */
class UnreadableDateException extends InvalidArgumentException
{
    public function __construct(public readonly int $fieldId, public readonly string $fieldType)
    {
        parent::__construct("amo: значение для поля {$fieldId} ({$fieldType}) — не дата");
    }
}
