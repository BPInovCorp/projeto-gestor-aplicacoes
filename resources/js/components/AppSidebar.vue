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
        title: 'Calendário',
        href: '/calendario',
        icon: Calendar,
        permission: 'calendario.ler',
    },
    {
        title: 'Encomendas - Clientes',
        href: '/encomendas-clientes',
        icon: ShoppingBag,
        permission: 'encomendas.ler',
    },
    {
        title: 'Encomendas - Fornecedores',
        href: '/encomendas-fornecedores',
        icon: Truck,
        permission: 'encomendas.ler',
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

const accessNavItems: NavItem[] = [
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
];

const settingsNavItems: NavItem[] = [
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
        title: 'Artigos',
        href: '/artigos',
        icon: Package,
        permission: 'artigos.ler',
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
    {
        title: 'Empresa',
        href: '/configuracoes/empresa',
        icon: Building,
        permission: 'empresa.gerir',
    },
    {
        title: 'Logs',
        href: '/configuracoes/logs',
        icon: History,
        permission: 'logs.ler',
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
