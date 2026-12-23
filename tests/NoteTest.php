<?php

namespace mttzzz\AmoClient\Tests;

use mttzzz\AmoClient\Entities\Lead;
use mttzzz\AmoClient\Entities\Note;
use PHPUnit\Framework\Attributes\Depends;

class NoteTest extends BaseAmoClient
{
    protected Note $note;

    protected Lead $lead;

    /** @var array<string, mixed> */
    protected array $data;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lead = $this->amoClient->leads->entity();
        $this->lead->name = $this->marked('Test Lead');
        $this->lead->price = 1000;
        $this->lead->status_id = 142;

        $this->note = $this->lead->notes->entity();
    }

    public function test_lead_create(): int|string
    {
        $response = $this->lead->create();

        $this->assertIsArray($response);
        $this->assertArrayHasKey('_embedded', $response);
        $this->assertArrayHasKey('leads', $response['_embedded']);
        $this->assertIsArray($response['_embedded']['leads']);
        $this->assertEquals(1, count($response['_embedded']['leads']));
        $this->assertArrayHasKey('id', $response['_embedded']['leads'][0]);

        $created = $response['_embedded']['leads'][0];
        $this->lead->id = $created['id'];

        return $this->track('leads', $created['id']);
    }

    #[Depends('test_lead_create')]
    public function test_note_common_create(int $leadId): int|string
    {
        $lead = $this->amoClient->leads->entity($leadId);
        $response = $lead->notes->entity()->common($this->marked('test text'));

        $this->assertIsArray($response);
        $this->assertArrayHasKey('_embedded', $response);
        $this->assertArrayHasKey('notes', $response['_embedded']);
        $this->assertIsArray($response['_embedded']['notes']);
        $this->assertEquals(1, count($response['_embedded']['notes']));
        $this->assertArrayHasKey('id', $response['_embedded']['notes'][0]);

        $created = $response['_embedded']['notes'][0];

        $filtered = $lead->notes->filterCommon()->filterId($created['id'])->get();
        $this->assertIsArray($filtered);
        $this->assertArrayHasKey('id', $filtered[0]);
        $this->assertEquals($created['id'], $filtered[0]['id']);

        $filtered2 = $this->amoClient->leads->entity($leadId)->notes->filterEmail()->get();
        $this->assertIsArray($filtered2);
        $this->assertEmpty($filtered2);

        return $this->track('notes', $created['id']);
    }

    #[Depends('test_lead_create')]
    public function test_note_call_in_create(int $leadId): int|string
    {
        $lead = $this->amoClient->leads->entity($leadId);
        /* у callIn()/callOut() нет отдельного params.text — маркер кладём в params.link,
         * второй из допустимых по контракту вариантов (§ marked()-требование от лида). */
        $response = $lead->notes->entity()->callIn('unique_id', 120, $this->marked('http://example.com'), '1234567890');

        $this->assertIsArray($response);
        $this->assertArrayHasKey('_embedded', $response);
        $this->assertArrayHasKey('notes', $response['_embedded']);
        $this->assertIsArray($response['_embedded']['notes']);
        $this->assertEquals(1, count($response['_embedded']['notes']));
        $this->assertArrayHasKey('id', $response['_embedded']['notes'][0]);

        $created = $response['_embedded']['notes'][0];

        $filtered = $lead->notes->filterCallIn()->get();
        $this->assertIsArray($filtered);
        $this->assertArrayHasKey('id', $filtered[0]);
        $this->assertEquals($created['id'], $filtered[0]['id']);

        /* callIn()/callOut() создают note с note_type=call_in|call_out — семантически "звонок",
         * в контракте track() отдельный тип 'calls', см. §7.6 research doc. */
        return $this->track('calls', $created['id']);
    }

    #[Depends('test_lead_create')]
    public function test_note_call_out_create(int $leadId): int|string
    {
        $lead = $this->amoClient->leads->entity($leadId);
        $response = $lead->notes->entity()->callOut('unique_id', 120, $this->marked('http://example.com'), '1234567890');

        $this->assertIsArray($response);
        $this->assertArrayHasKey('_embedded', $response);
        $this->assertArrayHasKey('notes', $response['_embedded']);
        $this->assertIsArray($response['_embedded']['notes']);
        $this->assertEquals(1, count($response['_embedded']['notes']));
        $this->assertArrayHasKey('id', $response['_embedded']['notes'][0]);

        $created = $response['_embedded']['notes'][0];

        $filtered = $lead->notes->filterCallOut()->get();
        $this->assertIsArray($filtered);
        $this->assertArrayHasKey('id', $filtered[0]);
        $this->assertEquals($created['id'], $filtered[0]['id']);

        return $this->track('calls', $created['id']);
    }

    #[Depends('test_lead_create')]
    public function test_note_service_message_create(int $leadId): int|string
    {
        $lead = $this->amoClient->leads->entity($leadId);
        $response = $lead->notes->entity()->serviceMessage($this->marked('Текст для примечания'), 'Сервис для примера');

        $this->assertIsArray($response);
        $this->assertArrayHasKey('_embedded', $response);
        $this->assertArrayHasKey('notes', $response['_embedded']);
        $this->assertIsArray($response['_embedded']['notes']);
        $this->assertEquals(1, count($response['_embedded']['notes']));
        $this->assertArrayHasKey('id', $response['_embedded']['notes'][0]);

        $created = $response['_embedded']['notes'][0];

        return $this->track('notes', $created['id']);
    }

    #[Depends('test_lead_create')]
    public function test_note_message_cashier_create(int $leadId): int|string
    {
        $lead = $this->amoClient->leads->entity($leadId);
        $response = $lead->notes->entity()->messageCashier('created', $this->marked('test text'));

        $this->assertIsArray($response);
        $this->assertArrayHasKey('_embedded', $response);
        $this->assertArrayHasKey('notes', $response['_embedded']);
        $this->assertIsArray($response['_embedded']['notes']);
        $this->assertEquals(1, count($response['_embedded']['notes']));
        $this->assertArrayHasKey('id', $response['_embedded']['notes'][0]);

        $created = $response['_embedded']['notes'][0];

        return $this->track('notes', $created['id']);
    }

    #[Depends('test_lead_create')]
    public function test_note_invoice_paid_create(int $leadId): int|string
    {
        $lead = $this->amoClient->leads->entity($leadId);
        $response = $lead->notes->entity()->invoicePaid($this->marked('test text'), 'test service', 'http://example.com/icon.png');

        $this->assertIsArray($response);
        $this->assertArrayHasKey('_embedded', $response);
        $this->assertArrayHasKey('notes', $response['_embedded']);
        $this->assertIsArray($response['_embedded']['notes']);
        $this->assertEquals(1, count($response['_embedded']['notes']));
        $this->assertArrayHasKey('id', $response['_embedded']['notes'][0]);

        $created = $response['_embedded']['notes'][0];

        return $this->track('notes', $created['id']);
    }

    #[Depends('test_lead_create')]
    public function test_note_geolocation_create(int $leadId): int|string
    {
        $lead = $this->amoClient->leads->entity($leadId);
        $response = $lead->notes->entity()->geolocation($this->marked('test text'), 'test address', '123.456', '78.910');

        $this->assertIsArray($response);
        $this->assertArrayHasKey('_embedded', $response);
        $this->assertArrayHasKey('notes', $response['_embedded']);
        $this->assertIsArray($response['_embedded']['notes']);
        $this->assertEquals(1, count($response['_embedded']['notes']));
        $this->assertArrayHasKey('id', $response['_embedded']['notes'][0]);

        $created = $response['_embedded']['notes'][0];

        return $this->track('notes', $created['id']);
    }

    #[Depends('test_lead_create')]
    public function test_note_sms_in_create(int $leadId): int|string
    {
        $lead = $this->amoClient->leads->entity($leadId);
        $response = $lead->notes->entity()->smsIn($this->marked('test text'), '1234567890');

        $this->assertIsArray($response);
        $this->assertArrayHasKey('_embedded', $response);
        $this->assertArrayHasKey('notes', $response['_embedded']);
        $this->assertIsArray($response['_embedded']['notes']);
        $this->assertEquals(1, count($response['_embedded']['notes']));
        $this->assertArrayHasKey('id', $response['_embedded']['notes'][0]);

        $created = $response['_embedded']['notes'][0];

        return $this->track('notes', $created['id']);
    }

    #[Depends('test_lead_create')]
    #[Depends('test_note_common_create')]
    #[Depends('test_note_call_in_create')]
    #[Depends('test_note_call_out_create')]
    #[Depends('test_note_service_message_create')]
    #[Depends('test_note_message_cashier_create')]
    #[Depends('test_note_invoice_paid_create')]
    #[Depends('test_note_geolocation_create')]
    #[Depends('test_note_sms_in_create')]
    public function test_note_sms_out_create(int $leadId): int
    {
        $lead = $this->amoClient->leads->entity($leadId);
        $response = $lead->notes->entity()->smsOut($this->marked('test text'), '1234567890');

        $this->assertIsArray($response);
        $this->assertArrayHasKey('_embedded', $response);
        $this->assertArrayHasKey('notes', $response['_embedded']);
        $this->assertIsArray($response['_embedded']['notes']);
        $this->assertEquals(1, count($response['_embedded']['notes']));
        $this->assertArrayHasKey('id', $response['_embedded']['notes'][0]);

        $created = $response['_embedded']['notes'][0];
        $this->track('notes', $created['id']);

        $filtered2 = $lead->notes->filterUpdatedAt(time() - 1000, time() + 1000)->get();
        $this->assertIsArray($filtered2);
        $this->assertArrayHasKey('id', $filtered2[0]);

        $filtered3 = $lead->notes->filterUpdatedAt(time() - 1000, time() - 900)->get();
        $this->assertIsArray($filtered3);
        $this->assertEmpty($filtered3);

        $filtered4 = $lead->notes->filterUpdatedAt(time() - 1000, time() + 1000)->orderByIdAsc()->get();
        // Проверка, что массив не пустой
        $this->assertNotEmpty($filtered4);

        // Проверка, что массив отсортирован по id в порядке возрастания
        $ids = array_column($filtered4, 'id');
        $sortedIds = $ids;
        sort($sortedIds);

        $this->assertEquals($sortedIds, $ids);

        $filtered5 = $lead->notes->filterUpdatedAt(time() - 1000, time() + 1000)->orderByIdDesc()->get();

        // Проверка, что массив не пустой
        $this->assertNotEmpty($filtered5);

        // Проверка, что массив отсортирован по id в порядке убывания
        $ids = array_column($filtered5, 'id');
        $sortedIds = $ids;
        rsort($sortedIds);

        $this->assertEquals($sortedIds, $ids);

        $filtered6 = $lead->notes->orderByUpdatedAtAsc()->get();
        // Проверка, что массив не пустой
        $this->assertNotEmpty($filtered6);

        // Проверка, что массив отсортирован по updated_at в порядке возрастания
        $updatedAtsAsc = array_column($filtered6, 'updated_at');
        $sortedUpdatedAtsAsc = $updatedAtsAsc;
        sort($sortedUpdatedAtsAsc, SORT_NUMERIC);

        $this->assertEquals($sortedUpdatedAtsAsc, $updatedAtsAsc);

        $filtered7 = $lead->notes->orderByUpdatedAtDesc()->get();

        // Проверка, что массив не пустой
        $this->assertNotEmpty($filtered7);

        // Проверка, что массив отсортирован по updated_at в порядке убывания
        $updatedAtsDesc = array_column($filtered7, 'updated_at');

        $sortedUpdatedAtsDesc = $updatedAtsDesc;
        rsort($sortedUpdatedAtsDesc, SORT_NUMERIC);

        $this->assertEquals($sortedUpdatedAtsDesc, $updatedAtsDesc);

        return $created['id'];
    }

    #[Depends('test_lead_create')]
    #[Depends('test_note_common_create')]
    #[Depends('test_note_call_in_create')]
    #[Depends('test_note_call_out_create')]
    #[Depends('test_note_service_message_create')]
    #[Depends('test_note_message_cashier_create')]
    #[Depends('test_note_invoice_paid_create')]
    #[Depends('test_note_geolocation_create')]
    #[Depends('test_note_sms_in_create')]
    #[Depends('test_note_sms_out_create')]
    public function test_lead_delete(int $leadId): void
    {
        $response = $this->amoClient->ajax->postForm('/ajax/leads/multiple/delete/', ['ID' => [$leadId]]);
        $this->assertIsArray($response);
        $this->assertArrayHasKey('status', $response);
        $this->assertEquals('success', $response['status']);
        /* лид снесён вручную — снимаем его с учёта. Дети (notes/calls, затреканные выше по
         * #[Depends]-цепочке) уходят с ним каскадом, но остаются в реестре: их forget() тут
         * не сделать безопасно — #[Depends] с одним параметром не даёт их id в этой области
         * видимости, см. флаг лиду. */
        self::registry()->forget('leads', $leadId);
    }
}
