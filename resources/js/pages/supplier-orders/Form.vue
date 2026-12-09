<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';

interface SupplierOrderItem {
    id: number;
    quantity: string | number;
    unit_price: string | number;
    vat_percentage: string | number;
    subtotal: string | number;
    total: string | number;
    article: {
        id: number;
        reference: string;
        name: string;
    } | null;
}

interface SupplierOrderData {
    id: number;
    number: number;
    status: string;
    order_date: string | null;
    total_net: string | number;
    total_vat: string | number;
    total_amount: string | number;
    notes: string | null;
    created_at: string;
    supplier: {
        id: number;
        name: string;
    } | null;
    client_order: {
        id: number;
        number: number;
    } | null;
    items: SupplierOrderItem[];
}

const props = defineProps<{
    supplierOrder: SupplierOrderData;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Encomendas - Fornecedores', href: '/encomendas-fornecedores' },
    { title: `Encomenda #${props.supplierOrder.number}`, href: '#' },
];

const formatCurrency = (val: string | number) => {
    return new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' }).format(Number(val));
};

const formatDate = (dateString: string | null) => {
    if (!dateString) return '-';
    return new Intl.DateTimeFormat('pt-PT').format(new Date(dateString));
};
</script>

<template>
    <Head :title="`Encomenda Fornecedor #${supplierOrder.number}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between pb-4">
                    <CardTitle class="text-xl">Encomenda a Fornecedor #{{ supplierOrder.number }}</CardTitle>
                    <div class="flex items-center gap-2">
                        <span v-if="supplierOrder.client_order" class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700 ring-1 ring-inset ring-blue-700/10 dark:bg-blue-950 dark:text-blue-300">
                            Origem: Enc. Cliente #{{ supplierOrder.client_order.number }}
                        </span>
                        <span
                            :class="[
                                'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                supplierOrder.status === 'fechado'
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-secondary text-secondary-foreground'
                            ]"
                        >
                            {{ supplierOrder.status === 'fechado' ? 'Fechado' : 'Rascunho' }}
                        </span>
                    </div>
                </CardHeader>
                <CardContent class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="grid gap-2">
                        <Label>Fornecedor</Label>
                        <Input :model-value="supplierOrder.supplier?.name || '-'" disabled class="bg-muted" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Data de Emissão</Label>
                        <Input :model-value="formatDate(supplierOrder.order_date || supplierOrder.created_at)" disabled class="bg-muted" />
                    </div>

                    <div v-if="supplierOrder.notes" class="grid gap-2 md:col-span-2">
                        <Label>Observações</Label>
                        <textarea
                            :value="supplierOrder.notes"
                            disabled
                            class="flex min-h-[70px] w-full rounded-md border border-input bg-muted px-3 py-2 text-sm text-muted-foreground"
                        />
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="border-b pb-4">
                    <CardTitle class="text-lg">Artigos Encomendados</CardTitle>
                </CardHeader>
                <CardContent class="pt-6">
                    <div class="rounded-md border">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b bg-muted/50 text-left text-muted-foreground">
                                    <th class="p-4 font-medium">Referência</th>
                                    <th class="p-4 font-medium">Artigo</th>
                                    <th class="p-4 text-center font-medium">Qtd</th>
                                    <th class="p-4 text-right font-medium">Preço Compra Unit.</th>
                                    <th class="p-4 text-center font-medium">IVA</th>
                                    <th class="p-4 text-right font-medium">Total Líquido</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in supplierOrder.items" :key="item.id" class="border-b last:border-0">
                                    <td class="p-4 font-mono font-medium">{{ item.article?.reference || '-' }}</td>
                                    <td class="p-4 font-medium">{{ item.article?.name || '-' }}</td>
                                    <td class="p-4 text-center">{{ Number(item.quantity) }}</td>
                                    <td class="p-4 text-right">{{ formatCurrency(item.unit_price) }}</td>
                                    <td class="p-4 text-center">{{ Number(item.vat_percentage) }}%</td>
                                    <td class="p-4 text-right font-medium">{{ formatCurrency(item.subtotal) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-6 flex flex-col items-end gap-1 border-t pt-4">
                        <div class="flex justify-between w-full md:w-64 text-sm text-muted-foreground">
                            <span>Total Sem IVA:</span>
                            <span class="font-medium text-foreground">{{ formatCurrency(supplierOrder.total_net) }}</span>
                        </div>
                        <div class="flex justify-between w-full md:w-64 text-sm text-muted-foreground">
                            <span>Total IVA:</span>
                            <span class="font-medium text-foreground">{{ formatCurrency(supplierOrder.total_vat) }}</span>
                        </div>
                        <div class="flex justify-between w-full md:w-64 text-base font-bold border-t pt-1">
                            <span>Valor Total:</span>
                            <span class="text-primary">{{ formatCurrency(supplierOrder.total_amount) }}</span>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <div class="flex justify-end">
                <Link :href="route('supplier-orders.index')">
                    <Button variant="outline" type="button">Voltar</Button>
                </Link>
            </div>
        </div>
    </AppLayout>
</template>