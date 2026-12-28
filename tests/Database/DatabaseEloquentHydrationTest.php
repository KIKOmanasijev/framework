<?php

namespace Illuminate\Tests\Database;

use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Events\Dispatcher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

final class DatabaseEloquentHydrationTest extends TestCase
{
    protected function setUp(): void
    {
        $db = new Manager;
        $db->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $db->bootEloquent();
        $db->setAsGlobal();

        $db->schema()->create('users', function ($table) {
            $table->increments('id');
            $table->string('name');
            $table->text('options')->nullable();
            $table->softDeletes();
        });

        foreach (['Taylor', 'Abigail', 'Jeffrey'] as $name) {
            $db->table('users')->insert(['name' => $name, 'options' => '{"a":1}']);
        }

        Model::clearBootedModels();
        Model::setEventDispatcher(new Dispatcher(new Container));
    }

    protected function tearDown(): void
    {
        Model::unsetEventDispatcher();
        Model::unsetConnectionResolver();
        Model::preventLazyLoading(false);
        Model::clearBootedModels();
    }

    #[DataProvider('models')]
    public function testModelsAreTheSameAsWhenEachOneIsConstructed(string $class): void
    {
        Model::preventLazyLoading();

        $rows = $class::query()->toBase()->get()->all();
        $models = $class::query()->hydrate($rows);

        $this->assertCount(3, $models);

        foreach ($models as $key => $model) {
            $expected = $class::query()->newModelInstance()->newFromBuilder($rows[$key]);
            $expected->preventsLazyLoading = true;

            $this->assertEquals($expected, $model);
            $this->assertSame(array_keys((array) $expected), array_keys((array) $model));
        }
    }

    public static function models(): array
    {
        return [
            [HydrationUser::class],
            [HydrationUserWithInitializer::class],
            [HydrationUserWithConstructor::class],
            [HydrationUserWithClone::class],
            [HydrationUserWithObject::class],
            [HydrationUserWithNewInstance::class],
        ];
    }

    #[DataProvider('models')]
    public function testModelsDoNotShareTheirState(string $class): void
    {
        [$first, $second] = $class::query()->get()->all();

        $first->name = 'Changed';
        $first->mergeCasts(['options' => 'string']);
        $first->setHidden(['name'])->setRelation('team', new stdClass);

        if (isset($first->data)) {
            $this->assertNotSame($first->data['object'], $second->data['object']);
        }

        $this->assertSame('Abigail', $second->name);
        $this->assertSame(['a' => 1], $second->options);
        $this->assertFalse($second->isDirty());
        $this->assertSame([], $second->getHidden());
        $this->assertSame([], $second->getRelations());
        $this->assertTrue($first->isDirty('name'));
    }

    public function testTheRetrievedEventIsFiredForEachModel(): void
    {
        $names = [];

        HydrationUser::retrieved(function ($user) use (&$names) {
            $names[] = $user->name;
            $user->name = strtoupper($user->name);
        });

        $this->assertSame(['TAYLOR', 'ABIGAIL', 'JEFFREY'], HydrationUser::query()->get()->pluck('name')->all());
        $this->assertSame(['Taylor', 'Abigail', 'Jeffrey'], $names);
    }

    public function testDeferredRetrievedEventsReachListenersThatAreAddedLater(): void
    {
        $names = [];

        Model::getEventDispatcher()->defer(function () use (&$names) {
            HydrationUser::query()->get();

            HydrationUser::retrieved(function ($user) use (&$names) {
                $names[] = $user->name;
            });
        });

        $this->assertSame(['Taylor', 'Abigail', 'Jeffrey'], $names);
    }

    public function testTheKeysOfTheRowsAreKept(): void
    {
        $users = HydrationUser::query()->hydrate(['a' => ['id' => 1], 5 => ['id' => 2]]);

        $this->assertSame(['a', 5], $users->keys()->all());
    }
}

class HydrationUser extends Model
{
    use SoftDeletes;

    protected $table = 'users';

    protected $casts = ['options' => 'array'];
}

trait HydrationInitializer
{
    public $data;

    public function initializeHydrationInitializer()
    {
        $this->data = ['object' => new stdClass];
    }
}

class HydrationUserWithInitializer extends HydrationUser
{
    use HydrationInitializer;
}

class HydrationUserWithConstructor extends HydrationUser
{
    public $data;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->data = ['object' => new stdClass];
    }
}

class HydrationUserWithClone extends HydrationUser
{
    public $cloned = false;

    public function __clone()
    {
        $this->cloned = true;
    }
}

class HydrationUserWithObject extends HydrationUser
{
    public $data;

    protected function casts(): array
    {
        $this->data = ['object' => new stdClass];

        return [];
    }
}

class HydrationUserWithNewInstance extends HydrationUser
{
    public $created = false;

    public function newInstance($attributes = [], $exists = false)
    {
        $model = parent::newInstance($attributes, $exists);
        $model->created = true;

        return $model;
    }
}
