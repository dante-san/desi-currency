<?php

namespace Laxmidhar\DesiCurrency\Tests;

use Illuminate\Support\Facades\Blade;
use Laxmidhar\DesiCurrency\CurrencyServiceProvider;
use Laxmidhar\DesiCurrency\Facades\Currency;
use Laxmidhar\DesiCurrency\Support\CurrencyService;
use Orchestra\Testbench\TestCase;

class LaravelIntegrationTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [CurrencyServiceProvider::class];
    }

    private function render(string $template, array $data = []): string
    {
        return trim(preg_replace('/\s+/', ' ', Blade::render($template, $data)));
    }

    public function testFacadeAndContainer(): void
    {
        $this->assertSame('₹1,23,456.78', Currency::format(123456.78));
        $this->assertSame('₹1,23,456.78', $this->app->make(CurrencyService::class)->format(123456.78));
    }

    public function testDecimalStringsFromEloquentCastsAreAccepted(): void
    {
        $this->assertSame('₹1,23,456.78', Currency::format('123456.78'));
    }

    public function testDirectives(): void
    {
        $expected = [
            '@currency($a)' => '₹1,23,456.78',
            '@currencyWhole($a)' => '₹1,23,457',
            '@currencyPlain($a)' => '1,23,456.78',
            '@currencyAccounting(-$a)' => '(₹1,23,456.78)',
            '@inLakhs($a)' => '₹1.23 Lakhs',
            '@inCrores($a)' => '₹0.01 Crores',
            '@currencyShort($a)' => '₹1.23L',
            '@currencyWords($a)' => '₹1.23 Lakh',
            '@currencySpell(20)' => 'Twenty Rupees',
            '@rupeeSymbol' => '₹',
        ];

        foreach ($expected as $template => $output) {
            $this->assertSame($output, $this->render($template, ['a' => 123456.78]), $template);
        }
    }

    public function testRangeDirectives(): void
    {
        $crore = "@inCroreRange(\$a)\ncrore\n@elseInLakhRange(\$a)\nlakh\n@else\nsmall\n@endinCroreRange";
        $lakh = "@inLakhRange(\$a)\nlakh\n@elseInCroreRange(\$a)\ncrore\n@else\nsmall\n@endinLakhRange";

        foreach ([$crore, $lakh] as $template) {
            $this->assertSame('crore', $this->render($template, ['a' => 10000000]));
            $this->assertSame('lakh', $this->render($template, ['a' => 100000]));
            $this->assertSame('small', $this->render($template, ['a' => 500]));
        }
    }
}
