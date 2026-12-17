<script setup lang="ts">
import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        items: NavItem[];
        label?: string;
    }>(),
    {
        label: 'Principal',
    },
);

const page = usePage<SharedData>();
const userPermissions = computed(() => page.props.auth?.permissions ?? []);

const visibleItems = computed(() =>
    props.items.filter((item) => !item.permission || userPermissions.value.includes(item.permission))
);
</script>

<template>
    <SidebarGroup v-if="visibleItems.length > 0" class="px-2 py-0">
        <SidebarGroupLabel>{{ label }}</SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in visibleItems" :key="item.title">
                <SidebarMenuButton as-child :is-active="page.url === item.href || page.url.startsWith(`${item.href}/`)" :tooltip="item.title">
                    <Link :href="item.href">
                        <component :is="item.icon" v-if="item.icon" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
