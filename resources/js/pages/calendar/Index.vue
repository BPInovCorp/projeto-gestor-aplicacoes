<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { type CalendarOptions, type EventClickArg, type EventInput } from '@fullcalendar/core';
import ptLocale from '@fullcalendar/core/locales/pt';
import dayGridPlugin from '@fullcalendar/daygrid';
import interactionPlugin, { type DateClickArg } from '@fullcalendar/interaction';
import timeGridPlugin from '@fullcalendar/timegrid';
import FullCalendar from '@fullcalendar/vue3';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Calendar as CalendarIcon, LoaderCircle, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useConfirm } from '@/composables/useConfirm';

interface SimpleOption {
    id: number;
    name: string;
}

interface EventTypeOption {
    id: number;
    name: string;
    color: string;
}

interface CalendarEventData {
    id: number;
    user_id: number;
    entity_id: number | null;
    calendar_event_type_id: number;
    calendar_event_action_id: number;
    event_date: string;
    start_time: string;
    duration_minutes: number;
    start_at: string;
    end_at: string;
    description: string | null;
    status: string;
    user: SimpleOption | null;
    entity: SimpleOption | null;
    type: EventTypeOption | null;
    action: SimpleOption | null;
    shared_user_ids: number[];
    knowledge_user_ids: number[];
    can_edit: boolean;
    can_delete: boolean;
}

interface Props {
    events: CalendarEventData[];
    filters: {
        user_id?: string | number;
        entity_id?: string | number;
    };
    users: SimpleOption[];
    entities: SimpleOption[];
    eventTypes: EventTypeOption[];
    eventActions: SimpleOption[];
    canCreate: boolean;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Calendário', href: '/calendario' },
];

const filterUserId = ref<string | number>(props.filters.user_id ?? '');
const filterEntityId = ref<string | number>(props.filters.entity_id ?? '');

const applyFilters = () => {
    router.get(
        route('calendar.index'),
        {
            user_id: filterUserId.value || undefined,
            entity_id: filterEntityId.value || undefined,
        },
        {
            preserveState: true,
            replace: true,
        }
    );
};

const clearFilters = () => {
    filterUserId.value = '';
    filterEntityId.value = '';
    applyFilters();
};

const isModalOpen = ref(false);
const selectedEvent = ref<CalendarEventData | null>(null);
const sharedUserIds = ref<number[]>([]);
const knowledgeUserIds = ref<number[]>([]);

const isEditing = computed(() => !!selectedEvent.value);
const isReadOnly = computed(() => !!selectedEvent.value && !selectedEvent.value.can_edit);

const form = useForm({
    event_date: new Date().toISOString().split('T')[0],
    start_time: '09:00',
    duration_minutes: 60,
    entity_id: '' as number | '',
    calendar_event_type_id: '' as number | '',
    calendar_event_action_id: '' as number | '',
    description: '',
    status: 'pendente',
});

const getError = (key: string): string | undefined => {
    return (form.errors as Record<string, string | undefined>)[key];
};

const toggleUserInList = (list: number[], userId: number, checked: boolean) => {
    const index = list.indexOf(userId);
    if (checked && index === -1) {
        list.push(userId);
    } else if (!checked && index !== -1) {
        list.splice(index, 1);
    }
};

const openCreateModal = (dateStr?: string, timeStr?: string) => {
    if (!props.canCreate) return;

    selectedEvent.value = null;
    form.reset();
    form.clearErrors();
    form.event_date = dateStr || new Date().toISOString().split('T')[0];
    form.start_time = timeStr || '09:00';
    form.duration_minutes = 60;
    form.entity_id = '';
    form.calendar_event_type_id = props.eventTypes[0]?.id ?? '';
    form.calendar_event_action_id = props.eventActions[0]?.id ?? '';
    form.description = '';
    form.status = 'pendente';
    sharedUserIds.value = [];
    knowledgeUserIds.value = [];
    isModalOpen.value = true;
};

const openEditModal = (event: CalendarEventData) => {
    selectedEvent.value = event;
    form.clearErrors();
    form.event_date = event.event_date;
    form.start_time = event.start_time;
    form.duration_minutes = event.duration_minutes;
    form.entity_id = event.entity_id ?? '';
    form.calendar_event_type_id = event.calendar_event_type_id;
    form.calendar_event_action_id = event.calendar_event_action_id;
    form.description = event.description ?? '';
    form.status = event.status;
    sharedUserIds.value = [...event.shared_user_ids];
    knowledgeUserIds.value = [...event.knowledge_user_ids];
    isModalOpen.value = true;
};

const handleDateClick = (info: DateClickArg) => {
    const parts = info.dateStr.split('T');
    const datePart = parts[0];
    const timePart = parts[1] ? parts[1].substring(0, 5) : '09:00';
    openCreateModal(datePart, timePart);
};

const handleEventClick = (info: EventClickArg) => {
    const raw = info.event.extendedProps.raw as CalendarEventData | undefined;
    if (raw) {
        openEditModal(raw);
    }
};

const formattedEvents = computed<EventInput[]>(() =>
    props.events.map((ev) => ({
        id: String(ev.id),
        title: ev.entity ? `${ev.type?.name ?? 'Atividade'} - ${ev.entity.name}` : (ev.type?.name ?? 'Atividade'),
        start: ev.start_at,
        end: ev.end_at,
        backgroundColor: ev.type?.color || '#3b82f6',
        borderColor: ev.type?.color || '#3b82f6',
        extendedProps: {
            raw: ev,
        },
    }))
);

const calendarOptions = computed<CalendarOptions>(() => ({
    plugins: [dayGridPlugin, timeGridPlugin, interactionPlugin],
    initialView: 'dayGridMonth',
    locale: ptLocale,
    headerToolbar: {
        left: 'prev,next today',
        center: 'title',
        right: 'dayGridMonth,timeGridWeek,timeGridDay',
    },
    editable: false,
    selectable: true,
    events: formattedEvents.value,
    dateClick: handleDateClick,
    eventClick: handleEventClick,
    height: 'auto',
}));

const submit = () => {
    if (isReadOnly.value) return;

    form.transform((data) => ({
        ...data,
        entity_id: data.entity_id === '' ? null : data.entity_id,
        shared_user_ids: sharedUserIds.value,
        knowledge_user_ids: knowledgeUserIds.value,
    }));

    if (isEditing.value && selectedEvent.value) {
        form.put(route('calendar.update', { calendar_event: selectedEvent.value.id }), {
            preserveScroll: true,
            onSuccess: () => {
                isModalOpen.value = false;
            },
        });
    } else {
        form.post(route('calendar.store'), {
            preserveScroll: true,
            onSuccess: () => {
                isModalOpen.value = false;
            },
        });
    }
};

const { confirmAction } = useConfirm();

const deleteEvent = async () => {
    if (!selectedEvent.value || !selectedEvent.value.can_delete) return;

    const confirmed = await confirmAction({
        title: 'Eliminar Atividade',
        description: 'Tem a certeza que deseja eliminar esta atividade do calendário?',
        confirmText: 'Eliminar',
        variant: 'destructive',
    });

    if (confirmed) {
        router.delete(route('calendar.destroy', { calendar_event: selectedEvent.value.id }), {
            preserveScroll: true,
            onSuccess: () => {
                isModalOpen.value = false;
                selectedEvent.value = null;
            },
        });
    }
};
</script>

<template>
    <Head title="Calendário" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <Card>
                <CardHeader class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b pb-4">
                    <div class="flex items-center gap-2">
                        <CalendarIcon class="h-5 w-5 text-primary" />
                        <CardTitle class="text-xl">Calendário de Atividades</CardTitle>
                    </div>
                    <Button v-if="canCreate" @click="openCreateModal()" class="gap-2">
                        <Plus class="h-4 w-4" /> Nova Atividade
                    </Button>
                </CardHeader>
                <CardContent class="pt-6 flex flex-col gap-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end bg-muted/20 p-4 rounded-lg border">
                        <div class="grid gap-1.5">
                            <Label for="filter_user_id">Filtrar por Utilizador</Label>
                            <select
                                id="filter_user_id"
                                v-model="filterUserId"
                                @change="applyFilters"
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            >
                                <option value="">Todos os utilizadores</option>
                                <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
                            </select>
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="filter_entity_id">Filtrar por Entidade</Label>
                            <select
                                id="filter_entity_id"
                                v-model="filterEntityId"
                                @change="applyFilters"
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            >
                                <option value="">Todas as entidades</option>
                                <option v-for="e in entities" :key="e.id" :value="e.id">{{ e.name }}</option>
                            </select>
                        </div>

                        <div class="flex justify-start md:justify-end">
                            <Button
                                v-if="filterUserId || filterEntityId"
                                type="button"
                                variant="outline"
                                @click="clearFilters"
                            >
                                Limpar Filtros
                            </Button>
                        </div>
                    </div>

                    <div class="rounded-md border bg-background p-4">
                        <FullCalendar :options="calendarOptions" />
                    </div>
                </CardContent>
            </Card>

            <Dialog v-model:open="isModalOpen">
                <DialogContent class="sm:max-w-2xl max-h-[90vh] overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>
                            {{ isEditing ? (isReadOnly ? 'Detalhes da Atividade (Conhecimento)' : 'Editar Atividade') : 'Agendar Nova Atividade' }}
                        </DialogTitle>
                        <DialogDescription v-if="selectedEvent?.user">
                            Responsável: {{ selectedEvent.user.name }}
                        </DialogDescription>
                    </DialogHeader>

                    <form @submit.prevent="submit" class="grid grid-cols-1 md:grid-cols-2 gap-4 py-2">
                        <div class="grid gap-1.5">
                            <Label for="event_date">Data</Label>
                            <Input id="event_date" type="date" v-model="form.event_date" :disabled="isReadOnly" required />
                            <InputError :message="form.errors.event_date" />
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div class="grid gap-1.5">
                                <Label for="start_time">Hora</Label>
                                <Input id="start_time" type="time" v-model="form.start_time" :disabled="isReadOnly" required />
                                <InputError :message="form.errors.start_time" />
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="duration_minutes">Duração (min)</Label>
                                <Input id="duration_minutes" type="number" step="5" min="5" max="1440" v-model="form.duration_minutes" :disabled="isReadOnly" required />
                                <InputError :message="form.errors.duration_minutes" />
                            </div>
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="calendar_event_type_id">Tipo</Label>
                            <select
                                id="calendar_event_type_id"
                                v-model="form.calendar_event_type_id"
                                :disabled="isReadOnly"
                                required
                                class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <option value="" disabled>Selecione um tipo</option>
                                <option v-for="t in eventTypes" :key="t.id" :value="t.id">{{ t.name }}</option>
                            </select>
                            <InputError :message="form.errors.calendar_event_type_id" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="calendar_event_action_id">Ação</Label>
                            <select
                                id="calendar_event_action_id"
                                v-model="form.calendar_event_action_id"
                                :disabled="isReadOnly"
                                required
                                class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <option value="" disabled>Selecione uma ação</option>
                                <option v-for="a in eventActions" :key="a.id" :value="a.id">{{ a.name }}</option>
                            </select>
                            <InputError :message="form.errors.calendar_event_action_id" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="entity_id">Entidade</Label>
                            <select
                                id="entity_id"
                                v-model="form.entity_id"
                                :disabled="isReadOnly"
                                class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <option value="">Sem entidade associada</option>
                                <option v-for="e in entities" :key="e.id" :value="e.id">{{ e.name }}</option>
                            </select>
                            <InputError :message="form.errors.entity_id" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="status">Estado</Label>
                            <select
                                id="status"
                                v-model="form.status"
                                :disabled="isReadOnly"
                                required
                                class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <option value="pendente">Pendente</option>
                                <option value="concluido">Concluído</option>
                                <option value="cancelado">Cancelado</option>
                            </select>
                            <InputError :message="form.errors.status" />
                        </div>

                        <div class="grid gap-1.5 md:col-span-2">
                            <Label for="description">Descrição</Label>
                            <textarea
                                id="description"
                                v-model="form.description"
                                :disabled="isReadOnly"
                                class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            />
                            <InputError :message="form.errors.description" />
                        </div>

                        <div class="grid gap-2 border rounded-lg p-3 bg-muted/10">
                            <Label class="text-xs font-semibold uppercase text-muted-foreground">Partilha (Edição)</Label>
                            <div class="max-h-32 overflow-y-auto flex flex-col gap-2">
                                <div v-for="u in users" :key="`share_${u.id}`" class="flex items-center space-x-2">
                                    <Checkbox
                                        :id="`share_${u.id}`"
                                        :checked="sharedUserIds.includes(u.id)"
                                        :disabled="isReadOnly"
                                        @update:checked="(val: boolean) => toggleUserInList(sharedUserIds, u.id, val)"
                                    />
                                    <Label :for="`share_${u.id}`" class="font-normal text-sm cursor-pointer">{{ u.name }}</Label>
                                </div>
                            </div>
                            <InputError :message="getError('shared_user_ids')" />
                        </div>

                        <div class="grid gap-2 border rounded-lg p-3 bg-muted/10">
                            <Label class="text-xs font-semibold uppercase text-muted-foreground">Conhecimento (Consulta)</Label>
                            <div class="max-h-32 overflow-y-auto flex flex-col gap-2">
                                <div v-for="u in users" :key="`know_${u.id}`" class="flex items-center space-x-2">
                                    <Checkbox
                                        :id="`know_${u.id}`"
                                        :checked="knowledgeUserIds.includes(u.id)"
                                        :disabled="isReadOnly"
                                        @update:checked="(val: boolean) => toggleUserInList(knowledgeUserIds, u.id, val)"
                                    />
                                    <Label :for="`know_${u.id}`" class="font-normal text-sm cursor-pointer">{{ u.name }}</Label>
                                </div>
                            </div>
                            <InputError :message="getError('knowledge_user_ids')" />
                        </div>

                        <DialogFooter class="col-span-full flex flex-wrap items-center justify-between gap-2 border-t pt-4">
                            <div>
                                <Button
                                    v-if="isEditing && selectedEvent?.can_delete"
                                    type="button"
                                    variant="destructive"
                                    size="sm"
                                    class="gap-1"
                                    @click="deleteEvent"
                                >
                                    <Trash2 class="h-4 w-4" /> Eliminar
                                </Button>
                            </div>
                            <div class="flex items-center gap-2">
                                <Button type="button" variant="outline" @click="isModalOpen = false">
                                    {{ isReadOnly ? 'Fechar' : 'Cancelar' }}
                                </Button>
                                <Button v-if="!isReadOnly" type="submit" :disabled="form.processing">
                                    <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                                    Guardar Atividade
                                </Button>
                            </div>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    </AppLayout>
</template>