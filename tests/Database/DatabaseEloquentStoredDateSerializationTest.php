<?php

namespace Illuminate\Tests\Database;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DatabaseEloquentStoredDateSerializationTest extends TestCase
{
    private string $timezone;

    protected function setUp(): void
    {
        parent::setUp();

        $this->timezone = date_default_timezone_get();
        date_default_timezone_set('UTC');

        $database = new Manager;
        $database->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $database->bootEloquent();

        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(new Container);
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone);
        Date::useDefault();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);

        parent::tearDown();
    }

    #[DataProvider('storedDates')]
    public function testStoredDatesAreSerializedAsIfTheyWereDateObjects($value): void
    {
        foreach (['created_at', 'at', 'immutable_at'] as $attribute) {
            $model = (new StoredDateModel)->newFromBuilder([$attribute => $value]);

            $this->assertSame($model->{$attribute}?->toJSON(), $model->toArray()[$attribute], $attribute);
        }
    }

    public static function storedDates(): array
    {
        return array_map(fn ($value) => [$value], [
            null, '2026-01-02 03:04:05', '2024-02-29 23:59:59', '2026-02-29 00:00:00', '2026-02-30 10:00:00', '2026-04-31 10:00:00',
            '1900-02-29 00:00:00', '2000-02-29 00:00:00', '0000-01-01 00:00:00', '0000-00-00 00:00:00', '0001-01-01 00:00:00',
            '9999-12-31 23:59:59', '2026-13-01 00:00:00', '2026-01-02', '2026-01-02 03:04:05.123456', 1767323045,
        ]);
    }

    public function testTheDateFormatOfTheConnectionMayChange(): void
    {
        $model = (new StoredDateModel)->newFromBuilder(['created_at' => '2026-01-02 03:04:05']);

        $this->assertSame('2026-01-02T03:04:05.000000Z', $model->toArray()['created_at']);

        $connection = $model->getConnection();

        $connection->setQueryGrammar(new class($connection) extends SQLiteGrammar
        {
            public function getDateFormat()
            {
                return 'Y-d-m H:i:s';
            }
        });

        $this->assertSame('2026-02-01T03:04:05.000000Z', $model->toArray()['created_at']);
    }

    public function testCustomizationsAreRespected(): void
    {
        $stored = ['created_at' => '2026-01-02 03:04:05'];

        $this->assertSame('02.01.2026', (new StoredDateModelWithOwnFormat)->newFromBuilder($stored)->toArray()['created_at']);
        $this->assertSame('2026-02-01T03:04:05.000000Z', (new StoredDateModelWithDateFormat)->newFromBuilder($stored)->toArray()['created_at']);
        $this->assertSame('mutated', (new StoredDateModelWithMutator)->newFromBuilder($stored)->toArray()['created_at']);

        Date::use(fn ($date) => $date->addYear());
        $this->assertSame('2027-01-02T03:04:05.000000Z', (new StoredDateModel)->newFromBuilder($stored)->toArray()['created_at']);

        Date::use(CarbonImmutable::class);
        $this->assertSame('2026-01-02T03:04:05.000000Z', (new StoredDateModel)->newFromBuilder($stored)->toArray()['created_at']);
        Date::useDefault();

        date_default_timezone_set('Europe/Skopje');
        $this->assertSame('2026-01-02T02:04:05.000000Z', (new StoredDateModel)->newFromBuilder($stored)->toArray()['created_at']);
    }
}

class StoredDateModel extends Model
{
    protected $casts = ['at' => 'datetime', 'immutable_at' => 'immutable_datetime'];
}

class StoredDateModelWithOwnFormat extends StoredDateModel
{
    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('d.m.Y');
    }
}

class StoredDateModelWithDateFormat extends StoredDateModel
{
    protected $dateFormat = 'Y-d-m H:i:s';
}

class StoredDateModelWithMutator extends StoredDateModel
{
    public function getCreatedAtAttribute($value)
    {
        return 'mutated';
    }
}
