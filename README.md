# 🏋️ UpSoluctions Gym

Sistema web de **gestão de academias com múltiplas unidades**, desenvolvido com Laravel.

Centraliza em um único painel: unidades, alunos, instrutores, funcionários, planos, matrículas, financeiro, presença, exercícios, fichas de treino, avaliações físicas, comunicados, mensagens e relatórios. Todo o sistema também está disponível por uma **API REST com JWT**.

> 🚧 **Status:** em desenvolvimento ativo. Funcionalidades principais concluídas e cobertas por testes automatizados.

![Demonstração](docs/gymcontrol-demo.gif)

---

## 📑 Sumário

- [Perfis de acesso](#-perfis-de-acesso)
- [Funcionalidades](#-funcionalidades)
- [Stack](#️-stack)
- [Instalação](#-instalação)
- [Produção](#-produção)
- [API](#-api)
- [Testes e qualidade](#-testes-e-qualidade)
- [Estrutura do projeto](#-estrutura-do-projeto)
- [Pendências](#-pendências)

---

## 👥 Perfis de acesso

O acesso é controlado **por perfil e por unidade**. Os dados são filtrados no servidor, tanto nas telas quanto na API.

| Perfil | Escopo | Principais permissões |
| --- | --- | --- |
| **Administrador** | Todas as unidades | Acesso total, configurações gerais, unidades, planos gerais, estornos e exclusões |
| **Gestor (manager)** | Unidades que gerencia | Alunos, instrutores, funcionários, planos da unidade, matrículas, financeiro, presença, treinos, avaliações e relatórios |
| **Financeiro** | Própria unidade | Lançamentos, recebimentos e fluxo de caixa da unidade (via API) |
| **Instrutor** | Própria unidade | Seus alunos, fichas de treino, avaliações físicas e presença da unidade |
| **Aluno** | Próprios dados | Perfil, matrícula, parcelas, treino, avaliações, frequência, comunicados e mensagens |

Regras importantes:

- O cadastro público está desabilitado: usuários são criados pela administração e recebem um e-mail para definir a senha.
- Gestores, financeiro e instrutores nunca acessam dados de outras unidades.
- Planos podem ser **gerais** (todas as unidades, só o administrador altera) ou **de uma unidade** (gerenciados pelo gestor dela).

---

## ✅ Funcionalidades

| Módulo | Recursos |
| --- | --- |
| **Unidades** | Cadastro, ativação, logo e favicon próprios, exportação de dados |
| **Alunos** | Cadastro com validação de CPF e telefone, histórico de matrículas, treinos, avaliações e frequência |
| **Instrutores e funcionários** | Cadastro, vínculo à unidade, exclusão lógica com registro em log |
| **Usuários** | Gestão de perfil, unidade e status |
| **Planos** | Valor, duração, parcelamento, promoções por período e vínculo opcional à unidade |
| **Matrículas** | Criação, alteração de plano, suspensão e cancelamento, com geração automática das parcelas |
| **Financeiro** | Receitas, despesas fixas e variáveis, recebimentos, estornos, auditoria, fluxo de caixa, inadimplência e recibos (A4 e bobina de 80 mm) |
| **Status do aluno** | Ativação e inativação automáticas conforme a matrícula e a situação financeira |
| **Presença** | Registro pela recepção e pelo próprio aluno, em qualquer unidade ativa, com histórico por período |
| **Exercícios** | Grupo muscular, equipamento, instruções, imagem e vídeo |
| **Fichas de treino** | Exercícios com séries, repetições, carga e descanso, e histórico por aluno |
| **Avaliações físicas** | Medidas corporais, IMC, histórico e comparação da evolução |
| **Comunicados** | Publicação por período, perfil e unidade, com leitura individual |
| **Mensagens** | Mensagens diretas, para a unidade e para a recepção, com respostas e responsável automático |
| **Notificações** | Mensalidade vencendo ou vencida, matrícula expirando, nova ficha, nova avaliação e comunicados |
| **Dashboards** | Indicadores por perfil, gráficos de alunos e finanças, vencimentos e ponto de equilíbrio |
| **Relatórios** | Financeiro, fluxo de caixa, inadimplência, alunos, matrículas, presença e avaliações, com exportação CSV, Excel e PDF |
| **Configurações** | Nome, cores, logo, favicon, moeda, formato de data e fuso horário |
| **PWA** | Manifesto e service worker para instalação no celular |

---

## 🛠️ Stack

| Camada | Tecnologias |
| --- | --- |
| Backend | PHP 8.5, Laravel 13 |
| Frontend | Blade, AdminLTE (Bootstrap 5), Alpine.js, Tailwind CSS, Vite |
| Banco de dados | MySQL / MariaDB (SQLite nos testes) |
| API | REST versionada, JWT (`firebase/php-jwt`), OpenAPI / Swagger UI |
| Filas e agendamentos | Filas em banco de dados e Laravel Scheduler |
| Qualidade | Pest, Laravel Pint, GitHub Actions |
| Infraestrutura | Docker Compose (app, worker, scheduler, MySQL, Redis e backup) |

---

## 🚀 Instalação

### Pré-requisitos

PHP 8.5, Composer, Node.js, npm e MySQL.

### 1. Clonar e instalar as dependências

```bash
git clone https://github.com/filipe-csilva/UpSoluctions-Gym.git
cd UpSoluctions-Gym
composer install
npm install
```

### 2. Configurar o ambiente

```bash
cp .env.example .env        # no Windows: copy .env.example .env
php artisan key:generate
```

Ajuste o `.env`:

```env
APP_LOCALE=pt_BR

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=upsoluctions_gym
DB_USERNAME=seu_usuario
DB_PASSWORD=sua_senha

# Obrigatória para a API e para o painel, com pelo menos 32 caracteres
JWT_SECRET=gere-uma-chave-longa-e-aleatoria
```

Para gerar uma `JWT_SECRET` segura:

```bash
php -r "echo bin2hex(random_bytes(32));"
```

### 3. Criar o banco

```bash
php artisan migrate --seed
```

O seed cria a unidade **Matriz** e o administrador `admin@upsoluctions.com.br`. A senha inicial está definida em `database/seeders/DatabaseSeeder.php`: **troque-a no primeiro acesso**.

Seeders de demonstração, que podem ser executados separadamente:

```bash
php artisan db:seed --class=AcademyYearSimulationSeeder   # simulação com 24 meses de dados
php artisan db:seed --class=StudentDemoAccountSeeder      # conta de aluno para demonstração
```

### 4. Executar

```bash
composer dev
```

O comando sobe o servidor, o **worker da fila** e o Vite. O worker é necessário para o envio de e-mails e notificações.

Aplicação disponível em `http://127.0.0.1:8000`.

### Com Docker

```bash
docker compose up -d
```

Sobe a aplicação, o worker da fila, o scheduler, o MySQL e o Redis. Para gerar um backup do banco em `./backups`:

```bash
docker compose --profile backup run --rm backup
```

---

## 🌐 Produção

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan optimize
php artisan queue:restart
```

Checklist:

- `APP_ENV=production`, `APP_DEBUG=false` e `APP_URL` com HTTPS.
- `APP_KEY` e `JWT_SECRET` exclusivas e longas.
- Usuário próprio no MySQL, nunca `root`.
- O document root deve apontar para `public/`. Mantenha `.env` e `storage` fora da área pública.
- Configure o envio de e-mails (`MAIL_*`), usado no convite de senha e na recuperação de senha.
- Mantenha um worker da fila sempre ativo (por exemplo, com Supervisor):

  ```bash
  php artisan queue:work --tries=3 --timeout=120
  ```

- Configure o scheduler no Cron:

  ```cron
  * * * * * cd /caminho/do/projeto && php artisan schedule:run >> /dev/null 2>&1
  ```

Tarefas agendadas:

| Horário | Tarefa |
| --- | --- |
| 00:05 | Sincroniza o status dos alunos conforme matrícula e pagamentos |
| 08:00 | Envia as notificações de vencimentos e matrículas |

Após cada deploy, valide o login, os perfis, as permissões por unidade e a recuperação de senha.

---

## 🔌 API

- Base: `/api/v1`
- Autenticação: `POST /api/v1/auth/login` retorna um token JWT, enviado no cabeçalho `Authorization: Bearer <token>`.
- Documentação interativa: `/api/docs` (Swagger UI). Especificação: [`openapi.yaml`](openapi.yaml).
- Limites: 120 requisições por minuto por usuário autenticado. Login e recuperação de senha aceitam 6 tentativas por minuto.
- O logout revoga o token antes da expiração (`JWT_TTL`, em minutos).

O painel web consome a mesma API internamente, então as regras de acesso valem igualmente para as telas e para os clientes externos.

---

## 🧪 Testes e qualidade

```bash
php artisan test --compact      # suíte completa
vendor/bin/pint                 # padronização do código
```

A suíte tem **143 testes e 564 asserções**. Ela cobre autorização por perfil e por unidade, financeiro, matrículas, planos, presença, avaliações, mensagens, notificações, API e cabeçalhos de segurança. O GitHub Actions executa os testes e o Pint a cada envio.

Comandos úteis:

```bash
php artisan route:list --except-vendor           # rotas da aplicação
php artisan optimize:clear                       # limpa os caches
php artisan students:deactivate-overdue          # sincroniza o status dos alunos manualmente
php artisan notifications:dispatch-operational   # envia as notificações operacionais manualmente
```

---

## 📂 Estrutura do projeto

```text
app/
├── Console/Commands/       Comandos agendados e de manutenção
├── Enums/                  Perfis de usuário (UserRole)
├── Http/
│   ├── Controllers/        Telas web (consomem a API internamente)
│   ├── Controllers/Api/V1/ API REST versionada
│   ├── Middleware/         JWT, perfis e cabeçalhos de segurança
│   ├── Requests/           Validações
│   └── Resources/Api/V1/   Formato das respostas da API
├── Jobs/                   Processamento em fila
├── Models/
├── Notifications/          E-mail, banco, WhatsApp e push
├── Policies/               Regras de acesso por perfil e unidade
├── Rules/                  Validação de CPF e telefone
└── Services/               JWT, convite de senha, status dos alunos e identidade visual

database/
├── factories/
├── migrations/
└── seeders/

routes/
├── web.php                 Painel
├── api.php                 API v1
├── auth.php                Autenticação
└── console.php             Agendamentos

tests/Feature/              Testes de funcionalidades, autorização e API
```

---

## 📌 Pendências

- [ ] Ativar as integrações reais de WhatsApp e push (os canais existem e dependem de configuração).
- [ ] Renovação do token JWT (refresh) para os clientes móveis.
- [ ] Telas web do perfil Financeiro (hoje ele acessa o financeiro só pela API).
- [ ] Migrar as checagens de permissão restantes da API para Policies.
- [ ] Fazer as telas web acessarem o banco diretamente, sem passar pela API interna, para ganhar desempenho.
- [ ] Presença por QR Code, biometria ou integração com catracas.
- [ ] Redis para cache e filas em produção.
- [ ] Monitoramento e deploy automatizado.

O histórico detalhado das entregas está em [`TASKS.md`](TASKS.md).

---

## 👨‍💻 Desenvolvedor

**Filipe Silva**

## 📄 Licença

Licenciado sob a licença **MIT**. Consulte o arquivo [`LICENSE`](LICENSE).
