<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import { Eye, Trash2, Truck } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import { useConfirm } from '@/composables/useConfirm';

interface Supplier {
    id: number;
    name: string;
}

interface ClientOrderRef {
    id: number;
    number: number;
}

interface SupplierOrder {
    id: number;
    number: number;
    supplier: Supplier | null;
    client_order: ClientOrderRef | null;
    order_date: string | null;
    status: 'rascunho' | 'fechado' | string;
    total_amount: string | number;
    created_at: string;
}

const props = defineProps<{
    supplierOrders: {
        data: SupplierOrder[];
        current_page: number;
        last_page: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
    filters: { search?: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Encomendas - Fornecedores', href: '/encomendas-fornecedores' },
];

const search = ref(props.filters.search || '');

watch(
    search,
    debounce((value: string) => {
        router.get('/encomendas-fornecedores', { search: value }, { preserveState: true, replace: true });
    }, 300)
);

const { confirmAction } = useConfirm();

const deleteOrder = async (order: SupplierOrder) => {
    const confirmed = await confirmAction({
        title: `Apagar Encomenda #${order.number}`,
        description: `Tem a certeza que deseja apagar a encomenda a fornecedor n.º ${order.number}?`,
        confirmText: 'Apagar',
        variant: 'destructive',
    });

    if (confirmed) {
        router.delete(route('supplier-orders.destroy', { supplier_order: order.id }), { preserveScroll: true });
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
    <Head title="Encomendas - Fornecedores" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between border-b pb-4">
                    <CardTitle class="text-xl">Encomendas a Fornecedores</CardTitle>
                </CardHeader>
                <CardContent class="pt-6">
                    <div class="mb-4 w-full md:w-1/3">
                        <Input v-model="search" placeholder="Pesquisar por número, fornecedor ou origem..." type="search" />
                    </div>

                    <div class="rounded-md border">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b bg-muted/50 text-left text-muted-foreground">
                                    <th class="p-4 font-medium">Data</th>
                                    <th class="p-4 font-medium">Número</th>
                                    <th class="p-4 font-medium">Fornecedor</th>
                                    <th class="p-4 font-medium">Origem</th>
                                    <th class="p-4 font-medium">Valor Total</th>
                                    <th class="p-4 font-medium">Estado</th>
                                    <th class="p-4 text-right font-medium">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="order in supplierOrders.data" :key="order.id" class="border-b last:border-0 hover:bg-muted/50">
                                    <td class="p-4">{{ formatDate(order.order_date || order.created_at) }}</td>
                                    <td class="p-4 font-mono font-medium">#{{ order.number }}</td>
                                    <td class="p-4 font-medium">{{ order.supplier?.name || '-' }}</td>
                                    <td class="p-4">
                                        <span v-if="order.client_order" class="inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10 dark:bg-blue-950 dark:text-blue-300">
                                            Enc. Cliente #{{ order.client_order.number }}
                                        </span>
                                        <span v-else class="text-xs text-muted-foreground">-</span>
                                    </td>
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
                                        <Link :href="route('supplier-orders.show', { supplier_order: order.id })">
                                            <Button variant="ghost" size="icon" title="Ver Detalhes">
                                                <Eye class="h-4 w-4" />
                                            </Button>
                                        </Link>
                                        <Button
                                            v-if="order.status === 'rascunho'"
                                            @click="deleteOrder(order)"
                                            variant="ghost"
                                            size="icon"
                                            class="text-destructive hover:bg-destructive/10"
                                            title="Apagar"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </td>
                                </tr>
                                <tr v-if="supplierOrders.data.length === 0">
                                    <td colspan="7" class="p-8 text-center text-muted-foreground">
                                        <div class="flex flex-col items-center justify-center gap-2">
                                            <Truck class="h-8 w-8 text-muted-foreground/50" />
                                            <span>Nenhuma encomenda a fornecedor encontrada.</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="supplierOrders.last_page > 1" class="mt-4 flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">Página {{ supplierOrders.current_page }} de {{ supplierOrders.last_page }}</p>
                        <div class="flex gap-1">
                            <template v-for="(link, key) in supplierOrders.links" :key="key">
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