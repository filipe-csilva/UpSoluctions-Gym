<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAnnouncementRequest;
use App\Http\Requests\UpdateAnnouncementRequest;
use App\Http\Resources\Api\V1\AnnouncementResource;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\AnnouncementPublished;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $announcements = Announcement::query()
            ->when($request->filled('search'), fn ($query) => $query->where('title', 'like', '%'.$request->string('search')->toString().'%'))
            ->when(in_array($user->role?->value, ['admin', 'manager'], true), function ($query) use ($request, $user): void {
                $query->when($request->filled('active'), fn ($activeQuery) => $activeQuery->where('active', $request->boolean('active')))
                    ->when($user->role?->value === 'manager', fn ($managerQuery) => $managerQuery->where(function ($scope) use ($user): void {
                        $scope->whereNull('unit_id')->orWhereIn('unit_id', $user->accessibleUnitIds());
                    }));
            }, function ($query) use ($user): void {
                $query->where('active', true)
                    ->where(fn ($scope) => $scope->whereNull('start_at')->orWhere('start_at', '<=', now()))
                    ->where(fn ($scope) => $scope->whereNull('end_at')->orWhere('end_at', '>=', now()))
                    ->where(fn ($scope) => $scope->whereNull('target_role')->orWhere('target_role', 'all')->orWhere('target_role', $user->role?->value))
                    ->where(fn ($scope) => $scope->whereNull('unit_id')->orWhere('unit_id', $user->unit_id));
            })
            ->when($user->role?->value === 'student', fn ($query) => $query->where(fn ($scope) => $scope->where('is_default', true)->orWhere('announcements.created_at', '>=', $user->created_at)))
            ->withExists(['reads as is_read' => fn ($query) => $query->where('user_id', $user->id)])
            ->with('unit:id,name')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return AnnouncementResource::collection($announcements)->response();
    }

    public function show(Request $request, Announcement $announcement): AnnouncementResource
    {
        abort_unless($this->canView($request->user(), $announcement), 404);
        $announcement->load('unit')->load(['reads' => fn ($query) => $query->where('user_id', $request->user()->id)]);

        return new AnnouncementResource($announcement);
    }

    public function options(Request $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role?->value, ['admin', 'manager'], true), 403);
        $units = Unit::query()->where('active', true)->when($request->user()->role?->value === 'manager', fn ($query) => $query->whereIn('id', $request->user()->accessibleUnitIds()))->orderBy('name')->get(['id', 'name']);

        return response()->json(['data' => ['units' => $units]]);
    }

    public function store(StoreAnnouncementRequest $request): AnnouncementResource
    {
        abort_unless(in_array($request->user()->role?->value, ['admin', 'manager'], true), 403);
        $data = $request->validated();
        $this->ensureUnitAccess($request, $data['unit_id'] ?? null);
        $announcement = Announcement::create($data + ['created_by' => $request->user()->id]);
        if ($announcement->active) {
            $this->notifyAudience($announcement);
        }
        ActivityLog::record('created', $announcement, 'Comunicado criado.');

        return new AnnouncementResource($announcement->load('unit'));
    }

    public function update(UpdateAnnouncementRequest $request, Announcement $announcement): AnnouncementResource
    {
        abort_unless(in_array($request->user()->role?->value, ['admin', 'manager'], true), 403);
        $data = $request->validated();
        $this->ensureUnitAccess($request, $data['unit_id'] ?? null);
        $announcement->update($data);
        ActivityLog::record('updated', $announcement, 'Comunicado atualizado.');

        return new AnnouncementResource($announcement->fresh()->load('unit'));
    }

    public function destroy(Request $request, Announcement $announcement): JsonResponse
    {
        abort_unless(in_array($request->user()->role?->value, ['admin', 'manager'], true), 403);
        abort_unless($request->user()->role?->value === 'admin' || $announcement->unit_id === null || in_array((int) $announcement->unit_id, $request->user()->accessibleUnitIds(), true), 403);
        $announcement->delete();
        ActivityLog::record('deleted', $announcement, 'Comunicado excluído.');

        return response()->json(['message' => 'Comunicado excluído com sucesso.']);
    }

    public function read(Request $request, Announcement $announcement): JsonResponse
    {
        abort_unless($this->canView($request->user(), $announcement), 404);

        AnnouncementRead::updateOrCreate(
            ['announcement_id' => $announcement->id, 'user_id' => $request->user()->id],
            ['read_at' => now()],
        );

        return response()->json(['message' => 'Comunicado marcado como lido.']);
    }

    private function canView(User $user, Announcement $announcement): bool
    {
        if (in_array($user->role?->value, ['admin', 'manager'], true)) {
            return true;
        }

        return $announcement->active
            && ($announcement->start_at === null || $announcement->start_at->isPast())
            && ($announcement->end_at === null || $announcement->end_at->isFuture())
            && ($announcement->target_role === null || $announcement->target_role === 'all' || $announcement->target_role === $user->role?->value)
            && ($announcement->unit_id === null || (int) $announcement->unit_id === (int) $user->unit_id)
            && ($user->role?->value !== 'student' || $announcement->is_default || $announcement->created_at?->gte($user->created_at));
    }

    private function ensureUnitAccess(Request $request, ?int $unitId): void
    {
        if ($request->user()->role?->value === 'manager' && $unitId !== null && ! in_array((int) $unitId, $request->user()->accessibleUnitIds(), true)) {
            abort(403);
        }
    }

    private function notifyAudience(Announcement $announcement): void
    {
        User::query()->where('active', true)->when($announcement->unit_id !== null, fn ($query) => $query->where('unit_id', $announcement->unit_id))->when($announcement->target_role !== null && $announcement->target_role !== 'all', fn ($query) => $query->where('role', $announcement->target_role))->get()->each(fn (User $user): mixed => $user->notify(new AnnouncementPublished($announcement)));
    }
}
