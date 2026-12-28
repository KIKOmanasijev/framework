<?php

namespace Illuminate\Tests\Database;

use Illuminate\Database\Eloquent\Casts\Json;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DatabaseEloquentSharedCastsTest extends TestCase
{
    protected function tearDown(): void
    {
        Json::decodeUsing(null);

        parent::tearDown();
    }

    #[DataProvider('casts')]
    public function testAttributesAreCastToArrayLikeTheyAreRead(string $cast): void
    {
        foreach ([null, 0, 1, '0', '1', '', 'abc', '12abc', '[1,2]', '{"a":1}', 1.5, true, false] as $value) {
            $model = (new SharedCastsModel)->mergeCasts(['value' => $cast])->setRawAttributes(['value' => $value]);

            $this->assertSame($model->value, $model->toArray()['value'], json_encode($value));
        }
    }

    public static function casts(): array
    {
        return [['int'], ['integer'], ['bool'], ['boolean'], ['string'], ['array'], ['json']];
    }

    public function testCustomCastingIsRespected(): void
    {
        $model = (new SharedCastsModelWithOwnCasting)->setRawAttributes(['value' => 1]);
        $this->assertSame('own', $model->toArray()['value']);

        Json::decodeUsing(fn ($value) => new Collection([$value]));
        $model = (new SharedCastsModel)->mergeCasts(['value' => 'array'])->setRawAttributes(['value' => 'x']);
        $this->assertSame(['x'], $model->toArray()['value']);
    }

    public function testInstancesOfAClassMayHaveDifferentCasts(): void
    {
        $first = new SharedCastsModel;
        $second = (new SharedCastsModel)->mergeCasts(['extra' => 'boolean']);
        $third = (new SharedCastsModel)->setKeyName('uuid')->setKeyType('string');
        $fourth = (new SharedCastsModel)->setIncrementing(false);

        for ($i = 0; $i < 2; $i++) {
            $this->assertSame(['id' => 'int', 'value' => 'integer'], $first->getCasts());
            $this->assertSame(['id' => 'int', 'value' => 'integer', 'extra' => 'boolean'], $second->getCasts());
            $this->assertSame(['uuid' => 'string', 'value' => 'integer'], $third->getCasts());
            $this->assertSame(['value' => 'integer'], $fourth->getCasts());
        }
    }

    public function testNewInstancesInheritTheCastsOfTheModel(): void
    {
        $model = (new SharedCastsModel)->mergeCasts(['extra' => 'boolean']);

        $this->assertSame($model->getCasts(), $model->newInstance()->getCasts());
        $this->assertSame(['id' => 'int', 'value' => 'integer'], (new SharedCastsModel)->newInstance()->getCasts());

        $instance = (new SharedCastsModel)->newInstance();
        $instance->mergeCasts(['other' => 'string']);
        $this->assertSame(['id' => 'int', 'value' => 'integer'], (new SharedCastsModel)->newInstance()->getCasts());
    }
}

class SharedCastsModel extends Model
{
    public $timestamps = false;

    protected $casts = ['value' => 'integer'];
}

class SharedCastsModelWithOwnCasting extends SharedCastsModel
{
    protected function castAttribute($key, $value)
    {
        return 'own';
    }
}
