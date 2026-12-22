<?php

namespace Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalog\Contracts\ServiceDirectory;
use Modules\Salons\Contracts\CurrentSalon;
use Modules\Staff\Http\Requests\StoreStaffMemberRequest;
use Modules\Staff\Http\Requests\UpdateStaffMemberRequest;
use Modules\Staff\Models\StaffMember;
use Modules\Staff\Repositories\Contracts\StaffMemberRepository;
use Modules\Staff\Services\StaffService;

class StaffMemberController extends Controller
{
    public function __construct(
        private readonly StaffMemberRepository $staff,
        private readonly StaffService $service,
        private readonly CurrentSalon $salon,
        private readonly ServiceDirectory $services,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', StaffMember::class);

        $branch = $request->query('branch');
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'position' => in_array($request->query('position'), StaffMember::POSITIONS, true) ? (string) $request->query('position') : '',
            'branch' => is_numeric($branch) ? (int) $branch : null,
        ];

        $actor = $request->user();
        $salonId = $this->salon->id();
        $branches = $this->salon->branchOptions();
        $branchNames = array_column($branches, 'name', 'id');

        $staff = $salonId === null ? null : $this->staff
            ->paginateForSalon($salonId, $filters, (int) config('admin.per_page'))
            ->through(fn (StaffMember $member) => [
                'id' => $member->id,
                'name' => $member->name,
                'phone' => $member->phone,
                'email' => $member->email,
                'position' => $member->position,
                'branch' => $member->branch_id === null ? null : ($branchNames[$member->branch_id] ?? null),
                'services_count' => (int) $member->getAttribute('services_count'),
                'is_active' => $member->is_active,
                'can' => [
                    'update' => $actor->can('update', $member),
                    'delete' => $actor->can('delete', $member),
                ],
            ]);

        return Inertia::render('Staff::staff/index', [
            'salon' => $this->salon->summary(),
            'staff' => $staff,
            'filters' => $filters,
            'positions' => StaffMember::POSITIONS,
            'branches' => $branches,
            'can' => [
                'create' => $salonId !== null && $actor->can('create', StaffMember::class),
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', StaffMember::class);

        return Inertia::render('Staff::staff/form', [
            'member' => null,
            ...$this->formOptions($this->salonId()),
        ]);
    }

    public function store(StoreStaffMemberRequest $request): RedirectResponse
    {
        /** @var array{name: string, phone?: string|null, email?: string|null, position: string, branch_id?: int|string|null, hired_on?: string|null} $data */
        $data = $request->validated();

        $this->service->create($this->salonId(), $data, $request->boolean('is_active'), $this->serviceIds($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Staff member added.')]);

        return to_route('admin.staff.index');
    }

    public function edit(StaffMember $staff): Response
    {
        Gate::authorize('update', $staff);

        return Inertia::render('Staff::staff/form', [
            'member' => [
                'id' => $staff->id,
                'name' => $staff->name,
                'phone' => $staff->phone,
                'email' => $staff->email,
                'position' => $staff->position,
                'branch_id' => $staff->branch_id,
                'hired_on' => $staff->hired_on?->toDateString(),
                'is_active' => $staff->is_active,
                'services' => $this->staff->serviceIds($staff),
            ],
            ...$this->formOptions($staff->salon_id),
        ]);
    }

    public function update(UpdateStaffMemberRequest $request, StaffMember $staff): RedirectResponse
    {
        /** @var array{name: string, phone?: string|null, email?: string|null, position: string, branch_id?: int|string|null, hired_on?: string|null} $data */
        $data = $request->validated();

        $this->service->update($staff, $data, $request->boolean('is_active'), [
            ...$this->serviceIds($request),
            ...$this->pausedServiceIds($staff),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Staff member updated.')]);

        return to_route('admin.staff.index');
    }

    public function destroy(StaffMember $staff): RedirectResponse
    {
        Gate::authorize('delete', $staff);

        $this->service->delete($staff);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Staff member removed.')]);

        return back();
    }

    /**
     * @return array{positions: list<string>, branches: list<array{id: int, name: string}>, services: list<array{id: int, name: string, category: string|null}>}
     */
    private function formOptions(int $salonId): array
    {
        return [
            'positions' => StaffMember::POSITIONS,
            'branches' => $this->salon->branchOptions(),
            'services' => $this->services->optionsForSalon($salonId),
        ];
    }

    /**
     * @return list<int>
     */
    private function serviceIds(Request $request): array
    {
        return array_values(array_unique(array_map(intval(...), (array) $request->input('services', []))));
    }

    /**
     * Staff always belong to a salon, so there is nothing to add until the
     * user works in one.
     */
    /**
     * Services this person can do that are off sale right now. The form
     * only lists services on sale, so these would otherwise be dropped on
     * every save and be gone when the service goes back on sale.
     *
     * @return list<int>
     */
    private function pausedServiceIds(StaffMember $staff): array
    {
        $onSale = array_column($this->services->optionsForSalon($staff->salon_id), 'id');

        return array_values(array_diff($this->staff->serviceIds($staff), $onSale));
    }

    private function salonId(): int
    {
        return $this->salon->id() ?? abort(404);
    }
}
