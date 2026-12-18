<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useConfirm } from '@/composables/useConfirm';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import { CheckCircle2, Download, FileText, Pencil, Plus, ShoppingCart, Trash2 } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface Client {
    id: number;
    name: string;
}

interface OrderInfo {
    id: number;
    number: number;
}

interface Proposal {
    id: number;
    number: number;
    client: Client | null;
    proposal_date: string | null;
    valid_until: string | null;
    status: 'rascunho' | 'fechado' | string;
    total_amount: string | number;
    created_at: string;
    order?: OrderInfo | null;
}

const props = defineProps<{
    proposals: {
        data: Proposal[];
        current_page: number;
        last_page: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
    filters: { search?: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Propostas', href: '/propostas' },
];

const search = ref(props.filters.search || '');

watch(
    search,
    debounce((value: string) => {
        router.get('/propostas', { search: value }, { preserveState: true, replace: true });
    }, 300)
);

const { confirmAction } = useConfirm();

const deleteProposal = async (proposal: Proposal) => {
    const confirmed = await confirmAction({
        title: `Apagar Proposta #${proposal.number}`,
        description: `Tem a certeza que deseja apagar a proposta n.º ${proposal.number}? Esta ação é irreversível.`,
        confirmText: 'Apagar',
        variant: 'destructive',
    });

    if (confirmed) {
        router.delete(route('proposals.destroy', { proposal: proposal.id }), { preserveScroll: true });
    }
};

const closeProposal = async (proposal: Proposal) => {
    const confirmed = await confirmAction({
        title: `Fechar Proposta #${proposal.number}`,
        description: `Tem a certeza que deseja fechar a proposta n.º ${proposal.number}? Esta ação fixa a data comercial e impede edições futuras.`,
        confirmText: 'Fechar Proposta',
    });

    if (confirmed) {
        router.post(route('proposals.close', { proposal: proposal.id }), {}, { preserveScroll: true });
    }
};

const convertProposal = async (proposal: Proposal) => {
    const confirmed = await confirmAction({
        title: `Converter Proposta #${proposal.number}`,
        description: `Pretende converter a proposta n.º ${proposal.number} numa nova Encomenda de Cliente?`,
        confirmText: 'Converter',
    });

    if (confirmed) {
        router.post(route('proposals.convert', { proposal: proposal.id }));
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
    <Head title="Propostas" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between border-b pb-4">
                    <CardTitle class="text-xl">Propostas</CardTitle>
                    <Link :href="route('proposals.create')">
                        <Button class="gap-2">
                            <Plus class="h-4 w-4" /> Nova Proposta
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
                                    <th class="p-4 font-medium">Validade</th>
                                    <th class="p-4 font-medium">Valor Total</th>
                                    <th class="p-4 font-medium">Estado</th>
                                    <th class="p-4 text-right font-medium">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="proposal in proposals.data" :key="proposal.id" class="border-b last:border-0 hover:bg-muted/50">
                                    <td class="p-4">{{ formatDate(proposal.proposal_date || proposal.created_at) }}</td>
                                    <td class="p-4 font-mono font-medium">#{{ proposal.number }}</td>
                                    <td class="p-4 font-medium">{{ proposal.client?.name || '-' }}</td>
                                    <td class="p-4 text-muted-foreground">{{ formatDate(proposal.valid_until) }}</td>
                                    <td class="p-4 font-medium">{{ formatCurrency(proposal.total_amount) }}</td>
                                    <td class="p-4">
                                        <span
                                            :class="[
                                                'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                                proposal.status === 'fechado'
                                                    ? 'bg-primary text-primary-foreground'
                                                    : 'bg-secondary text-secondary-foreground'
                                            ]"
                                        >
                                            {{ proposal.status === 'fechado' ? 'Fechado' : 'Rascunho' }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-right flex items-center justify-end gap-1">
                                        <span v-if="proposal.order" class="mr-2 inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10 dark:bg-blue-950 dark:text-blue-300">
                                            Enc. #{{ proposal.order.number }}
                                        </span>

                                        <a :href="route('proposals.pdf', { proposal: proposal.id })" target="_blank">
                                            <Button variant="ghost" size="icon" title="Descarregar PDF">
                                                <Download class="h-4 w-4" />
                                            </Button>
                                        </a>

                                        <template v-if="proposal.status === 'rascunho'">
                                            <Button @click="closeProposal(proposal)" variant="ghost" size="icon" class="text-green-600 hover:bg-green-50 dark:hover:bg-green-950" title="Fechar Proposta">
                                                <CheckCircle2 class="h-4 w-4" />
                                            </Button>
                                            <Link :href="route('proposals.edit', { proposal: proposal.id })">
                                                <Button variant="ghost" size="icon" title="Editar">
                                                    <Pencil class="h-4 w-4" />
                                                </Button>
                                            </Link>
                                            <Button @click="deleteProposal(proposal)" variant="ghost" size="icon" class="text-destructive hover:bg-destructive/10" title="Apagar">
                                                <Trash2 class="h-4 w-4" />
                                            </Button>
                                        </template>

                                        <template v-else-if="proposal.status === 'fechado' && !proposal.order">
                                            <Button @click="convertProposal(proposal)" variant="outline" size="sm" class="gap-1 ml-1 text-primary hover:bg-primary/10" title="Converter em Encomenda">
                                                <ShoppingCart class="h-3.5 w-3.5" />
                                                <span>Converter</span>
                                            </Button>
                                        </template>
                                    </td>
                                </tr>
                                <tr v-if="proposals.data.length === 0">
                                    <td colspan="7" class="p-8 text-center text-muted-foreground">
                                        <div class="flex flex-col items-center justify-center gap-2">
                                            <FileText class="h-8 w-8 text-muted-foreground/50" />
                                            <span>Nenhuma proposta encontrada.</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="proposals.last_page > 1" class="mt-4 flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">Página {{ proposals.current_page }} de {{ proposals.last_page }}</p>
                        <div class="flex gap-1">
                            <template v-for="(link, key) in proposals.links" :key="key">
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