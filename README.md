# Sistema de Gestão Empresarial

Aplicação web de gestão empresarial desenvolvida com **Laravel 12, Vue 3, Inertia.js, TypeScript e MySQL**. O sistema centraliza a gestão comercial, financeira e operacional de uma empresa, disponibilizando módulos integrados para clientes, fornecedores, contactos, artigos, propostas, encomendas, faturação, pagamentos, calendário e ordens de trabalho.

A aplicação foi desenvolvida com uma arquitetura modular, controlo de acessos baseado em funções e permissões, proteção de dados sensíveis, armazenamento privado de documentos e testes automatizados.

---

## Índice

- [Funcionalidades](#funcionalidades)
  - [Autenticação e segurança](#1-autenticação-e-segurança)
  - [Gestão de utilizadores e permissões](#2-gestão-de-utilizadores-e-permissões)
  - [Entidades, contactos e artigos](#3-gestão-de-entidades-contactos-e-artigos)
  - [Propostas e encomendas](#4-gestão-comercial-propostas-e-encomendas)
  - [Gestão financeira](#5-gestão-financeira)
  - [Calendário e ordens de trabalho](#6-calendário-e-ordens-de-trabalho)
  - [Auditoria e configurações](#7-auditoria-e-configurações)
- [Tecnologias utilizadas](#tecnologias-utilizadas)
- [Requisitos do sistema](#requisitos-do-sistema)
- [Instalação e configuração](#instalação-e-configuração)
- [Credenciais de demonstração](#credenciais-de-demonstração)
- [Testes e validação](#testes-e-validação)
- [Segurança e proteção de dados](#segurança-e-proteção-de-dados)
- [Estrutura geral do projeto](#estrutura-geral-do-projeto)

---

# Funcionalidades

## 1. Autenticação e segurança

Sistema de autenticação baseado no **Laravel Fortify**, com mecanismos adicionais para proteger o acesso à aplicação e as contas dos utilizadores.

- Autenticação através de email e palavra-passe.
- Verificação de endereço de email.
- Recuperação e redefinição de palavra-passe.
- Autenticação de dois fatores (2FA).
- Confirmação de palavra-passe para operações sensíveis.
- Proteção contra pedidos CSRF e utilização do sistema de validação e parametrização do Laravel para reduzir riscos de SQL Injection.
- Encriptação de dados sensíveis antes da sua gravação na base de dados.

## 2. Gestão de utilizadores e permissões

Gestão centralizada dos utilizadores, funções e permissões através do pacote **Spatie Laravel Permission**.

A aplicação disponibiliza quatro perfis de acesso:

| Perfil | Descrição |
|---|---|
| Administrador | Acesso global à aplicação e gestão de utilizadores, funções e configurações. |
| Gestor Comercial | Acesso às funcionalidades de gestão comercial e clientes. |
| Financeiro | Acesso aos módulos financeiros, faturação e pagamentos. |
| Operacional | Acesso às funcionalidades relacionadas com o calendário e operações de trabalho. |

### Gestão de permissões

As permissões são definidas individualmente por módulo, utilizando as operações:

- **Criar:** registar novos elementos.
- **Ler:** consultar informação.
- **Atualizar:** alterar registos existentes.
- **Eliminar:** remover registos.

A aplicação inclui ainda:

- Gestão de funções e respetivas permissões.
- Possibilidade de ativar ou desativar funções.
- Manutenção das atribuições históricas de funções.
- Validação de permissões no backend.
- Visibilidade dinâmica dos menus e opções de navegação no frontend, de acordo com as permissões do utilizador autenticado.

## 3. Gestão de entidades, contactos e artigos

### Entidades

Gestão unificada de clientes e fornecedores através de uma única tabela de entidades.

Cada entidade pode assumir uma ou ambas as funções, através de indicadores independentes.

Funcionalidades:

- Registo e edição de clientes e fornecedores.
- Identificação fiscal e dados de faturação.
- Morada e informação de contacto.
- Pesquisa e filtragem de entidades.
- Associação de contactos e documentos.
- Validação do NIF através do serviço VIES.

### Integração VIES

Integração com o serviço **VAT Information Exchange System (VIES)**, disponibilizado pela Comissão Europeia.

Através da introdução de um número de identificação fiscal europeu, a aplicação permite:

- Validar o número de IVA.
- Consultar a informação disponibilizada pelo serviço.
- Preencher automaticamente os dados disponíveis da entidade, incluindo designação e morada.
- Tratar falhas e indisponibilidade temporária do serviço através de tentativas automáticas e controlo de tempo de espera.

### Contactos

Gestão dos contactos associados às entidades.

- Nome e dados de contacto.
- Associação a uma entidade.
- Definição da função do contacto.
- Registo do consentimento RGPD, através de uma indicação Sim/Não.
- Numeração sequencial automática.

### Artigos

Gestão do catálogo de artigos utilizados nas propostas e encomendas.

- Referência única por artigo.
- Designação e descrição.
- Preço de venda e preço de custo.
- Associação a uma taxa de IVA.
- Fotografia do artigo.
- Estado ativo ou inativo.
- Armazenamento privado das imagens.

## 4. Gestão comercial: propostas e encomendas

A aplicação implementa um fluxo integrado entre propostas comerciais, encomendas de clientes e encomendas de fornecedores.

### Propostas comerciais

Permite criar propostas associadas a clientes, com várias linhas de artigos.

Cada proposta inclui:

- Numeração sequencial automática.
- Cliente associado.
- Data da proposta e prazo de validade.
- Artigos, quantidades e preços.
- Fornecedor opcional por linha.
- Preço de custo associado a cada artigo.
- Taxa e valor de IVA.
- Subtotais e totais.
- Estado de rascunho ou fechado.

Os cálculos financeiros são realizados no backend. Os preços e as taxas de IVA são guardados como valores históricos nas linhas da proposta, evitando que alterações posteriores aos artigos ou às taxas de IVA modifiquem documentos já criados.

### Exportação de propostas para PDF

Geração de documentos PDF com apresentação estruturada e identidade visual da empresa.

Os documentos incluem:

- Logótipo e dados da empresa.
- Identificação do cliente.
- Número e datas da proposta.
- Discriminação dos artigos e respetivos valores.
- Subtotais e totais.
- Discriminação do IVA por taxa.

### Encomendas de clientes

As propostas fechadas podem ser convertidas em encomendas de clientes.

A aplicação permite também criar encomendas diretamente, sem necessidade de uma proposta anterior.

Funcionalidades:

- Numeração sequencial própria.
- Associação a clientes.
- Gestão de linhas de artigos.
- Cálculo de subtotais, IVA e totais.
- Associação opcional de fornecedores e preços de custo.
- Exportação para PDF.
- Fecho de encomendas.
- Proteção contra conversões duplicadas.
- Bloqueio de alterações e eliminações após o fecho.

### Encomendas de fornecedores

A partir de uma encomenda de cliente fechada, é possível gerar automaticamente as encomendas destinadas aos fornecedores.

O processo:

1. Identifica as linhas de artigos que possuem fornecedor associado.
2. Agrupa os artigos de acordo com o respetivo fornecedor.
3. Cria uma encomenda independente para cada fornecedor.
4. Preserva as quantidades, preços de custo e taxas de IVA.
5. Regista as encomendas geradas sem duplicar conversões anteriores.

A operação é executada através de uma transação na base de dados, garantindo que o processo é concluído integralmente ou revertido em caso de falha.

## 5. Gestão financeira

### Faturas de fornecedores

Gestão das faturas recebidas dos fornecedores, com possibilidade de associação às respetivas encomendas.

Informação e funcionalidades:

- Fornecedor associado.
- Número da fatura.
- Data de emissão e vencimento.
- Valor total.
- Associação opcional a uma encomenda de fornecedor.
- Upload do documento da fatura.
- Upload do comprovativo de pagamento.
- Controlo do estado pendente ou pago.
- Validação da associação entre fornecedor e encomenda.
- Proteção de faturas após o pagamento.

Os documentos são armazenados em diretórios privados, fora da pasta pública da aplicação.

### Pagamentos e envio de comprovativos

Implementação de um processo interativo para registar o pagamento de faturas.

Ao marcar uma fatura como paga, o utilizador pode optar por enviar o comprovativo ao fornecedor por email.

O processo permite:

- Anexar um novo comprovativo ou utilizar um ficheiro existente.
- Escolher se pretende enviar o comprovativo por email.
- Gerar automaticamente a mensagem com o conteúdo definido no briefing.
- Incorporar o logótipo da empresa no email.
- Anexar o comprovativo de pagamento.
- Atualizar o estado da fatura para paga.

O registo do pagamento é separado do envio do email, evitando que uma falha no serviço de correio eletrónico reverta um pagamento já registado.

### Contas bancárias

Gestão das contas bancárias da empresa.

- Identificação da conta.
- Associação ao respetivo banco.
- Registo do IBAN.
- Proteção dos dados bancários através de encriptação.
- Verificação de unicidade do IBAN através de um hash.
- Proteção contra eliminação de contas com movimentos associados.

### Conta corrente de clientes

Registo dos movimentos financeiros associados a cada cliente.

O sistema suporta:

- Movimentos de débito e crédito.
- Associação opcional a encomendas.
- Cálculo automático do saldo.
- Consulta do histórico de movimentos.
- Registo sequencial de operações.

A conta corrente segue um modelo *append-only*: os movimentos existentes não são editados ou eliminados. Quando é necessário corrigir um movimento, deve ser registado um movimento inverso.

### Arquivo digital

Repositório centralizado para documentos da empresa.

- Upload de documentos.
- Associação a entidades.
- Identificação e descrição dos ficheiros.
- Validação do tipo e tamanho dos ficheiros.
- Armazenamento privado.
- Download através de rotas autenticadas e protegidas por permissões.

## 6. Calendário e ordens de trabalho

### Calendário

Calendário interativo desenvolvido com **FullCalendar v6**, integrado na aplicação.

Funcionalidades:

- Visualização mensal, semanal e diária.
- Criação e edição de eventos.
- Associação opcional a entidades.
- Definição do tipo e ação do evento.
- Data, hora e duração.
- Gestão do estado do evento.
- Filtros por utilizador e entidade.

### Partilha e conhecimento de eventos

O calendário permite associar outros utilizadores aos eventos através de dois níveis de participação:

- **Partilha:** permite ao utilizador participar na gestão e edição do evento.
- **Conhecimento:** permite consultar o evento sem autorização para o alterar.

A aplicação controla a visibilidade e as operações disponíveis de acordo com o utilizador e as respetivas permissões.

### Ordens de trabalho

Gestão das tarefas e intervenções operacionais da empresa.

Cada ordem de trabalho pode incluir:

- Numeração sequencial automática.
- Cliente associado.
- Encomenda de cliente opcional.
- Técnico responsável.
- Título e descrição.
- Data agendada.
- Prioridade.
- Estado.
- Observações.
- Data de conclusão.

As prioridades disponíveis são:

- Baixa.
- Normal.
- Alta.
- Urgente.

Os estados possíveis são:

- Pendente.
- Em progresso.
- Concluída.
- Cancelada.

As ordens concluídas ou canceladas deixam de permitir alterações e eliminações, preservando o histórico da operação.

## 7. Auditoria e configurações

### Logs de atividade

Sistema de auditoria implementado com **Spatie Laravel Activitylog**.

Regista automaticamente operações relevantes realizadas na aplicação, incluindo alterações em entidades, contactos, artigos, propostas, encomendas, faturas, utilizadores e outras áreas importantes.

A informação registada pode incluir:

- Data e hora.
- Utilizador responsável.
- Menu ou modelo associado.
- Ação executada.
- Endereço IP.
- Sistema operativo.
- Navegador e dispositivo.

O sistema inclui também o registo de autenticações.

Os campos sensíveis, como palavras-passe e dados fiscais encriptados, são excluídos dos registos de atividade.

Os logs são apresentados numa área de consulta com filtros por utilizador, ação, endereço IP e texto, sem funcionalidades de edição ou eliminação através da interface.

### Configurações da empresa

Gestão centralizada da identidade e dos dados da empresa.

Permite configurar:

- Nome da empresa.
- Logótipo.
- Número de identificação fiscal.
- Morada.
- Código postal e localidade.
- Contactos e restantes dados fiscais disponíveis.

A informação é utilizada em diferentes áreas da aplicação, nomeadamente:

- Ecrã de autenticação.
- Barra lateral e identidade visual.
- Documentos PDF.
- Emails de pagamento.

Desta forma, as alterações efetuadas nas configurações refletem-se automaticamente nos componentes que utilizam os dados da empresa.

---

# Tecnologias utilizadas

O projeto utiliza tecnologias modernas para o desenvolvimento de aplicações web, separando as responsabilidades entre backend, frontend, base de dados e serviços auxiliares.

| Tecnologia | Utilização |
|---|---|
| PHP 8.3 | Linguagem do backend |
| Laravel 12 | Framework principal e lógica de negócio |
| Laravel Fortify | Autenticação e gestão de segurança das contas |
| Vue 3 | Construção da interface |
| TypeScript | Tipagem estática no frontend |
| Inertia.js v2 | Integração entre Laravel e Vue |
| TailwindCSS | Estilização da interface |
| Shadcn Vue | Componentes de interface |
| Radix Vue | Componentes acessíveis e interativos |
| MySQL | Sistema de gestão de base de dados |
| Spatie Laravel Permission | Gestão de funções e permissões |
| Spatie Laravel Activitylog | Registo de atividade e auditoria |
| Barryvdh Laravel DomPDF | Geração de documentos PDF |
| FullCalendar v6 | Calendário interativo |
| Vite | Compilação e gestão dos recursos frontend |
| Vitest / PHPUnit | Testes automatizados, conforme a suite utilizada |

---

# Requisitos do sistema

Antes de instalar a aplicação, é necessário ter os seguintes componentes disponíveis:

| Componente | Versão mínima |
|---|---|
| PHP | 8.3 |
| Composer | Versão compatível com as dependências do projeto |
| Node.js | Versão compatível com as dependências npm |
| NPM | Incluído com o Node.js |
| MySQL | Versão compatível com Laravel 12 |

### Extensões PHP

A instalação do Laravel e das dependências pode exigir extensões PHP como:

- `Ctype`
- `cURL`
- `DOM`
- `Fileinfo`
- `Filter`
- `Hash`
- `Mbstring`
- `OpenSSL`
- `PDO`
- `PDO_MySQL`
- `Session`
- `Tokenizer`
- `XML`

---

# Instalação e configuração

## 1. Obter o projeto

Clonar o repositório ou aceder à pasta onde se encontra o projeto:

```bash
git clone <URL_DO_REPOSITORIO>
cd gestao
```

Caso o projeto já esteja disponível localmente, basta aceder à respetiva pasta.

## 2. Instalar as dependências PHP

Executar:

```bash
composer install
```

Este comando instala as dependências definidas no ficheiro `composer.json`.

## 3. Instalar as dependências JavaScript

Executar:

```bash
npm install
```

Este comando instala os pacotes necessários para o frontend.

## 4. Configurar o ambiente

Criar o ficheiro `.env` a partir do exemplo disponibilizado:

```bash
cp .env.example .env
```

Gerar a chave de encriptação da aplicação:

```bash
php artisan key:generate
```

## 5. Configurar a base de dados

Criar uma base de dados MySQL e configurar as respetivas credenciais no ficheiro `.env`.

Exemplo:

```env
APP_NAME="Sistema de Gestão"
APP_ENV=local
APP_DEBUG=true
APP_URL=https://gestao.test

APP_LOCALE=pt_PT
APP_FALLBACK_LOCALE=pt_PT
APP_FAKER_LOCALE=pt_PT

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gestao_db
DB_USERNAME=root
DB_PASSWORD=
```

Ajustar as credenciais de acordo com a configuração local do MySQL.

**Nota:** A aplicação utiliza armazenamento privado para documentos e ficheiros sensíveis. Estes ficheiros não devem ser colocados diretamente na pasta pública do servidor.

## 6. Executar as migrações e os seeders

Depois de configurar a ligação à base de dados, executar:

```bash
php artisan migrate:fresh --seed
```

Este comando:

- Recria as tabelas da base de dados.
- Executa todas as migrações.
- Insere os dados de referência.
- Cria as funções e permissões.
- Cria o utilizador administrador.
- Cria contas de demonstração para os restantes perfis.

**Atenção:** `migrate:fresh` elimina todas as tabelas existentes na base de dados selecionada. Deve ser utilizado apenas numa instalação inicial ou num ambiente de desenvolvimento, nunca numa base de dados com informação que se pretenda preservar.

## 7. Executar a aplicação

Para iniciar o servidor de desenvolvimento do Laravel:

```bash
php artisan serve
```

Noutro terminal, iniciar o Vite:

```bash
npm run dev
```

A aplicação ficará disponível no endereço apresentado pelo servidor Laravel.

Caso seja utilizado um ambiente local como o Laragon, configurar o domínio e o HTTPS de acordo com o ambiente instalado.

## 8. Compilar para produção

Para gerar os recursos estáticos otimizados:

```bash
npm run build
```

Este comando compila os recursos frontend para utilização em produção.

---

# Credenciais de demonstração

Após executar os seeders, ficam disponíveis quatro contas de demonstração para testar os diferentes níveis de acesso.

| Perfil | Email | Palavra-passe |
|---|---|---|
| Administrador | `admin@gestao.test` | `password` |
| Gestor Comercial | `comercial@gestao.test` | `password` |
| Financeiro | `financeiro@gestao.test` | `password` |
| Operacional | `operacional@gestao.test` | `password` |

### Recomendações

- Utilizar a conta de administrador para consultar todas as funcionalidades.
- Utilizar a conta de gestor comercial para testar os módulos comerciais.
- Utilizar a conta financeira para testar a gestão de faturas e pagamentos.
- Utilizar a conta operacional para testar o calendário e as ordens de trabalho.

Estas credenciais destinam-se exclusivamente a ambientes de demonstração e desenvolvimento. Devem ser alteradas antes de qualquer utilização em produção.

---

# Testes e validação

O projeto inclui uma suite de testes automatizados de backend, complementada pela validação estática do TypeScript.

### Testes automatizados

Executar a suite completa:

```bash
php artisan test
```

Os testes de integração e funcionalidades validam:
- Autenticação e controlo de acessos.
- Gestão de utilizadores, funções e permissões.
- Regras de negócio e validações dos módulos.
- Integridade e consistência da base de dados.
- Segurança dos uploads e armazenamento privado.
- Geração de documentos PDF.
- Conversões entre propostas e encomendas.
- Pagamentos e envio de emails.
- Calendário, ordens de trabalho e auditoria.

### Validação TypeScript

Verificar a tipagem dos componentes Vue, propriedades, formulários e composables:

```bash
npx vue-tsc --noEmit
```

### Compilação de produção

```bash
npm run build
```

### Resultados da validação final

| Verificação | Resultado |
|---|---:|
| Testes automatizados | 169 aprovados |
| Asserções | 554 |
| Erros no `vue-tsc` | 0 |
| Compilação de produção | Concluída com sucesso |
| Migrações executadas | 28 |

---

# Segurança e proteção de dados

A segurança foi considerada durante o desenvolvimento dos diferentes módulos da aplicação.

Entre as principais medidas implementadas encontram-se:

### Proteção de dados sensíveis

- Encriptação dos NIF das entidades na base de dados.
- Encriptação dos IBAN das contas bancárias.
- Utilização de hashes SHA-256 para garantir a unicidade dos valores encriptados.
- Exclusão de informação sensível dos registos de atividade.

### Controlo de acessos

- Autenticação através do Laravel Fortify.
- Autenticação de dois fatores.
- Verificação de permissões no backend.
- Separação de responsabilidades por funções.
- Filtragem dinâmica dos menus no frontend.
- Proteção das operações de consulta, criação, atualização e eliminação.

### Armazenamento de ficheiros

- Documentos, comprovativos, imagens e outros ficheiros privados são armazenados fora da pasta pública da aplicação.
- Os nomes físicos dos ficheiros não expõem diretamente os nomes originais.
- Os downloads são realizados através de rotas protegidas.
- Os ficheiros são sujeitos a validação de tipo e tamanho.
- O acesso depende da autenticação e das permissões correspondentes.

### Integridade dos dados

- Validação dos dados recebidos no backend.
- Utilização de transações nas operações que envolvem várias alterações relacionadas.
- Restrições de integridade referencial na base de dados.
- Proteção contra conversões duplicadas.
- Preservação dos valores históricos dos documentos comerciais.
- Bloqueio de alterações em documentos e movimentos que já não podem ser modificados.

---

# Estrutura geral do projeto

A aplicação segue a estrutura convencional do Laravel, com separação entre a lógica de negócio, os modelos, os controladores, os pedidos de validação e a interface Vue.

| Diretório | Responsabilidade |
|---|---|
| `app/Http/Controllers/` | Controladores responsáveis pelas operações e respostas da aplicação. |
| `app/Http/Requests/` | Validação e autorização dos dados recebidos. |
| `app/Models/` | Modelos Eloquent e relações com a base de dados. |
| `app/Services/` | Serviços responsáveis por operações e regras de negócio específicas. |
| `database/migrations/` | Definição da estrutura e evolução da base de dados. |
| `database/seeders/` | Dados iniciais, funções, permissões e contas de demonstração. |
| `resources/js/components/` | Componentes reutilizáveis da interface. |
| `resources/js/composables/` | Composables Vue para lógica reutilizável. |
| `resources/js/layouts/` | Estruturas e layouts da aplicação. |
| `resources/js/pages/` | Páginas dos diferentes módulos. |
| `resources/views/` | Templates Blade, incluindo documentos PDF e emails. |
| `resources/css/` | Estilos e configuração visual. |
| `routes/` | Definição das rotas da aplicação. |
| `storage/app/private/` | Armazenamento privado de documentos e ficheiros. |
| `tests/Feature/` | Testes de integração e funcionalidades da aplicação. |

---

## Licença

Este projeto foi desenvolvido no âmbito do estágio realizado na INOVCORP.

O objetivo consistiu no desenvolvimento de uma aplicação de gestão empresarial integrada, aplicando os conhecimentos adquiridos durante a formação e aprofundando competências em Laravel, Vue.js, TypeScript, bases de dados, segurança e desenvolvimento de aplicações web.

O projeto representa o trabalho técnico desenvolvido durante o estágio, abrangendo a análise, implementação, integração e validação dos diferentes módulos da aplicação.