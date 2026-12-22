<?php

namespace Modules\Audit\Services;

use App\Contracts\Auditable;
use App\Modules\ModuleManager;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Audit\Models\AuditLog;
use Modules\Salons\Contracts\CurrentSalon;
use WeakMap;

/**
 * Writes an activity log entry when an Auditable model is created, updated
 * or deleted by a signed-in user. Changes made with nobody signed in
 * (seeders, console commands, sign-up) are not logged.
 */
class AuditRecorder
{
    /**
     * Never logged: bookkeeping columns and secrets.
     */
    private const IGNORED = ['id', 'salon_id', 'created_at', 'updated_at', 'remember_token'];

    /**
     * Hidden columns whose change is worth knowing about. The values stay
     * out of the log; the entry only says the column changed.
     */
    private const MASKED = ['password'];

    /**
     * Salon of each account being deleted, read before its membership row
     * is removed along with it. Static because the listener is resolved
     * anew for each event; weak keys let deleted models be freed.
     *
     * @var WeakMap<Model, int|null>|null
     */
    private static ?WeakMap $deleting = null;

    public function __construct(
        private readonly AuthFactory $auth,
        private readonly CurrentSalon $salon,
        private readonly ModuleManager $modules,
        private readonly Request $request,
    ) {}

    /**
     * Listener for "eloquent.created: *", "eloquent.updated: *",
     * "eloquent.deleting: *" and "eloquent.deleted: *".
     *
     * @param  array<int, mixed>  $payload
     */
    public function handle(string $eventName, array $payload): void
    {
        $model = $payload[0] ?? null;

        if (! $model instanceof Model || ! $model instanceof Auditable || $model instanceof AuditLog) {
            return;
        }

        $user = $this->auth->guard()->user();

        if ($user === null || ! $this->modules->isEnabled('Audit')) {
            return;
        }

        if (str_starts_with($eventName, 'eloquent.deleting:')) {
            self::$deleting ??= new WeakMap;
            self::$deleting[$model] = $this->salonOf($model);

            return;
        }

        $event = $this->eventFrom($eventName);

        if ($event === null) {
            return;
        }

        [$old, $new] = $this->changes($model, $event);

        if ($event === 'updated' && $new === []) {
            return;
        }

        // A deleted row's salon was read before the row went away. For the
        // other events the salon is read once the surrounding transaction
        // commits: an account added to a team is created first and joins
        // the salon a moment later, inside the same transaction.
        $deletedFrom = $event === 'deleted' && self::$deleting !== null && self::$deleting->offsetExists($model)
            ? [self::$deleting[$model]]
            : null;

        $id = $model->getKey();

        $entry = [
            'user_id' => $user->getAuthIdentifier(),
            'user_name' => $user->name,
            'event' => $event,
            'subject_type' => class_basename($model),
            'subject_id' => is_int($id) ? $id : null,
            'subject_name' => $model->auditName(),
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $this->request->ip(),
        ];

        DB::afterCommit(function () use ($entry, $deletedFrom, $model): void {
            AuditLog::create([
                'salon_id' => $deletedFrom !== null ? $deletedFrom[0] : $this->salonOf($model),
                ...$entry,
            ]);
        });
    }

    /**
     * The salon whose log gets the entry. An account belongs to no salon
     * table, so it goes to the current salon only when it is one of that
     * salon's members: a super admin editing another salon's account, or a
     * platform account, must not show up in the salon they are working in.
     */
    private function salonOf(Model&Auditable $model): ?int
    {
        $salonId = $model->auditSalonId();

        if ($salonId !== null) {
            return $salonId;
        }

        $key = $model->getKey();

        return $model instanceof Authenticatable && is_int($key) && $this->salon->hasMember($key)
            ? $this->salon->id()
            : null;
    }

    private function eventFrom(string $eventName): ?string
    {
        foreach (AuditLog::EVENTS as $event) {
            if (str_starts_with($eventName, "eloquent.{$event}:")) {
                return $event;
            }
        }

        return null;
    }

    /**
     * Old and new values of the columns that matter. A created record has
     * no old values and a deleted one has no new values.
     *
     * @return array{0: array<string, mixed>|null, 1: array<string, mixed>|null}
     */
    private function changes(Model $model, string $event): array
    {
        $keys = match ($event) {
            'updated' => array_keys($model->getChanges()),
            default => array_keys($model->getAttributes()),
        };

        $old = [];
        $new = [];

        foreach ($keys as $key) {
            if (in_array($key, self::IGNORED, true)) {
                continue;
            }

            if (in_array($key, $model->getHidden(), true)) {
                if (in_array($key, self::MASKED, true)) {
                    $old[$key] = null;
                    $new[$key] = null;
                }

                continue;
            }

            $old[$key] = $this->normalize($model->getOriginal($key));
            $new[$key] = $this->normalize($model->getAttributeValue($key));
        }

        return match ($event) {
            'created' => [null, $new],
            'deleted' => [$old, null],
            default => [$old, $new],
        };
    }

    private function normalize(mixed $value): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof DateTimeInterface => $value->format(DateTimeInterface::ATOM),
            default => $value,
        };
    }
}
