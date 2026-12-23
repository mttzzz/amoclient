<?php

namespace mttzzz\AmoClient\Tests;

use mttzzz\AmoClient\Exceptions\AmoCustomException;
use mttzzz\AmoClient\Models\Link;

class LinkTest extends BaseAmoClient
{
    public function test_link(): void
    {

        $leadId = $this->amoClient->leads->entityData(['name' => $this->marked('test')])->createGetId();
        $this->track('leads', $leadId);
        $contactId = $this->amoClient->contacts->entityData(['name' => $this->marked('test')])->createGetId();
        $this->track('contacts', $contactId);
        $companyId = $this->amoClient->companies->entityData(['name' => $this->marked('test')])->createGetId();
        $this->track('companies', $companyId);
        $customerId = $this->amoClient->customers->entityData(['name' => $this->marked('test'), 'next_date' => time()])->createGetId();
        $this->track('customers', $customerId);

        $this->amoClient->leads->entity($leadId)->links->contact($contactId)->link();
        $this->amoClient->leads->entity($leadId)->links->companies($companyId)->link();

        $found = $this->amoClient->leads->withContacts()->find($leadId)->toArray();

        $this->assertEquals($found['_embedded']['contacts'][0]['id'], $contactId);
        $this->assertEquals($found['_embedded']['companies'][0]['id'], $companyId);

        $this->amoClient->contacts->entity($contactId)->links->customers($customerId)->link();
        $contact = $this->amoClient->contacts->withCustomers()->find($contactId);
        $this->assertNotNull($contact);
        $found2 = $contact->toArray();
        $this->assertEquals($found2['_embedded']['customers'][0]['id'], $customerId);

        $this->amoClient->contacts->entity($contactId)->links->customers($customerId)->unlink();
        $this->amoClient->leads->entity($leadId)->links->contact($contactId)->unlink();
        $this->amoClient->leads->entity($leadId)->links->companies($companyId)->unlink();

        $response = $this->amoClient->ajax->postForm('/ajax/contacts/multiple/delete/', ['ID' => [$contactId]]);
        $this->assertEquals('success', $response['status']);
        self::registry()->forget('contacts', $contactId);

        $response = $this->amoClient->ajax->postForm('/ajax/companies/multiple/delete/', ['ID' => [$companyId]]);
        $this->assertEquals('success', $response['status']);
        self::registry()->forget('companies', $companyId);

        $response = $this->amoClient->ajax->postForm('/ajax/leads/multiple/delete/', ['ID' => [$leadId]]);
        $this->assertEquals('success', $response['status']);
        self::registry()->forget('leads', $leadId);

        $response = $this->amoClient->ajax->postJson('/ajax/v1/customers/set/', ['request' => ['customers' => ['delete' => [$customerId]]]]);
        $this->assertCustomerDeleteAccepted($response);
        self::registry()->forget('customers', $customerId);

    }

    public function test_link_customer_exception(): void
    {

        $this->expectExceptionMessage('Customer can be linked only to contact or company');
        $this->amoClient->leads->entity()->links->customers(123)->link();

    }

    public function test_link_array_of_entities(): void
    {

        $leadId = $this->amoClient->leads->entityData(['name' => $this->marked('test')])->createGetId();
        $this->track('leads', $leadId);
        $contactId = $this->amoClient->contacts->entityData(['name' => $this->marked('test')])->createGetId();
        $this->track('contacts', $contactId);
        $companyId = $this->amoClient->companies->entityData(['name' => $this->marked('test')])->createGetId();
        $this->track('companies', $companyId);

        $leadEntity = $this->amoClient->leads->entity($leadId);

        $linkEntity = $leadEntity->links->entity();
        $linkEntity->to_entity_id = $leadId;
        $linkEntity->to_entity_type = 'leads';

        $this->amoClient->contacts->entity($contactId)->links->link([$linkEntity]);
        $this->amoClient->companies->entity($companyId)->links->link([$linkEntity]);

        $found = $this->amoClient->leads->withContacts()->find($leadId)->toArray();

        $this->assertEquals($found['_embedded']['contacts'][0]['id'], $contactId);
        $this->assertEquals($found['_embedded']['companies'][0]['id'], $companyId);

        $this->amoClient->contacts->entity($contactId)->links->unlink([$linkEntity]);
        $this->amoClient->companies->entity($companyId)->links->unlink([$linkEntity]);

        $found2 = $this->amoClient->leads->withContacts()->find($leadId)->toArray();

        $this->assertEmpty($found2['_embedded']['contacts']);
        $this->assertEmpty($found2['_embedded']['companies']);

        $response = $this->amoClient->ajax->postForm('/ajax/contacts/multiple/delete/', ['ID' => [$contactId]]);
        $this->assertEquals('success', $response['status']);
        self::registry()->forget('contacts', $contactId);

        $response = $this->amoClient->ajax->postForm('/ajax/companies/multiple/delete/', ['ID' => [$companyId]]);
        $this->assertEquals('success', $response['status']);
        self::registry()->forget('companies', $companyId);

        $response = $this->amoClient->ajax->postForm('/ajax/leads/multiple/delete/', ['ID' => [$leadId]]);
        $this->assertEquals('success', $response['status']);
        self::registry()->forget('leads', $leadId);

    }

    public function test_link_array_of_entities_exception_link(): void
    {
        $contactId = $this->amoClient->contacts->entityData(['name' => $this->marked('test')])->createGetId();
        $this->track('contacts', $contactId);
        $entity = (new Link($this->amoClient->http, 'leads'))->entity();

        $this->expectException(AmoCustomException::class);

        try {
            $this->amoClient->contacts->entity($contactId)->links->link([$entity]);
        } finally {

            $response = $this->amoClient->ajax->postForm('/ajax/contacts/multiple/delete/', ['ID' => [$contactId]]);
            $this->assertEquals('success', $response['status']);
            self::registry()->forget('contacts', $contactId);
        }

    }

    public function test_link_array_of_entities_exception_unlink(): void
    {
        $contactId = $this->amoClient->contacts->entityData(['name' => $this->marked('test')])->createGetId();
        $this->track('contacts', $contactId);
        $entity = (new Link($this->amoClient->http, 'leads'))->entity();

        $this->expectException(AmoCustomException::class);

        try {
            $this->amoClient->contacts->entity($contactId)->links->unlink([$entity]);
        } finally {

            $response = $this->amoClient->ajax->postForm('/ajax/contacts/multiple/delete/', ['ID' => [$contactId]]);
            $this->assertEquals('success', $response['status']);
            self::registry()->forget('contacts', $contactId);
        }

    }

    public function test_link_exception(): void
    {
        $leadId = $this->amoClient->leads->entityData(['name' => $this->marked('test')])->createGetId();
        $this->track('leads', $leadId);
        $this->expectException(AmoCustomException::class);

        try {
            $this->amoClient->leads->entity()->links->companies(999999999999999999)->link();
        } finally {
            $response = $this->amoClient->ajax->postForm('/ajax/leads/multiple/delete/', ['ID' => [$leadId]]);
            $this->assertEquals('success', $response['status']);
            self::registry()->forget('leads', $leadId);
        }

    }

    public function test_un_link_exception(): void
    {
        $leadId = $this->amoClient->leads->entityData(['name' => $this->marked('test')])->createGetId();
        $this->track('leads', $leadId);
        $this->expectException(AmoCustomException::class);

        try {
            $this->amoClient->leads->entity()->links->companies(999999999999999999)->unlink();
        } finally {
            $response = $this->amoClient->ajax->postForm('/ajax/leads/multiple/delete/', ['ID' => [$leadId]]);
            $this->assertEquals('success', $response['status']);
            self::registry()->forget('leads', $leadId);
        }

    }
}
