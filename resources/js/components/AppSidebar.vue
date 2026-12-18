<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { BookOpen, Building, Building2, Calendar, Contact, FileArchive, FileText, Globe, History, Landmark, LayoutGrid, ListChecks, Package, Percent, Receipt, Shield, ShoppingBag, Truck, Users, UserRoundCog, Wrench } from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';

const mainNavItems: NavItem[] = [
    {
        title: 'Painel Principal',
        href: '/painel',
        icon: LayoutGrid,
    },
    {
        title: 'Entidades',
        href: '#',
        icon: Building2,
        permission: 'entidades.ler',
        children: [
            {
                title: 'Clientes',
                href: '/entidades?type=cliente',
                icon: Building2,
                permission: 'entidades.ler',
            },
            {
                title: 'Fornecedores',
                href: '/entidades?type=fornecedor',
                icon: Truck,
                permission: 'entidades.ler',
            },
        ],
    },
    {
        title: 'Contactos',
        href: '/contactos',
        icon: Contact,
        permission: 'contactos.ler',
    },
    {
        title: 'Propostas',
        href: '/propostas',
        icon: FileText,
        permission: 'propostas.ler',
    },
    {
        title: 'Artigos',
        href: '/artigos',
        icon: Package,
        permission: 'artigos.ler',
    },
];

const operationalNavItems: NavItem[] = [
    {
        title: 'Calendário',
        href: '/calendario',
        icon: Calendar,
        permission: 'calendario.ler',
    },
    {
        title: 'Encomendas',
        href: '#',
        icon: ShoppingBag,
        permission: 'encomendas.ler',
        children: [
            {
                title: 'Clientes',
                href: '/encomendas-clientes',
                icon: ShoppingBag,
                permission: 'encomendas.ler',
            },
            {
                title: 'Fornecedores',
                href: '/encomendas-fornecedores',
                icon: Truck,
                permission: 'encomendas.ler',
            },
        ],
    },
    {
        title: 'Ordens de Trabalho',
        href: '/ordens-trabalho',
        icon: Wrench,
        permission: 'ordens_trabalho.ler',
    },
];

const financeNavItems: NavItem[] = [
    {
        title: 'Contas Bancárias',
        href: '/contas-bancarias',
        icon: Landmark,
        permission: 'contas_bancarias.ler',
    },
    {
        title: 'Conta Corrente Clientes',
        href: '/conta-corrente',
        icon: BookOpen,
        permission: 'conta_corrente.ler',
    },
    {
        title: 'Faturas Fornecedores',
        href: '/faturas-fornecedores',
        icon: Receipt,
        permission: 'faturas_fornecedores.ler',
    },
    {
        title: 'Arquivo Digital',
        href: '/arquivo-digital',
        icon: FileArchive,
        permission: 'arquivo_digital.ler',
    },
];

const adminNavItems: NavItem[] = [
    {
        title: 'Utilizadores',
        href: '/utilizadores',
        icon: Users,
        permission: 'utilizadores.ler',
    },
    {
        title: 'Permissões',
        href: '/permissoes',
        icon: Shield,
        permission: 'permissoes.gerir',
    },
    {
        title: 'Empresa',
        href: '/configuracoes/empresa',
        icon: Building,
        permission: 'empresa.gerir',
    },
    {
        title: 'Logs de Auditoria',
        href: '/configuracoes/logs',
        icon: History,
        permission: 'logs.ler',
    },
    {
        title: 'Países',
        href: '/configuracoes/paises',
        icon: Globe,
        permission: 'configuracoes.gerir',
    },
    {
        title: 'Funções de Contacto',
        href: '/configuracoes/funcoes-contacto',
        icon: UserRoundCog,
        permission: 'configuracoes.gerir',
    },
    {
        title: 'Taxas de IVA',
        href: '/configuracoes/taxas-iva',
        icon: Percent,
        permission: 'configuracoes.gerir',
    },
    {
        title: 'Tipos de Calendário',
        href: '/configuracoes/tipos-calendario',
        icon: Calendar,
        permission: 'configuracoes.gerir',
    },
    {
        title: 'Ações de Calendário',
        href: '/configuracoes/acoes-calendario',
        icon: ListChecks,
        permission: 'configuracoes.gerir',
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
            <NavMain :items="mainNavItems" label="Operações Comerciais" />
            <NavMain :items="operationalNavItems" label="Operações Operacionais" />
            <NavMain :items="financeNavItems" label="Operações Financeiras" />
            <NavMain :items="adminNavItems" label="Gestão Administrativa" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>