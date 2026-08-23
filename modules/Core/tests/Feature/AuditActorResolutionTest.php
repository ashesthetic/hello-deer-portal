<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Concerns\CapturesDispatchingActor;
use Modules\Core\Jobs\Middleware\StampAuditActor;
use Modules\Core\Models\Audit;
use Modules\Core\Models\Store;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

final class AuditActorResolutionTestWidget extends EloquentModel
{
    protected $table = 'audit_actor_resolution_test_widgets';

    protected $fillable = ['name'];
}

/**
 * A throwaway job — this app has no real queue infrastructure yet (zero
 * ShouldQueue classes anywhere), but the actor-resolution chain's
 * "dispatching job" link is built ahead of need, so this proves it
 * actually works rather than just compiling.
 */
final class AuditActorResolutionTestJob
{
    use CapturesDispatchingActor, Dispatchable, InteractsWithQueue, SerializesModels;

    public function __construct()
    {
        $this->captureAuditActor();
    }

    public function handle(): void
    {
        AuditActorResolutionTestWidget::query()->create(['name' => 'From job']);
    }
}

beforeEach(function (): void {
    Schema::create('audit_actor_resolution_test_widgets', function ($table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });
});

afterEach(function (): void {
    Schema::dropIfExists('audit_actor_resolution_test_widgets');
});

test('a queued job records the user who dispatched it, not the (absent) queue-worker session', function (): void {
    $dispatcher = User::factory()->create(['store_id' => Store::factory()->create()->id]);
    $this->actingAs($dispatcher);

    // Constructed while authenticated — captures Auth::id() into the job.
    $job = new AuditActorResolutionTestJob;

    // A real queue worker has no authenticated session at all; logging
    // out here is what makes this test actually distinguish "the job
    // remembers who dispatched it" from "there just happens to still be
    // a logged-in user," which dispatchSync() in the same process
    // wouldn't otherwise exercise.
    Auth::logout();

    app(StampAuditActor::class)->handle($job, fn ($job) => $job->handle());

    $audit = Audit::query()
        ->where('subject_type', AuditActorResolutionTestWidget::class)
        ->where('event', 'created')
        ->latest('id')
        ->firstOrFail();

    expect($audit->user_id)->toBe($dispatcher->id)
        ->and($audit->user_name)->toBe($dispatcher->name)
        ->and($audit->source)->toBe('queue');
});

test('a console command records the system actor, labelled with the command name', function (): void {
    Auth::logout();

    // Laravel deliberately skips rerouting Symfony's console events (the
    // mechanism CommandStarting relies on) when runningUnitTests() is
    // true — see Illuminate\Foundation\Console\Kernel::__construct().
    // Under the real console pipeline (php artisan ...), it fires
    // exactly this way; under the test suite, dispatching it directly is
    // what exercises registerAuditConsoleContext()'s listener.
    Event::dispatch(new CommandStarting('audit-actor-test:create-widget', new ArrayInput([]), new NullOutput));

    AuditActorResolutionTestWidget::query()->create(['name' => 'From console']);

    $audit = Audit::query()
        ->where('subject_type', AuditActorResolutionTestWidget::class)
        ->where('event', 'created')
        ->latest('id')
        ->firstOrFail();

    expect($audit->user_id)->toBeNull()
        ->and($audit->user_name)->toBe('System (audit-actor-test:create-widget)')
        ->and($audit->source)->toBe('console');
});
