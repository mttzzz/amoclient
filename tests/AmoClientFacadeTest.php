<?php

namespace mttzzz\AmoClient\Tests;

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use mttzzz\AmoClient\Facades\AmoClient;
use PHPUnit\Framework\TestCase;

class AmoClientFacadeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Устанавливаем фасад для тестирования
        $app = new Application;
        $app->instance('amoclient', new \stdClass); // Здесь можно заменить на реальную реализацию клиента
        Facade::setFacadeApplication($app);
    }

    public function test_facade_resolves(): void
    {
        $resolvedInstance = AmoClient::getFacadeRoot();
        $this->assertInstanceOf(\stdClass::class, $resolvedInstance);
    }
}
