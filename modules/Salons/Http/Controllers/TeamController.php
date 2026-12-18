<?php

namespace Modules\Salons\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Salons\Contracts\CurrentSalon;
use Modules\Salons\Exceptions\SalonActionNotAllowed;
use Modules\Salons\Http\Requests\StoreTeamMemberRequest;
use Modules\Salons\Http\Requests\UpdateTeamMemberRequest;
use Modules\Salons\Repositories\Contracts\SalonRepository;
use Modules\Salons\Services\TeamService;
use Modules\Salons\Support\SalonRoles;

/**
 * The people who sign in to the current salon. Owners add accounts here and
 * pick each person's salon role; platform accounts never show up.
 */
class TeamController extends Controller
{
    public function __construct(
        private readonly SalonRepository $salons,
        private readonly TeamService $service,
        private readonly CurrentSalon $salon,
    ) {}

    public function index(Request $request): Response
    {
        $actor = $request->user();
        abort_unless($actor->can('team.view'), 403);

        $filters = ['search' => trim((string) $request->query('search', ''))];
        $salonId = $this->salon->id();

        $members = $salonId === null ? null : $this->salons
            ->paginateMembers($salonId, $filters, (int) config('admin.per_page'))
            ->through(fn (User $member) => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'role' => $this->service->roleOf($member),
                'is_self' => $actor->is($member),
                'can' => [
                    'update' => $this->service->canManage($actor, $member, 'team.update'),
                    'delete' => ! $actor->is($member) && $this->service->canManage($actor, $member, 'team.delete'),
                ],
            ]);

        return Inertia::render('Salons::team/index', [
            'salon' => $this->salon->summary(),
            'members' => $members,
            'filters' => $filters,
            'can' => [
                'create' => $salonId !== null && $actor->can('team.create'),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()->can('team.create'), 403);
        abort_if($this->salon->id() === null, 404);

        return Inertia::render('Salons::team/form', [
            'member' => null,
            'salon' => $this->salon->summary(),
            'roles' => SalonRoles::ALL,
        ]);
    }

    public function store(StoreTeamMemberRequest $request): RedirectResponse
    {
        /** @var array{name: string, email: string, password: string, role: string} $data */
        $data = $request->validated();

        $this->service->create($this->salonId(), $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Team member added.')]);

        return to_route('admin.team.index');
    }

    public function edit(Request $request, User $member): Response
    {
        abort_unless($this->service->canManage($request->user(), $member, 'team.update'), 403);

        return Inertia::render('Salons::team/form', [
            'member' => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'role' => $this->service->roleOf($member),
            ],
            'salon' => $this->salon->summary(),
            'roles' => SalonRoles::ALL,
            'isSelf' => $request->user()->is($member),
        ]);
    }

    public function update(UpdateTeamMemberRequest $request, User $member): RedirectResponse
    {
        /** @var array{name: string, email: string, password?: string|null, role: string} $data */
        $data = $request->validated();

        try {
            $this->service->update($this->salonId(), $member, $data, $request->user());
        } catch (SalonActionNotAllowed $e) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $e->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Team member updated.')]);

        return to_route('admin.team.index');
    }

    public function destroy(Request $request, User $member): RedirectResponse
    {
        abort_unless($this->service->canManage($request->user(), $member, 'team.delete'), 403);

        try {
            $this->service->remove($this->salonId(), $member, $request->user());
        } catch (SalonActionNotAllowed $e) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $e->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Team member removed.')]);

        return back();
    }

    private function salonId(): int
    {
        return $this->salon->id() ?? abort(404);
    }
}
