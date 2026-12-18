<script setup lang="ts">
import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronDown, ChevronRight } from 'lucide-vue-next';
import { computed, ref } from 'vue';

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

const openMenus = ref<Record<string, boolean>>({
    'Entidades': true,
    'Encomendas': true,
});

const toggleMenu = (title: string) => {
    openMenus.value[title] = !openMenus.value[title];
};

const isChildActive = (href?: string) => {
    if (!href) return false;
    return page.url === href || page.url.startsWith(`${href}/`) || (href.includes('?') && page.url.includes(href));
};
</script>

<template>
    <SidebarGroup v-if="visibleItems.length > 0" class="px-2 py-0">
        <SidebarGroupLabel>{{ label }}</SidebarGroupLabel>
        <SidebarMenu>
            <template v-for="item in visibleItems" :key="item.title">
                <SidebarMenuItem v-if="item.children && item.children.length > 0">
                    <SidebarMenuButton @click="toggleMenu(item.title)" :tooltip="item.title">
                        <component :is="item.icon" v-if="item.icon" />
                        <span class="flex-1">{{ item.title }}</span>
                        <ChevronDown v-if="openMenus[item.title]" class="ml-auto h-4 w-4 shrink-0" />
                        <ChevronRight v-else class="ml-auto h-4 w-4 shrink-0" />
                    </SidebarMenuButton>
                    <div v-show="openMenus[item.title]" class="pl-6 py-1 flex flex-col gap-1">
                        <Link
                            v-for="child in item.children"
                            :key="child.title"
                            :href="child.href ?? '#'"
                            class="flex items-center gap-2 rounded-md px-2 py-1.5 text-xs font-medium transition-colors hover:bg-muted text-muted-foreground hover:text-foreground"
                            :class="{ 'bg-muted text-foreground font-semibold': isChildActive(child.href) }"
                        >
                            <component :is="child.icon" v-if="child.icon" class="h-3.5 w-3.5" />
                            <span>{{ child.title }}</span>
                        </Link>
                    </div>
                </SidebarMenuItem>

                <SidebarMenuItem v-else>
                    <SidebarMenuButton as-child :is-active="page.url === item.href || page.url.startsWith(`${item.href}/`)" :tooltip="item.title">
                        <Link :href="item.href ?? '#'">
                            <component :is="item.icon" v-if="item.icon" />
                            <span>{{ item.title }}</span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </template>
        </SidebarMenu>
    </SidebarGroup>
</template>