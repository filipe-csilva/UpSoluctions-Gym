<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMessageReplyRequest;
use App\Http\Requests\StoreMessageRequest;
use App\Services\ApiWebClient;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Fluent;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $payload = app(ApiWebClient::class)->get($request, '/messages');
        $items = collect($payload['data'] ?? [])->map(fn (array $item): Fluent => $this->hydrateMessage($item));
        $meta = $payload['meta'] ?? [];
        $messages = new LengthAwarePaginator($items, (int) ($meta['total'] ?? $items->count()), (int) ($meta['per_page'] ?? 20), (int) ($meta['current_page'] ?? 1), ['path' => LengthAwarePaginator::resolveCurrentPath()]);
        $unreadMessages = (int) ($payload['unread_count'] ?? $items->filter(static fn (Fluent $item): bool => ! $item->is_read)->count());

        return view('messages.index', compact('messages', 'unreadMessages'));
    }

    public function create(Request $request): View
    {
        $payload = app(ApiWebClient::class)->get($request, '/messages/recipients');
        $recipients = collect($payload['recipients'] ?? [])->map(static fn (array $item): Fluent => new Fluent($item));
        $units = collect($payload['units'] ?? [])->map(static fn (array $item): Fluent => new Fluent($item));

        return view('messages.create', [
            'recipients' => $recipients,
            'units' => $units,
            'role' => $payload['role'] ?? $request->user()->role?->value,
        ]);
    }

    public function store(StoreMessageRequest $request): RedirectResponse
    {
        $payload = app(ApiWebClient::class)->send($request, 'POST', '/messages', $request->validated());
        $id = $payload['data']['id'] ?? null;

        return redirect()->route('messages.show', ['message' => $id])->with('success', 'Mensagem enviada com sucesso.');
    }

    public function show(Request $request, int $message): View
    {
        $client = app(ApiWebClient::class);
        $payload = $client->get($request, '/messages/'.$message);
        $client->send($request, 'POST', '/messages/'.$message.'/read');
        $root = $this->hydrateMessage($payload['data'] ?? []);
        $root->is_read = true;
        $root->reads = collect([new Fluent(['read_at' => now()])]);

        return view('messages.show', ['message' => $root]);
    }

    public function reply(StoreMessageReplyRequest $request, int $message): RedirectResponse
    {
        $payload = app(ApiWebClient::class)->send($request, 'POST', '/messages/'.$message.'/reply', $request->validated());
        $id = $payload['data']['parent_id'] ?? $message;

        return redirect()->route('messages.show', ['message' => $id])->with('success', 'Resposta enviada com sucesso.');
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function hydrateMessage(array $item): Fluent
    {
        $message = new Fluent($item);
        $message->sender = isset($item['sender']) ? new Fluent($item['sender']) : null;
        $message->recipient = isset($item['recipient']) ? new Fluent($item['recipient']) : null;
        $message->unit = $item['unit_id'] === null ? null : new Fluent(['name' => 'Unidade #'.$item['unit_id']]);
        $message->created_at = isset($item['created_at']) ? Carbon::parse($item['created_at']) : null;
        $message->reads = collect(($item['is_read'] ?? false) ? [new Fluent(['read_at' => now()])] : []);
        $message->replies = collect($item['replies'] ?? [])->map(function (array $reply): Fluent {
            $replyItem = $this->hydrateMessage($reply);
            $replyItem->reads = collect(($reply['is_read'] ?? false) ? [new Fluent(['read_at' => now()])] : []);

            return $replyItem;
        });

        return $message;
    }
}
