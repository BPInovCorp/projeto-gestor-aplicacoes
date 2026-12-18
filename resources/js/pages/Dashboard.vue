<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { Building2, Calendar, FileText, LayoutGrid, Receipt, ShoppingBag, Truck, Wrench } from 'lucide-vue-next';

interface Stats {
    clients: number;
    suppliers: number;
    proposals: number;
    orders: number;
    pending_invoices: number;
    work_orders: number;
}

defineProps<{
    stats?: Stats;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Painel Principal', href: '/painel' },
];
</script>

<template>
    <Head title="Painel Principal" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-8 p-4 md:p-6">
            <div class="flex items-center gap-2">
                <LayoutGrid class="h-6 w-6 text-primary" />
                <h1 class="text-2xl font-bold tracking-tight">Centro de Comando</h1>
            </div>

            <div class="space-y-4">
                <h2 class="text-lg font-semibold tracking-tight text-muted-foreground uppercase text-xs">Operações Comerciais</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <Card class="hover:border-primary/50 transition-colors">
                        <CardHeader class="flex flex-row items-center justify-between pb-2">
                            <CardTitle class="text-sm font-medium text-muted-foreground">Clientes Registados</CardTitle>
                            <Building2 class="h-4 w-4 text-primary" />
                        </CardHeader>
                        <CardContent class="flex items-center justify-between">
                            <div class="text-3xl font-bold">{{ stats?.clients ?? 0 }}</div>
                            <Link :href="route('entities.index', { type: 'cliente' })">
                                <Button variant="outline" size="sm">Ver Clientes</Button>
                            </Link>
                        </CardContent>
                    </Card>

                    <Card class="hover:border-primary/50 transition-colors">
                        <CardHeader class="flex flex-row items-center justify-between pb-2">
                            <CardTitle class="text-sm font-medium text-muted-foreground">Fornecedores Registados</CardTitle>
                            <Truck class="h-4 w-4 text-primary" />
                        </CardHeader>
                        <CardContent class="flex items-center justify-between">
                            <div class="text-3xl font-bold">{{ stats?.suppliers ?? 0 }}</div>
                            <Link :href="route('entities.index', { type: 'fornecedor' })">
                                <Button variant="outline" size="sm">Ver Fornecedores</Button>
                            </Link>
                        </CardContent>
                    </Card>

                    <Card class="hover:border-primary/50 transition-colors">
                        <CardHeader class="flex flex-row items-center justify-between pb-2">
                            <CardTitle class="text-sm font-medium text-muted-foreground">Propostas Comerciais</CardTitle>
                            <FileText class="h-4 w-4 text-primary" />
                        </CardHeader>
                        <CardContent class="flex items-center justify-between">
                            <div class="text-3xl font-bold">{{ stats?.proposals ?? 0 }}</div>
                            <Link :href="route('proposals.index')">
                                <Button variant="outline" size="sm">Ver Propostas</Button>
                            </Link>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <div class="space-y-4">
                <h2 class="text-lg font-semibold tracking-tight text-muted-foreground uppercase text-xs">Operações Operacionais</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-4">
                    <Card class="hover:border-primary/50 transition-colors">
                        <CardHeader class="flex flex-row items-center justify-between pb-2">
                            <CardTitle class="text-sm font-medium text-muted-foreground">Encomendas de Clientes</CardTitle>
                            <ShoppingBag class="h-4 w-4 text-primary" />
                        </CardHeader>
                        <CardContent class="flex items-center justify-between">
                            <div class="text-3xl font-bold">{{ stats?.orders ?? 0 }}</div>
                            <Link :href="route('orders.index')">
                                <Button variant="outline" size="sm">Ver Encomendas</Button>
                            </Link>
                        </CardContent>
                    </Card>

                    <Card class="hover:border-primary/50 transition-colors">
                        <CardHeader class="flex flex-row items-center justify-between pb-2">
                            <CardTitle class="text-sm font-medium text-muted-foreground">Ordens de Trabalho Pendentes</CardTitle>
                            <Wrench class="h-4 w-4 text-primary" />
                        </CardHeader>
                        <CardContent class="flex items-center justify-between">
                            <div class="text-3xl font-bold">{{ stats?.work_orders ?? 0 }}</div>
                            <Link :href="route('work-orders.index')">
                                <Button variant="outline" size="sm">Ver Ordens</Button>
                            </Link>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <div class="space-y-4">
                <h2 class="text-lg font-semibold tracking-tight text-muted-foreground uppercase text-xs">Operações Financeiras</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-4">
                    <Card class="hover:border-primary/50 transition-colors">
                        <CardHeader class="flex flex-row items-center justify-between pb-2">
                            <CardTitle class="text-sm font-medium text-muted-foreground">Faturas de Fornecedores Pendentes</CardTitle>
                            <Receipt class="h-4 w-4 text-amber-500" />
                        </CardHeader>
                        <CardContent class="flex items-center justify-between">
                            <div class="text-3xl font-bold text-amber-600 dark:text-amber-400">{{ stats?.pending_invoices ?? 0 }}</div>
                            <Link :href="route('supplier-invoices.index')">
                                <Button variant="outline" size="sm">Ver Faturas</Button>
                            </Link>
                        </CardContent>
                    </Card>

                    <Card class="hover:border-primary/50 transition-colors">
                        <CardHeader class="flex flex-row items-center justify-between pb-2">
                            <CardTitle class="text-sm font-medium text-muted-foreground">Calendário de Atividades</CardTitle>
                            <Calendar class="h-4 w-4 text-primary" />
                        </CardHeader>
                        <CardContent class="flex items-center justify-between">
                            <div class="text-3xl font-bold">Agenda</div>
                            <Link :href="route('calendar.index')">
                                <Button variant="outline" size="sm">Ver Calendário</Button>
                            </Link>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>