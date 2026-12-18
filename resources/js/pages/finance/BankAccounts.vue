<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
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
import { Landmark, LoaderCircle, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import { useConfirm } from '@/composables/useConfirm';

interface BankAccountItem {
    id: number;
    name: string;
    iban: string;
    bic: string | null;
    balance: string | number;
    is_active: boolean;
}

const props = defineProps<{
    accounts: {
        data: BankAccountItem[];
        current_page: number;
        last_page: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
    filters: { search?: string };
    canManage?: boolean;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Financeiro', href: '#' },
    { title: 'Contas Bancárias', href: '/contas-bancarias' },
];

const search = ref(props.filters.search || '');
const isModalOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    iban: '',
    bic: '',
    balance: 0 as number | string,
    is_active: true as boolean,
});

watch(
    search,
    debounce((value: string) => {
        router.get('/contas-bancarias', { search: value }, { preserveState: true, replace: true });
    }, 300)
);

const openCreateModal = () => {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    form.balance = 0;
    form.is_active = true;
    isModalOpen.value = true;
};

const openEditModal = (account: BankAccountItem) => {
    editingId.value = account.id;
    form.name = account.name;
    form.iban = account.iban;
    form.bic = account.bic ?? '';
    form.balance = account.balance;
    form.is_active = Boolean(account.is_active);
    form.clearErrors();
    isModalOpen.value = true;
};

const { confirmAction } = useConfirm();

const deleteAccount = async (account: BankAccountItem) => {
    const confirmed = await confirmAction({
        title: 'Apagar Conta Bancária',
        description: `Tem a certeza que deseja eliminar a conta bancária "${account.name}"?`,
        confirmText: 'Apagar',
        variant: 'destructive',
    });

    if (confirmed) {
        router.delete(route('bank-accounts.destroy', { bank_account: account.id }), { preserveScroll: true });
    }
};

const formatCurrency = (val: string | number) => {
    return new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' }).format(Number(val));
};

const submit = () => {
    if (editingId.value) {
        form.put(route('bank-accounts.update', { bank_account: editingId.value }), {
            preserveScroll: true,
            onSuccess: () => {
                isModalOpen.value = false;
            },
        });
    } else {
        form.post(route('bank-accounts.store'), {
            preserveScroll: true,
            onSuccess: () => {
                isModalOpen.value = false;
            },
        });
    }
};
</script>

<template>
    <Head title="Contas Bancárias" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between border-b pb-4">
                    <div class="flex items-center gap-2">
                        <Landmark class="h-5 w-5 text-primary" />
                        <CardTitle class="text-xl">Contas Bancárias</CardTitle>
                    </div>
                    <Button v-if="canManage" @click="openCreateModal" class="gap-2">
                        <Plus class="h-4 w-4" /> Nova Conta
                    </Button>
                </CardHeader>
                <CardContent class="pt-6">
                    <div class="mb-4 w-full md:w-1/3">
                        <Input v-model="search" placeholder="Pesquisar por nome ou BIC..." type="search" />
                    </div>

                    <div class="rounded-md border">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b bg-muted/50 text-left text-muted-foreground">
                                    <th class="p-4 font-medium">Nome / Banco</th>
                                    <th class="p-4 font-medium">IBAN</th>
                                    <th class="p-4 font-medium">BIC / SWIFT</th>
                                    <th class="p-4 font-medium">Saldo Inicial</th>
                                    <th class="p-4 font-medium">Estado</th>
                                    <th v-if="canManage" class="p-4 text-right font-medium">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="account in accounts.data" :key="account.id" class="border-b last:border-0 hover:bg-muted/50">
                                    <td class="p-4 font-medium">{{ account.name }}</td>
                                    <td class="p-4 font-mono text-xs">{{ account.iban }}</td>
                                    <td class="p-4 font-mono text-xs">{{ account.bic || '-' }}</td>
                                    <td class="p-4 font-medium">{{ formatCurrency(account.balance) }}</td>
                                    <td class="p-4">
                                        <span
                                            :class="[
                                                'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                                account.is_active
                                                    ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300'
                                                    : 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300'
                                            ]"
                                        >
                                            {{ account.is_active ? 'Ativa' : 'Inativa' }}
                                        </span>
                                    </td>
                                    <td v-if="canManage" class="p-4 text-right flex items-center justify-end gap-1">
                                        <Button @click="openEditModal(account)" variant="ghost" size="icon" title="Editar">
                                            <Pencil class="h-4 w-4" />
                                        </Button>
                                        <Button @click="deleteAccount(account)" variant="ghost" size="icon" class="text-destructive hover:bg-destructive/10" title="Apagar">
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </td>
                                </tr>
                                <tr v-if="accounts.data.length === 0">
                                    <td :colspan="canManage ? 6 : 5" class="p-8 text-center text-muted-foreground">
                                        Nenhuma conta bancária encontrada.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="accounts.last_page > 1" class="mt-4 flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">Página {{ accounts.current_page }} de {{ accounts.last_page }}</p>
                        <div class="flex gap-1">
                            <template v-for="(link, key) in accounts.links" :key="key">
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
                        <DialogTitle>{{ editingId ? 'Editar Conta Bancária' : 'Nova Conta Bancária' }}</DialogTitle>
                        <DialogDescription>
                            {{ editingId ? 'Atualize os dados da conta abaixo.' : 'Preencha os dados para registar uma nova conta bancária.' }}
                        </DialogDescription>
                    </DialogHeader>

                    <form @submit.prevent="submit" class="flex flex-col gap-4 py-2">
                        <div class="grid gap-1.5">
                            <Label for="name">Nome / Banco</Label>
                            <Input id="name" v-model="form.name" required autofocus placeholder="Ex.: CGD - Conta Principal" />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="iban">IBAN</Label>
                            <Input id="iban" v-model="form.iban" required class="font-mono uppercase" placeholder="PT50..." />
                            <InputError :message="form.errors.iban" />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="grid gap-1.5">
                                <Label for="bic">BIC / SWIFT (Opcional)</Label>
                                <Input id="bic" v-model="form.bic" class="font-mono uppercase" />
                                <InputError :message="form.errors.bic" />
                            </div>

                            <div class="grid gap-1.5">
                                <Label for="balance">Saldo Inicial (€)</Label>
                                <Input id="balance" type="number" step="0.01" v-model="form.balance" :disabled="!!editingId" required />
                                <InputError :message="form.errors.balance" />
                            </div>
                        </div>

                        <div class="flex items-center space-x-2 pt-2">
                            <Checkbox id="bank_is_active" v-model:checked="form.is_active" />
                            <Label for="bank_is_active" class="font-normal cursor-pointer">Conta Ativa</Label>
                        </div>
                        <InputError :message="form.errors.is_active" />

                        <div class="mt-4 flex justify-end gap-2 border-t pt-4">
                            <Button type="button" variant="outline" @click="isModalOpen = false">Cancelar</Button>
                            <Button type="submit" :disabled="form.processing">
                                <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                                Guardar
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    </AppLayout>
</template>