<?php

namespace App\Http\Controllers;

use App\Http\Requests\CalendarEventRequest;
use App\Models\CalendarEvent;
use App\Models\CalendarEventAction;
use App\Models\CalendarEventType;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CalendarEventController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('calendario.ler');

        $currentUser = $request->user();
        assert($currentUser instanceof User);

        $filterUserId = $request->input('user_id');
        $filterEntityId = $request->input('entity_id');

        $query = CalendarEvent::query()
            ->with([
                'user:id,name',
                'entity:id,name',
                'type:id,name,color',
                'action:id,name',
                'sharedUsers:id,name',
                'knowledgeUsers:id,name',
            ]);

        if (!$currentUser->hasRole('administrador')) {
            $query->where(function ($q) use ($currentUser): void {
                $q->where('user_id', $currentUser->id)
                    ->orWhereHas('sharedUsers', fn ($sq) => $sq->where('users.id', $currentUser->id))
                    ->orWhereHas('knowledgeUsers', fn ($kq) => $kq->where('users.id', $currentUser->id));
            });
        }

        $query->when($filterUserId, function ($q, $userId): void {
            $q->where(function ($sub) use ($userId): void {
                $sub->where('user_id', $userId)
                    ->orWhereHas('sharedUsers', fn ($sq) => $sq->where('users.id', $userId))
                    ->orWhereHas('knowledgeUsers', fn ($kq) => $kq->where('users.id', $userId));
            });
        });

        $query->when($filterEntityId, fn ($q, $entityId) => $q->where('entity_id', $entityId));

        $events = $query->orderBy('event_date')->orderBy('start_time')->get()->map(function (CalendarEvent $event) use ($currentUser): array {
            return [
                'id' => $event->id,
                'user_id' => $event->user_id,
                'entity_id' => $event->entity_id,
                'calendar_event_type_id' => $event->calendar_event_type_id,
                'calendar_event_action_id' => $event->calendar_event_action_id,
                'event_date' => $event->event_date->format('Y-m-d'),
                'start_time' => $event->start_time,
                'duration_minutes' => $event->duration_minutes,
                'start_at' => $event->start_at,
                'end_at' => $event->end_at,
                'description' => $event->description,
                'status' => $event->status,
                'user' => $event->user,
                'entity' => $event->entity,
                'type' => $event->type,
                'action' => $event->action,
                'shared_user_ids' => $event->sharedUsers->pluck('id')->values()->all(),
                'knowledge_user_ids' => $event->knowledgeUsers->pluck('id')->values()->all(),
                'can_edit' => $event->canBeEditedBy($currentUser) && Gate::allows('calendario.atualizar'),
                'can_delete' => $event->canBeDeletedBy($currentUser) && Gate::allows('calendario.eliminar'),
            ];
        });

        return Inertia::render('calendar/Index', [
            'events' => $events,
            'filters' => $request->only('user_id', 'entity_id'),
            'users' => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'entities' => Entity::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'eventTypes' => CalendarEventType::where('is_active', true)->orderBy('name')->get(['id', 'name', 'color']),
            'eventActions' => CalendarEventAction::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'canCreate' => Gate::allows('calendario.criar'),
        ]);
    }

    public function store(CalendarEventRequest $request): RedirectResponse
    {
        Gate::authorize('calendario.criar');

        $currentUser = $request->user();
        assert($currentUser instanceof User);

        DB::transaction(function () use ($request, $currentUser): void {
            $dados = $request->safe()->except(['shared_user_ids', 'knowledge_user_ids']);
            $dados['user_id'] = $currentUser->id;

            $event = CalendarEvent::create($dados);

            $this->sincronizarParticipantes(
                $event,
                $request->validated('shared_user_ids') ?? [],
                $request->validated('knowledge_user_ids') ?? []
            );
        });

        return back();
    }

    public function update(CalendarEventRequest $request, CalendarEvent $calendarEvent): RedirectResponse
    {
        Gate::authorize('calendario.atualizar');

        $currentUser = $request->user();
        assert($currentUser instanceof User);

        if (!$calendarEvent->canBeEditedBy($currentUser)) {
            abort(403, 'Não tem permissão para editar esta atividade.');
        }

        DB::transaction(function () use ($request, $calendarEvent): void {
            $dados = $request->safe()->except(['shared_user_ids', 'knowledge_user_ids']);
            $calendarEvent->update($dados);

            $this->sincronizarParticipantes(
                $calendarEvent,
                $request->validated('shared_user_ids') ?? [],
                $request->validated('knowledge_user_ids') ?? []
            );
        });

        return back();
    }

    public function destroy(Request $request, CalendarEvent $calendarEvent): RedirectResponse
    {
        Gate::authorize('calendario.eliminar');

        $currentUser = $request->user();
        assert($currentUser instanceof User);

        if (!$calendarEvent->canBeDeletedBy($currentUser)) {
            abort(403, 'Apenas o responsável ou administrador podem eliminar esta atividade.');
        }

        $calendarEvent->delete();

        return back();
    }

    private function sincronizarParticipantes(CalendarEvent $event, array $sharedUserIds, array $knowledgeUserIds): void
    {
        DB::table('calendar_event_user')
            ->where('calendar_event_id', $event->id)
            ->delete();

        $registos = [];
        $agora = now();

        foreach (array_unique($sharedUserIds) as $userId) {
            if ((int) $userId !== $event->user_id) {
                $registos[] = [
                    'calendar_event_id' => $event->id,
                    'user_id' => (int) $userId,
                    'type' => 'partilha',
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ];
            }
        }

        foreach (array_unique($knowledgeUserIds) as $userId) {
            if ((int) $userId !== $event->user_id) {
                $registos[] = [
                    'calendar_event_id' => $event->id,
                    'user_id' => (int) $userId,
                    'type' => 'conhecimento',
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ];
            }
        }

        if (!empty($registos)) {
            DB::table('calendar_event_user')->insert($registos);
        }
    }
}