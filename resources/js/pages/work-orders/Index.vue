<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import { Pencil, Plus, Trash2, Wrench } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import { useConfirm } from '@/composables/useConfirm';

interface SimpleItem {
    id: number;
    name: string;
}

interface WorkOrderItem {
    id: number;
    number: number;
    title: string;
    scheduled_date: string | null;
    priority: 'baixa' | 'normal' | 'alta' | 'urgente' | string;
    status: 'pendente' | 'em_progresso' | 'concluida' | 'cancelada' | string;
    client: SimpleItem | null;
    order: { id: number; number: number } | null;
    assignee: SimpleItem | null;
}

const props = defineProps<{
    workOrders: {
        data: WorkOrderItem[];
        current_page: number;
        last_page: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
    filters: { search?: string; status?: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Ordens de Trabalho', href: '/ordens-trabalho' },
];

const search = ref(props.filters.search || '');
const selectedStatus = ref(props.filters.status || '');

const applyFilters = () => {
    router.get(
        '/ordens-trabalho',
        {
            search: search.value || undefined,
            status: selectedStatus.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

watch(
    search,
    debounce(() => {
        applyFilters();
    }, 300)
);

const onStatusChange = () => {
    applyFilters();
};

const clearFilters = () => {
    search.value = '';
    selectedStatus.value = '';
    applyFilters();
};

const { confirmAction } = useConfirm();

const deleteWorkOrder = async (wo: WorkOrderItem) => {
    const confirmed = await confirmAction({
        title: `Apagar Ordem de Trabalho #${wo.number}`,
        description: `Tem a certeza que deseja apagar a ordem de trabalho #${wo.number}?`,
        confirmText: 'Apagar',
        variant: 'destructive',
    });

    if (confirmed) {
        router.delete(route('work-orders.destroy', { work_order: wo.id }), { preserveScroll: true });
    }
};

const formatDate = (dateString: string | null) => {
    if (!dateString) return '-';
    return new Intl.DateTimeFormat('pt-PT').format(new Date(dateString));
};

const statusLabel = (status: string): string => {
    const labels: Record<string, string> = {
        pendente: 'Pendente',
        em_progresso: 'Em Progresso',
        concluida: 'Concluída',
        cancelada: 'Cancelada',
    };
    return labels[status] ?? status;
};

const priorityLabel = (priority: string): string => {
    const labels: Record<string, string> = {
        baixa: 'Baixa',
        normal: 'Normal',
        alta: 'Alta',
        urgente: 'Urgente',
    };
    return labels[priority] ?? priority;
};

const isTerminal = (status: string): boolean => {
    return status === 'concluida' || status === 'cancelada';
};
</script>

<template>
    <Head title="Ordens de Trabalho" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between border-b pb-4">
                    <div class="flex items-center gap-2">
                        <Wrench class="h-5 w-5 text-primary" />
                        <CardTitle class="text-xl">Ordens de Trabalho</CardTitle>
                    </div>
                    <Link :href="route('work-orders.create')">
                        <Button class="gap-2">
                            <Plus class="h-4 w-4" /> Nova Ordem de Trabalho
                        </Button>
                    </Link>
                </CardHeader>
                <CardContent class="pt-6 flex flex-col gap-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end bg-muted/20 p-4 rounded-lg border">
                        <div class="grid gap-1.5">
                            <Label for="search">Pesquisa</Label>
                            <Input id="search" v-model="search" placeholder="Número, título ou cliente..." type="search" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="status_filter">Estado</Label>
                            <select
                                id="status_filter"
                                v-model="selectedStatus"
                                @change="onStatusChange"
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            >
                                <option value="">Todos os estados</option>
                                <option value="pendente">Pendente</option>
                                <option value="em_progresso">Em Progresso</option>
                                <option value="concluida">Concluída</option>
                                <option value="cancelada">Cancelada</option>
                            </select>
                        </div>

                        <div class="flex justify-start md:justify-end">
                            <Button v-if="search || selectedStatus" type="button" variant="outline" @click="clearFilters">
                                Limpar Filtros
                            </Button>
                        </div>
                    </div>

                    <div class="rounded-md border">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b bg-muted/50 text-left text-muted-foreground">
                                    <th class="p-4 font-medium">Número</th>
                                    <th class="p-4 font-medium">Título</th>
                                    <th class="p-4 font-medium">Cliente</th>
                                    <th class="p-4 font-medium">Encomenda</th>
                                    <th class="p-4 font-medium">Responsável</th>
                                    <th class="p-4 font-medium">Data Prevista</th>
                                    <th class="p-4 font-medium">Prioridade</th>
                                    <th class="p-4 font-medium">Estado</th>
                                    <th class="p-4 text-right font-medium">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="wo in workOrders.data" :key="wo.id" class="border-b last:border-0 hover:bg-muted/50">
                                    <td class="p-4 font-mono font-medium">#{{ wo.number }}</td>
                                    <td class="p-4 font-medium">{{ wo.title }}</td>
                                    <td class="p-4">{{ wo.client?.name || '-' }}</td>
                                    <td class="p-4">
                                        <span v-if="wo.order" class="inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10 dark:bg-blue-950 dark:text-blue-300">
                                            Enc. #{{ wo.order.number }}
                                        </span>
                                        <span v-else class="text-xs text-muted-foreground">-</span>
                                    </td>
                                    <td class="p-4 text-muted-foreground">{{ wo.assignee?.name || '-' }}</td>
                                    <td class="p-4 font-mono text-xs">{{ formatDate(wo.scheduled_date) }}</td>
                                    <td class="p-4">
                                        <span
                                            :class="[
                                                'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium',
                                                wo.priority === 'urgente'
                                                    ? 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300'
                                                    : wo.priority === 'alta'
                                                      ? 'bg-orange-100 text-orange-800 dark:bg-orange-950 dark:text-orange-300'
                                                      : 'bg-muted text-muted-foreground'
                                            ]"
                                        >
                                            {{ priorityLabel(wo.priority) }}
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <span
                                            :class="[
                                                'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                                wo.status === 'concluida'
                                                    ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300'
                                                    : wo.status === 'cancelada'
                                                      ? 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300'
                                                      : wo.status === 'em_progresso'
                                                        ? 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300'
                                                        : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
                                            ]"
                                        >
                                            {{ statusLabel(wo.status) }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-right flex items-center justify-end gap-1">
                                        <Link :href="route('work-orders.edit', { work_order: wo.id })">
                                            <Button variant="ghost" size="icon" :title="isTerminal(wo.status) ? 'Ver Detalhes' : 'Editar'">
                                                <Pencil class="h-4 w-4" />
                                            </Button>
                                        </Link>
                                        <Button
                                            v-if="!isTerminal(wo.status)"
                                            @click="deleteWorkOrder(wo)"
                                            variant="ghost"
                                            size="icon"
                                            class="text-destructive hover:bg-destructive/10"
                                            title="Apagar"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </td>
                                </tr>
                                <tr v-if="workOrders.data.length === 0">
                                    <td colspan="9" class="p-8 text-center text-muted-foreground">
                                        Nenhuma ordem de trabalho encontrada.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="workOrders.last_page > 1" class="mt-4 flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">Página {{ workOrders.current_page }} de {{ workOrders.last_page }}</p>
                        <div class="flex gap-1">
                            <template v-for="(link, key) in workOrders.links" :key="key">
                                <Link
                                    v-if="link.url"
                                    :href="link.url"
                                    class="inline-flex h-9 min-w-9 items-center justify-center rounded-md border px-3 text-sm transition-colors hover:bg-muted"
                                    :class="link.active ? 'bg-primary text-primary-foreground hover:bg-primary/90' : 'bg-background'"
                                >
                                    <span v-html="link.label"></span>
                                </Link>
                                <span v-else class="inline-flex h-9 min-w-9 items-center justify-center rounded-md border bg-muted/50 px-3 text-sm text-muted-foreground" v-html="link.label"></span>
                            </template>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>