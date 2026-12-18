<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import { Pencil, Plus, Shield, Trash2 } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import { useConfirm } from '@/composables/useConfirm';

interface RoleItem {
    id: number;
    name: string;
    users_count: number;
    is_active: boolean;
}

const props = defineProps<{
    roles: {
        data: RoleItem[];
        current_page: number;
        last_page: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
    filters: { search?: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Gestão de Acessos', href: '#' },
    { title: 'Permissões', href: '/permissoes' },
];

const search = ref(props.filters.search || '');

watch(
    search,
    debounce((value: string) => {
        router.get('/permissoes', { search: value }, { preserveState: true, replace: true });
    }, 300)
);

const { confirmAction, alertMessage } = useConfirm();

const deleteRole = async (role: RoleItem) => {
    if (role.name === 'administrador') {
        await alertMessage('Ação Bloqueada', 'Não é possível eliminar o grupo administrador.');
        return;
    }

    if (role.users_count > 0) {
        await alertMessage('Ação Bloqueada', `Não é possível eliminar o grupo "${role.name}" porque possui ${role.users_count} utilizador(es) associado(s).`);
        return;
    }

    const confirmed = await confirmAction({
        title: 'Apagar Grupo de Permissões',
        description: `Tem a certeza que deseja eliminar o grupo de permissões "${role.name}"?`,
        confirmText: 'Apagar',
        variant: 'destructive',
    });

    if (confirmed) {
        router.delete(route('roles.destroy', { role: role.id }), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Grupos de Permissões" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between border-b pb-4">
                    <div class="flex items-center gap-2">
                        <Shield class="h-5 w-5 text-primary" />
                        <CardTitle class="text-xl">Grupos de Permissões</CardTitle>
                    </div>
                    <Link :href="route('roles.create')">
                        <Button class="gap-2">
                            <Plus class="h-4 w-4" /> Novo Grupo
                        </Button>
                    </Link>
                </CardHeader>
                <CardContent class="pt-6">
                    <div class="mb-4 w-full md:w-1/3">
                        <Input v-model="search" placeholder="Pesquisar por nome de grupo..." type="search" />
                    </div>

                    <div class="rounded-md border">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b bg-muted/50 text-left text-muted-foreground">
                                    <th class="p-4 font-medium">Nome do Grupo</th>
                                    <th class="p-4 font-medium">Utilizadores Relacionados</th>
                                    <th class="p-4 font-medium">Estado</th>
                                    <th class="p-4 text-right font-medium">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="role in roles.data" :key="role.id" class="border-b last:border-0 hover:bg-muted/50">
                                    <td class="p-4 font-medium capitalize">{{ role.name }}</td>
                                    <td class="p-4">
                                        <span class="inline-flex items-center rounded-md bg-muted px-2 py-1 text-xs font-medium">
                                            {{ role.users_count }} utilizador(es)
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <span
                                            :class="[
                                                'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                                role.is_active
                                                    ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300'
                                                    : 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300'
                                            ]"
                                        >
                                            {{ role.is_active ? 'Ativo' : 'Inativo' }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-right flex items-center justify-end gap-1">
                                        <Link :href="route('roles.edit', { role: role.id })">
                                            <Button variant="ghost" size="icon" title="Editar">
                                                <Pencil class="h-4 w-4" />
                                            </Button>
                                        </Link>
                                        <Button
                                            v-if="role.name !== 'administrador'"
                                            @click="deleteRole(role)"
                                            variant="ghost"
                                            size="icon"
                                            class="text-destructive hover:bg-destructive/10"
                                            title="Apagar"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </td>
                                </tr>
                                <tr v-if="roles.data.length === 0">
                                    <td colspan="4" class="p-8 text-center text-muted-foreground">
                                        Nenhum grupo de permissões encontrado.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="roles.last_page > 1" class="mt-4 flex items-center justify-between">
                        <p class="text-sm text-muted-foreground">Página {{ roles.current_page }} de {{ roles.last_page }}</p>
                        <div class="flex gap-1">
                            <template v-for="(link, key) in roles.links" :key="key">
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