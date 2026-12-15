<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import { History } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface LogEntry {
    id: number;
    date: string;
    time: string;
    user: string;
    menu: string;
    action: string;
    device: string;
    ip: string;
}

interface Props {
    logs: {
        data: LogEntry[];
        current_page: number;
        last_page: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
    menus: string[];
    filters: {
        search?: string;
        menu?: string;
    };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Configurações', href: '#' },
    { title: 'Logs de Atividade', href: '/configuracoes/logs' },
];

const search = ref(props.filters.search || '');
const selectedMenu = ref(props.filters.menu || '');

const applyFilters = () => {
    router.get(
        route('settings.logs.index'),
        {
            search: search.value || undefined,
            menu: selectedMenu.value || undefined,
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

const onMenuChange = () => {
    applyFilters();
};

const clearFilters = () => {
    search.value = '';
    selectedMenu.value = '';
    applyFilters();
};
</script>

<template>
    <Head title="Logs de Atividade" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <Card>
                <CardHeader class="flex flex-row items-center gap-2 border-b pb-4">
                    <History class="h-5 w-5 text-primary" />
                    <CardTitle class="text-xl">Auditoria e Logs de Atividade</CardTitle>
                </CardHeader>
                <CardContent class="pt-6 flex flex-col gap-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end bg-muted/20 p-4 rounded-lg border">
                        <div class="grid gap-1.5">
                            <Label for="search">Pesquisa Global</Label>
                            <Input
                                id="search"
                                v-model="search"
                                placeholder="Pesquisar utilizador, ação, IP..."
                                type="search"
                            />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="menu_filter">Filtrar por Menu</Label>
                            <select
                                id="menu_filter"
                                v-model="selectedMenu"
                                @change="onMenuChange"
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            >
                                <option value="">Todos os menus</option>
                                <option v-for="m in menus" :key="m" :value="m">{{ m }}</option>
                            </select>
                        </div>

                        <div class="flex justify-start md:justify-end">
                            <Button
                                v-if="search || selectedMenu"
                                type="button"
                                variant="outline"
                                @click="clearFilters"
                            >
                                Limpar Filtros
                            </Button>
                        </div>
                    </div>

                    <div class="rounded-md border">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b bg-muted/50 text-left text-muted-foreground">
                                    <th class="p-4 font-medium">Data</th>
                                    <th class="p-4 font-medium">Hora</th>
                                    <th class="p-4 font-medium">Utilizador</th>
                                    <th class="p-4 font-medium">Menu</th>
                                    <th class="p-4 font-medium">Ação</th>
                                    <th class="p-4 font-medium">Dispositivo</th>
                                    <th class="p-4 font-medium">IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="log in logs.data" :key="log.id" class="border-b last:border-0 hover:bg-muted/50">
                                    <td class="p-4 font-mono text-xs">{{ log.date }}</td>
                                    <td class="p-4 font-mono text-xs">{{ log.time }}</td>
                                    <td class="p-4 font-medium">{{ log.user }}</td>
                                    <td class="p-4">
                                        <span class="inline-flex items-center rounded-md bg-muted px-2 py-1 text-xs font-medium ring-1 ring-inset ring-border">
                                            {{ log.menu }}
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <span
                                            :class="[
                                                'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold',
                                                log.action === 'Criar' || log.action === 'Login'
                                                    ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300'
                                                    : log.action === 'Eliminar'
                                                      ? 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300'
                                                      : 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300'
                                            ]"
                                        >
                                            {{ log.action }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-xs text-muted-foreground">{{ log.device }}</td>
                                    <td class="p-4 font-mono text-xs">{{ log.ip }}</td>
                                </tr>
                                <tr v-if="logs.data.length === 0">
                                    <td colspan="7" class="p-8 text-center text-muted-foreground">
                                        Nenhum registo de auditoria encontrado.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="logs.last_page > 1" class="mt-4 flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">Página {{ logs.current_page }} de {{ logs.last_page }}</p>
                        <div class="flex gap-1">
                            <template v-for="(link, key) in logs.links" :key="key">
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