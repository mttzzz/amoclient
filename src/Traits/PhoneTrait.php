<?php

namespace mttzzz\AmoClient\Traits;

use Illuminate\Support\Arr;

trait PhoneTrait
{
    /**
     * Get a list of phone numbers.
     *
     * @return string[] // Указываем, что массив содержит строки
     */
    public function phoneList(): array
    {
        $phones = [];
        if ($this->custom_fields_values) {
            foreach ($this->custom_fields_values as $f) {
                if (! isset($f['field_code']) || $f['field_code'] !== 'PHONE') {
                    continue;
                }

                $values = $f['values'] ?? null;
                if (! is_array($values)) {
                    continue;
                }

                foreach ($values as $v) {
                    $value = is_array($v) ? ($v['value'] ?? null) : null;
                    if (is_string($value)) {
                        $phones[] = $value;
                    }
                }
            }
        }

        return $phones;
    }

    /**
     * Get phone field data.
     *
     * @return array<int, array<string, mixed>> // Указываем, что возвращается массив, содержащий массивы с ключами строками и значениями различных типов
     */
    private function phoneGet(): array
    {
        if ($this->custom_fields_values) {
            $phones = Arr::where($this->custom_fields_values, function ($item) {
                return isset($item['field_code']) && $item['field_code'] === 'PHONE';
            });
            if (! empty($phones)) {
                return $phones;
            }
        }
        $this->custom_fields_values[] = ['field_code' => 'PHONE', 'values' => []];

        return $this->phoneGet();
    }

    /**
     * Add a phone number.
     */
    public function phoneAdd(string $phone): self
    {
        $key = key($this->phoneGet());
        if (is_int($key)) {
            $values = $this->custom_fields_values[$key]['values'] ?? null;
            $values = is_array($values) ? $values : [];
            $values[] = ['value' => $phone, 'enum_code' => 'WORK'];
            $this->custom_fields_values[$key]['values'] = $values;
        }

        return $this;
    }

    /**
     * Set multiple phone numbers.
     *
     * @param  string[]  $phones
     */
    public function phoneSet(array $phones): self
    {
        $key = key($this->phoneGet());
        $values = [];
        foreach ($phones as $phone) {
            $values[] = ['value' => $phone, 'enum_code' => 'WORK'];
        }
        if (is_int($key)) {
            $this->custom_fields_values[$key]['values'] = $values;
        }

        return $this;
    }

    /**
     * Удаляет номер из поля «Телефон». Сравниваются цифры: «+375 29 000-00-01» и 375290000001 — один номер. Номер принимается и
     * строкой: у `int` пропадал ноль впереди («029…» не удалялся), а «+375 …» роняло вызов.
     */
    public function phoneDelete(int|string $phone): self
    {
        $digits = self::phoneDigits((string) $phone);
        $key = key($this->phoneGet());
        if (is_int($key)) {
            $values = $this->custom_fields_values[$key]['values'] ?? null;
            if (is_array($values)) {
                foreach ($values as $index => $value) {
                    $phoneValue = is_array($value) ? ($value['value'] ?? null) : null;
                    if ($digits !== '' && $digits === self::phoneDigits(is_scalar($phoneValue) ? (string) $phoneValue : '')) {
                        unset($values[$index]);
                    }
                }
                $this->custom_fields_values[$key]['values'] = $values;
            }
        }

        return $this;
    }

    private static function phoneDigits(string $phone): string
    {
        return (string) preg_replace('/[^0-9.]+/', '', $phone);
    }
}
