<?php

namespace mttzzz\AmoClient\Tests\Resilience;

use Closure;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use mttzzz\AmoClient\AmoClientOctane;
use PHPUnit\Framework\Attributes\DataProvider;

/*
 * amo сжимает ответ, только если её об этом просят. Заголовок обязан быть у каждого запроса клиента: и к API v4, и к
 * закрытым методам (`ajax`), и у повтора через другой маршрут — повтор собирает опции запроса заново.
 */
class CompressedResponsesTest extends ResilienceTestCase
{
    /** @return array<string, array{Closure(AmoClientOctane): mixed}> */
    public static function calls(): array
    {
        return [
            'модель v4' => [static fn (AmoClientOctane $amo): mixed => $amo->leads->get()],
            'запрос клиентом' => [static fn (AmoClientOctane $amo): mixed => $amo->http->get('account')],
            'закрытый метод' => [static fn (AmoClientOctane $amo): mixed => $amo->ajax->get('/ajax/get_managers_with_group/')],
        ];
    }

    /** @param Closure(AmoClientOctane): mixed $call */
    #[DataProvider('calls')]
    public function test_every_attempt_asks_for_gzip(Closure $call): void
    {
        Config::set('amoclient.proxies', ['http://proxy-one:8080', null]);

        /** @var list<array<mixed>> $encodings */
        $encodings = [];
        Http::fake(function (Request $request) use (&$encodings) {
            $encodings[] = $request->header('Accept-Encoding');

            return count($encodings) === 1 ? Http::failedConnection() : Http::response(['_embedded' => ['leads' => []]]);
        });

        $call(new AmoClientOctane(self::ACCOUNT_ID));

        $this->assertSame([['gzip'], ['gzip']], $encodings, 'первая попытка и повтор через другой маршрут');
    }
}
