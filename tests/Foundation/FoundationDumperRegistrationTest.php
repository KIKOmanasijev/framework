<?php

namespace Illuminate\Tests\Foundation;

use Illuminate\Foundation\Console\CliDumper;
use Illuminate\Foundation\Http\HtmlDumper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\VarDumper\Cloner\Data;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\VarDumper;

final class FoundationDumperRegistrationTest extends TestCase
{
    private $handler;

    private array $casters;

    protected function setUp(): void
    {
        parent::setUp();

        $this->handler = VarDumper::setHandler(null);
        $this->casters = VarCloner::$defaultCasters;
    }

    protected function tearDown(): void
    {
        VarDumper::setHandler($this->handler);
        VarCloner::$defaultCasters = $this->casters;

        parent::tearDown();
    }

    #[DataProvider('dumpers')]
    public function testDumperIsCreatedOnFirstDumpAndReused(string $dumper): void
    {
        $dumper::$created = 0;
        $dumper::$dumped = [];

        $dumper::register('/base', '/views');
        $this->assertSame(0, $dumper::$created);

        VarDumper::dump('first');
        VarDumper::dump(['second']);

        $this->assertSame(1, $dumper::$created);
        $this->assertSame(['first', ['second']], $dumper::$dumped);
    }

    #[DataProvider('dumpers')]
    public function testDumperUsesTheCastersOfItsRegistration(string $dumper): void
    {
        $dumper::$dumped = [];

        $dumper::register('/base', '/views');

        VarCloner::addDefaultCasters([FoundationDumpedStub::class => fn () => ['name' => 'late']]);
        VarDumper::dump(new FoundationDumpedStub);

        $this->assertSame([['name' => 'taylor']], $dumper::$dumped);
    }

    public static function dumpers(): array
    {
        return [[FoundationHtmlDumperStub::class], [FoundationCliDumperStub::class]];
    }
}

class FoundationDumpedStub
{
    public $name = 'taylor';
}

class FoundationHtmlDumperStub extends HtmlDumper
{
    public static $created = 0;
    public static $dumped = [];

    public function __construct($basePath, $compiledViewPath)
    {
        self::$created++;

        parent::__construct($basePath, $compiledViewPath);
    }

    public function dumpWithSource(Data $data)
    {
        self::$dumped[] = $data->getValue(true);
    }
}

class FoundationCliDumperStub extends CliDumper
{
    public static $created = 0;
    public static $dumped = [];

    public function __construct($output, $basePath, $compiledViewPath)
    {
        self::$created++;

        parent::__construct($output, $basePath, $compiledViewPath);
    }

    public function dumpWithSource(Data $data)
    {
        self::$dumped[] = $data->getValue(true);
    }
}
