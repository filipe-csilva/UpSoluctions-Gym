<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMessageReplyRequest;
use App\Http\Requests\StoreMessageRequest;
use App\Http\Resources\Api\V1\MessageResource;
use App\Models\ActivityLog;
use App\Models\Message;
use App\Models\MessageRead;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkoutPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function recipients(Request $request): JsonResponse
    {
        $user = $request->user();
        $recipients = match ($user->role) {
            UserRole::ADMIN => User::query()->whereIn('role', [UserRole::STUDENT->value, UserRole::TEACHER->value, UserRole::MANAGER->value, UserRole::FINANCIAL->value])->where('active', true),
            UserRole::MANAGER => User::query()->where('active', true)->where(function ($query) use ($user): void {
                $query->where('role', UserRole::ADMIN->value)
                    ->orWhere(fn ($staff) => $staff->whereIn('role', [UserRole::TEACHER->value, UserRole::FINANCIAL->value])->whereIn('unit_id', $user->accessibleUnitIds()))
                    ->orWhere(fn ($student) => $student->where('role', UserRole::STUDENT->value)->whereIn('unit_id', $user->accessibleUnitIds())->whereHas('studentProfile'));
            }),
            UserRole::TEACHER => User::query()->where('role', UserRole::STUDENT->value)->where('active', true)->whereHas('studentProfile')->whereHas('studentProfile.workoutPlans', fn ($query) => $query->where('teacher_id', $user->id)),
            UserRole::STUDENT => User::query()->where('role', UserRole::TEACHER->value)->where('active', true)->whereHas('workoutPlansAsTeacher', fn ($query) => $query->where('student_id', $user->studentProfile?->id)),
            default => User::query()->whereKey(0),
        };

        return response()->json([
            'recipients' => $recipients->orderBy('name')->get(['id', 'name', 'email', 'role', 'unit_id']),
            'units' => Unit::query()->where('active', true)
                ->when($user->role === UserRole::MANAGER, fn ($query) => $query->whereIn('id', $user->accessibleUnitIds()))
                ->when($user->role === UserRole::STUDENT, fn ($query) => $query->whereKey($user->unit_id))
                ->orderBy('name')->get(['id', 'name']),
            'role' => $user->role?->value,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $messages = Message::query()
            ->visibleTo($request->user())
            ->whereNull('parent_id')
            ->with([
                'sender:id,name',
                'recipient:id,name',
                'replies.sender:id,name',
                'replies' => fn ($query) => $query->withExists(['reads as is_read' => fn ($readQuery) => $readQuery->where('user_id', $request->user()->id)]),
            ])
            ->withExists(['reads as is_read' => fn ($query) => $query->where('user_id', $request->user()->id)])
            ->latest()
            ->paginate(20)
            ->withQueryString();
        $unreadCount = Message::query()
            ->visibleTo($request->user())
            ->whereNull('parent_id')
            ->where(function ($query) use ($request): void {
                $query->where(function ($rootQuery) use ($request): void {
                    $rootQuery->where('sender_id', '!=', $request->user()->id)
                        ->whereDoesntHave('reads', fn ($readQuery) => $readQuery->where('user_id', $request->user()->id));
                })->orWhereHas('replies', function ($replyQuery) use ($request): void {
                    $replyQuery->where('sender_id', '!=', $request->user()->id)
                        ->whereDoesntHave('reads', fn ($readQuery) => $readQuery->where('user_id', $request->user()->id));
                });
            })
            ->count();

        return MessageResource::collection($messages)->additional(['unread_count' => $unreadCount])->response();
    }

    public function show(Request $request, Message $message): MessageResource
    {
        abort_unless(Message::query()->whereKey($message->id)->visibleTo($request->user())->exists(), 404);

        return new MessageResource($message->load([
            'sender:id,name',
            'recipient:id,name',
            'replies.sender:id,name',
            'replies' => fn ($query) => $query->withExists(['reads as is_read' => fn ($readQuery) => $readQuery->where('user_id', $request->user()->id)]),
        ]));
    }

    public function store(StoreMessageRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $role = $user->role;

        if (in_array($role, [UserRole::ADMIN, UserRole::MANAGER], true)) {
            abort_unless(in_array($data['audience'], ['all', 'unit', 'direct'], true), 403);
            if ($data['audience'] === 'direct') {
                abort_unless($this->canMessageRecipient($user, (int) ($data['recipient_id'] ?? 0)), 403);
                $data['unit_id'] = null;
            } else {
                abort_unless($data['audience'] !== 'unit' || $role === UserRole::ADMIN || in_array((int) ($data['unit_id'] ?? 0), $user->accessibleUnitIds(), true), 403);
                $data['recipient_id'] = null;
            }
        } elseif ($role === UserRole::STUDENT && $data['audience'] === 'reception') {
            abort_unless($user->unit_id !== null, 403);
            $data['recipient_id'] = null;
            $data['unit_id'] = $user->unit_id;
        } else {
            abort_unless($data['audience'] === 'direct' && $this->canMessageRecipient($user, (int) ($data['recipient_id'] ?? 0)), 403);
            $data['unit_id'] = null;
        }

        $message = Message::create($data + ['sender_id' => $user->id]);
        ActivityLog::record('created', $message, 'Mensagem enviada via API.');

        return (new MessageResource($message->load(['sender:id,name', 'recipient:id,name'])))->response()->setStatusCode(201);
    }

    public function reply(StoreMessageReplyRequest $request, Message $message): JsonResponse
    {
        abort_unless(Message::query()->whereKey($message->id)->visibleTo($request->user())->exists(), 403);
        $root = $message->parent_id ? $message->parent()->firstOrFail() : $message;
        $root->loadMissing(['sender', 'recipient']);
        $user = $request->user();
        $recipientId = null;
        $unitId = $root->unit_id;

        if ($root->audience === 'direct') {
            abort_unless(in_array($user->id, [$root->sender_id, $root->recipient_id], true), 403);
            $recipientId = $root->sender_id === $user->id ? $root->recipient_id : $root->sender_id;
            abort_unless($recipientId !== null, 403);
            $unitId = null;
        } else {
            abort_unless(in_array($user->role, [UserRole::ADMIN, UserRole::MANAGER, UserRole::FINANCIAL, UserRole::STUDENT], true), 403);
            if ($user->role === UserRole::STUDENT) {
                abort_unless((int) $user->unit_id === (int) $root->unit_id, 403);
            }
        }

        $reply = Message::create([
            'parent_id' => $root->id,
            'sender_id' => $user->id,
            'recipient_id' => $recipientId,
            'unit_id' => $unitId,
            'assigned_to' => $root->assigned_to,
            'assigned_at' => $root->assigned_at,
            'audience' => $root->audience,
            'subject' => str_starts_with($root->subject, 'Re: ') ? $root->subject : 'Re: '.$root->subject,
            'body' => $request->validated('body'),
        ]);
        ActivityLog::record('created', $reply, 'Resposta de mensagem enviada via API.');

        return (new MessageResource($reply->load(['sender:id,name', 'recipient:id,name'])))->response()->setStatusCode(201);
    }

    public function read(Request $request, Message $message): JsonResponse
    {
        abort_unless(Message::query()->whereKey($message->id)->visibleTo($request->user())->exists(), 403);

        $root = $message->parent_id ? $message->parent()->firstOrFail() : $message;
        $user = $request->user();

        if ($root->audience === 'reception' && in_array($user->role?->value, [UserRole::ADMIN->value, UserRole::MANAGER->value, UserRole::FINANCIAL->value], true)) {
            $claimed = Message::query()
                ->whereKey($root->id)
                ->whereNull('assigned_to')
                ->update(['assigned_to' => $user->id, 'assigned_at' => now()]);
            $root->refresh();
            abort_unless((int) $root->assigned_to === $user->id || $claimed > 0, 403);
        }

        $thread = Message::query()
            ->where(fn ($query) => $query->whereKey($root->id)->orWhere('parent_id', $root->id))
            ->where('sender_id', '!=', $user->id)
            ->get(['id']);

        foreach ($thread as $threadMessage) {
            MessageRead::updateOrCreate(
                ['message_id' => $threadMessage->id, 'user_id' => $user->id],
                ['read_at' => now()],
            );
        }

        return response()->json(['message' => 'Mensagem marcada como lida.']);
    }

    private function canMessageRecipient(User $sender, int $recipientId): bool
    {
        return match ($sender->role) {
            UserRole::ADMIN => User::query()->whereKey($recipientId)->whereIn('role', [UserRole::STUDENT->value, UserRole::TEACHER->value, UserRole::MANAGER->value, UserRole::FINANCIAL->value])->where('active', true)->exists(),
            UserRole::MANAGER => User::query()->whereKey($recipientId)->where('active', true)->where(function ($query) use ($sender): void {
                $query->where('role', UserRole::ADMIN->value)
                    ->orWhere(fn ($staff) => $staff->whereIn('role', [UserRole::TEACHER->value, UserRole::FINANCIAL->value])->whereIn('unit_id', $sender->accessibleUnitIds()))
                    ->orWhere(fn ($student) => $student->where('role', UserRole::STUDENT->value)->whereIn('unit_id', $sender->accessibleUnitIds())->whereHas('studentProfile'));
            })->exists(),
            UserRole::TEACHER => WorkoutPlan::query()->where('teacher_id', $sender->id)->whereHas('student.user', fn ($query) => $query->whereKey($recipientId))->exists(),
            UserRole::STUDENT => WorkoutPlan::query()->where('student_id', $sender->studentProfile?->id)->where('teacher_id', $recipientId)->exists(),
            default => false,
        };
    }
}
