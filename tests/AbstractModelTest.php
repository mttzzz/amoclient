<?php

namespace mttzzz\AmoClient\Tests;

class AbstractModelTest extends BaseAmoClient
{
    public function test_limit(): void
    {
        $leads = $this->amoClient->leads->limit(10)->get();
        $this->assertEquals(10, count($leads));
    }

    public function test_all_items(): void
    {
        $name = $this->marked(uniqid('name_', true));
        $leadId = $this->track('leads', $this->amoClient->leads->entityData(['name' => $name])->createGetId());
        $leads = $this->amoClient->leads->filterName($name)->allItems();
        $this->assertEquals($name, $leads[0]['name']);

        $response = $this->amoClient->ajax->postForm('/ajax/leads/multiple/delete/', ['ID' => [$leadId]]);
        $this->assertEquals('success', $response['status']);

    }

    public function test_each(): void
    {
        $name = $this->marked(uniqid('name_', true));
        $leadId = $this->track('leads', $this->amoClient->leads->entityData(['name' => $name])->createGetId());
        $leadId2 = $this->track('leads', $this->amoClient->leads->entityData(['name' => $name])->createGetId());
        $this->amoClient->leads->filterName($name)->each(function ($chunk) use ($name) {
            $this->assertEquals($name, $chunk[0]['name']);
        }, 1);

        $response = $this->amoClient->ajax->postForm('/ajax/leads/multiple/delete/', ['ID' => [$leadId]]);
        $this->assertEquals('success', $response['status']);

        $response = $this->amoClient->ajax->postForm('/ajax/leads/multiple/delete/', ['ID' => [$leadId2]]);
        $this->assertEquals('success', $response['status']);

    }
}
