# Sistema de Agendamento para Clínica de Estética

Este é um sistema web completo para gerenciar agendamentos de uma clínica de estética, com integração com Google Calendar para as agendas dos profissionais e notificações automáticas via WhatsApp para os clientes.

## Funcionalidades

- **Autenticação Segura:** Sistema de login com 3 níveis de acesso (Administrador, Secretária, Esteticista).
- **Aprovação de Contas:** Novos usuários precisam ser aprovados por um administrador para acessar o sistema.
- **Integração com Google Calendar:** Cada esteticista tem sua agenda sincronizada com uma conta do Google Calendar.
- **Gestão de Agendamentos:** Crie, visualize, edite e remova agendamentos em uma interface de calendário visual.
- **Portal Público de Agendamento:** Uma página pública (`/schedule.php`) para que os clientes possam agendar horários sem precisar de login.
- **Notificações Automáticas via WhatsApp:** Lembretes são enviados 24 horas e 2 hours antes de cada agendamento (requer configuração de um cron job).
- **Design Mobile-First:** A interface é totalmente responsiva e se adapta a celulares, tablets e desktops.

## Pré-requisitos

Para instalar e rodar esta aplicação em seu servidor (ex: Hostinger), você precisará de:
- **PHP** (versão 8.0 ou superior)
- **MySQL** (ou MariaDB)
- **Composer** para gerenciar as dependências do PHP.

## Instalação

Siga os passos abaixo para configurar o ambiente de desenvolvimento e produção.

### 1. Upload e Instalação de Dependências

1.  **Faça o upload dos arquivos:** Envie todos os arquivos deste projeto para o diretório raiz do seu domínio no Hostinger (geralmente `public_html`).
2.  **Instale as dependências:** Acesse seu servidor via SSH (se disponível) ou use o terminal do Hostinger e navegue até a pasta do projeto. Execute o seguinte comando para instalar as bibliotecas necessárias:
    ```bash
    composer install
    ```

### 2. Configuração do Banco de Dados

1.  **Crie um Banco de Dados:** No hPanel da Hostinger, vá para "Bancos de Dados" e crie um novo banco de dados MySQL. Anote o nome do banco de dados, o usuário e a senha.
2.  **Importe o Schema:** No mesmo painel, acesse o "phpMyAdmin". Selecione seu banco de dados recém-criado, clique na aba "Importar" e faça o upload do arquivo `database/schema.sql` para criar todas as tabelas necessárias.
3.  **Configure a Conexão:** Abra o arquivo `src/Core/Database.php` e atualize as seguintes variáveis com as informações do seu banco de dados:
    ```php
    private $host = 'localhost'; // Geralmente 'localhost' na Hostinger
    private $db_name = 'SEU_NOME_DE_BANCO_DE_DADOS';
    private $username = 'SEU_USUARIO_DE_BANCO_DE_DADOS';
    private $password = 'SUA_SENHA_DE_BANCO_DE_DADOS';
    ```

### 3. Configuração das APIs

#### Google Calendar API (`credentials.json`)

Para que a integração com o Google Calendar funcione, você precisa de um arquivo de credenciais.

1.  **Acesse o Google Cloud Console:** Vá para [console.cloud.google.com](https://console.cloud.google.com/).
2.  **Crie um novo projeto:** Dê um nome para o seu projeto (ex: "Agendamentos Clínica").
3.  **Ative a Google Calendar API:** No menu de navegação, vá para "APIs e Serviços" > "Biblioteca". Procure por "Google Calendar API" e clique em "Ativar".
4.  **Configure a Tela de Consentimento OAuth:** Em "APIs e Serviços" > "Tela de consentimento OAuth", escolha o tipo "Externo" e preencha as informações solicitadas (nome do app, e-mail de suporte). Não é necessário enviar para verificação para usar em modo de teste.
5.  **Crie as Credenciais:**
    *   Vá para "APIs e Serviços" > "Credenciais".
    *   Clique em "Criar Credenciais" > "ID do cliente OAuth".
    *   Selecione "Aplicativo da Web" como tipo de aplicativo.
    *   Em **URIs de redirecionamento autorizados**, adicione o link para o seu script de callback. Exemplo: `https://seusite.com.br/public/google-callback.php`.
    *   Clique em "Criar".
6.  **Baixe o JSON:** Após a criação, uma janela pop-up mostrará seu ID de cliente e Chave Secreta. Clique em **"Fazer o download do JSON"**.
7.  **Renomeie e faça o upload:** Renomeie o arquivo baixado para `credentials.json` e coloque-o na **raiz do seu projeto**.

#### WhatsApp API

Este projeto usa um serviço simulado (`WhatsAppService`) que apenas registra as mensagens em um arquivo de log. Para enviar mensagens reais, você precisará contratar um provedor de API do WhatsApp (ex: Twilio) e editar o arquivo `src/Core/WhatsAppService.php`.

-   **Exemplo de modificação (conceitual):**
    ```php
    public function sendMessage($to, $message)
    {
        // Lógica para chamar a API do Twilio
        // $twilio = new Client('SEU_SID', 'SEU_AUTH_TOKEN');
        // $twilio->messages->create("whatsapp:$to", [
        //     "from" => "whatsapp:SEU_NUMERO_TWILIO",
        //     "body" => $message
        // ]);
        return true;
    }
    ```

### 4. Configuração do Servidor Web

Aponte o seu domínio para o diretório `public`. Na Hostinger, isso geralmente é feito na seção "Domínios" > "Redirecionamentos" ou ajustando o `Document Root` se você tiver um plano que permita isso. A maneira mais fácil é garantir que o `index.php` principal esteja dentro de `public_html`.

### 5. Configuração do Cron Job (Lembretes Automáticos)

Para que os lembretes do WhatsApp sejam enviados automaticamente, você precisa configurar um cron job.

1.  **Acesse o hPanel:** Vá para a seção "Avançado" > "Cron Jobs".
2.  **Crie um novo Cron Job:**
    *   Em **"Comando a ser executado"**, coloque o seguinte, ajustando o caminho para o seu projeto:
        ```bash
        /usr/bin/php /home/u123456789/domains/seusite.com.br/public_html/scripts/send_reminders.php
        ```
        (Você pode encontrar o caminho completo no seu painel Hostinger).
    *   Configure-o para rodar **a cada hora**. Selecione "Hora" no menu suspenso e deixe as outras opções como `*`.
3.  Clique em "Salvar". O script agora irá verificar e enviar lembretes automaticamente.

## Primeiro Login

Após a instalação, o primeiro usuário `admin` precisa ser criado manualmente no banco de dados ou você pode registrar uma conta e alterar a `role` e o `status` para `'admin'` e `'approved'` diretamente no phpMyAdmin.
