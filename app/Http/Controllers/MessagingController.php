<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Events\MessageSent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MessagingController extends Controller
{
    public function conversations(Request $request): JsonResponse
    {
        $user = $request->user();

        $items = DB::table('conversations as c')
            ->join('users as u', function ($join) use ($user) {
                $join->on('u.id', '=', DB::raw(
                    "CASE WHEN c.user_one_id = {$user->id} THEN c.user_two_id ELSE c.user_one_id END"
                ));
            })
            ->where(function ($q) use ($user) {
                $q->where('c.user_one_id', $user->id)
                  ->orWhere('c.user_two_id', $user->id);
            })
            ->select('c.id', 'c.last_message_at', 'u.id as partner_id',
                'u.name as partner_name', 'u.username as partner_username',
                'u.avatar as partner_avatar')
            ->orderByDesc('c.last_message_at')
            ->orderByDesc('c.updated_at')
            ->get();

        $data = $items->map(function ($conversation) use ($user) {
            $last = DB::table('messages')
                ->where('conversation_id', $conversation->id)
                ->latest('id')->first();

            $unread = DB::table('messages')
                ->where('conversation_id', $conversation->id)
                ->where('sender_id', '!=', $user->id)
                ->whereNull('read_at')->count();

            return [
                'id' => $conversation->id,
                'partner' => [
                    'id' => $conversation->partner_id,
                    'name' => $conversation->partner_name,
                    'username' => $conversation->partner_username,
                    'avatar' => $conversation->partner_avatar,
                ],
                'last_message' => $last ? [
                    'id' => $last->id,
                    'body' => $last->body,
                    'sender_id' => $last->sender_id,
                    'created_at' => $last->created_at,
                ] : null,
                'unread_count' => $unread,
            ];
        });

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function show(Request $request, int $conversation): JsonResponse
    {
        $this->authorizeParticipant($request, $conversation);

        $user = $request->user();

        DB::table('messages')
            ->where('conversation_id', $conversation)
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);

        $messages = DB::table('messages')
            ->where('conversation_id', $conversation)
            ->orderBy('id')
            ->get(['id', 'sender_id', 'body', 'read_at', 'created_at']);

        return response()->json(['success' => true, 'data' => $messages]);
    }

    public function start(Request $request, int $partner): JsonResponse
    {
        $user = $request->user();
        $other = User::findOrFail($partner);

        abort_if($user->id === $other->id, 422, 'You cannot message yourself.');
        abort_unless($this->hasAcceptedConnection($user, $other), 403,
            'Messaging is available after a connection is accepted.');

        [$one, $two] = $user->id < $other->id
            ? [$user->id, $other->id] : [$other->id, $user->id];

        $conversation = DB::table('conversations')
            ->where('user_one_id', $one)
            ->where('user_two_id', $two)
            ->first();

        if (!$conversation) {
            $id = DB::table('conversations')->insertGetId([
                'user_one_id' => $one,
                'user_two_id' => $two,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $conversation = DB::table('conversations')->where('id', $id)->first();
        }

        return response()->json(['success' => true, 'data' => $conversation]);
    }

    public function send(Request $request, int $conversation): JsonResponse
{
    $this->authorizeParticipant($request, $conversation);

    $validated = $request->validate([
        'body' => ['required', 'string', 'max:5000'],
    ]);

    $id = DB::table('messages')->insertGetId([
        'conversation_id' => $conversation,
        'sender_id' => $request->user()->id,
        'body' => trim($validated['body']),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('conversations')
        ->where('id', $conversation)
        ->update([
            'last_message_at' => now(),
            'updated_at' => now(),
        ]);

    $message = DB::table('messages')
        ->where('id', $id)
        ->first([
            'id',
            'sender_id',
            'body',
            'read_at',
            'created_at',
        ]);

    $messageData = [
        'id' => $message->id,
        'sender_id' => $message->sender_id,
        'body' => $message->body,
        'read_at' => $message->read_at,
        'created_at' => $message->created_at,
    ];

    broadcast(new MessageSent(
        $conversation,
        $messageData
    ))->toOthers();

    return response()->json([
        'success' => true,
        'data' => $message,
    ], 201);
}
    private function authorizeParticipant(Request $request, int $conversation): void
    {
        $userId = $request->user()->id;
        $exists = DB::table('conversations')->where('id', $conversation)
            ->where(fn ($q) => $q->where('user_one_id', $userId)
                ->orWhere('user_two_id', $userId))->exists();

        abort_unless($exists, 404);
    }

    private function hasAcceptedConnection(User $a, User $b): bool
    {
        $talent = $a->role === 'talent' ? $a : $b;
        $company = $a->role === 'company' ? $a : $b;

        if ($talent->role !== 'talent' || $company->role !== 'company') {
            return false;
        }

        return DB::table('recruiter_talent_connections')
            ->where('company_user_id', $company->id)
            ->where('talent_user_id', $talent->id)
            ->where('status', 'accepted')
            ->exists();
    }
}
