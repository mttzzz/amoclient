<?php

namespace mttzzz\AmoClient\Tests;

use mttzzz\AmoClient\AmoClientOctane;
use mttzzz\AmoClient\Entities\Lead;
use mttzzz\AmoClient\Entities\Task;
use mttzzz\AmoClient\Exceptions\AmoCustomException;
use PHPUnit\Framework\Attributes\Depends;

class TaskTest extends BaseAmoClient
{
    protected Task $task;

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
    public function test_task_entity(int $leadId): int
    {

        $task = $this->amoClient->tasks->entity();
        $this->assertNull($task->id);

        return $leadId;
    }

    #[Depends('test_lead_create')]
    public function test_task_add(int $leadId): int|string
    {
        $lead = $this->amoClient->leads->entity($leadId);
        $response = $lead->tasks->add($this->marked('Test Task'), null, time() + 3600, 3600, 1);

        $this->assertIsArray($response);
        $this->assertArrayHasKey('_embedded', $response);
        $this->assertArrayHasKey('tasks', $response['_embedded']);
        $this->assertIsArray($response['_embedded']['tasks']);
        $this->assertEquals(1, count($response['_embedded']['tasks']));
        $this->assertArrayHasKey('id', $response['_embedded']['tasks'][0]);

        $created = $response['_embedded']['tasks'][0];

        return $this->track('tasks', $created['id']);
    }

    #[Depends('test_task_add')]
    public function test_task_find(int $taskId): void
    {
        $foundTasks = $this->amoClient->tasks->find($taskId);
        $foundTask = $foundTasks->toArray();
        $this->assertIsArray($foundTask);
        $this->assertArrayHasKey('id', $foundTask);
        $this->assertEquals($taskId, $foundTask['id']);
    }

    #[Depends('test_lead_create')]
    public function test_task_filter(int $leadId): void
    {

        $lead = $this->amoClient->leads->entity($leadId);
        $lead->tasks->setResultText('sss');
        $response = $lead->tasks->add($this->marked('Test Task'), null, time() + 3600, 3600, 1);

        $this->assertIsArray($response);
        $this->assertArrayHasKey('_embedded', $response);
        $this->assertArrayHasKey('tasks', $response['_embedded']);
        $this->assertIsArray($response['_embedded']['tasks']);
        $this->assertEquals(1, count($response['_embedded']['tasks']));
        $this->assertArrayHasKey('id', $response['_embedded']['tasks'][0]);

        $created = $response['_embedded']['tasks'][0];
        $this->track('tasks', $created['id']);

        $aId = 16117840;
        $clientId = '00a140c1-7c52-4563-8b36-03f23754d255';
        $this->amoClient = new AmoClientOctane($aId, $clientId);
        $filtered = $this->amoClient->tasks->filterId($created['id'])->get();
        $this->assertEquals($created['id'], $filtered[0]['id']);

        $this->amoClient = new AmoClientOctane($aId, $clientId);
        $filtered2 = $this->amoClient->tasks->filterResponsibleUserId($filtered[0]['responsible_user_id'])->get();
        $this->assertEquals($filtered[0]['responsible_user_id'], $filtered2[0]['responsible_user_id']);

        $this->amoClient = new AmoClientOctane($aId, $clientId);
        $filtered3 = $this->amoClient->tasks->filterIsCompletedTrue()->get();
        $this->assertEquals($filtered3[0]['is_completed'], true);

        $this->amoClient = new AmoClientOctane($aId, $clientId);
        $filtered4 = $this->amoClient->tasks->filterIsCompletedFalse()->get();
        $this->assertEquals($filtered4[0]['is_completed'], false);

        $this->amoClient = new AmoClientOctane($aId, $clientId);
        $filtered4 = $this->amoClient->tasks->filterTaskType(1)->get();
        $this->assertEquals($filtered4[0]['task_type_id'], 1);

        $this->amoClient = new AmoClientOctane($aId, $clientId);
        $filtered5 = $this->amoClient->tasks->filterLead()->get();
        $this->assertEquals($filtered5[0]['entity_type'], 'leads');

        $this->amoClient = new AmoClientOctane($aId, $clientId);
        $filtered6 = $this->amoClient->tasks->filterContact()->get();
        $this->assertEquals($filtered6[0]['entity_type'], 'contacts');

        $this->amoClient = new AmoClientOctane($aId, $clientId);
        $filtered7 = $this->amoClient->tasks->filterCompany()->get();
        $this->assertEquals($filtered7[0]['entity_type'], 'companies');

        $this->amoClient = new AmoClientOctane($aId, $clientId);
        try {
            $customer = $this->amoClient->customers->entityData([
                'name' => $this->marked('Test Customer'),
                'next_date' => 1270000,
            ])->create();
            $this->track('customers', $customer['_embedded']['customers'][0]['id']);
            $customerTask = $this->amoClient->customers
                ->entity($customer['_embedded']['customers'][0]['id'])->tasks->add($this->marked('test'));
            $this->track('tasks', $customerTask['_embedded']['tasks'][0]['id']);

            $filtered8 = $this->amoClient->tasks->filterCustomer()->get();
            $this->assertEquals($filtered8[0]['entity_type'], 'customers');
            $this->amoClient->ajax->postJson('/ajax/v1/customers/set/',
                ['request' => [
                    'customers' => ['delete' => [
                        $customer['_embedded']['customers'][0]['id'],
                    ]],
                ]]);
        } catch (AmoCustomException $e) {
            $this->skipIfCustomersUnavailable($e);
            $this->skipIfUnsupportedAmoResponse($e, ['Код ошибки 237'], 'Customer task filters are not supported for the current account.');
            throw $e;
        }

        $this->amoClient = new AmoClientOctane($aId, $clientId);
        $filtered9 = $this->amoClient->tasks->filterEntityId($leadId)->get();
        $this->assertEquals($filtered9[0]['entity_id'], $leadId);

        $this->amoClient = new AmoClientOctane($aId, $clientId);
        $filtered10 = $this->amoClient->tasks->filterUpdatedAt(time() - 1000, time() + 1000)->get();
        $this->assertArrayHasKey('id', $filtered10[0]);

        $this->amoClient = new AmoClientOctane($aId, $clientId);
        $filtered10Asc = $this->amoClient->tasks->orderByCompleteAsc()->get();

        // Проверка, что массив не пустой
        $this->assertNotEmpty($filtered10Asc);

        // Проверка, что массив отсортирован по complete_till в порядке возрастания
        $completeTillsAsc = array_column($filtered10Asc, 'complete_till');
        $sortedCompleteTillsAsc = $completeTillsAsc;
        sort($sortedCompleteTillsAsc, SORT_NUMERIC);

        $this->assertEquals($sortedCompleteTillsAsc, $completeTillsAsc);

        $this->amoClient = new AmoClientOctane($aId, $clientId);
        $filtered10Desc = $this->amoClient->tasks->orderByCompleteDesc()->get();

        // Проверка, что массив не пустой
        $this->assertNotEmpty($filtered10Desc);

        // Проверка, что массив отсортирован по complete_till в порядке убывания
        $completeTillsDesc = array_column($filtered10Desc, 'complete_till');
        $sortedCompleteTillsDesc = $completeTillsDesc;
        rsort($sortedCompleteTillsDesc, SORT_NUMERIC);

        $this->assertEquals($sortedCompleteTillsDesc, $completeTillsDesc);

    }

    #[Depends('test_lead_create')]
    public function test_task_set_result_text(int $leadId): int|string
    {
        $lead = $this->amoClient->leads->entity($leadId);
        $lead->tasks->setResultText('sss');
        $response = $lead->tasks->add($this->marked('Test Task'), null, time() + 3600, 3600, 1);

        $this->assertIsArray($response);
        $this->assertArrayHasKey('_embedded', $response);
        $this->assertArrayHasKey('tasks', $response['_embedded']);
        $this->assertIsArray($response['_embedded']['tasks']);
        $this->assertEquals(1, count($response['_embedded']['tasks']));
        $this->assertArrayHasKey('id', $response['_embedded']['tasks'][0]);

        $created = $response['_embedded']['tasks'][0];

        return $this->track('tasks', $created['id']);
    }

    #[Depends('test_lead_create')]
    #[Depends('test_task_add')]
    public function test_lead_delete(int $leadId): void
    {
        $response = $this->amoClient->ajax->postForm('/ajax/leads/multiple/delete/', ['ID' => [$leadId]]);
        $this->assertIsArray($response);
        $this->assertArrayHasKey('status', $response);
        $this->assertEquals('success', $response['status']);
        /* лид снесён вручную — снимаем его с учёта. Затреканные на этом лиде задачи
         * (test_task_add и др.) уходят каскадом, но остаются в реестре — см. флаг лиду,
         * тот же случай, что в NoteTest::test_lead_delete. */
        self::registry()->forget('leads', $leadId);
    }
}
