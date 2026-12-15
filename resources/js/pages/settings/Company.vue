<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { Building, LoaderCircle, Upload } from 'lucide-vue-next';
import { ref } from 'vue';

interface CompanyData {
    id: number;
    name: string;
    vat_number: string | null;
    address: string | null;
    postal_code: string | null;
    city: string | null;
    logo_url: string | null;
}

interface Props {
    company?: CompanyData | null;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Configurações', href: '#' },
    { title: 'Empresa', href: '/configuracoes/empresa' },
];

const logoPreview = ref<string | null>(props.company?.logo_url ?? null);

const form = useForm<{
    name: string;
    vat_number: string;
    address: string;
    postal_code: string;
    city: string;
    logo: File | null;
    _method: string;
}>({
    name: props.company?.name ?? '',
    vat_number: props.company?.vat_number ?? '',
    address: props.company?.address ?? '',
    postal_code: props.company?.postal_code ?? '',
    city: props.company?.city ?? '',
    logo: null,
    _method: 'PUT',
});

const onLogoChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    if (input.files && input.files[0]) {
        const file = input.files[0];
        form.logo = file;
        logoPreview.value = URL.createObjectURL(file);
    }
};

const submit = () => {
    form.post(route('settings.company.update'), {
        forceFormData: true,
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Dados da Empresa" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <Card class="max-w-4xl">
                <CardHeader class="flex flex-row items-center gap-2 border-b pb-4">
                    <Building class="h-5 w-5 text-primary" />
                    <CardTitle class="text-xl">Configurações da Empresa</CardTitle>
                </CardHeader>
                <CardContent class="pt-6">
                    <form @submit.prevent="submit" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="grid gap-2">
                            <Label for="name">Nome da Empresa / Razão Social</Label>
                            <Input id="name" v-model="form.name" required autofocus />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="vat_number">Número de Contribuinte (NIF)</Label>
                            <Input id="vat_number" v-model="form.vat_number" />
                            <InputError :message="form.errors.vat_number" />
                        </div>

                        <div class="grid gap-2 md:col-span-2">
                            <Label for="address">Morada</Label>
                            <Input id="address" v-model="form.address" />
                            <InputError :message="form.errors.address" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="postal_code">Código Postal</Label>
                            <Input id="postal_code" v-model="form.postal_code" placeholder="XXXX-XXX" />
                            <InputError :message="form.errors.postal_code" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="city">Localidade</Label>
                            <Input id="city" v-model="form.city" />
                            <InputError :message="form.errors.city" />
                        </div>

                        <div class="grid gap-4 md:col-span-2 border rounded-lg p-4 bg-muted/20">
                            <Label>Logótipo da Empresa</Label>
                            <div class="flex items-center gap-6">
                                <div class="h-20 w-32 rounded-lg border bg-background flex items-center justify-center overflow-hidden shrink-0 p-2">
                                    <img v-if="logoPreview" :src="logoPreview" alt="Logótipo" class="h-full w-full object-contain" />
                                    <Building v-else class="h-8 w-8 text-muted-foreground/50" />
                                </div>
                                <div class="grid gap-2 flex-1">
                                    <div class="flex items-center gap-2">
                                        <label
                                            for="logo"
                                            class="inline-flex items-center justify-center rounded-md text-sm font-medium border border-input bg-background hover:bg-accent hover:text-accent-foreground h-9 px-3 cursor-pointer gap-2"
                                        >
                                            <Upload class="h-4 w-4" />
                                            <span>Selecionar Imagem</span>
                                        </label>
                                        <input id="logo" type="file" accept="image/*" class="hidden" @change="onLogoChange" />
                                        <span v-if="form.logo" class="text-xs text-muted-foreground truncate">{{ form.logo.name }}</span>
                                    </div>
                                    <p class="text-xs text-muted-foreground">
                                        Utilizado no ecrã de login, barra lateral e cabeçalho de PDFs. Formatos suportados: JPEG, PNG, JPG ou WEBP (máx. 2MB).
                                    </p>
                                    <InputError :message="form.errors.logo" />
                                </div>
                            </div>
                        </div>

                        <div class="col-span-full flex justify-end gap-2 border-t pt-4">
                            <Button type="submit" :disabled="form.processing">
                                <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                                Guardar Alterações
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>