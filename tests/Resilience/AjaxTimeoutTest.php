<?php

namespace mttzzz\AmoClient\Tests\Resilience;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use mttzzz\AmoClient\AmoClientOctane;

/*
 * `$amo->ajax->timeout()` — копия со своим пределом ожидания. Исходный клиент держат и потребитель, и `Deleter`: предел одного
 * запроса не должен к ним протечь, а копия обязана ходить туда же и с теми же заголовками.
 */
class AjaxTimeoutTest extends ResilienceTestCase
{
    public function test_a_copy_has_its_own_limit_and_the_original_keeps_its_own(): void
    {
        Config::set('amoclient.timeout', 15);

        $sent = [];
        Http::fake(function (Request $request, array $options) use (&$sent) {
            $sent[] = [$request->method().' '.$request->url(), $options['timeout'], $request->header('X-Requested-With'), $request->header('Authorization')];

            return Http::response(['ok' => true]);
        });
        $ajax = (new AmoClientOctane(self::ACCOUNT_ID))->ajax;

        $short = $ajax->timeout(6);
        $shorter = $short->timeout(3);
        foreach ([$short, $ajax, $shorter, $short] as $client) {
            $client->get('/ajax/todo/calendar/day/');
        }
        $short->postForm('/ajax/todo/calendar/day/');

        $url = 'https://test.amocrm.ru/ajax/todo/calendar/day/';
        $headers = [['XMLHttpRequest'], ['Bearer old-token']];
        $this->assertSame([
            ["GET {$url}", 6, ...$headers],
            ["GET {$url}", 15, ...$headers],
            ["GET {$url}", 3, ...$headers],
            ["GET {$url}", 6, ...$headers],
            ["POST {$url}", 6, ...$headers],
        ], $sent);
    }
}
