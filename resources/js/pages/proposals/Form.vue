<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useConfirm } from '@/composables/useConfirm';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { CheckCircle2, Download, LoaderCircle, Plus, ShoppingCart, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface ClientOption {
    id: number;
    name: string;
}

interface SupplierOption {
    id: number;
    name: string;
}

interface ArticleOption {
    id: number;
    reference: string;
    name: string;
    price: string | number;
    vat_rate_id: number;
}

interface VatRateOption {
    id: number;
    name: string;
    value: string | number;
}

interface ProposalItemInput {
    id?: number;
    article_id: number | '';
    supplier_id: number | '';
    quantity: number;
    unit_price: number | '';
    cost_price: number | '';
    vat_rate_id: number | '';
}

interface ProposalData {
    id: number;
    number: number;
    client_id: number;
    valid_until: string | null;
    status: string;
    notes: string | null;
    order?: { id: number; number: number } | null;
    items: {
        id: number;
        article_id: number;
        supplier_id: number | null;
        quantity: string | number;
        unit_price: string | number;
        cost_price: string | number | null;
        vat_rate_id: number;
    }[];
}

interface Props {
    proposal?: ProposalData;
    clients: ClientOption[];
    suppliers: SupplierOption[];
    articles: ArticleOption[];
    vatRates: VatRateOption[];
}

const props = defineProps<Props>();
const isEditing = !!props.proposal;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Propostas', href: '/propostas' },
    { title: isEditing ? 'Editar Proposta' : 'Nova Proposta', href: '#' },
];

const defaultValidUntil = () => {
    const d = new Date();
    d.setDate(d.getDate() + 30);
    return d.toISOString().split('T')[0];
};

const initialItems: ProposalItemInput[] = props.proposal?.items?.length
    ? props.proposal.items.map((item) => ({
          id: item.id,
          article_id: item.article_id,
          supplier_id: item.supplier_id ?? '',
          quantity: Number(item.quantity),
          unit_price: Number(item.unit_price),
          cost_price: item.cost_price !== null && item.cost_price !== undefined ? Number(item.cost_price) : '',
          vat_rate_id: item.vat_rate_id,
      }))
    : [
          {
              article_id: '',
              supplier_id: '',
              quantity: 1,
              unit_price: '',
              cost_price: '',
              vat_rate_id: props.vatRates[0]?.id || '',
          },
      ];

const items = ref<ProposalItemInput[]>(initialItems);

const form = useForm({
    client_id: props.proposal?.client_id ?? '',
    valid_until: props.proposal?.valid_until ?? defaultValidUntil(),
    notes: props.proposal?.notes ?? '',
});

const getError = (key: string): string | undefined => {
    return (form.errors as Record<string, string | undefined>)[key];
};

const addItem = () => {
    items.value.push({
        article_id: '',
        supplier_id: '',
        quantity: 1,
        unit_price: '',
        cost_price: '',
        vat_rate_id: props.vatRates[0]?.id || '',
    });
};

const removeItem = (index: number) => {
    if (items.value.length > 1) {
        items.value.splice(index, 1);
    }
};

const onArticleSelect = (index: number) => {
    const item = items.value[index];
    const article = props.articles.find((a) => a.id === item.article_id);
    if (article) {
        item.unit_price = Number(article.price);
        item.vat_rate_id = article.vat_rate_id;
    }
};

const getItemSubtotal = (item: ProposalItemInput): number => {
    const q = Number(item.quantity) || 0;
    const p = Number(item.unit_price) || 0;
    return q * p;
};

const getItemTotal = (item: ProposalItemInput): number => {
    const subtotal = getItemSubtotal(item);
    const rate = props.vatRates.find((r) => r.id === item.vat_rate_id);
    const vatPct = rate ? Number(rate.value) : 0;
    return subtotal + (subtotal * (vatPct / 100));
};

const totalNet = computed((): number => {
    return items.value.reduce((acc, item) => acc + getItemSubtotal(item), 0);
});

const totalCost = computed((): number => {
    return items.value.reduce((acc, item) => {
        const q = Number(item.quantity) || 0;
        const c = Number(item.cost_price) || 0;
        return acc + (q * c);
    }, 0);
});

const totalVat = computed((): number => {
    return items.value.reduce((acc, item) => {
        const subtotal = getItemSubtotal(item);
        const rate = props.vatRates.find((r) => r.id === item.vat_rate_id);
        const vatPct = rate ? Number(rate.value) : 0;
        return acc + (subtotal * (vatPct / 100));
    }, 0);
});

const totalAmount = computed((): number => {
    return totalNet.value + totalVat.value;
});

const formatCurrency = (val: number) => {
    return new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' }).format(val);
};

const isClosed = computed(() => props.proposal?.status === 'fechado');

const { confirmAction } = useConfirm();

const closeProposal = async () => {
    if (!props.proposal) return;
    const confirmed = await confirmAction({
        title: `Fechar Proposta #${props.proposal.number}`,
        description: `Tem a certeza que deseja fechar a proposta n.º ${props.proposal.number}? Esta ação fixa a data comercial e impede edições futuras.`,
        confirmText: 'Fechar Proposta',
    });

    if (confirmed) {
        router.post(route('proposals.close', { proposal: props.proposal.id }));
    }
};

const convertProposal = async () => {
    if (!props.proposal) return;
    const confirmed = await confirmAction({
        title: `Converter Proposta #${props.proposal.number}`,
        description: `Pretende converter a proposta n.º ${props.proposal.number} numa nova Encomenda de Cliente?`,
        confirmText: 'Converter',
    });

    if (confirmed) {
        router.post(route('proposals.convert', { proposal: props.proposal.id }));
    }
};

const submit = () => {
    if (isClosed.value) return;

    form.transform((data) => ({
        ...data,
        items: items.value,
    }));

    if (isEditing && props.proposal) {
        form.put(route('proposals.update', { proposal: props.proposal.id }));
    } else {
        form.post(route('proposals.store'));
    }
};
</script>

<template>
    <Head :title="isEditing ? 'Editar Proposta' : 'Nova Proposta'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <form @submit.prevent="submit" class="flex flex-col gap-6">
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between pb-4">
                        <CardTitle class="text-xl">
                            {{ isEditing ? `Proposta #${props.proposal?.number}` : 'Nova Proposta' }}
                        </CardTitle>
                        <div v-if="isEditing && props.proposal" class="flex items-center gap-2">
                            <span v-if="props.proposal.order" class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700 ring-1 ring-inset ring-blue-700/10 dark:bg-blue-950 dark:text-blue-300">
                                Convertida (Enc. #{{ props.proposal.order.number }})
                            </span>
                            <span
                                :class="[
                                    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                    isClosed
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-secondary text-secondary-foreground'
                                ]"
                            >
                                {{ isClosed ? 'Fechado' : 'Rascunho' }}
                            </span>
                        </div>
                    </CardHeader>
                    <CardContent class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="grid gap-2">
                            <Label for="client_id">Cliente</Label>
                            <select
                                id="client_id"
                                v-model="form.client_id"
                                required
                                class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            >
                                <option value="" disabled>Selecione um cliente</option>
                                <option v-for="client in clients" :key="client.id" :value="client.id">
                                    {{ client.name }}
                                </option>
                            </select>
                            <InputError :message="form.errors.client_id" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="valid_until">Validade</Label>
                            <Input id="valid_until" type="date" v-model="form.valid_until" required />
                            <InputError :message="form.errors.valid_until" />
                        </div>

                        <div class="grid gap-2 md:col-span-2">
                            <Label for="notes">Observações</Label>
                            <textarea
                                id="notes"
                                v-model="form.notes"
                                class="flex min-h-[70px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            />
                            <InputError :message="form.errors.notes" />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex flex-row items-center justify-between border-b pb-4">
                        <CardTitle class="text-lg">Linhas da Proposta</CardTitle>
                        <Button v-if="!isClosed" type="button" variant="outline" size="sm" @click="addItem" class="gap-1">
                            <Plus class="h-4 w-4" /> Adicionar Linha
                        </Button>
                    </CardHeader>
                    <CardContent class="pt-6">
                        <InputError :message="getError('items')" class="mb-4" />

                        <div class="flex flex-col gap-4">
                            <div
                                v-for="(item, index) in items"
                                :key="index"
                                class="rounded-lg border p-4 bg-muted/10 grid grid-cols-1 md:grid-cols-12 gap-3 items-end"
                            >
                                <div class="md:col-span-3 grid gap-1">
                                    <Label class="text-xs">Artigo</Label>
                                    <select
                                        v-model="item.article_id"
                                        @change="onArticleSelect(index)"
                                        required
                                        class="flex h-9 w-full rounded-md border border-input bg-background px-2 py-1 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                    >
                                        <option value="" disabled>Selecione um artigo</option>
                                        <option v-for="a in articles" :key="a.id" :value="a.id">
                                            {{ a.reference }} - {{ a.name }}
                                        </option>
                                    </select>
                                    <InputError :message="getError(`items.${index}.article_id`)" />
                                </div>

                                <div class="md:col-span-2 grid gap-1">
                                    <Label class="text-xs">Fornecedor (Opcional)</Label>
                                    <select
                                        v-model="item.supplier_id"
                                        class="flex h-9 w-full rounded-md border border-input bg-background px-2 py-1 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                    >
                                        <option value="">Sem fornecedor</option>
                                        <option v-for="s in suppliers" :key="s.id" :value="s.id">{{ s.name }}</option>
                                    </select>
                                    <InputError :message="getError(`items.${index}.supplier_id`)" />
                                </div>

                                <div class="md:col-span-1 grid gap-1">
                                    <Label class="text-xs">Qtd</Label>
                                    <Input type="number" step="1" min="1" v-model="item.quantity" class="h-9" required />
                                    <InputError :message="getError(`items.${index}.quantity`)" />
                                </div>

                                <div class="md:col-span-2 grid gap-1">
                                    <Label class="text-xs">Preço Venda (€)</Label>
                                    <Input type="number" step="0.01" min="0" v-model="item.unit_price" class="h-9" required />
                                    <InputError :message="getError(`items.${index}.unit_price`)" />
                                </div>

                                <div class="md:col-span-1 grid gap-1">
                                    <Label class="text-xs">Custo (€)</Label>
                                    <Input type="number" step="0.01" min="0" v-model="item.cost_price" class="h-9" />
                                    <InputError :message="getError(`items.${index}.cost_price`)" />
                                </div>

                                <div class="md:col-span-1 grid gap-1">
                                    <Label class="text-xs">IVA</Label>
                                    <select
                                        v-model="item.vat_rate_id"
                                        required
                                        class="flex h-9 w-full rounded-md border border-input bg-background px-2 py-1 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                    >
                                        <option v-for="v in vatRates" :key="v.id" :value="v.id">
                                            {{ Number(v.value) }}%
                                        </option>
                                    </select>
                                    <InputError :message="getError(`items.${index}.vat_rate_id`)" />
                                </div>

                                <div class="md:col-span-1 grid gap-1 text-right">
                                    <span class="text-xs text-muted-foreground">Total</span>
                                    <span class="text-sm font-medium h-9 flex items-center justify-end">
                                        {{ formatCurrency(getItemTotal(item)) }}
                                    </span>
                                </div>

                                <div class="md:col-span-1 flex justify-end">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        @click="removeItem(index)"
                                        :disabled="items.length === 1"
                                        class="text-destructive hover:bg-destructive/10 h-9 w-9"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
                            </div>
                        </div>

                        <div class="mt-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4 border-t pt-4">
                            <div class="text-sm text-muted-foreground">
                                <span>Custo Total Estimado: </span>
                                <span class="font-medium text-foreground">{{ formatCurrency(totalCost) }}</span>
                            </div>
                            <div class="flex flex-col gap-1 text-right w-full md:w-auto">
                                <div class="flex justify-between md:justify-end gap-6 text-sm text-muted-foreground">
                                    <span>Total Sem IVA:</span>
                                    <span class="font-medium text-foreground">{{ formatCurrency(totalNet) }}</span>
                                </div>
                                <div class="flex justify-between md:justify-end gap-6 text-sm text-muted-foreground">
                                    <span>IVA:</span>
                                    <span class="font-medium text-foreground">{{ formatCurrency(totalVat) }}</span>
                                </div>
                                <div class="flex justify-between md:justify-end gap-6 text-base font-bold border-t pt-1">
                                    <span>Valor Total:</span>
                                    <span class="text-primary">{{ formatCurrency(totalAmount) }}</span>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t pt-4">
                    <div class="flex items-center gap-2">
                        <template v-if="isEditing && props.proposal">
                            <Button
                                v-if="!isClosed"
                                type="button"
                                variant="outline"
                                class="gap-2 text-green-600 border-green-600/30 hover:bg-green-50 dark:hover:bg-green-950"
                                @click="closeProposal"
                            >
                                <CheckCircle2 class="h-4 w-4" /> Fechar Proposta
                            </Button>
                            <Button
                                v-else-if="!props.proposal.order"
                                type="button"
                                class="gap-2 bg-primary text-primary-foreground"
                                @click="convertProposal"
                            >
                                <ShoppingCart class="h-4 w-4" /> Converter em Encomenda
                            </Button>
                        </template>
                    </div>

                    <div class="flex items-center gap-2">
                        <a v-if="isEditing && props.proposal" :href="route('proposals.pdf', { proposal: props.proposal.id })" target="_blank">
                            <Button variant="secondary" type="button" class="gap-2">
                                <Download class="h-4 w-4" /> Descarregar PDF
                            </Button>
                        </a>
                        <Link :href="route('proposals.index')">
                            <Button variant="outline" type="button">Voltar</Button>
                        </Link>
                        <Button v-if="!isClosed" type="submit" :disabled="form.processing">
                            <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                            Guardar Proposta
                        </Button>
                    </div>
                </div>
            </form>
        </div>
    </AppLayout>
</template>