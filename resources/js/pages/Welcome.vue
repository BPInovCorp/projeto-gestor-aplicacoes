<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Building2, Receipt, ShoppingBag } from 'lucide-vue-next';

const page = usePage<SharedData>();
const canLogin = true;
const canRegister = false;
</script>

<template>
    <Head title="Bem-vindo ao Gestor de Aplicações" />

    <div class="flex min-h-screen flex-col bg-background text-foreground">
        <header class="flex h-16 items-center justify-between border-b px-6 md:px-12">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 items-center justify-center rounded-md bg-primary text-primary-foreground font-bold">
                    G
                </div>
                <span class="text-lg font-bold tracking-tight">Gestor de Aplicações</span>
            </div>
            <nav v-if="canLogin" class="flex items-center gap-3">
                <template v-if="page.props.auth?.user">
                    <Link :href="route('dashboard')">
                        <Button>Painel Principal</Button>
                    </Link>
                </template>
                <template v-else>
                    <Link :href="route('login')">
                        <Button variant="ghost">Iniciar Sessão</Button>
                    </Link>
                    <Link v-if="canRegister" :href="route('register')">
                        <Button>Registar</Button>
                    </Link>
                </template>
            </nav>
        </header>

        <main class="flex-1 flex flex-col items-center justify-center p-6 md:p-12 text-center">
            <div class="max-w-3xl space-y-6">
                <div class="inline-flex items-center rounded-full bg-muted px-3 py-1 text-xs font-medium text-muted-foreground ring-1 ring-inset ring-border">
                    Sistema Integrado de Gestão Empresarial
                </div>
                <h1 class="text-4xl md:text-5xl font-extrabold tracking-tight">
                    Gestão Comercial, Operacional e Financeira Num Só Local
                </h1>
                <p class="text-lg text-muted-foreground max-w-2xl mx-auto">
                    Plataforma robusta com suporte a validação VIES automática, emissão de PDFs corporativos, conversão de propostas, faturas de fornecedores com comprovativos e calendário integrado.
                </p>
                <div class="flex flex-wrap items-center justify-center gap-4 pt-4">
                    <Link :href="route('login')">
                        <Button size="lg" class="gap-2">
                            Aceder ao Sistema
                        </Button>
                    </Link>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-5xl w-full mt-16 text-left">
                <Card>
                    <CardHeader class="pb-2">
                        <Building2 class="h-6 w-6 text-primary mb-2" />
                        <CardTitle class="text-lg">Comercial & VIES</CardTitle>
                        <CardDescription>Gestão unificada de entidades, validação automática de NIF na UE e contactos RGPD.</CardDescription>
                    </CardHeader>
                </Card>

                <Card>
                    <CardHeader class="pb-2">
                        <ShoppingBag class="h-6 w-6 text-primary mb-2" />
                        <CardTitle class="text-lg">Propostas & Encomendas</CardTitle>
                        <CardDescription>Fluxo completo de conversão comercial, PDFs profissionais e agrupamento por fornecedor.</CardDescription>
                    </CardHeader>
                </Card>

                <Card>
                    <CardHeader class="pb-2">
                        <Receipt class="h-6 w-6 text-primary mb-2" />
                        <CardTitle class="text-lg">Financeiro & Faturas</CardTitle>
                        <CardDescription>Controlo de faturas de fornecedores, comprovativos privados e envio automatizado de email.</CardDescription>
                    </CardHeader>
                </Card>
            </div>
        </main>

        <footer class="border-t py-6 text-center text-xs text-muted-foreground">
            Bruno Pinto | InovCorp |  &copy; {{ new Date().getFullYear() }}
        </footer>
    </div>
</template>