<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { BookOpen, Building, Building2, Calendar, Contact, FileArchive, FileText, Globe, History, Landmark, LayoutGrid, ListChecks, Package, Percent, Receipt, Shield, ShoppingBag, Truck, Users, UserRoundCog } from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';

const mainNavItems: NavItem[] = [
    {
        title: 'Painel Principal',
        href: '/painel',
        icon: LayoutGrid,
    },
    {
        title: 'Clientes',
        href: '/entidades?type=cliente',
        icon: Building2,
    },
    {
        title: 'Fornecedores',
        href: '/entidades?type=fornecedor',
        icon: Truck,
    },
    {
        title: 'Contactos',
        href: '/contactos',
        icon: Contact,
    },
    {
        title: 'Propostas',
        href: '/propostas',
        icon: FileText,
    },
    {
        title: 'Calendário',
        href: '/calendario',
        icon: Calendar,
    },
    {
        title: 'Encomendas - Clientes',
        href: '/encomendas-clientes',
        icon: ShoppingBag,
    },
    {
        title: 'Encomendas - Fornecedores',
        href: '/encomendas-fornecedores',
        icon: Truck,
    },
];

const financeNavItems: NavItem[] = [
    {
        title: 'Contas Bancárias',
        href: '/contas-bancarias',
        icon: Landmark,
    },
    {
        title: 'Conta Corrente Clientes',
        href: '/conta-corrente',
        icon: BookOpen,
    },
    {
        title: 'Faturas Fornecedores',
        href: '/faturas-fornecedores',
        icon: Receipt,
    },
    {
        title: 'Arquivo Digital',
        href: '/arquivo-digital',
        icon: FileArchive,
    },
];

const accessNavItems: NavItem[] = [
    {
        title: 'Utilizadores',
        href: '/utilizadores',
        icon: Users,
    },
    {
        title: 'Permissões',
        href: '/permissoes',
        icon: Shield,
    },
];

const settingsNavItems: NavItem[] = [
    {
        title: 'Países',
        href: '/configuracoes/paises',
        icon: Globe,
    },
    {
        title: 'Funções de Contacto',
        href: '/configuracoes/funcoes-contacto',
        icon: UserRoundCog,
    },
    {
        title: 'Artigos',
        href: '/artigos',
        icon: Package,
    },
    {
        title: 'Taxas de IVA',
        href: '/configuracoes/taxas-iva',
        icon: Percent,
    },
    {
        title: 'Tipos de Calendário',
        href: '/configuracoes/tipos-calendario',
        icon: Calendar,
    },
    {
        title: 'Ações de Calendário',
        href: '/configuracoes/acoes-calendario',
        icon: ListChecks,
    },
    {
        title: 'Empresa',
        href: '/configuracoes/empresa',
        icon: Building,
    },
    {
        title: 'Logs',
        href: '/configuracoes/logs',
        icon: History,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" label="Principal" />
            <NavMain :items="financeNavItems" label="Financeiro" />
            <NavMain :items="accessNavItems" label="Gestão de Acessos" />
            <NavMain :items="settingsNavItems" label="Configurações" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
