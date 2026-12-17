<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle, Wrench } from 'lucide-vue-next';
import { computed, watch } from 'vue';

interface SimpleOption {
    id: number;
    name: string;
}

interface OrderOption {
    id: number;
    number: number;
    client_id: number;
}

interface UserOption {
    id: number;
    name: string;
    is_active?: boolean;
}

interface WorkOrderData {
    id: number;
    number: number;
    client_id: number;
    order_id: number | null;
    assigned_to: number | null;
    title: string;
    description: string | null;
    scheduled_date: string | null;
    completed_date: string | null;
    priority: string;
    status: string;
    notes: string | null;
}

interface Props {
    workOrder?: WorkOrderData;
    clients: SimpleOption[];
    orders: OrderOption[];
    users: UserOption[];
}

const props = defineProps<Props>();
const isEditing = !!props.workOrder;
const isLocked = computed(() => props.workOrder?.status === 'concluida' || props.workOrder?.status === 'cancelada');

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Ordens de Trabalho', href: '/ordens-trabalho' },
    { title: isEditing ? `Ordem #${props.workOrder?.number}` : 'Nova Ordem de Trabalho', href: '#' },
];

const form = useForm({
    client_id: props.workOrder?.client_id ?? ('' as number | ''),
    order_id: props.workOrder?.order_id ?? ('' as number | ''),
    assigned_to: props.workOrder?.assigned_to ?? ('' as number | ''),
    title: props.workOrder?.title ?? '',
    description: props.workOrder?.description ?? '',
    scheduled_date: props.workOrder?.scheduled_date ?? '',
    completed_date: props.workOrder?.completed_date ?? '',
    priority: props.workOrder?.priority ?? 'normal',
    status: props.workOrder?.status ?? 'pendente',
    notes: props.workOrder?.notes ?? '',
});

const filteredOrders = computed(() => {
    if (!form.client_id) return [];
    return props.orders.filter((o) => o.client_id === Number(form.client_id));
});

watch(
    () => form.client_id,
    () => {
        const orderBelongsToClient = filteredOrders.value.some((o) => o.id === Number(form.order_id));
        if (!orderBelongsToClient) {
            form.order_id = '';
        }
    }
);

const submit = () => {
    if (isLocked.value) return;

    form.transform((data) => ({
        ...data,
        order_id: data.order_id === '' ? null : data.order_id,
        assigned_to: data.assigned_to === '' ? null : data.assigned_to,
        scheduled_date: data.scheduled_date === '' ? null : data.scheduled_date,
        completed_date: data.completed_date === '' ? null : data.completed_date,
    }));

    if (isEditing && props.workOrder) {
        form.put(route('work-orders.update', { work_order: props.workOrder.id }));
    } else {
        form.post(route('work-orders.store'));
    }
};
</script>

<template>
    <Head :title="isEditing ? `Ordem #${workOrder?.number}` : 'Nova Ordem de Trabalho'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <Card class="max-w-4xl">
                <CardHeader class="flex flex-row items-center justify-between border-b pb-4">
                    <div class="flex items-center gap-2">
                        <Wrench class="h-5 w-5 text-primary" />
                        <CardTitle class="text-xl">
                            {{ isEditing ? `Ordem de Trabalho #${workOrder?.number}` : 'Nova Ordem de Trabalho' }}
                        </CardTitle>
                    </div>
                    <span
                        v-if="isEditing && workOrder"
                        :class="[
                            'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase',
                            workOrder.status === 'concluida'
                                ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300'
                                : workOrder.status === 'cancelada'
                                  ? 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300'
                                  : 'bg-secondary text-secondary-foreground'
                        ]"
                    >
                        {{ workOrder.status.replace('_', ' ') }}
                    </span>
                </CardHeader>
                <CardContent class="pt-6">
                    <form @submit.prevent="submit" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="grid gap-2 md:col-span-2">
                            <Label for="title">Título / Assunto</Label>
                            <Input id="title" v-model="form.title" :disabled="isLocked" required autofocus />
                            <InputError :message="form.errors.title" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="client_id">Cliente</Label>
                            <select
                                id="client_id"
                                v-model="form.client_id"
                                :disabled="isLocked"
                                required
                                class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <option value="" disabled>Selecione um cliente</option>
                                <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                            <InputError :message="form.errors.client_id" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="order_id">Encomenda de Cliente (Opcional)</Label>
                            <select
                                id="order_id"
                                v-model="form.order_id"
                                :disabled="isLocked || !form.client_id"
                                class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <option value="">Sem encomenda associada</option>
                                <option v-for="o in filteredOrders" :key="o.id" :value="o.id">
                                    Enc. #{{ o.number }}
                                </option>
                            </select>
                            <InputError :message="form.errors.order_id" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="assigned_to">Responsável / Técnico</Label>
                            <select
                                id="assigned_to"
                                v-model="form.assigned_to"
                                :disabled="isLocked"
                                class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <option value="">Por atribuir</option>
                                <option v-for="u in users" :key="u.id" :value="u.id">
                                    {{ u.name }}{{ u.is_active === false ? ' (Inativo)' : '' }}
                                </option>
                            </select>
                            <InputError :message="form.errors.assigned_to" />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="grid gap-2">
                                <Label for="priority">Prioridade</Label>
                                <select
                                    id="priority"
                                    v-model="form.priority"
                                    :disabled="isLocked"
                                    required
                                    class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <option value="baixa">Baixa</option>
                                    <option value="normal">Normal</option>
                                    <option value="alta">Alta</option>
                                    <option value="urgente">Urgente</option>
                                </select>
                                <InputError :message="form.errors.priority" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="status">Estado</Label>
                                <select
                                    id="status"
                                    v-model="form.status"
                                    :disabled="isLocked"
                                    required
                                    class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <option value="pendente">Pendente</option>
                                    <option value="em_progresso">Em Progresso</option>
                                    <option value="concluida">Concluída</option>
                                    <option value="cancelada">Cancelada</option>
                                </select>
                                <InputError :message="form.errors.status" />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="scheduled_date">Data Prevista</Label>
                            <Input id="scheduled_date" type="date" v-model="form.scheduled_date" :disabled="isLocked" />
                            <InputError :message="form.errors.scheduled_date" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="completed_date">Data de Conclusão</Label>
                            <Input id="completed_date" type="date" v-model="form.completed_date" :disabled="isLocked || form.status === 'cancelada'" />
                            <InputError :message="form.errors.completed_date" />
                        </div>

                        <div class="grid gap-2 md:col-span-2">
                            <Label for="description">Descrição do Serviço</Label>
                            <textarea
                                id="description"
                                v-model="form.description"
                                :disabled="isLocked"
                                class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            />
                            <InputError :message="form.errors.description" />
                        </div>

                        <div class="grid gap-2 md:col-span-2">
                            <Label for="notes">Observações</Label>
                            <textarea
                                id="notes"
                                v-model="form.notes"
                                :disabled="isLocked"
                                class="flex min-h-[70px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            />
                            <InputError :message="form.errors.notes" />
                        </div>

                        <div class="col-span-full flex justify-end gap-2 border-t pt-4">
                            <Link :href="route('work-orders.index')">
                                <Button variant="outline" type="button">Voltar</Button>
                            </Link>
                            <Button v-if="!isLocked" type="submit" :disabled="form.processing">
                                <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                                Guardar Ordem de Trabalho
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>