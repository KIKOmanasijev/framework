<?php

namespace Illuminate\Tests\Database;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\TestCase;

use function is_string;

final class DatabaseEloquentPlainAttributesTest extends TestCase
{
    public function testCastsAddedAfterAnAttributeWasReadAreUsed(): void
    {
        $model = new PlainAttributesStub(['tags' => '["a"]']);

        $this->assertSame('["a"]', $model->tags);

        $model->mergeCasts(['tags' => 'array']);
        $this->assertSame(['a'], $model->tags);

        $model->tags = ['b'];
        $this->assertSame('["b"]', $model->getAttributes()['tags']);

        $this->assertSame('["a"]', (new PlainAttributesStub(['tags' => '["a"]']))->tags);
    }

    public function testMutatorsAreUsed(): void
    {
        $model = new PlainAttributesMutatorStub;
        $model->first_name = 'taylor';
        $model->last_name = 'otwell';
        $model->nick_name = 'tay';

        $this->assertSame(['first_name' => 'TAYLOR', 'last_name' => 'otwell', 'nick_name' => 'set tay'], $model->getAttributes());
        $this->assertSame(['TAYLOR', 'got otwell', 'set tay'], [$model->first_name, $model->last_name, $model->nick_name]);
    }

    public function testTheKeyIsCastUnlessItIsAnIntegerAlready(): void
    {
        $this->assertSame(5, (new PlainAttributesStub(['id' => '5']))->id);
        $this->assertSame(5, (new PlainAttributesStub(['id' => 5]))->id);

        $model = (new PlainAttributesStub(['id' => 5]))->setKeyType('string');
        $this->assertSame('5', $model->id);

        $model = (new PlainAttributesStub(['id' => '5', 'code' => '7']))->setKeyName('code');
        $this->assertSame(['5', 7], [$model->id, $model->code]);
    }

    public function testOverriddenChecksMayReadOtherAttributes(): void
    {
        $model = new class(['name' => 'taylor', 'locked' => false]) extends PlainAttributesStub
        {
            public function hasSetMutator($key)
            {
                return $this->getAttribute('locked') === true && parent::hasSetMutator($key);
            }

            protected function castAttribute($key, $value)
            {
                return $key === 'id' ? "usr_{$value}" : parent::castAttribute($key, $value);
            }
        };

        $model->name = 'abigail';
        $model->id = 5;

        $this->assertSame(['abigail', false, 'usr_5'], [$model->name, $model->locked, $model->id]);
    }

    public function testMutatorsMayBeFoundInAnotherWay(): void
    {
        $model = new class(['label' => 'plain']) extends PlainAttributesStub
        {
            public function label()
            {
                return Attribute::get(fn ($value) => "got {$value}");
            }

            protected static function getAttributeMarkedMutatorMethods($class)
            {
                return ['label'];
            }
        };

        $this->assertSame('plain', $model->label);
        $this->assertSame(['label'], $model->getMutatedAttributes());
        $this->assertSame('got plain', $model->label);
    }

    public function testMutatorsMayBeTurnedOffByAnOverride(): void
    {
        $model = new class extends PlainAttributesMutatorStub
        {
            public function hasAttributeMutator($key)
            {
                return false;
            }
        };

        $this->assertSame((new PlainAttributesMutatorStub)->setAttribute('nick_name', 'tay')->getAttributes(), $model->setAttribute('nick_name', 'tay')->getAttributes());
    }

    public function testOverriddenMethodsAreCalled(): void
    {
        $model = new class(['name' => 'taylor', 'published' => '2026-01-02 03:04:05']) extends PlainAttributesStub
        {
            public function getAttributeValue($key)
            {
                $value = parent::getAttributeValue($key);

                return is_string($value) ? strtoupper($value) : $value;
            }

            public function getDates()
            {
                return ['published'];
            }
        };

        $this->assertSame('TAYLOR', $model->name);
        $this->assertSame('2026', $model->published->format('Y'));
    }
}

class PlainAttributesStub extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s';
}

class PlainAttributesMutatorStub extends PlainAttributesStub
{
    public function setFirstNameAttribute($value)
    {
        $this->attributes['first_name'] = strtoupper($value);
    }

    public function getLastNameAttribute($value)
    {
        return "got {$value}";
    }

    protected function nickName(): Attribute
    {
        return Attribute::set(fn ($value) => "set {$value}");
    }
}
