<?php

namespace App\Http\Controllers;

use App\Services\ConversationBroadcasts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DirectMessagesController extends Controller
{
    private function category(int $id): ?string
    {
        $user = DB::table('users')->where('id', $id)->where('access_status', 'active')->first();
        if (! $user) return null;
        $roles = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $id)->whereNull('user_roles.ended_at')->pluck('roles.code')->all();
        if (in_array('admin', $roles, true)) return 'admin';
        if (DB::table('onboarding_states')->where('user_id', $id)->where('status', 'completed')->doesntExist()) return null;
        $department = DB::table('departments')->where('id', $user->department_id)->value('code');
        if ($department === 'creative' && array_intersect($roles, ['manager_creative_production', 'spv_creative_designer', 'creative_designer', 'creative_video', 'content_creator', 'creative_video_analyst'])) return 'creative';
        if ($department !== null && $department !== 'creative' && in_array('user', $roles, true)) return 'user';
        return null;
    }

    private function canPair(?string $a, ?string $b): bool
    {
        return $a !== null && $b !== null && ! ($a === 'user' && $b === 'user') && ! ($a === 'admin' && $b === 'admin');
    }

    public static function canRead(int $conversation, int $user): bool
    {
        $kind = DB::table('conversations')->where('id', $conversation)->value('kind');
        if (! in_array($kind, ['direct', 'support'], true)
            || ! DB::table('conversation_members')->where('conversation_id', $conversation)
                ->where('user_id', $user)->whereNull('left_at')->exists()) {
            return false;
        }
        if ($kind === 'direct') {
            return true;
        }

        $ticket = DB::table('support_tickets')->where('conversation_id', $conversation)->first();
        return $ticket && ((int) $ticket->reporter_user_id === $user
            || ((int) $ticket->assignee_user_id === $user && SupportTicketController::canHandle($user)));
    }

    private function member(int $conversation, int $user): void
    {
        abort_unless(self::canRead($conversation, $user), 404);
    }

    private function ensureCanSend(object $chat, int $actor): void
    {
        $this->member($chat->id, $actor);
        abort_unless($chat->status === 'active', 409, 'Percakapan tidak aktif.');
        $other = DB::table('conversation_members')->where('conversation_id', $chat->id)
            ->where('user_id', '!=', $actor)->whereNull('left_at')->value('user_id');
        abort_unless($other, 403, 'Akses percakapan tidak tersedia.');
        if ($chat->kind === 'support') {
            abort_unless(self::canRead($chat->id, (int) $other)
                && DB::table('users')->where('id', $other)->where('access_status', 'active')->exists(),
                403, 'Akses percakapan tidak tersedia.');
            return;
        }

        abort_unless($this->canPair($this->category($actor), $this->category((int) $other)), 403, 'Akses percakapan tidak tersedia.');
    }

    public function contacts(Request $request)
    {
        $actor = (int) $request->user()->id;
        $category = $this->category($actor);
        abort_unless(in_array($category, ['admin', 'creative'], true), 403, 'Anda hanya dapat membalas percakapan.');
        $search = trim((string) $request->query('search', ''));
        abort_if(mb_strlen($search) > 100, 422);
        $users = DB::table('users')->where('id', '!=', $actor)->where('access_status', 'active')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%'))
            ->orderBy('name')->get(['id', 'name']);
        return response()->json($users->filter(fn ($user) => $this->canPair($category, $this->category($user->id)))->values());
    }

    public function open(Request $request)
    {
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);
        $actor = (int) $request->user()->id;
        $target = (int) $data['user_id'];
        abort_if($actor === $target, 422, 'Tidak dapat membuka percakapan dengan diri sendiri.');
        $a = $this->category($actor); $b = $this->category($target);
        abort_unless(in_array($a, ['admin', 'creative'], true) && $this->canPair($a, $b), 403, 'Tidak diizinkan memulai percakapan ini.');
        $ids = [$actor, $target]; sort($ids, SORT_NUMERIC);
        $pair = implode(':', $ids);
        $id = DB::transaction(function () use ($pair, $ids) {
            DB::table('conversations')->insertOrIgnore(['kind' => 'direct', 'direct_pair_key' => $pair, 'status' => 'active', 'created_at' => now()]);
            $id = DB::table('conversations')->where('direct_pair_key', $pair)->value('id');
            foreach ($ids as $user) DB::table('conversation_members')->insertOrIgnore(['conversation_id' => $id, 'user_id' => $user, 'joined_at' => now()]);
            return $id;
        });
        return response()->json(['id' => $id]);
    }

    public function index(Request $request)
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'archived' => ['nullable', 'boolean']]);
        $actor = (int) $request->user()->id;
        $items = DB::table('conversations as c')->join('conversation_members as own', 'own.conversation_id', '=', 'c.id')
            ->join('conversation_members as other', 'other.conversation_id', '=', 'c.id')
            ->join('users as u', 'u.id', '=', 'other.user_id')
            ->leftJoin('support_tickets as ticket', 'ticket.conversation_id', '=', 'c.id')
            ->where(function ($query) use ($actor) {
                $query->where('c.kind', 'direct')->orWhere(function ($support) use ($actor) {
                    $support->where('c.kind', 'support')->where(function ($participant) use ($actor) {
                        $participant->where('ticket.reporter_user_id', $actor);
                        if (SupportTicketController::canHandle($actor)) {
                            $participant->orWhere('ticket.assignee_user_id', $actor);
                        }
                    });
                });
            })
            ->where('own.user_id', $actor)->whereNull('own.left_at')->whereNull('other.left_at')->where('other.user_id', '!=', $actor)
            ->where('own.is_archived', (bool) ($data['archived'] ?? false))
            ->when(! empty($data['search']), fn ($q) => $q->where('u.name', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $data['search']).'%'))
            ->select('c.id', 'c.status', 'c.kind', 'ticket.id as support_ticket_id', 'u.id as other_user_id', 'u.name as other_name', 'c.created_at', 'own.is_archived', 'own.is_muted')
            ->selectSub(DB::table('messages as unread')->selectRaw('count(*)')->whereColumn('unread.conversation_id', 'c.id')
                ->where('unread.sender_user_id', '!=', $actor)->whereRaw('unread.id > COALESCE(own.last_read_message_id, 0)'), 'unread_count')
            ->selectSub(DB::table('messages as last')->select('last.id')->whereColumn('last.conversation_id', 'c.id')->orderByDesc('last.id')->limit(1), 'last_message_id')
            ->orderByDesc('last_message_id')->orderByDesc('c.id')->paginate(30);
        return response()->json($items);
    }

    public function preferences(Request $request, int $conversation)
    {
        $actor = (int) $request->user()->id;
        $this->member($conversation, $actor);
        $data = $request->validate(['is_archived' => ['sometimes', 'boolean'], 'is_muted' => ['sometimes', 'boolean']]);
        abort_if($data === [], 422, 'Pilih pengaturan percakapan.');
        DB::table('conversation_members')->where('conversation_id', $conversation)->where('user_id', $actor)->update($data);
        return response()->json(DB::table('conversation_members')->where('conversation_id', $conversation)->where('user_id', $actor)->first(['is_archived', 'is_muted']));
    }

    public function markRead(Request $request, int $conversation)
    {
        $actor = (int) $request->user()->id;
        $this->member($conversation, $actor);
        $data = $request->validate(['message_id' => ['required', 'integer', 'min:1']]);
        abort_unless(DB::table('messages')->where('conversation_id', $conversation)->where('id', $data['message_id'])->exists(), 422, 'Pesan tidak ditemukan.');
        DB::table('conversation_members')->where('conversation_id', $conversation)->where('user_id', $actor)
            ->where(fn ($q) => $q->whereNull('last_read_message_id')->orWhere('last_read_message_id', '<', $data['message_id']))
            ->update(['last_read_message_id' => $data['message_id']]);
        return response()->noContent();
    }

    public function history(Request $request, int $conversation)
    {
        $this->member($conversation, (int) $request->user()->id);
        if ($request->has('after_id')) {
            $data = $request->validate(['after_id' => ['required', 'integer', 'min:0']]);
            $messages = DB::table('messages')->where('conversation_id', $conversation)->where('id', '>', $data['after_id'])
                ->orderBy('id')->limit(100)->get(['id', 'sender_user_id', 'body', 'kind', 'sent_at']);
            return response()->json(['data' => $this->attachMetadata($messages)]);
        }
        $page = DB::table('messages')->where('conversation_id', $conversation)->orderByDesc('id')
            ->paginate(30, ['id', 'sender_user_id', 'body', 'kind', 'sent_at']);
        $page->setCollection($this->attachMetadata($page->getCollection()));
        $status = DB::table('conversations')->where('id', $conversation)->value('status');
        return response()->json($page->toArray() + ['conversation_status' => $status]);
    }

    public function message(Request $request, int $conversation, int $message)
    {
        $this->member($conversation, (int) $request->user()->id);
        $row = DB::table('messages')->where('conversation_id', $conversation)->where('id', $message)
            ->first(['id', 'sender_user_id', 'body', 'kind', 'sent_at']);
        abort_unless($row, 404);

        return response()->json($this->attachMetadata(collect([$row]))->first())
            ->header('Cache-Control', 'private, no-store');
    }

    public function openReference(Request $request, int $conversation, int $message)
    {
        $actor = (int) $request->user()->id;
        $this->member($conversation, $actor);
        $reference = DB::table('message_references as ref')->join('messages as message', 'message.id', '=', 'ref.message_id')
            ->where('ref.message_id', $message)->where('message.conversation_id', $conversation)
            ->first(['ref.target_type', 'ref.target_id']);
        abort_unless($reference && $this->canOpenReference($actor, $reference->target_type, (int) $reference->target_id), 404);

        return response()->json($reference)->header('Cache-Control', 'private, no-store');
    }

    private function canOpenReference(int $actor, string $type, int $id): bool
    {
        if ($type === 'support_ticket') {
            $ticket = DB::table('support_tickets')->where('id', $id)->first();

            return $ticket && SupportTicketController::canView($ticket, $actor);
        }

        return $type === 'creative_approval' && SupportTicketController::canHandle($actor)
            && DB::table('creative_approval_requests')->where('id', $id)->exists();
    }

    private function attachMetadata($messages)
    {
        $attachments = DB::table('message_attachments')->whereIn('message_id', $messages->pluck('id'))
            ->get(['id', 'message_id', 'kind', 'file_name', 'mime_type', 'size_bytes'])->groupBy('message_id');
        $references = DB::table('message_references')->whereIn('message_id', $messages->pluck('id'))
            ->pluck('message_id')->flip();
        return $messages->map(function ($message) use ($attachments, $references) {
            $message->has_reference = $references->has($message->id);
            $message->attachments = $attachments->get($message->id, collect())->values();
            return $message;
        });
    }

    public function media(Request $request, int $conversation)
    {
        $this->member($conversation, (int) $request->user()->id);
        $items = DB::table('message_attachments as a')->join('messages as m', 'm.id', '=', 'a.message_id')
            ->where('m.conversation_id', $conversation)->orderByDesc('a.id')
            ->paginate(30, ['a.id', 'a.message_id', 'a.kind', 'a.file_name', 'a.mime_type', 'a.size_bytes', 'm.sent_at']);
        return response()->json($items);
    }

    public function download(Request $request, int $conversation, int $attachment)
    {
        $this->member($conversation, (int) $request->user()->id);
        $file = DB::table('message_attachments as a')->join('messages as m', 'm.id', '=', 'a.message_id')
            ->where('m.conversation_id', $conversation)->where('a.id', $attachment)->first(['a.file_name', 'a.storage_key']);
        abort_unless($file && \Illuminate\Support\Facades\Storage::disk('local')->exists($file->storage_key), 404);
        return \Illuminate\Support\Facades\Storage::disk('local')->download($file->storage_key, $file->file_name, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    private function recordMessageNotification(int $conversation, int $actor, int $message): array
    {
        $members = DB::table('conversation_members')->join('users', 'users.id', '=', 'conversation_members.user_id')
            ->where('conversation_id', $conversation)->where('user_id', '!=', $actor)->whereNull('left_at')->where('users.access_status', 'active')
            ->get(['user_id', 'is_muted']);
        $users = $members->pluck('user_id')->all();
        $signalUsers = $members->where('is_muted', false)->pluck('user_id')->all();
        app(\App\Services\NotificationCenter::class)->record('messages', 'message.created', (string) $message, 'conversation',
            (string) $conversation, 'Pesan baru', $users, $signalUsers);

        return $signalUsers;
    }

    public function sendAttachment(Request $request, int $conversation)
    {
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:10000'], 'client_send_id' => ['required', 'string', 'max:100'],
            'file' => ['required', 'file', 'max:20480', 'mimes:jpg,jpeg,png,webp,pdf,txt,doc,docx,xls,xlsx,mp4,mov,mp3,wav,ogg,webm'],
        ]);
        $actor = (int) $request->user()->id;
        $file = $request->file('file');
        $hash = hash_file('sha256', $file->getRealPath());
        $body = $data['body'] ?? '';
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        $path = null; $created = false; $notificationUsers = [];
        try {
            $result = DB::transaction(function () use ($conversation, $actor, $data, $body, $file, $hash, $disk, &$path, &$created, &$notificationUsers) {
                $chat = DB::table('conversations')->where('id', $conversation)->lockForUpdate()->first();
                abort_unless($chat, 404);
                $this->ensureCanSend($chat, $actor);
                $existing = DB::table('messages')->where('conversation_id', $conversation)->where('sender_user_id', $actor)->where('client_send_id', $data['client_send_id'])->first();
                if ($existing) {
                    $previous = DB::table('message_attachments')->where('message_id', $existing->id)->first();
                    abort_unless($existing->body === $body && $previous && hash_equals($previous->sha256, $hash), 409, 'ID pengiriman sudah digunakan.');
                    return $existing;
                }
                $path = $file->store('messages', 'local');
                if (! $path) throw new \RuntimeException('Penyimpanan lampiran gagal.');
                $id = DB::table('messages')->insertGetId(['conversation_id' => $conversation, 'sender_user_id' => $actor, 'body' => $body, 'kind' => 'attachment', 'client_send_id' => $data['client_send_id'], 'sent_at' => now()]);
                $mime = $file->getMimeType() ?: 'application/octet-stream';
                $kind = str_starts_with($mime, 'image/') ? 'image' : (str_starts_with($mime, 'audio/') ? 'audio' : (str_starts_with($mime, 'video/') ? 'video' : 'document'));
                $name = mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 255);
                DB::table('message_attachments')->insert(['message_id' => $id, 'kind' => $kind, 'file_name' => $name, 'mime_type' => $mime, 'size_bytes' => $file->getSize(), 'storage_key' => $path, 'sha256' => $hash]);
                DB::table('conversation_members')->where('conversation_id', $conversation)->update(['is_archived' => false]);
                app(ConversationBroadcasts::class)->record($id, $conversation);
                $notificationUsers = $this->recordMessageNotification($conversation, $actor, $id);
                $created = true;
                return DB::table('messages')->where('id', $id)->first();
            });
        } catch (\Throwable $e) {
            if ($path) $disk->delete($path);
            throw $e;
        }
        if ($created) {
            app(\App\Services\NotificationCenter::class)->signal($notificationUsers);
            app(ConversationBroadcasts::class)->deliver((int) $result->id);
        }
        return response()->json($this->attachMetadata(collect([$result]))->first());
    }

    public function send(Request $request, int $conversation)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:10000'],
            'client_send_id' => ['required', 'string', 'max:100'],
            'reference' => ['sometimes', 'array:target_type,target_id'],
            'reference.target_type' => ['required_with:reference', 'in:support_ticket,creative_approval'],
            'reference.target_id' => ['required_with:reference', 'integer', 'min:1'],
        ]);
        $reference = $data['reference'] ?? null;
        if ($request->has('reference')) {
            abort_unless(isset($reference['target_type'], $reference['target_id']), 422, 'Referensi belum lengkap.');
            $reference['target_id'] = (int) $reference['target_id'];
        }
        if (trim($data['body']) === '') throw ValidationException::withMessages(['body' => 'Pesan tidak boleh kosong.']);
        $actor = (int) $request->user()->id;
        $created = false; $notificationUsers = [];
        $message = DB::transaction(function () use ($conversation, $actor, $data, $reference, &$created, &$notificationUsers) {
            $chat = DB::table('conversations')->where('id', $conversation)->lockForUpdate()->first();
            abort_unless($chat, 404);
            $this->ensureCanSend($chat, $actor);
            $existing = DB::table('messages')->where('conversation_id', $conversation)->where('sender_user_id', $actor)->where('client_send_id', $data['client_send_id'])->first();
            if ($existing) {
                $stored = DB::table('message_references')->where('message_id', $existing->id)->first();
                abort_if($existing->kind !== 'text' || $existing->body !== $data['body']
                    || $stored?->target_type !== ($reference['target_type'] ?? null)
                    || ($stored === null ? null : (int) $stored->target_id) !== ($reference['target_id'] ?? null),
                    409, 'ID pengiriman sudah digunakan untuk pesan lain.');
                return $existing;
            }
            if ($reference !== null) {
                abort_unless($this->canOpenReference($actor, $reference['target_type'], $reference['target_id']), 404);
            }
            $id = DB::table('messages')->insertGetId(['conversation_id' => $conversation, 'sender_user_id' => $actor, 'body' => $data['body'], 'kind' => 'text', 'client_send_id' => $data['client_send_id'], 'sent_at' => now()]);
            if ($reference !== null) {
                DB::table('message_references')->insert($reference + ['message_id' => $id]);
            }
            DB::table('conversation_members')->where('conversation_id', $conversation)->update(['is_archived' => false]);
            app(ConversationBroadcasts::class)->record($id, $conversation);
            $notificationUsers = $this->recordMessageNotification($conversation, $actor, $id);
            $created = true;
            return DB::table('messages')->where('id', $id)->first();
        });
        if ($created) {
            app(\App\Services\NotificationCenter::class)->signal($notificationUsers);
            app(ConversationBroadcasts::class)->deliver((int) $message->id);
        }
        $message->has_reference = $reference !== null;
        return response()->json($message);
    }
}
