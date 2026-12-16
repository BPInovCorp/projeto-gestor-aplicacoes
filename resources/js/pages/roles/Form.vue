<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle, Shield } from 'lucide-vue-next';

interface PermissionItem {
    id: number;
    name: string;
    action: string;
}

interface RoleData {
    id: number;
    name: string;
    is_active: boolean;
    permissions: string[];
}

interface Props {
    role?: RoleData;
    groupedPermissions: Record<string, PermissionItem[]>;
}

const props = defineProps<Props>();
const isEditing = !!props.role;
const isAdmin = props.role?.name === 'administrador';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Gestão de Acessos', href: '#' },
    { title: 'Permissões', href: '/permissoes' },
    { title: isEditing ? `Editar Grupo: ${props.role?.name}` : 'Novo Grupo de Permissões', href: '#' },
];

const form = useForm({
    name: props.role?.name ?? '',
    is_active: props.role?.is_active ?? true,
    permissions: (props.role?.permissions ?? []) as string[],
});

const isPermissionSelected = (permissionName: string): boolean => {
    return form.permissions.includes(permissionName);
};

const togglePermission = (permissionName: string, checked: boolean) => {
    if (isAdmin) return;
    const index = form.permissions.indexOf(permissionName);
    if (checked && index === -1) {
        form.permissions.push(permissionName);
    } else if (!checked && index !== -1) {
        form.permissions.splice(index, 1);
    }
};

const isModuleFullySelected = (items: PermissionItem[]): boolean => {
    return items.every((p) => form.permissions.includes(p.name));
};

const toggleModule = (items: PermissionItem[], checked: boolean) => {
    if (isAdmin) return;
    items.forEach((p) => {
        togglePermission(p.name, checked);
    });
};

const formatModuleName = (moduleKey: string): string => {
    return moduleKey
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (l) => l.toUpperCase());
};

const matchAction = (action: string): string => {
    const map: Record<string, string> = {
        criar: 'Criar',
        ler: 'Ler / Visualizar',
        atualizar: 'Atualizar / Editar',
        eliminar: 'Eliminar',
        converter: 'Converter',
        pagar: 'Pagar',
        gerir: 'Gerir',
    };
    return map[action] ?? action.toUpperCase();
};

const submit = () => {
    if (isEditing && props.role) {
        form.put(route('roles.update', { role: props.role.id }));
    } else {
        form.post(route('roles.store'));
    }
};
</script>

<template>
    <Head :title="isEditing ? `Editar Grupo: ${role?.name}` : 'Novo Grupo de Permissões'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <form @submit.prevent="submit" class="flex flex-col gap-6">
                <Card>
                    <CardHeader class="flex flex-row items-center gap-2 border-b pb-4">
                        <Shield class="h-5 w-5 text-primary" />
                        <CardTitle class="text-xl">
                            {{ isEditing ? `Editar Grupo: ${role?.name}` : 'Novo Grupo de Permissões' }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-6">
                        <div class="grid gap-2">
                            <Label for="name">Nome do Grupo</Label>
                            <Input
                                id="name"
                                v-model="form.name"
                                :disabled="isAdmin"
                                required
                                autofocus
                                placeholder="Ex.: comercial, financeiro..."
                            />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="flex items-center space-x-2 pt-8">
                            <Checkbox
                                id="is_active"
                                v-model:checked="form.is_active"
                                :disabled="isAdmin"
                            />
                            <Label for="is_active" class="font-normal cursor-pointer">
                                Grupo Ativo (pode ser atribuído a utilizadores)
                            </Label>
                            <InputError :message="form.errors.is_active" />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="border-b pb-4">
                        <CardTitle class="text-lg">Matriz de Permissões por Menu</CardTitle>
                    </CardHeader>
                    <CardContent class="pt-6 flex flex-col gap-6">
                        <InputError :message="form.errors.permissions" />

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <div
                                v-for="(permissions, moduleKey) in groupedPermissions"
                                :key="moduleKey"
                                class="rounded-lg border p-4 bg-muted/10 flex flex-col gap-3"
                            >
                                <div class="flex items-center justify-between border-b pb-2">
                                    <span class="font-semibold text-sm text-foreground">
                                        {{ formatModuleName(moduleKey) }}
                                    </span>
                                    <button
                                        v-if="!isAdmin"
                                        type="button"
                                        class="text-xs text-primary hover:underline font-medium"
                                        @click="toggleModule(permissions, !isModuleFullySelected(permissions))"
                                    >
                                        {{ isModuleFullySelected(permissions) ? 'Desmarcar Todos' : 'Marcar Todos' }}
                                    </button>
                                </div>

                                <div class="flex flex-col gap-2">
                                    <div
                                        v-for="perm in permissions"
                                        :key="perm.id"
                                        class="flex items-center space-x-2"
                                    >
                                        <Checkbox
                                            :id="`perm_${perm.id}`"
                                            :checked="isPermissionSelected(perm.name)"
                                            :disabled="isAdmin"
                                            @update:checked="(val: boolean) => togglePermission(perm.name, val)"
                                        />
                                        <Label :for="`perm_${perm.id}`" class="font-normal text-xs cursor-pointer">
                                            {{ matchAction(perm.action) }}
                                        </Label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <div class="flex justify-end gap-2 border-t pt-4">
                    <Link :href="route('roles.index')">
                        <Button variant="outline" type="button">Cancelar</Button>
                    </Link>
                    <Button type="submit" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                        Guardar Grupo
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>