# 🐾 PetLife

## 📌 Sobre o Projeto

O **PetLife** é uma aplicação web que combina organização de tarefas, gerenciamento de rotina e gamificação por meio de animais de estimação virtuais.

O objetivo do projeto é incentivar a produtividade e a organização pessoal de maneira interativa, permitindo que os usuários gerenciem suas atividades diárias enquanto cuidam de seus pets virtuais.

A aplicação transforma a conclusão de tarefas em recompensas que podem ser utilizadas para atender às necessidades dos animais, criando uma experiência que une produtividade e diversão.

### ✨ Principais funcionalidades

- **Gerenciamento de usuários:** cadastro, autenticação, recuperação de senha e gerenciamento de perfil.
- **Gerenciamento de pets:** cadastro, personalização, imagem, arquivamento, restauração e exclusão de animais.
- **Gerenciamento de tarefas:** criação, edição, conclusão, cancelamento e recorrência de atividades.
- **Gamificação:** necessidades de fome, sede e felicidade dos pets, além de alteração de humor.
- **Sistema de recompensas:** obtenção de alimentos e água ao concluir tarefas e utilização desses itens para cuidar dos animais.
- **Inventário:** controle da quantidade de alimentos e água disponíveis.
- **Acompanhamento de progresso:** indicadores de tarefas concluídas, pendentes e atrasadas, histórico e filtros por período e animal.
- **Desenvolvimento dos pets:** registro de marcos e acontecimentos importantes.
- **Tema visual:** suporte aos modos claro e escuro.

## 👥 Integrantes

- **Emanuel Santos da Silva** — N° 13
- **Lucas Aureliano de Souza** — N° 27

## 🛠️ Tecnologias Utilizadas

### Backend
- PHP 8.4
- Laravel 13
- MySQL 8

### Frontend
- JavaScript
- Vue.js 3
- Inertia.js
- Tailwind CSS 4
- Vite 8

### Testes
- Pest / PHPUnit
- Vitest

### Ferramentas
- Composer
- Node.js
- NPM
- Git
- GitHub

## 📋 Pré-requisitos

Antes de executar o projeto, é necessário instalar:

| Tecnologia | Versão recomendada |
|---|---|
| PHP | 8.3 ou superior |
| Composer | Versão compatível com Laravel 13 |
| MySQL | 8.0 ou superior |
| Node.js | Versão LTS compatível com as dependências |
| NPM | Incluído na instalação do Node.js |
| Git | Versão atual |

Também é necessário possuir as extensões PHP exigidas pelo Laravel e pelas dependências do projeto.

## 🚀 Como executar o projeto

### 1. Clonar o repositório

Abra o terminal e execute:

```bash
git clone https://github.com/emanuel-backend/petlife.git
```

### 2. Entrar na pasta do projeto

```bash
cd petlife
```

### 3. Instalar as dependências do backend

Utilize o Composer:

```bash
composer install
```

### 4. Instalar as dependências do frontend

Execute:

```bash
npm ci
```

### 5. Configurar as variáveis de ambiente

Crie o arquivo `.env` a partir do modelo disponibilizado:

```bash
cp .env.example .env
```

Gere a chave de segurança da aplicação:

```bash
php artisan key:generate
```

### 6. Configurar o banco de dados

Primeiro, inicie o serviço MySQL e crie um banco de dados chamado `petlife`.

Depois, abra o arquivo `.env` e configure os dados de conexão:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=petlife
DB_USERNAME=seu_usuario
DB_PASSWORD=sua_senha
```

Substitua `seu_usuario` e `sua_senha` pelas credenciais configuradas no seu MySQL.

### 7. Criar as tabelas do banco de dados

Com o banco configurado, execute:

```bash
php artisan migrate
```

Esse comando executa as migrations do Laravel e cria a estrutura necessária para o funcionamento da aplicação.

### 8. Configurar o armazenamento de imagens

Execute:

```bash
php artisan storage:link
```

Esse comando cria o link público utilizado para disponibilizar arquivos armazenados pela aplicação, como imagens dos pets.

### 9. Executar a aplicação

Para iniciar o projeto, abra dois terminais na pasta `petlife`.

**Terminal 1 — Servidor Laravel:**

```bash
php artisan serve
```

O servidor ficará disponível em:

```text
http://127.0.0.1:8000
```

**Terminal 2 — Servidor de desenvolvimento do frontend:**

```bash
npm run dev
```

Mantenha os dois terminais em execução enquanto estiver utilizando a aplicação.

### 10. Acessar o PetLife

Abra o navegador e acesse:

**http://127.0.0.1:8000**

A partir desse endereço, será possível acessar a aplicação e realizar o cadastro de usuário.

## 🧪 Executar os testes

O projeto possui testes automatizados para verificar o funcionamento das funcionalidades implementadas.

**Backend:**

```bash
php artisan test
```

**Frontend:**

```bash
npm test -- --run
```

## 📁 Estrutura do projeto

O backend utiliza uma organização modular, separando as funcionalidades e responsabilidades da aplicação.

```text
petlife/
├── app/
│   ├── Modules/
│   │   ├── Focus/
│   │   ├── Pets/
│   │   ├── Progress/
│   │   └── Tasks/
│   ├── Models/
│   └── Providers/
│
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
│
├── resources/
│   └── js/
│       ├── Components/
│       ├── Layouts/
│       └── Pages/
│
├── routes/
├── tests/
│   ├── Feature/
│   └── Frontend/
│
├── public/
├── composer.json
├── package.json
└── README.md
```

## 💡 Considerações finais

O PetLife foi desenvolvido com a proposta de tornar a organização pessoal mais motivadora por meio da gamificação.

Ao integrar gerenciamento de tarefas, acompanhamento de progresso e cuidados com animais virtuais, o projeto busca incentivar a criação de hábitos produtivos de forma interativa.

---
**PetLife — Organize sua rotina, conquiste seus objetivos e cuide do seu pet!** 🐾
