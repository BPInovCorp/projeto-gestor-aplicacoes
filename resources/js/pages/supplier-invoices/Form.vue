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
import { Head, Link, useForm } from '@inertiajs/vue3';
import { CheckCircle2, FileText, LoaderCircle, Upload } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface SupplierOption {
    id: number;
    name: string;
}

interface SupplierOrderOption {
    id: number;
    number: number;
    supplier_id: number;
    total_amount: string | number;
}

interface SupplierInvoiceData {
    id: number;
    number: string;
    invoice_date: string;
    due_date: string;
    supplier_id: number;
    supplier?: {
        id: number;
        name: string;
        email?: string | null;
    } | null;
    supplier_order_id: number | null;
    total_amount: string | number;
    document_url: string | null;
    payment_proof_url: string | null;
    status: string;
}

interface Props {
    invoice?: SupplierInvoiceData;
    suppliers: SupplierOption[];
    supplierOrders: SupplierOrderOption[];
    canPay?: boolean;
}

const props = defineProps<Props>();
const isEditing = !!props.invoice;
const isPaid = computed(() => props.invoice?.status === 'paga');

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Faturas Fornecedores', href: '/faturas-fornecedores' },
    { title: isEditing ? `Fatura ${props.invoice?.number}` : 'Nova Fatura', href: '#' },
];

const form = useForm<{
    supplier_id: number | '';
    supplier_order_id: number | '';
    number: string;
    invoice_date: string;
    due_date: string;
    total_amount: string | number;
    document: File | null;
    payment_proof: File | null;
    _method?: string;
}>({
    supplier_id: props.invoice?.supplier_id ?? '',
    supplier_order_id: props.invoice?.supplier_order_id ?? '',
    number: props.invoice?.number ?? '',
    invoice_date: props.invoice?.invoice_date ?? new Date().toISOString().split('T')[0],
    due_date: props.invoice?.due_date ?? new Date().toISOString().split('T')[0],
    total_amount: props.invoice?.total_amount ?? '',
    document: null,
    payment_proof: null,
    _method: isEditing ? 'PUT' : undefined,
});

const filteredSupplierOrders = computed(() => {
    if (!form.supplier_id) return [];
    return props.supplierOrders.filter((o) => o.supplier_id === Number(form.supplier_id));
});

watch(
    () => form.supplier_id,
    () => {
        const orderBelongsToSupplier = filteredSupplierOrders.value.some(
            (o) => o.id === Number(form.supplier_order_id)
        );
        if (!orderBelongsToSupplier) {
            form.supplier_order_id = '';
        }
    }
);

const onOrderSelect = () => {
    if (!form.supplier_order_id) return;
    const order = filteredSupplierOrders.value.find((o) => o.id === Number(form.supplier_order_id));
    if (order && !form.total_amount) {
        form.total_amount = Number(order.total_amount);
    }
};

const onDocumentChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    if (input.files && input.files[0]) {
        form.document = input.files[0];
    }
};

const onPaymentProofChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    if (input.files && input.files[0]) {
        form.payment_proof = input.files[0];
    }
};

const statusSelect = ref(props.invoice?.status ?? 'pendente');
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

const openPayModal = () => {
    if (!props.invoice || isPaid.value || !props.canPay) return;
    payForm.reset();
    payForm.clearErrors();
    payForm.send_email = !!props.invoice.supplier?.email;
    isPayModalOpen.value = true;
};

const onStatusChange = () => {
    if (statusSelect.value === 'paga' && !isPaid.value) {
        statusSelect.value = 'pendente';
        openPayModal();
    }
};

const onPayModalProofChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    if (input.files && input.files[0]) {
        payForm.payment_proof = input.files[0];
    }
};

const submitPayment = () => {
    if (!props.invoice) return;

    payForm.post(route('supplier-invoices.pay', { supplier_invoice: props.invoice.id }), {
        forceFormData: true,
        onSuccess: () => {
            isPayModalOpen.value = false;
        },
    });
};

const submit = () => {
    if (isPaid.value) return;

    if (isEditing && props.invoice) {
        form.post(route('supplier-invoices.update', { supplier_invoice: props.invoice.id }), {
            forceFormData: true,
        });
    } else {
        form.post(route('supplier-invoices.store'), {
            forceFormData: true,
        });
    }
};
</script>

<template>
    <Head :title="isEditing ? `Fatura ${invoice?.number}` : 'Nova Fatura de Fornecedor'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <Card class="max-w-4xl">
                <CardHeader class="flex flex-row items-center justify-between pb-4">
                    <CardTitle class="text-xl">
                        {{ isEditing ? `Fatura de Fornecedor ${invoice?.number}` : 'Nova Fatura de Fornecedor' }}
                    </CardTitle>
                    <span
                        v-if="isEditing"
                        :class="[
                            'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                            isPaid
                                ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300'
                                : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
                        ]"
                    >
                        {{ isPaid ? 'Paga' : 'Pendente de Pagamento' }}
                    </span>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submit" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="grid gap-2">
                            <Label for="number">Número da Fatura</Label>
                            <Input id="number" v-model="form.number" :disabled="isPaid" required autofocus />
                            <InputError :message="form.errors.number" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="total_amount">Valor Total (€)</Label>
                            <Input id="total_amount" type="number" step="0.01" min="0" v-model="form.total_amount" :disabled="isPaid" required />
                            <InputError :message="form.errors.total_amount" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="supplier_id">Fornecedor</Label>
                            <select
                                id="supplier_id"
                                v-model="form.supplier_id"
                                :disabled="isPaid"
                                required
                                class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <option value="" disabled>Selecione um fornecedor</option>
                                <option v-for="s in suppliers" :key="s.id" :value="s.id">{{ s.name }}</option>
                            </select>
                            <InputError :message="form.errors.supplier_id" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="supplier_order_id">Encomenda Fornecedor (Opcional)</Label>
                            <select
                                id="supplier_order_id"
                                v-model="form.supplier_order_id"
                                @change="onOrderSelect"
                                :disabled="isPaid || !form.supplier_id"
                                class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <option value="">Sem encomenda associada</option>
                                <option v-for="o in filteredSupplierOrders" :key="o.id" :value="o.id">
                                    Enc. #{{ o.number }} ({{ Number(o.total_amount).toFixed(2) }} €)
                                </option>
                            </select>
                            <InputError :message="form.errors.supplier_order_id" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="invoice_date">Data da Fatura</Label>
                            <Input id="invoice_date" type="date" v-model="form.invoice_date" :disabled="isPaid" required />
                            <InputError :message="form.errors.invoice_date" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="due_date">Data de Vencimento</Label>
                            <Input id="due_date" type="date" v-model="form.due_date" :disabled="isPaid" required />
                            <InputError :message="form.errors.due_date" />
                        </div>

                        <div v-if="isEditing" class="grid gap-2 md:col-span-2">
                            <Label for="status">Estado</Label>
                            <select
                                id="status"
                                v-model="statusSelect"
                                @change="onStatusChange"
                                :disabled="isPaid || !canPay"
                                class="flex h-10 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <option value="pendente">Pendente de Pagamento</option>
                                <option value="paga">Paga</option>
                            </select>
                        </div>

                        <div class="grid gap-3 border rounded-lg p-4 bg-muted/20">
                            <div class="flex items-center justify-between">
                                <Label>Documento da Fatura</Label>
                                <a v-if="invoice?.document_url" :href="invoice.document_url" target="_blank" class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline">
                                    <FileText class="h-3.5 w-3.5" /> Ver Ficheiro Atual
                                </a>
                            </div>
                            <div class="flex items-center gap-2">
                                <label
                                    v-if="!isPaid"
                                    for="document"
                                    class="inline-flex items-center justify-center rounded-md text-sm font-medium ring-offset-background transition-colors border border-input bg-background hover:bg-accent hover:text-accent-foreground h-9 px-3 cursor-pointer gap-2"
                                >
                                    <Upload class="h-4 w-4" />
                                    <span>Anexar Documento</span>
                                </label>
                                <input id="document" type="file" accept=".pdf,image/*" class="hidden" @change="onDocumentChange" :disabled="isPaid" />
                                <span v-if="form.document" class="text-xs text-muted-foreground truncate">{{ form.document.name }}</span>
                            </div>
                            <p class="text-xs text-muted-foreground">PDF ou Imagem (máx. 5MB).</p>
                            <InputError :message="form.errors.document" />
                        </div>

                        <div class="grid gap-3 border rounded-lg p-4 bg-muted/20">
                            <div class="flex items-center justify-between">
                                <Label>Comprovativo de Pagamento</Label>
                                <a v-if="invoice?.payment_proof_url" :href="invoice.payment_proof_url" target="_blank" class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline">
                                    <FileText class="h-3.5 w-3.5" /> Ver Comprovativo Atual
                                </a>
                            </div>
                            <div class="flex items-center gap-2">
                                <label
                                    v-if="!isPaid"
                                    for="payment_proof"
                                    class="inline-flex items-center justify-center rounded-md text-sm font-medium ring-offset-background transition-colors border border-input bg-background hover:bg-accent hover:text-accent-foreground h-9 px-3 cursor-pointer gap-2"
                                >
                                    <Upload class="h-4 w-4" />
                                    <span>Anexar Comprovativo</span>
                                </label>
                                <input id="payment_proof" type="file" accept=".pdf,image/*" class="hidden" @change="onPaymentProofChange" :disabled="isPaid" />
                                <span v-if="form.payment_proof" class="text-xs text-muted-foreground truncate">{{ form.payment_proof.name }}</span>
                            </div>
                            <p class="text-xs text-muted-foreground">PDF ou Imagem (máx. 5MB).</p>
                            <InputError :message="form.errors.payment_proof" />
                        </div>

                        <div class="col-span-full flex flex-wrap items-center justify-between gap-2 border-t pt-4">
                            <div>
                                <Button
                                    v-if="isEditing && !isPaid && canPay"
                                    type="button"
                                    variant="outline"
                                    class="gap-2 text-green-600 border-green-600/30 hover:bg-green-50 dark:hover:bg-green-950"
                                    @click="openPayModal"
                                >
                                    <CheckCircle2 class="h-4 w-4" /> Marcar como Paga
                                </Button>
                            </div>
                            <div class="flex items-center gap-2">
                                <Link :href="route('supplier-invoices.index')">
                                    <Button variant="outline" type="button">Voltar</Button>
                                </Link>
                                <Button v-if="!isPaid" type="submit" :disabled="form.processing">
                                    <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                                    Guardar Fatura
                                </Button>
                            </div>
                        </div>
                    </form>
                </CardContent>
            </Card>

            <Dialog v-model:open="isPayModalOpen">
                <DialogContent class="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Pagamento — Fatura {{ invoice?.number }}</DialogTitle>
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
                                    v-if="invoice?.payment_proof_url"
                                    :href="invoice.payment_proof_url"
                                    target="_blank"
                                    class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                                >
                                    <FileText class="h-3.5 w-3.5" /> Atual
                                </a>
                            </div>
                            <div class="flex items-center gap-2">
                                <label
                                    for="form_modal_payment_proof"
                                    class="inline-flex items-center justify-center rounded-md text-sm font-medium border border-input bg-background hover:bg-accent hover:text-accent-foreground h-9 px-3 cursor-pointer gap-2"
                                >
                                    <Upload class="h-4 w-4" />
                                    <span>Selecionar Ficheiro</span>
                                </label>
                                <input
                                    id="form_modal_payment_proof"
                                    type="file"
                                    accept=".pdf,image/*"
                                    class="hidden"
                                    @change="onPayModalProofChange"
                                />
                                <span v-if="payForm.payment_proof" class="text-xs text-muted-foreground truncate">
                                    {{ payForm.payment_proof.name }}
                                </span>
                            </div>
                            <InputError :message="payForm.errors.payment_proof" />
                        </div>

                        <div class="flex flex-col gap-2">
                            <div class="flex items-center space-x-2">
                                <Checkbox id="form_modal_send_email" v-model:checked="payForm.send_email" />
                                <Label for="form_modal_send_email" class="font-normal cursor-pointer">
                                    Enviar comprovativo por email ao fornecedor
                                </Label>
                            </div>
                            <p v-if="invoice?.supplier?.email" class="text-xs text-muted-foreground pl-6">
                                Destinatário: {{ invoice.supplier.email }}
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