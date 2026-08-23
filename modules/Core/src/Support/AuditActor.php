<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Resolves who to attribute the current audit-worthy change to. Never
 * returns a null, unlabeled actor — the chain always bottoms out in an
 * explicit "System" label rather than leaving user_id/user_name blank.
 *
 * Order: an authenticated user -> the user who dispatched the currently-
 * running queued job (see JobActorContext/CapturesDispatchingActor) -> an
 * explicit system actor labelled with the running console command's name
 * -> a final generic "System" fallback for anything else (e.g. tinker).
 *
 * user_name/user_role are snapshots taken right now, at write time — not
 * a live reference to the user row. See .claude/rules/auditing.md for why
 * that matters (a role changes later; "the manager approved this" must
 * stay true after a promotion).
 */
final class AuditActor
{
    public function __construct(
        private readonly JobActorContext $jobActorContext,
        private readonly ConsoleContext $consoleContext,
    ) {}

    /**
     * @return array{user_id: int|null, user_name: string|null, user_role: string|null}
     */
    public function current(): array
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();

            return [
                'user_id' => (int) $user->getAuthIdentifier(),
                'user_name' => $user->name,
                'user_role' => $user->role->value,
            ];
        }

        $jobUserId = $this->jobActorContext->userId();

        if ($jobUserId !== null) {
            $user = User::query()->find($jobUserId);

            if ($user !== null) {
                return [
                    'user_id' => (int) $user->getAuthIdentifier(),
                    'user_name' => $user->name,
                    'user_role' => $user->role->value,
                ];
            }
        }

        $commandName = $this->consoleContext->commandName();

        if ($commandName !== null) {
            return [
                'user_id' => null,
                'user_name' => "System ({$commandName})",
                'user_role' => null,
            ];
        }

        return [
            'user_id' => null,
            'user_name' => 'System',
            'user_role' => null,
        ];
    }
}
