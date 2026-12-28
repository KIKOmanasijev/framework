<?php

namespace Illuminate\Tests\Database;

use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasDefaultAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\Pivot;
use PHPUnit\Framework\TestCase;
use stdClass;

final class DatabaseEloquentPivotHydrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $database = new Manager;
        $database->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $database->setAsGlobal();
        $database->bootEloquent();

        $schema = $database->schema();
        $schema->create('users', fn ($table) => $table->increments('id'));
        $schema->create('roles', fn ($table) => $table->increments('id'));
        $schema->create('role_user', function ($table) {
            $table->integer('user_id');
            $table->integer('role_id');
            $table->integer('level')->nullable();
            $table->text('meta')->nullable();
            $table->string('created_at')->nullable();
            $table->string('updated_at')->nullable();
        });
        $schema->create('assignables', function ($table) {
            $table->integer('role_id');
            $table->integer('assignable_id');
            $table->string('assignable_type');
        });

        $database->table('users')->insert([['id' => 1], ['id' => 2]]);
        $database->table('roles')->insert([['id' => 1], ['id' => 2], ['id' => 3]]);
        $database->table('role_user')->insert([
            ['user_id' => 1, 'role_id' => 1, 'level' => 5, 'meta' => '{"a":1}', 'created_at' => '2026-01-02 03:04:05', 'updated_at' => '2026-01-02 03:04:05'],
            ['user_id' => 1, 'role_id' => 2, 'level' => null, 'meta' => null, 'created_at' => null, 'updated_at' => '2026-05-06 07:08:09'],
            ['user_id' => 1, 'role_id' => 3, 'level' => 7, 'meta' => '[]', 'created_at' => '2026-01-02', 'updated_at' => '2026-02-30 00:00:00'],
            ['user_id' => 2, 'role_id' => 3, 'level' => 8, 'meta' => '[]', 'created_at' => '2026-01-02', 'updated_at' => null],
        ]);
        $database->table('assignables')->insert([
            ['role_id' => 1, 'assignable_id' => 1, 'assignable_type' => PivotHydrationUser::class],
            ['role_id' => 2, 'assignable_id' => 1, 'assignable_type' => PivotHydrationUser::class],
        ]);
    }

    protected function tearDown(): void
    {
        Model::unsetConnectionResolver();

        parent::tearDown();
    }

    public function testEachPivotHasItsOwnAttributes(): void
    {
        $user = PivotHydrationUser::find(1);
        $pivots = $user->roles()->withPivot('level')->withTimestamps()->get()->pluck('pivot');

        $this->assertSame([
            ['user_id' => 1, 'role_id' => 1, 'level' => 5, 'created_at' => '2026-01-02 03:04:05', 'updated_at' => '2026-01-02 03:04:05'],
            ['user_id' => 1, 'role_id' => 2, 'level' => null, 'created_at' => null, 'updated_at' => '2026-05-06 07:08:09'],
            ['user_id' => 1, 'role_id' => 3, 'level' => 7, 'created_at' => '2026-01-02 00:00:00', 'updated_at' => '2026-03-02 00:00:00'],
        ], $pivots->map->getAttributes()->all());

        foreach ($pivots as $pivot) {
            $this->assertSame(Pivot::class, $pivot::class);
            $this->assertSame($user, $pivot->pivotParent);
            $this->assertSame('role_user', $pivot->getTable());
            $this->assertSame('user_id', $pivot->getForeignKey());
            $this->assertSame('role_id', $pivot->getRelatedKey());
            $this->assertTrue($pivot->exists);
            $this->assertTrue($pivot->timestamps);
            $this->assertFalse($pivot->isDirty());
        }
    }

    public function testPivotsAreIndependent(): void
    {
        [$first, $second, $third] = PivotHydrationUser::find(1)->roles()->withPivot('level')->get()->pluck('pivot')->all();

        $first->level = 100;
        $second->setRelation('note', new PivotHydrationRole);
        $second->mergeCasts(['level' => 'string']);

        $this->assertSame(['level' => 100], $first->getDirty());
        $this->assertSame([], $second->getDirty());
        $this->assertSame(7, $third->level);
        $this->assertSame([], $third->getRelations());
        $this->assertSame([], $third->getCasts());

        $third->level = 9;
        $third->save();

        $this->assertSame([5, null, 9], PivotHydrationUser::find(1)->roles()->withPivot('level')->get()->pluck('pivot.level')->all());
    }

    public function testEagerLoadedPivotsBelongToTheirParent(): void
    {
        $users = PivotHydrationUser::with('roles')->get();

        $this->assertSame([[1, 2, 3], [3]], $users->map(fn ($user) => $user->roles->pluck('pivot.role_id')->all())->all());
        $this->assertSame([[1, 1, 1], [2]], $users->map(fn ($user) => $user->roles->pluck('pivot.user_id')->all())->all());
    }

    public function testCustomPivotsKeepTheirDefaultsAndCasts(): void
    {
        $pivots = PivotHydrationUser::find(1)->roles()->using(PivotHydrationCustomPivot::class)->withPivot('meta')->get()->pluck('pivot');

        $this->assertSame([['a' => 1], null, []], $pivots->pluck('meta')->all());
        $this->assertSame(['yes', 'yes', 'yes'], $pivots->pluck('default')->all());
        $this->assertSame([], $pivots->last()->getDirty());
    }

    public function testCustomPivotsThatHoldObjectsDoNotShareThem(): void
    {
        $pivots = PivotHydrationUser::find(1)->roles()->using(PivotHydrationPivotWithObject::class)->get()->pluck('pivot');

        $this->assertNotSame($pivots[0]->state, $pivots[1]->state);
        $this->assertNotSame($pivots[1]->state, $pivots[2]->state);
    }

    public function testCustomPivotsMayCacheAnAccessorWhileTheyAreConstructed(): void
    {
        $pivots = PivotHydrationUser::find(1)->roles()->using(PivotHydrationPivotWithCachedAccessor::class)->withPivot('level')->get()->pluck('pivot');

        $this->assertSame(['none', 'none', 'none'], $pivots->map->getAttributes()->pluck('level')->all());
    }

    public function testCustomPivotsMayCustomizeHowTheyAreCreated(): void
    {
        $pivots = PivotHydrationUser::find(1)->roles()->using(PivotHydrationPivotWithFactory::class)->get()->pluck('pivot');

        $this->assertSame(['1-1', '1-2', '1-3'], $pivots->pluck('label')->all());
    }

    public function testCustomPivotsMayChooseTheClassOfEachPivot(): void
    {
        $pivots = PivotHydrationUser::find(1)->roles()->using(PivotHydrationPivotWithSubclasses::class)->withPivot('level')->get()->pluck('pivot');

        $this->assertSame(
            [PivotHydrationPivotWithLevel::class, PivotHydrationPivotWithoutLevel::class, PivotHydrationPivotWithLevel::class],
            $pivots->map(fn ($pivot) => $pivot::class)->all()
        );
    }

    public function testCustomPivotsMayGenerateTheirDefaults(): void
    {
        $pivots = PivotHydrationUser::find(1)->roles()->using(PivotHydrationPivotWithGeneratedDefault::class)->get()->pluck('pivot');

        $this->assertCount(3, $pivots->pluck('token')->unique());
    }

    public function testRelatedModelsMayCreateTheirOwnPivots(): void
    {
        $pivots = PivotHydrationUser::find(1)->belongsToMany(PivotHydrationRoleWithPivot::class, 'role_user', 'user_id', 'role_id')->get()->pluck('pivot');

        $this->assertSame([1, 2, 3], $pivots->pluck('copied')->all());
    }

    public function testMorphPivotsKeepTheirType(): void
    {
        $pivots = PivotHydrationUser::find(1)->assignedRoles()->get()->pluck('pivot');

        $this->assertCount(2, $pivots);

        foreach ($pivots as $index => $pivot) {
            $this->assertSame(MorphPivot::class, $pivot::class);
            $this->assertSame('assignable_type', $pivot->getMorphType());
            $this->assertSame(['assignable_type' => PivotHydrationUser::class, 'assignable_id' => 1, 'role_id' => $index + 1], $pivot->getAttributes());
        }
    }
}

class PivotHydrationUser extends Model
{
    protected $table = 'users';

    public $timestamps = false;

    public function roles()
    {
        return $this->belongsToMany(PivotHydrationRole::class, 'role_user', 'user_id', 'role_id');
    }

    public function assignedRoles()
    {
        return $this->morphToMany(PivotHydrationRole::class, 'assignable', null, null, 'role_id');
    }
}

class PivotHydrationRole extends Model
{
    protected $table = 'roles';

    public $timestamps = false;
}

class PivotHydrationRoleWithPivot extends PivotHydrationRole
{
    public function newPivot(Model $parent, array $attributes, $table, $exists, $using = null)
    {
        return parent::newPivot($parent, $attributes + ['copied' => $attributes['role_id']], $table, $exists, $using);
    }
}

class PivotHydrationCustomPivot extends Pivot
{
    protected $attributes = ['default' => 'yes'];

    protected $casts = ['meta' => 'array'];
}

class PivotHydrationPivotWithObject extends Pivot
{
    public $state;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->state = new stdClass;
    }
}

class PivotHydrationPivotWithFactory extends Pivot
{
    public static function fromRawAttributes(Model $parent, $attributes, $table, $exists = false)
    {
        return parent::fromRawAttributes($parent, $attributes + ['label' => $attributes['user_id'].'-'.$attributes['role_id']], $table, $exists);
    }
}

class PivotHydrationPivotWithCachedAccessor extends Pivot
{
    use HasDefaultAttributes;

    protected function defaults()
    {
        return ['meta' => $this->level];
    }

    protected function level(): Attribute
    {
        return Attribute::make(get: fn ($value) => $value ?? 'none', set: fn ($value) => ['level' => $value])->shouldCache();
    }
}

class PivotHydrationPivotWithSubclasses extends Pivot
{
    public static function fromRawAttributes(Model $parent, $attributes, $table, $exists = false)
    {
        return $attributes['pivot_level'] ?? $attributes['level'] ?? null
            ? PivotHydrationPivotWithLevel::fromRawAttributes($parent, $attributes, $table, $exists)
            : PivotHydrationPivotWithoutLevel::fromRawAttributes($parent, $attributes, $table, $exists);
    }
}

class PivotHydrationPivotWithLevel extends Pivot
{
}

class PivotHydrationPivotWithoutLevel extends Pivot
{
}

class PivotHydrationPivotWithGeneratedDefault extends Pivot
{
    use HasDefaultAttributes;

    protected function defaults()
    {
        return ['token' => uniqid('', true)];
    }
}
