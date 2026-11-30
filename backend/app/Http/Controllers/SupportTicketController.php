<?php

namespace App\Http\Controllers;

use App\Services\NotificationCenter;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SupportTicketController extends Controller
{
    private const STATUSES = ['open', 'in_progress', 'waiting_for_information', 'resolved'];

    public function __construct(private NotificationCenter $notifications)
    {
    }

    private static function isAdmin(int $user): bool
    {
        return DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $user)->whereNull('user_roles.ended_at')
            ->where('roles.code', 'admin')->exists();
    }

    public static function canHandle(int $user): bool
    {
        return DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $user)->whereNull('user_roles.ended_at')
            ->whereIn('roles.code', ['admin', 'manager_creative_production', 'spv_creative_designer'])->exists();
    }

    public static function canView(object $ticket, int $user): bool
    {
        return (int) $ticket->reporter_user_id === $user || self::canHandle($user);
    }

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'scope' => ['sometimes', Rule::in(['own', 'queue', 'assigned'])],
            'status' => ['sometimes', Rule::in(self::STATUSES)],
            'search' => ['nullable', 'string', 'max:100'],
            'attention' => ['sometimes', Rule::in(['transfer_requested', 'reopened', 'waiting_for_reporter', 'reporter_replied'])],
        ]);
        $actor = (int) $request->user()->id;
        $scope = $data['scope'] ?? 'own';
        $canHandle = self::canHandle($actor);
        abort_if($scope !== 'own' && ! $canHandle, 403);
        $search = $data['search'] ?? '';
        $summary = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        $tickets = DB::table('support_tickets')
            ->when($scope === 'own', fn ($query) => $query->where('reporter_user_id', $actor))
            ->when($scope === 'assigned', fn ($query) => $query->where('assignee_user_id', $actor))
            ->when($search !== '', fn ($query) => $query->where(function ($match) use ($search, $summary) {
                $match->whereRaw("summary LIKE ? ESCAPE '!'", [$summary]);
                $number = ltrim($search, '#');
                if (ctype_digit($number) && strlen($number) < 19) {
                    $match->orWhere('id', (int) $number);
                }
            }))
            ->when(isset($data['status']), fn ($query) => $query->where('status', $data['status']))
            ->when(($data['attention'] ?? null) === 'transfer_requested', fn ($query) => $query->whereNotNull('transfer_requested_at'))
            ->when(($data['attention'] ?? null) === 'reopened', fn ($query) => $query->whereNotNull('reopened_at')
                ->whereIn('status', ['in_progress', 'waiting_for_information']))
            ->select(['id', 'module_code', 'summary', 'status', 'assignee_user_id', 'created_at', 'updated_at'])
            ->selectSub($this->reporterReply(), 'reporter_reply_id');
        $attention = $data['attention'] ?? null;
        if (in_array($attention, ['waiting_for_reporter', 'reporter_replied'], true)) {
            $tickets->where('status', 'waiting_for_information')
                ->whereExists($this->reporterReply(), 'and', $attention === 'waiting_for_reporter');
        }

        $tickets = $tickets->orderByDesc('id')->paginate(25);
        $tickets->through(function (object $ticket) {
            $ticket->information_state = $this->informationState($ticket);
            unset($ticket->reporter_reply_id);

            return $ticket;
        });

        return $this->response(['tickets' => $tickets, 'can_handle' => $canHandle]);
    }

    private function reporterReply(): Builder
    {
        return DB::table('messages')->select('messages.id')
            ->where('support_tickets.status', 'waiting_for_information')
            ->whereColumn('messages.conversation_id', 'support_tickets.conversation_id')
            ->whereColumn('messages.sender_user_id', 'support_tickets.reporter_user_id')
            ->where(function (Builder $query) {
                $query->whereColumn('messages.id', '>', 'support_tickets.information_after_message_id')
                    ->orWhere(function (Builder $legacy) {
                        $legacy->whereNull('support_tickets.information_after_message_id')
                            ->where('messages.sent_at', '>', DB::table('support_ticket_events')
                                ->select('created_at')->whereColumn('ticket_id', 'support_tickets.id')
                                ->where('previous_status', 'in_progress')->where('new_status', 'waiting_for_information')
                                ->orderByDesc('id')->limit(1));
                    });
            })->orderByDesc('messages.id')->limit(1);
    }

    private function informationState(object $ticket): ?string
    {
        if ($ticket->status !== 'waiting_for_information') {
            return null;
        }

        return $ticket->reporter_reply_id === null ? 'waiting_for_reporter' : 'reporter_replied';
    }

    private function canOpenObject(int $actor, string $type, int $id): bool
    {
        return match ($type) {
            'conversation' => DirectMessagesController::canRead($id, $actor),
            'creative_approval' => self::canHandle($actor)
                && DB::table('creative_approval_requests')->where('id', $id)->exists(),
            default => false,
        };
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'client_request_id' => ['required', 'uuid'],
            'module_code' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9][a-z0-9_-]*$/'],
            'summary' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:10000'],
            'reproduction_steps' => ['nullable', 'string', 'max:5000'],
            'object_type' => ['required_with:object_id', 'nullable', Rule::in(['conversation', 'creative_approval'])],
            'object_id' => ['required_with:object_type', 'nullable', 'integer', 'min:1'],
            'attachment' => ['nullable', 'file', 'max:20480', 'mimes:jpg,jpeg,png,webp,pdf,txt,doc,docx,xls,xlsx,mp4,mov,mp3,wav,ogg,webm'],
        ]);
        $data['client_request_id'] = strtolower($data['client_request_id']);
        $data['reproduction_steps'] ??= null;
        $data['object_type'] ??= null;
        $data['object_id'] = isset($data['object_id']) ? (int) $data['object_id'] : null;
        $actor = (int) $request->user()->id;

        $file = $request->file('attachment');
        unset($data['attachment']);
        $hash = $file ? hash_file('sha256', $file->getRealPath()) : null;
        abort_if($hash === false, 503, 'Lampiran tidak dapat dibaca.');
        $fileName = $file ? mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 255) : null;
        if ($file) {
            $fileName = trim(preg_replace('/[\p{Cc}\p{Cf}]/u', '', $fileName) ?? '');
            abort_if($fileName === '', 422, 'Nama lampiran tidak valid.');
        }
        $path = null;
        try {
            [$ticket, $created] = DB::transaction(function () use ($data, $actor, $file, $fileName, $hash, &$path) {
                $now = now();
                $created = DB::table('support_tickets')->insertOrIgnore($data + [
                    'reporter_user_id' => $actor, 'created_at' => $now, 'updated_at' => $now,
                ]);
                $ticket = DB::table('support_tickets')->where('reporter_user_id', $actor)
                    ->where('client_request_id', $data['client_request_id'])->lockForUpdate()->first();
                abort_unless($ticket, 503);
                foreach ($data as $field => $value) {
                    abort_if($ticket->{$field} !== $value, 409, 'ID laporan sudah digunakan untuk data lain.');
                }
                if (! $created) {
                    $attachment = DB::table('support_ticket_attachments')->where('ticket_id', $ticket->id)->first();
                    abort_if($attachment?->sha256 !== $hash || $attachment?->file_name !== $fileName,
                        409, 'ID laporan sudah digunakan untuk lampiran lain.');
                    return [$ticket, $created];
                }

                if ($data['object_type'] !== null) {
                    abort_unless($this->canOpenObject($actor, $data['object_type'], $data['object_id']), 404);
                }
                if ($file) {
                    $path ??= $file->store('support-tickets', 'local');
                    abort_unless($path, 503, 'Lampiran tidak dapat disimpan.');
                    DB::table('support_ticket_attachments')->insert([
                        'ticket_id' => $ticket->id, 'file_name' => $fileName, 'storage_key' => $path,
                        'size_bytes' => $file->getSize(), 'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                        'sha256' => $hash,
                    ]);
                }
                $this->recordEvent($ticket->id, $actor, null, 'open');

                return [$ticket, $created];
            }, 3);
        } catch (\Throwable $failure) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $failure;
        }
        if (! $created && $path) {
            Storage::disk('local')->delete($path);
        }

        return $this->response(['id' => $ticket->id, 'status' => $ticket->status], $created ? 201 : 200);
    }

    public function show(Request $request, int $ticket): JsonResponse
    {
        $actor = (int) $request->user()->id;
        $row = DB::table('support_tickets')->where('id', $ticket)->select('support_tickets.*')
            ->selectSub($this->reporterReply(), 'reporter_reply_id')->first();
        abort_unless($row && self::canView($row, $actor), 404);
        $row->information_state = $this->informationState($row);
        $row->object_reference = $row->object_type === null ? null : [
            'available' => $this->canOpenObject($actor, $row->object_type, (int) $row->object_id),
        ];
        unset($row->client_request_id, $row->object_type, $row->object_id, $row->reporter_reply_id, $row->information_after_message_id);
        $row->attachment = DB::table('support_ticket_attachments')->where('ticket_id', $ticket)
            ->first(['file_name', 'mime_type', 'size_bytes']);

        $assigned = (int) $row->assignee_user_id === $actor && self::canHandle($actor);
        $participant = $assigned || (int) $row->reporter_user_id === $actor;
        if (! $participant) {
            $row->conversation_id = null;
        }
        $row->can_claim = $row->status === 'open' && ! $participant && self::canHandle($actor);
        $row->can_resolve = $assigned && in_array($row->status, ['in_progress', 'waiting_for_information'], true);
        $row->can_request_information = $assigned && $row->status === 'in_progress';
        $row->can_resume = $assigned && $row->status === 'waiting_for_information';
        $active = in_array($row->status, ['in_progress', 'waiting_for_information'], true);
        $admin = self::isAdmin($actor);
        $row->can_request_transfer = $assigned && $active && $row->transfer_requested_at === null;
        $row->can_transfer = $admin && $active;
        $row->can_reopen = $admin && $row->status === 'resolved';
        $row->events = DB::table('support_ticket_events')->where('ticket_id', $ticket)
            ->orderBy('id')->get([
                'actor_user_id', 'previous_status', 'new_status', 'note', 'created_at', 'handoff_action',
                'previous_assignee_user_id', 'new_assignee_user_id', 'handoff_summary',
            ]);
        if (! self::canHandle($actor)) {
            foreach ($row->events as $event) {
                unset($event->handoff_summary);
                if ($event->handoff_action !== null) {
                    $event->note = null;
                }
            }
        }

        return $this->response($row);
    }

    public function openObject(Request $request, int $ticket): JsonResponse
    {
        $actor = (int) $request->user()->id;
        $row = DB::table('support_tickets')->where('id', $ticket)->first();
        abort_unless($row && self::canView($row, $actor) && $row->object_type !== null, 404);
        if (! $this->canOpenObject($actor, $row->object_type, (int) $row->object_id)) {
            return $this->response(['available' => false]);
        }

        return $this->response(['available' => true, 'type' => $row->object_type, 'id' => (int) $row->object_id]);
    }

    public function download(Request $request, int $ticket)
    {
        $row = DB::table('support_tickets')->where('id', $ticket)->first();
        abort_unless($row && self::canView($row, (int) $request->user()->id), 404);
        $file = DB::table('support_ticket_attachments')->where('ticket_id', $ticket)
            ->first(['file_name', 'storage_key']);
        $disk = Storage::disk('local');
        abort_unless($file && $disk->exists($file->storage_key), 404);

        return $disk->download($file->storage_key, $file->file_name, [
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }

    public function claim(Request $request, int $ticket): JsonResponse
    {
        $actor = (int) $request->user()->id;
        abort_unless(self::canHandle($actor), 403);

        [$conversation, $reporter] = DB::transaction(function () use ($ticket, $actor) {
            $now = now();
            $updated = DB::table('support_tickets')->where('id', $ticket)->where('status', 'open')
                ->where('reporter_user_id', '!=', $actor)->whereNull('assignee_user_id')
                ->update(['status' => 'in_progress', 'assignee_user_id' => $actor, 'updated_at' => $now]);
            $row = DB::table('support_tickets')->where('id', $ticket)->lockForUpdate()->first();
            abort_unless($row, 404);
            abort_if((int) $row->reporter_user_id === $actor, 403, 'Petugas lain perlu mengambil tiket Anda.');
            if (! $updated) {
                abort_unless((int) $row->assignee_user_id === $actor && $row->conversation_id, 409, 'Tiket sudah diambil petugas lain.');
                return [$row->conversation_id, null];
            }

            $conversation = DB::table('conversations')->insertGetId([
                'kind' => 'support', 'status' => 'active', 'created_at' => $now,
            ]);
            DB::table('conversation_members')->insert([
                ['conversation_id' => $conversation, 'user_id' => $actor, 'joined_at' => $now],
                ['conversation_id' => $conversation, 'user_id' => $row->reporter_user_id, 'joined_at' => $now],
            ]);
            DB::table('support_tickets')->where('id', $ticket)->update(['conversation_id' => $conversation]);
            $event = $this->recordEvent($ticket, $actor, 'open', 'in_progress');
            $this->notify($row, $event, 'claimed', 'Tiket bantuan diambil petugas');

            return [$conversation, (int) $row->reporter_user_id];
        }, 3);
        $this->notifications->signal($reporter === null ? [] : [$reporter]);

        return $this->response(['id' => $ticket, 'conversation_id' => $conversation]);
    }

    public function transition(Request $request, int $ticket): JsonResponse
    {
        $actor = (int) $request->user()->id;
        abort_unless(self::canHandle($actor), 403);
        $data = $request->validate([
            'action' => ['required', Rule::in(['request_information', 'resume', 'resolve'])],
            'client_request_id' => ['required', 'uuid'],
            'note' => ['required_unless:action,resume', 'nullable', 'string', 'max:5000'],
        ]);
        $note = $data['note'] ?? null;
        $reference = strtolower($data['client_request_id']);
        [$from, $target, $title] = match ($data['action']) {
            'request_information' => [['in_progress'], 'waiting_for_information', 'Petugas meminta informasi tambahan'],
            'resume' => [['waiting_for_information'], 'in_progress', 'Penanganan tiket dilanjutkan'],
            'resolve' => [['in_progress', 'waiting_for_information'], 'resolved', 'Tiket bantuan selesai'],
        };

        [$reporter, $status] = DB::transaction(function () use ($ticket, $actor, $from, $target, $title, $note, $data, $reference) {
            $row = DB::table('support_tickets')->where('id', $ticket)->lockForUpdate()->first();
            abort_unless($row, 404);
            abort_unless((int) $row->assignee_user_id === $actor, 403, 'Hanya penanggung jawab yang dapat mengubah status.');
            $previousRequest = DB::table('support_ticket_events')->where('ticket_id', $ticket)
                ->where('client_request_id', $reference)->first();
            if ($previousRequest) {
                abort_unless($previousRequest->handoff_action === null && (int) $previousRequest->actor_user_id === $actor
                    && $previousRequest->new_status === $target && $previousRequest->note === $note,
                    409, 'ID tindakan sudah digunakan untuk tindakan lain.');
                return [null, $row->status];
            }
            abort_unless(in_array($row->status, $from, true), 409, 'Status tiket sudah berubah.');

            $afterMessage = null;
            if ($target === 'waiting_for_information') {
                DB::table('conversations')->where('id', $row->conversation_id)->lockForUpdate()->first();
                $afterMessage = (int) DB::table('messages')->where('conversation_id', $row->conversation_id)
                    ->orderByDesc('id')->lockForUpdate()->value('id');
            }
            $now = now();
            $updated = DB::table('support_tickets')->where('id', $ticket)->where('assignee_user_id', $actor)
                ->where('status', $row->status)->update([
                    'status' => $target,
                    'information_after_message_id' => $afterMessage,
                    'updated_at' => $now,
                    'resolved_at' => $target === 'resolved' ? $now : null,
                    'transfer_requested_at' => $target === 'resolved' ? null : $row->transfer_requested_at,
                ]);
            abort_unless($updated, 409, 'Status tiket sudah berubah.');
            if ($target === 'resolved') {
                DB::table('conversations')->where('id', $row->conversation_id)
                    ->update(['status' => 'archived', 'archived_at' => $now]);
            }
            $event = $this->recordEvent($ticket, $actor, $row->status, $target, $note, $reference);
            $this->notify($row, $event, $data['action'], $title);

            return [(int) $row->reporter_user_id, $target];
        }, 3);
        $this->notifications->signal($reporter === null ? [] : [$reporter]);

        return $this->response(['id' => $ticket, 'status' => $status]);
    }

    public function handoff(Request $request, int $ticket): JsonResponse
    {
        $actor = (int) $request->user()->id;
        $data = $request->validate([
            'action' => ['required', Rule::in(['request_transfer', 'transfer', 'reopen'])],
            'client_request_id' => ['required', 'uuid'],
            'note' => ['required', 'string', 'max:5000'],
            'handoff_summary' => ['required', 'string', 'max:5000'],
            'assignee_user_id' => ['required_unless:action,request_transfer', 'prohibited_if:action,request_transfer', 'nullable', 'integer', 'min:1'],
        ]);
        $action = $data['action'];
        $reference = strtolower($data['client_request_id']);
        $requested = $action === 'request_transfer';
        $assignee = isset($data['assignee_user_id']) ? (int) $data['assignee_user_id'] : null;
        abort_unless($requested ? self::canHandle($actor) : self::isAdmin($actor), 403);

        [$status, $recipients] = DB::transaction(function () use ($ticket, $actor, $data, $action, $reference, $requested, $assignee) {
            $row = DB::table('support_tickets')->where('id', $ticket)->lockForUpdate()->first();
            abort_unless($row, 404);
            $previous = DB::table('support_ticket_events')->where('ticket_id', $ticket)
                ->where('client_request_id', $reference)->first();
            if ($previous) {
                abort_unless((int) $previous->actor_user_id === $actor && $previous->handoff_action === $action
                    && $previous->note === $data['note'] && $previous->handoff_summary === $data['handoff_summary']
                    && ($previous->new_assignee_user_id === null ? null : (int) $previous->new_assignee_user_id) === $assignee,
                    409, 'ID tindakan sudah digunakan untuk tindakan lain.');
                return [$row->status, []];
            }

            $reopening = $action === 'reopen';
            abort_unless($reopening ? $row->status === 'resolved' : in_array($row->status, ['in_progress', 'waiting_for_information'], true),
                409, 'Status tiket sudah berubah.');
            abort_unless($row->conversation_id, 409);
            if ($requested) {
                abort_unless((int) $row->assignee_user_id === $actor, 403);
                abort_if($row->transfer_requested_at !== null, 409, 'Pengalihan sudah diminta.');
            } else {
                abort_if($assignee === (int) $row->reporter_user_id
                    || (! $reopening && $assignee === (int) $row->assignee_user_id)
                    || ! self::canHandle($assignee)
                    || ! DB::table('users')->where('id', $assignee)->where('access_status', 'active')->exists(),
                    422, 'Pilih petugas lain dengan akses aktif.');
            }

            $now = now();
            $status = $reopening ? 'in_progress' : $row->status;
            $changes = ['updated_at' => $now, 'transfer_requested_at' => $requested ? $now : null];
            if (! $requested) {
                DB::table('conversations')->where('id', $row->conversation_id)->lockForUpdate()->first();
                if ($assignee !== (int) $row->assignee_user_id) {
                    DB::table('conversation_members')->where('conversation_id', $row->conversation_id)
                        ->where('user_id', $row->assignee_user_id)->update(['left_at' => $now]);
                    DB::table('conversation_members')->upsert([[
                        'conversation_id' => $row->conversation_id, 'user_id' => $assignee,
                        'joined_at' => $now, 'left_at' => null, 'is_archived' => false,
                    ]], ['conversation_id', 'user_id'], ['joined_at', 'left_at', 'is_archived']);
                }
                $changes['assignee_user_id'] = $assignee;
            }
            if ($reopening) {
                $changes += ['status' => $status, 'resolved_at' => null, 'reopened_at' => $now];
                DB::table('conversations')->where('id', $row->conversation_id)
                    ->update(['status' => 'active', 'archived_at' => null]);
            }
            DB::table('support_tickets')->where('id', $ticket)->update($changes);

            $event = DB::table('support_ticket_events')->insertGetId([
                'ticket_id' => $ticket, 'actor_user_id' => $actor, 'previous_status' => $row->status,
                'new_status' => $status, 'note' => $data['note'], 'created_at' => $now,
                'client_request_id' => $reference, 'handoff_action' => $action,
                'previous_assignee_user_id' => $row->assignee_user_id, 'new_assignee_user_id' => $assignee,
                'handoff_summary' => $data['handoff_summary'],
            ]);
            $recipients = $requested
                ? array_values(array_filter($this->notifications->reviewers($actor), self::isAdmin(...)))
                : array_values(array_diff([(int) $row->reporter_user_id, $assignee], [$actor]));
            $title = match ($action) {
                'request_transfer' => 'Pengalihan tiket diminta',
                'transfer' => 'Penanggung jawab tiket berubah',
                'reopen' => 'Tiket bantuan dibuka ulang',
            };
            $this->notifications->record('support', 'ticket.'.$action, (string) $event,
                'support_ticket', (string) $ticket, $title, $recipients);

            return [$status, $recipients];
        }, 3);
        $this->notifications->signal($recipients);

        return $this->response(['id' => $ticket, 'status' => $status]);
    }

    private function recordEvent(int $ticket, int $actor, ?string $previous, string $status, ?string $note = null, ?string $reference = null): int
    {
        return DB::table('support_ticket_events')->insertGetId([
            'ticket_id' => $ticket, 'actor_user_id' => $actor, 'previous_status' => $previous,
            'new_status' => $status, 'note' => $note, 'client_request_id' => $reference, 'created_at' => now(),
        ]);
    }

    private function notify(object $ticket, int $event, string $action, string $title): void
    {
        $this->notifications->record('support', 'ticket.'.$action, (string) $event, 'support_ticket',
            (string) $ticket->id, $title, [(int) $ticket->reporter_user_id]);
    }

    private function response(array|object $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)->header('Cache-Control', 'private, no-store');
    }
}
