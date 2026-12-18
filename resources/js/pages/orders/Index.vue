<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useConfirm } from '@/composables/useConfirm';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import { CheckCircle2, Download, Pencil, Plus, ShoppingBag, Trash2, Truck } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface Client {
    id: number;
    name: string;
}

interface ProposalRef {
    id: number;
    number: number;
}

interface Order {
    id: number;
    number: number;
    client: Client | null;
    proposal: ProposalRef | null;
    order_date: string | null;
    valid_until: string | null;
    status: 'rascunho' | 'fechado' | string;
    total_amount: string | number;
    created_at: string;
    supplier_orders_count?: number;
}

const props = defineProps<{
    orders: {
        data: Order[];
        current_page: number;
        last_page: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
    filters: { search?: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Encomendas - Clientes', href: '/encomendas-clientes' },
];

const search = ref(props.filters.search || '');

watch(
    search,
    debounce((value: string) => {
        router.get('/encomendas-clientes', { search: value }, { preserveState: true, replace: true });
    }, 300)
);

const { confirmAction } = useConfirm();

const deleteOrder = async (order: Order) => {
    const confirmed = await confirmAction({
        title: `Apagar Encomenda #${order.number}`,
        description: `Tem a certeza que deseja apagar a encomenda n.º ${order.number}? Esta ação é irreversível.`,
        confirmText: 'Apagar',
        variant: 'destructive',
    });

    if (confirmed) {
        router.delete(route('orders.destroy', { order: order.id }), { preserveScroll: true });
    }
};

const closeOrder = async (order: Order) => {
    const confirmed = await confirmAction({
        title: `Fechar Encomenda #${order.number}`,
        description: `Tem a certeza que deseja fechar a encomenda n.º ${order.number}? Esta ação fixa a data comercial e impede edições futuras.`,
        confirmText: 'Fechar Encomenda',
    });

    if (confirmed) {
        router.post(route('orders.close', { order: order.id }), {}, { preserveScroll: true });
    }
};

const convertToSuppliers = async (order: Order) => {
    const confirmed = await confirmAction({
        title: `Converter para Fornecedores — Encomenda #${order.number}`,
        description: `Pretende agrupar os artigos e gerar as encomendas a fornecedores a partir da encomenda n.º ${order.number}?`,
        confirmText: 'Gerar Encomendas',
    });

    if (confirmed) {
        router.post(route('orders.convert-suppliers', { order: order.id }));
    }
};

const formatCurrency = (value: string | number) => {
    return new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' }).format(Number(value));
};

const formatDate = (dateString: string | null) => {
    if (!dateString) return '-';
    return new Intl.DateTimeFormat('pt-PT').format(new Date(dateString));
};
</script>

<template>
    <Head title="Encomendas - Clientes" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between border-b pb-4">
                    <CardTitle class="text-xl">Encomendas de Clientes</CardTitle>
                    <Link :href="route('orders.create')">
                        <Button class="gap-2">
                            <Plus class="h-4 w-4" /> Nova Encomenda
                        </Button>
                    </Link>
                </CardHeader>
                <CardContent class="pt-6">
                    <div class="mb-4 w-full md:w-1/3">
                        <Input v-model="search" placeholder="Pesquisar por número ou cliente..." type="search" />
                    </div>

                    <div class="rounded-md border">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b bg-muted/50 text-left text-muted-foreground">
                                    <th class="p-4 font-medium">Data</th>
                                    <th class="p-4 font-medium">Número</th>
                                    <th class="p-4 font-medium">Cliente</th>
                                    <th class="p-4 font-medium">Origem</th>
                                    <th class="p-4 font-medium">Validade</th>
                                    <th class="p-4 font-medium">Valor Total</th>
                                    <th class="p-4 font-medium">Estado</th>
                                    <th class="p-4 text-right font-medium">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="order in orders.data" :key="order.id" class="border-b last:border-0 hover:bg-muted/50">
                                    <td class="p-4">{{ formatDate(order.order_date || order.created_at) }}</td>
                                    <td class="p-4 font-mono font-medium">#{{ order.number }}</td>
                                    <td class="p-4 font-medium">{{ order.client?.name || '-' }}</td>
                                    <td class="p-4">
                                        <span v-if="order.proposal" class="inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10 dark:bg-blue-950 dark:text-blue-300">
                                            Prop. #{{ order.proposal.number }}
                                        </span>
                                        <span v-else class="text-xs text-muted-foreground">Direta</span>
                                    </td>
                                    <td class="p-4 text-muted-foreground">{{ formatDate(order.valid_until) }}</td>
                                    <td class="p-4 font-medium">{{ formatCurrency(order.total_amount) }}</td>
                                    <td class="p-4">
                                        <span
                                            :class="[
                                                'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                                order.status === 'fechado'
                                                    ? 'bg-primary text-primary-foreground'
                                                    : 'bg-secondary text-secondary-foreground'
                                            ]"
                                        >
                                            {{ order.status === 'fechado' ? 'Fechado' : 'Rascunho' }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-right flex items-center justify-end gap-1">
                                        <a :href="route('orders.pdf', { order: order.id })" target="_blank">
                                            <Button variant="ghost" size="icon" title="Descarregar PDF">
                                                <Download class="h-4 w-4" />
                                            </Button>
                                        </a>

                                        <template v-if="order.status === 'rascunho'">
                                            <Button @click="closeOrder(order)" variant="ghost" size="icon" class="text-green-600 hover:bg-green-50 dark:hover:bg-green-950" title="Fechar Encomenda">
                                                <CheckCircle2 class="h-4 w-4" />
                                            </Button>
                                            <Link :href="route('orders.edit', { order: order.id })">
                                                <Button variant="ghost" size="icon" title="Editar">
                                                    <Pencil class="h-4 w-4" />
                                                </Button>
                                            </Link>
                                            <Button @click="deleteOrder(order)" variant="ghost" size="icon" class="text-destructive hover:bg-destructive/10" title="Apagar">
                                                <Trash2 class="h-4 w-4" />
                                            </Button>
                                        </template>
                                        <template v-else>
                                            <span
                                                v-if="order.supplier_orders_count && order.supplier_orders_count > 0"
                                                class="mr-1 inline-flex items-center rounded-full bg-green-50 px-2 py-0.5 text-xs font-medium text-green-700 ring-1 ring-inset ring-green-700/10 dark:bg-green-950 dark:text-green-300"
                                            >
                                                Forn. ({{ order.supplier_orders_count }})
                                            </span>
                                            <Button
                                                v-else
                                                @click="convertToSuppliers(order)"
                                                variant="outline"
                                                size="sm"
                                                class="gap-1 mr-1 text-primary hover:bg-primary/10"
                                                title="Converter para Encomendas de Fornecedores"
                                            >
                                                <Truck class="h-3.5 w-3.5" />
                                                <span>Fornecedores</span>
                                            </Button>
                                            <Link :href="route('orders.edit', { order: order.id })">
                                                <Button variant="ghost" size="icon" title="Ver Detalhes">
                                                    <Pencil class="h-4 w-4" />
                                                </Button>
                                            </Link>
                                        </template>
                                    </td>
                                </tr>
                                <tr v-if="orders.data.length === 0">
                                    <td colspan="8" class="p-8 text-center text-muted-foreground">
                                        <div class="flex flex-col items-center justify-center gap-2">
                                            <ShoppingBag class="h-8 w-8 text-muted-foreground/50" />
                                            <span>Nenhuma encomenda encontrada.</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="orders.last_page > 1" class="mt-4 flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">Página {{ orders.current_page }} de {{ orders.last_page }}</p>
                        <div class="flex gap-1">
                            <template v-for="(link, key) in orders.links" :key="key">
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