<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import { CheckCircle2, FileText, LoaderCircle, Pencil, Plus, Receipt, Trash2, Upload } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import { useConfirm } from '@/composables/useConfirm';

interface Supplier {
    id: number;
    name: string;
    email?: string | null;
}

interface SupplierOrderRef {
    id: number;
    number: number;
}

interface SupplierInvoice {
    id: number;
    number: string;
    invoice_date: string;
    due_date: string;
    supplier: Supplier | null;
    supplier_order: SupplierOrderRef | null;
    document_url: string | null;
    payment_proof_url: string | null;
    total_amount: string | number;
    status: 'pendente' | 'paga' | string;
}

const props = defineProps<{
    invoices: {
        data: SupplierInvoice[];
        current_page: number;
        last_page: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
    filters: { search?: string };
    canPay?: boolean;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Faturas Fornecedores', href: '/faturas-fornecedores' },
];

const search = ref(props.filters.search || '');

watch(
    search,
    debounce((value: string) => {
        router.get('/faturas-fornecedores', { search: value }, { preserveState: true, replace: true });
    }, 300)
);

const selectedInvoice = ref<SupplierInvoice | null>(null);
const isPayModalOpen = ref(false);

const payForm = useForm<{
    send_email: boolean;
    payment_proof: File | null;
}>({
    send_email: false,
    payment_proof: null,
});

const getPayError = (key: string): string | undefined => {
    return (payForm.errors as Record<string, string | undefined>)[key];
};

const openPayModal = (invoice: SupplierInvoice) => {
    selectedInvoice.value = invoice;
    payForm.reset();
    payForm.clearErrors();
    payForm.send_email = !!invoice.supplier?.email;
    isPayModalOpen.value = true;
};

const onPayProofChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    if (input.files && input.files[0]) {
        payForm.payment_proof = input.files[0];
    }
};

const submitPayment = () => {
    if (!selectedInvoice.value) return;

    payForm.post(route('supplier-invoices.pay', { supplier_invoice: selectedInvoice.value.id }), {
        forceFormData: true,
        onSuccess: () => {
            isPayModalOpen.value = false;
            selectedInvoice.value = null;
        },
    });
};

const { confirmAction } = useConfirm();

const deleteInvoice = async (invoice: SupplierInvoice) => {
    const confirmed = await confirmAction({
        title: `Apagar Fatura #${invoice.number}`,
        description: `Tem a certeza que deseja apagar a fatura n.º ${invoice.number}?`,
        confirmText: 'Apagar',
        variant: 'destructive',
    });

    if (confirmed) {
        router.delete(route('supplier-invoices.destroy', { supplier_invoice: invoice.id }), { preserveScroll: true });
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
    <Head title="Faturas Fornecedores" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between border-b pb-4">
                    <CardTitle class="text-xl">Faturas de Fornecedores</CardTitle>
                    <Link :href="route('supplier-invoices.create')">
                        <Button class="gap-2">
                            <Plus class="h-4 w-4" /> Nova Fatura
                        </Button>
                    </Link>
                </CardHeader>
                <CardContent class="pt-6">
                    <div class="mb-4 w-full md:w-1/3">
                        <Input v-model="search" placeholder="Pesquisar por número, fornecedor ou encomenda..." type="search" />
                    </div>

                    <div class="rounded-md border">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b bg-muted/50 text-left text-muted-foreground">
                                    <th class="p-4 font-medium">Data</th>
                                    <th class="p-4 font-medium">Número</th>
                                    <th class="p-4 font-medium">Fornecedor</th>
                                    <th class="p-4 font-medium">Encomenda</th>
                                    <th class="p-4 font-medium">Documento</th>
                                    <th class="p-4 font-medium">Valor Total</th>
                                    <th class="p-4 font-medium">Estado</th>
                                    <th class="p-4 text-right font-medium">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="invoice in invoices.data" :key="invoice.id" class="border-b last:border-0 hover:bg-muted/50">
                                    <td class="p-4">{{ formatDate(invoice.invoice_date) }}</td>
                                    <td class="p-4 font-mono font-medium">{{ invoice.number }}</td>
                                    <td class="p-4 font-medium">{{ invoice.supplier?.name || '-' }}</td>
                                    <td class="p-4">
                                        <span v-if="invoice.supplier_order" class="inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10 dark:bg-blue-950 dark:text-blue-300">
                                            Enc. #{{ invoice.supplier_order.number }}
                                        </span>
                                        <span v-else class="text-xs text-muted-foreground">-</span>
                                    </td>
                                    <td class="p-4">
                                        <a v-if="invoice.document_url" :href="invoice.document_url" target="_blank" class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline">
                                            <FileText class="h-3.5 w-3.5" /> Fatura
                                        </a>
                                        <span v-else class="text-xs text-muted-foreground">-</span>
                                    </td>
                                    <td class="p-4 font-medium">{{ formatCurrency(invoice.total_amount) }}</td>
                                    <td class="p-4">
                                        <span
                                            :class="[
                                                'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                                invoice.status === 'paga'
                                                    ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300'
                                                    : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
                                            ]"
                                        >
                                            {{ invoice.status === 'paga' ? 'Paga' : 'Pendente de Pagamento' }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-right flex items-center justify-end gap-1">
                                        <Button
                                            v-if="invoice.status === 'pendente' && canPay"
                                            @click="openPayModal(invoice)"
                                            variant="ghost"
                                            size="icon"
                                            class="text-green-600 hover:bg-green-50 dark:hover:bg-green-950"
                                            title="Marcar como Paga"
                                        >
                                            <CheckCircle2 class="h-4 w-4" />
                                        </Button>
                                        <Link :href="route('supplier-invoices.edit', { supplier_invoice: invoice.id })">
                                            <Button variant="ghost" size="icon" :title="invoice.status === 'paga' ? 'Ver Detalhes' : 'Editar'">
                                                <Pencil class="h-4 w-4" />
                                            </Button>
                                        </Link>
                                        <Button
                                            v-if="invoice.status === 'pendente'"
                                            @click="deleteInvoice(invoice)"
                                            variant="ghost"
                                            size="icon"
                                            class="text-destructive hover:bg-destructive/10"
                                            title="Apagar"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </td>
                                </tr>
                                <tr v-if="invoices.data.length === 0">
                                    <td colspan="8" class="p-8 text-center text-muted-foreground">
                                        <div class="flex flex-col items-center justify-center gap-2">
                                            <Receipt class="h-8 w-8 text-muted-foreground/50" />
                                            <span>Nenhuma fatura de fornecedor encontrada.</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="invoices.last_page > 1" class="mt-4 flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">Página {{ invoices.current_page }} de {{ invoices.last_page }}</p>
                        <div class="flex gap-1">
                            <template v-for="(link, key) in invoices.links" :key="key">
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

            <Dialog v-model:open="isPayModalOpen">
                <DialogContent class="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Pagamento — Fatura {{ selectedInvoice?.number }}</DialogTitle>
                        <DialogDescription>
                            Pretende enviar o comprovativo ao Fornecedor?
                        </DialogDescription>
                    </DialogHeader>

                    <form @submit.prevent="submitPayment" class="flex flex-col gap-4 py-2">
                        <InputError :message="getPayError('status')" />

                        <div class="grid gap-2 border rounded-lg p-3 bg-muted/20">
                            <div class="flex items-center justify-between">
                                <Label>Comprovativo de Pagamento</Label>
                                <a
                                    v-if="selectedInvoice?.payment_proof_url"
                                    :href="selectedInvoice.payment_proof_url"
                                    target="_blank"
                                    class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                                >
                                    <FileText class="h-3.5 w-3.5" /> Atual
                                </a>
                            </div>
                            <div class="flex items-center gap-2">
                                <label
                                    for="modal_payment_proof"
                                    class="inline-flex items-center justify-center rounded-md text-sm font-medium border border-input bg-background hover:bg-accent hover:text-accent-foreground h-9 px-3 cursor-pointer gap-2"
                                >
                                    <Upload class="h-4 w-4" />
                                    <span>Selecionar Ficheiro</span>
                                </label>
                                <input
                                    id="modal_payment_proof"
                                    type="file"
                                    accept=".pdf,image/*"
                                    class="hidden"
                                    @change="onPayProofChange"
                                />
                                <span v-if="payForm.payment_proof" class="text-xs text-muted-foreground truncate">
                                    {{ payForm.payment_proof.name }}
                                </span>
                            </div>
                            <InputError :message="payForm.errors.payment_proof" />
                        </div>

                        <div class="flex flex-col gap-2">
                            <div class="flex items-center space-x-2">
                                <Checkbox id="modal_send_email" v-model:checked="payForm.send_email" />
                                <Label for="modal_send_email" class="font-normal cursor-pointer">
                                    Enviar comprovativo por email ao fornecedor
                                </Label>
                            </div>
                            <p v-if="selectedInvoice?.supplier?.email" class="text-xs text-muted-foreground pl-6">
                                Destinatário: {{ selectedInvoice.supplier.email }}
                            </p>
                            <p v-else class="text-xs text-amber-600 dark:text-amber-400 pl-6">
                                Este fornecedor não possui email configurado.
                            </p>
                            <InputError :message="payForm.errors.send_email" />
                        </div>

                        <DialogFooter class="gap-2 sm:gap-0">
                            <Button type="button" variant="outline" @click="isPayModalOpen = false">
                                Cancelar
                            </Button>
                            <Button type="submit" :disabled="payForm.processing">
                                <LoaderCircle v-if="payForm.processing" class="mr-2 h-4 w-4 animate-spin" />
                                Confirmar Pagamento
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    </AppLayout>
</template>