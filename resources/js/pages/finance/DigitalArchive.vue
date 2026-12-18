<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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
import { Download, FileArchive, LoaderCircle, Plus, Trash2, Upload } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import { useConfirm } from '@/composables/useConfirm';

interface EntityItem {
    id: number;
    name: string;
}

interface UserItem {
    id: number;
    name: string;
}

interface DigitalArchiveItem {
    id: number;
    title: string;
    category: string;
    original_filename: string;
    mime_type: string;
    file_size: number;
    notes: string | null;
    download_url: string;
    entity: EntityItem | null;
    uploader: UserItem | null;
    created_at: string;
}

const props = defineProps<{
    archives: {
        data: DigitalArchiveItem[];
        current_page: number;
        last_page: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
    categories: string[];
    entities: EntityItem[];
    filters: {
        search?: string;
        category?: string;
    };
    canManage?: boolean;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Financeiro', href: '#' },
    { title: 'Arquivo Digital', href: '/arquivo-digital' },
];

const search = ref(props.filters.search || '');
const selectedCategory = ref(props.filters.category || '');

const isModalOpen = ref(false);

const form = useForm({
    title: '',
    category: '',
    entity_id: '' as number | '',
    document: null as File | null,
    notes: '',
});

const applyFilters = () => {
    router.get(
        route('digital-archive.index'),
        {
            search: search.value || undefined,
            category: selectedCategory.value || undefined,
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

const onCategoryChange = () => {
    applyFilters();
};

const clearFilters = () => {
    search.value = '';
    selectedCategory.value = '';
    applyFilters();
};

const openCreateModal = () => {
    form.reset();
    form.clearErrors();
    isModalOpen.value = true;
};

const onFileChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    if (input.files && input.files[0]) {
        form.document = input.files[0];
    }
};

const { confirmAction } = useConfirm();

const deleteArchive = async (archive: DigitalArchiveItem) => {
    const confirmed = await confirmAction({
        title: 'Apagar Documento',
        description: `Tem a certeza que deseja eliminar o documento "${archive.title}"?`,
        confirmText: 'Apagar',
        variant: 'destructive',
    });

    if (confirmed) {
        router.delete(route('digital-archive.destroy', { digital_archive: archive.id }), { preserveScroll: true });
    }
};

const formatBytes = (bytes: number) => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
};

const submit = () => {
    form.post(route('digital-archive.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            isModalOpen.value = false;
        },
    });
};
</script>

<template>
    <Head title="Arquivo Digital" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between border-b pb-4">
                    <div class="flex items-center gap-2">
                        <FileArchive class="h-5 w-5 text-primary" />
                        <CardTitle class="text-xl">Arquivo Digital</CardTitle>
                    </div>
                    <Button v-if="canManage" @click="openCreateModal" class="gap-2">
                        <Plus class="h-4 w-4" /> Carregar Documento
                    </Button>
                </CardHeader>
                <CardContent class="pt-6 flex flex-col gap-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end bg-muted/20 p-4 rounded-lg border">
                        <div class="grid gap-1.5">
                            <Label for="search">Pesquisa Global</Label>
                            <Input
                                id="search"
                                v-model="search"
                                placeholder="Título, nome do ficheiro..."
                                type="search"
                            />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="category_filter">Categoria</Label>
                            <select
                                id="category_filter"
                                v-model="selectedCategory"
                                @change="onCategoryChange"
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            >
                                <option value="">Todas as categorias</option>
                                <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
                            </select>
                        </div>

                        <div class="flex justify-start md:justify-end">
                            <Button
                                v-if="search || selectedCategory"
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
                                    <th class="p-4 font-medium">Título / Ficheiro</th>
                                    <th class="p-4 font-medium">Categoria</th>
                                    <th class="p-4 font-medium">Entidade</th>
                                    <th class="p-4 font-medium">Tamanho</th>
                                    <th class="p-4 font-medium">Carregado por</th>
                                    <th class="p-4 text-right font-medium">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="archive in archives.data" :key="archive.id" class="border-b last:border-0 hover:bg-muted/50">
                                    <td class="p-4">
                                        <div class="font-medium text-foreground">{{ archive.title }}</div>
                                        <div class="text-xs text-muted-foreground font-mono">{{ archive.original_filename }}</div>
                                    </td>
                                    <td class="p-4">
                                        <span class="inline-flex items-center rounded-md bg-muted px-2 py-1 text-xs font-medium">
                                            {{ archive.category }}
                                        </span>
                                    </td>
                                    <td class="p-4">{{ archive.entity?.name || '-' }}</td>
                                    <td class="p-4 font-mono text-xs text-muted-foreground">{{ formatBytes(archive.file_size) }}</td>
                                    <td class="p-4 text-xs">{{ archive.uploader?.name || 'Sistema' }}</td>
                                    <td class="p-4 text-right flex items-center justify-end gap-1">
                                        <a :href="archive.download_url">
                                            <Button variant="ghost" size="icon" title="Descarregar Ficheiro">
                                                <Download class="h-4 w-4" />
                                            </Button>
                                        </a>
                                        <Button
                                            v-if="canManage"
                                            @click="deleteArchive(archive)"
                                            variant="ghost"
                                            size="icon"
                                            class="text-destructive hover:bg-destructive/10"
                                            title="Apagar"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </td>
                                </tr>
                                <tr v-if="archives.data.length === 0">
                                    <td colspan="6" class="p-8 text-center text-muted-foreground">
                                        Nenhum documento encontrado no arquivo digital.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="archives.last_page > 1" class="mt-4 flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">Página {{ archives.current_page }} de {{ archives.last_page }}</p>
                        <div class="flex gap-1">
                            <template v-for="(link, key) in archives.links" :key="key">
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
                        <DialogTitle>Carregar Documento</DialogTitle>
                        <DialogDescription>
                            Insira os detalhes e selecione o ficheiro para o arquivo digital.
                        </DialogDescription>
                    </DialogHeader>

                    <form @submit.prevent="submit" class="flex flex-col gap-4 py-2">
                        <div class="grid gap-1.5">
                            <Label for="title">Título do Documento</Label>
                            <Input id="title" v-model="form.title" required autofocus placeholder="Ex.: Contrato Anual..." />
                            <InputError :message="form.errors.title" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="category">Categoria</Label>
                            <Input id="category" v-model="form.category" required placeholder="Ex.: Legal, Fiscal, RH..." />
                            <InputError :message="form.errors.category" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="entity_id">Entidade Associada (Opcional)</Label>
                            <select
                                id="entity_id"
                                v-model="form.entity_id"
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            >
                                <option value="">Sem entidade associada</option>
                                <option v-for="e in entities" :key="e.id" :value="e.id">{{ e.name }}</option>
                            </select>
                            <InputError :message="form.errors.entity_id" />
                        </div>

                        <div class="grid gap-2 border rounded-lg p-3 bg-muted/20">
                            <Label>Ficheiro</Label>
                            <div class="flex items-center gap-2">
                                <label
                                    for="archive_document"
                                    class="inline-flex items-center justify-center rounded-md text-sm font-medium border border-input bg-background hover:bg-accent hover:text-accent-foreground h-9 px-3 cursor-pointer gap-2"
                                >
                                    <Upload class="h-4 w-4" />
                                    <span>Selecionar Ficheiro</span>
                                </label>
                                <input
                                    id="archive_document"
                                    type="file"
                                    class="hidden"
                                    @change="onFileChange"
                                    required
                                />
                                <span v-if="form.document" class="text-xs text-muted-foreground truncate">
                                    {{ form.document.name }}
                                </span>
                            </div>
                            <p class="text-xs text-muted-foreground">PDF, Imagens, Office, ZIP (máx. 10MB).</p>
                            <InputError :message="form.errors.document" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="notes">Notas / Observações</Label>
                            <textarea
                                id="notes"
                                v-model="form.notes"
                                class="flex min-h-[70px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            />
                            <InputError :message="form.errors.notes" />
                        </div>

                        <div class="mt-4 flex justify-end gap-2 border-t pt-4">
                            <Button type="button" variant="outline" @click="isModalOpen = false">Cancelar</Button>
                            <Button type="submit" :disabled="form.processing">
                                <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                                Carregar
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    </AppLayout>
</template>