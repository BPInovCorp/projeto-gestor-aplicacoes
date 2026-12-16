<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import { ArrowDownRight, ArrowUpRight, BookOpen, LoaderCircle, Plus, Wallet } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface ClientItem {
    id: number;
    name: string;
}

interface OrderItem {
    id: number;
    number: number;
    client_id: number;
}

interface LedgerEntryItem {
    id: number;
    entry_date: string;
    type: 'debito' | 'credito' | string;
    amount: string | number;
    description: string;
    client: ClientItem | null;
    order: { id: number; number: number } | null;
}

interface SummaryData {
    total_debito: number;
    total_credito: number;
    saldo: number;
}

interface Props {
    entries: {
        data: LedgerEntryItem[];
        current_page: number;
        last_page: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
    clients: ClientItem[];
    clientOrders: OrderItem[];
    filters: {
        client_id?: string | number;
        type?: string;
        search?: string;
    };
    summary: SummaryData;
    canManage?: boolean;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Financeiro', href: '#' },
    { title: 'Conta Corrente Clientes', href: '/conta-corrente' },
];

const search = ref(props.filters.search || '');
const filterClientId = ref<string | number>(props.filters.client_id || '');
const filterType = ref<string>(props.filters.type || '');

const isModalOpen = ref(false);

const form = useForm({
    client_id: '' as number | '',
    order_id: '' as number | '',
    entry_date: new Date().toISOString().split('T')[0],
    type: 'debito' as 'debito' | 'credito',
    amount: '' as number | '',
    description: '',
});

const applyFilters = () => {
    router.get(
        route('client-ledger.index'),
        {
            client_id: filterClientId.value || undefined,
            type: filterType.value || undefined,
            search: search.value || undefined,
        },
        {
            preserveState: true,
            replace: true,
        }
    );
};

watch(
    search,
    debounce(() => {
        applyFilters();
    }, 300)
);

const onClientFilterChange = () => {
    applyFilters();
};

const onTypeFilterChange = () => {
    applyFilters();
};

const clearFilters = () => {
    search.value = '';
    filterClientId.value = '';
    filterType.value = '';
    applyFilters();
};

const openCreateModal = () => {
    form.reset();
    form.clearErrors();
    form.client_id = typeof filterClientId.value === 'number' ? filterClientId.value : '';
    form.entry_date = new Date().toISOString().split('T')[0];
    form.type = 'debito';
    form.amount = '';
    form.description = '';
    isModalOpen.value = true;
};

const formatCurrency = (val: string | number) => {
    return new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' }).format(Number(val));
};

const formatDate = (dateString: string) => {
    if (!dateString) return '-';
    return new Intl.DateTimeFormat('pt-PT').format(new Date(dateString));
};

const submit = () => {
    form.post(route('client-ledger.store'), {
        preserveScroll: true,
        onSuccess: () => {
            isModalOpen.value = false;
        },
    });
};
</script>

<template>
    <Head title="Conta Corrente Clientes" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Total a Débito</CardTitle>
                        <ArrowDownRight class="h-4 w-4 text-red-500" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-red-600 dark:text-red-400">
                            {{ formatCurrency(summary.total_debito) }}
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Total a Crédito</CardTitle>
                        <ArrowUpRight class="h-4 w-4 text-green-500" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-green-600 dark:text-green-400">
                            {{ formatCurrency(summary.total_credito) }}
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Saldo Corrente</CardTitle>
                        <Wallet class="h-4 w-4 text-primary" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold" :class="summary.saldo >= 0 ? 'text-foreground' : 'text-red-600'">
                            {{ formatCurrency(summary.saldo) }}
                        </div>
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader class="flex flex-row items-center justify-between border-b pb-4">
                    <div class="flex items-center gap-2">
                        <BookOpen class="h-5 w-5 text-primary" />
                        <CardTitle class="text-xl">Movimentos de Conta Corrente</CardTitle>
                    </div>
                    <Button v-if="canManage" @click="openCreateModal" class="gap-2">
                        <Plus class="h-4 w-4" /> Novo Movimento
                    </Button>
                </CardHeader>
                <CardContent class="pt-6 flex flex-col gap-6">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end bg-muted/20 p-4 rounded-lg border">
                        <div class="grid gap-1.5">
                            <Label for="filter_client">Filtrar por Cliente</Label>
                            <select
                                id="filter_client"
                                v-model="filterClientId"
                                @change="onClientFilterChange"
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            >
                                <option value="">Todos os clientes</option>
                                <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="filter_type">Tipo de Movimento</Label>
                            <select
                                id="filter_type"
                                v-model="filterType"
                                @change="onTypeFilterChange"
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            >
                                <option value="">Todos os tipos</option>
                                <option value="debito">Débito</option>
                                <option value="credito">Crédito</option>
                            </select>
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="search">Pesquisa</Label>
                            <Input
                                id="search"
                                v-model="search"
                                placeholder="Descrição ou encomenda..."
                                type="search"
                            />
                        </div>

                        <div class="flex justify-start md:justify-end">
                            <Button
                                v-if="filterClientId || filterType || search"
                                type="button"
                                variant="outline"
                                @click="clearFilters"
                            >
                                Limpar
                            </Button>
                        </div>
                    </div>

                    <div class="rounded-md border">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b bg-muted/50 text-left text-muted-foreground">
                                    <th class="p-4 font-medium">Data</th>
                                    <th class="p-4 font-medium">Cliente</th>
                                    <th class="p-4 font-medium">Tipo</th>
                                    <th class="p-4 font-medium">Descrição</th>
                                    <th class="p-4 font-medium">Encomenda</th>
                                    <th class="p-4 text-right font-medium">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="entry in entries.data" :key="entry.id" class="border-b last:border-0 hover:bg-muted/50">
                                    <td class="p-4 font-mono text-xs">{{ formatDate(entry.entry_date) }}</td>
                                    <td class="p-4 font-medium">{{ entry.client?.name || '-' }}</td>
                                    <td class="p-4">
                                        <span
                                            :class="[
                                                'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase',
                                                entry.type === 'debito'
                                                    ? 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300'
                                                    : 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300'
                                            ]"
                                        >
                                            {{ entry.type }}
                                        </span>
                                    </td>
                                    <td class="p-4">{{ entry.description }}</td>
                                    <td class="p-4">
                                        <span v-if="entry.order" class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10 dark:bg-blue-950 dark:text-blue-300">
                                            Enc. #{{ entry.order.number }}
                                        </span>
                                        <span v-else class="text-xs text-muted-foreground">-</span>
                                    </td>
                                    <td class="p-4 text-right font-bold" :class="entry.type === 'debito' ? 'text-red-600' : 'text-green-600'">
                                        {{ entry.type === 'debito' ? '+' : '-' }} {{ formatCurrency(entry.amount) }}
                                    </td>
                                </tr>
                                <tr v-if="entries.data.length === 0">
                                    <td colspan="6" class="p-8 text-center text-muted-foreground">
                                        Nenhum movimento encontrado.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="entries.last_page > 1" class="mt-4 flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">Página {{ entries.current_page }} de {{ entries.last_page }}</p>
                        <div class="flex gap-1">
                            <template v-for="(link, key) in entries.links" :key="key">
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

            <Dialog v-model:open="isModalOpen">
                <DialogContent class="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Registar Novo Movimento</DialogTitle>
                        <DialogDescription>
                            Insira os dados do movimento financeiro na conta corrente.
                        </DialogDescription>
                    </DialogHeader>

                    <form @submit.prevent="submit" class="flex flex-col gap-4 py-2">
                        <div class="grid gap-1.5">
                            <Label for="client_id">Cliente</Label>
                            <select
                                id="client_id"
                                v-model="form.client_id"
                                required
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            >
                                <option value="" disabled>Selecione um cliente</option>
                                <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                            <InputError :message="form.errors.client_id" />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="grid gap-1.5">
                                <Label for="entry_date">Data</Label>
                                <Input id="entry_date" type="date" v-model="form.entry_date" required />
                                <InputError :message="form.errors.entry_date" />
                            </div>

                            <div class="grid gap-1.5">
                                <Label for="type">Tipo</Label>
                                <select
                                    id="type"
                                    v-model="form.type"
                                    required
                                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 uppercase font-medium"
                                >
                                    <option value="debito">Débito</option>
                                    <option value="credito">Crédito</option>
                                </select>
                                <InputError :message="form.errors.type" />
                            </div>
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="amount">Valor (€)</Label>
                            <Input id="amount" type="number" step="0.01" min="0.01" v-model="form.amount" required />
                            <InputError :message="form.errors.amount" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="order_id">Encomenda Relacionada (Opcional)</Label>
                            <select
                                id="order_id"
                                v-model="form.order_id"
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            >
                                <option value="">Sem encomenda associada</option>
                                <option
                                    v-for="o in clientOrders.filter(o => !form.client_id || o.client_id === Number(form.client_id))"
                                    :key="o.id"
                                    :value="o.id"
                                >
                                    Enc. #{{ o.number }}
                                </option>
                            </select>
                            <InputError :message="form.errors.order_id" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="description">Descrição</Label>
                            <Input id="description" v-model="form.description" required placeholder="Ex.: Fatura, Recibo, Ajuste..." />
                            <InputError :message="form.errors.description" />
                        </div>

                        <div class="mt-4 flex justify-end gap-2 border-t pt-4">
                            <Button type="button" variant="outline" @click="isModalOpen = false">Cancelar</Button>
                            <Button type="submit" :disabled="form.processing">
                                <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                                Registar Movimento
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    </AppLayout>
</template>