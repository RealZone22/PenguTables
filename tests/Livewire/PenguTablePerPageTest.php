<?php

namespace RealZone22\PenguTables\Tests\Livewire;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Livewire\LivewireServiceProvider;
use PHPUnit\Framework\Attributes\Test;
use RealZone22\PenguTables\Livewire\PenguTable;
use RealZone22\PenguTables\Table\Options;
use RealZone22\PenguTables\Tests\TestCase;

class PenguTablePerPageTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [
            ...parent::getPackageProviders($app),
            LivewireServiceProvider::class,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('pengutable_test_records', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        DB::table('pengutable_test_records')->insert(
            collect(range(1, 60))
                ->map(fn ($i) => ['name' => 'Record '.$i])
                ->toArray()
        );

        // The package's table view relies on Blade components provided by
        // PenguBlade (x-table, x-select, ...), which is not a dependency of
        // this package. Use a minimal stub view instead.
        view()->addLocation(__DIR__.'/stubs');
        config()->set('pengutables.table_view', 'pengutable-table-stub');
    }

    protected function tearDown(): void
    {
        app('livewire')->withQueryParams([]);

        parent::tearDown();
    }

    #[Test]
    public function it_defaults_to_ten_items_per_page()
    {
        $component = Livewire::test(DefaultPerPageTable::class);

        $this->assertSame(10, $component->get('perPage'));
    }

    #[Test]
    public function it_uses_the_per_page_configured_via_options()
    {
        $component = Livewire::test(CustomPerPageTable::class);

        $this->assertSame(20, $component->get('perPage'));
    }

    #[Test]
    public function the_query_string_parameter_takes_precedence_over_the_options()
    {
        app('livewire')->withQueryParams(['per-page' => 25]);

        $component = Livewire::test(CustomPerPageTable::class);

        $this->assertSame(25, $component->get('perPage'));
    }

    #[Test]
    public function it_falls_back_to_the_options_when_the_query_string_value_is_invalid()
    {
        app('livewire')->withQueryParams(['per-page' => 0]);

        $component = Livewire::test(CustomPerPageTable::class);

        $this->assertSame(20, $component->get('perPage'));
    }

    #[Test]
    public function it_falls_back_to_the_first_per_page_option_when_the_configured_per_page_is_invalid()
    {
        $component = Livewire::test(InvalidPerPageTable::class);

        $this->assertSame(15, $component->get('perPage'));
    }

    #[Test]
    public function it_keeps_a_user_selected_per_page_across_updates()
    {
        $component = Livewire::test(CustomPerPageTable::class)
            ->set('perPage', 50)
            ->assertSet('perPage', 50)
            ->call('resetFilters')
            ->assertSet('perPage', 50);

        $this->assertSame(50, $component->get('perPage'));
    }
}

class PengutableTestRecord extends Model
{
    protected $table = 'pengutable_test_records';

    public $timestamps = false;

    protected $guarded = [];
}

class DefaultPerPageTable extends PenguTable
{
    public function query(): Builder
    {
        return PengutableTestRecord::query();
    }

    public function columns(): array
    {
        return [];
    }
}

class CustomPerPageTable extends DefaultPerPageTable
{
    protected function setupOptions(): Options
    {
        return Options::make()->setPerPage(20);
    }
}

class InvalidPerPageTable extends DefaultPerPageTable
{
    protected function setupOptions(): Options
    {
        return Options::make()->setPerPage(0)->setPerPageOptions([15, 30]);
    }
}
