# 🌳 Rede Verde RMN (`rede.interamb.online`)

Plataforma web colaborativa de mapeamento urbano e arborização voltada exclusivamente para a malha da **Região Metropolitana de Natal (Natal, Parnamirim, Macaíba e Extremoz — RN)**. Os moradores podem cadastrar-se, autenticar-se com proteção anti-bot, fotografar árvores de suas ruas e fixar o ponto exato no mapa interativo com controle total (CRUD) e painel de indicadores por município.

---

## 🎯 Objetivos do Projeto

* **Mapeamento Colaborativo Georreferenciado:** Registro visual de espécies arbóreas urbanas com coordenadas validadas tanto no cliente (Leaflet) quanto no banco de dados (PostgreSQL + PostGIS).
* **Restrição Territorial Estrita:** Bloqueio geográfico (*Bounding Box* e validação de município) limitado à malha de **Natal, Parnamirim, Macaíba e Extremoz**.
* **Arquitetura Custo Zero (Serverless / BaaS + Edge):** Projetado para operar gratuitamente com alta disponibilidade utilizando **Supabase**, **Cloudflare (DNS, WAF, Turnstile, Tunnel/Pages)** e **PHP 8.2+**.
* **Segurança Orientada a Boas Práticas (OWASP / AppSec):** Implementação prática de 20 controles essenciais de proteção de aplicação, dados e infraestrutura.

---

## 🛠️ Stack Tecnológica

| Camada | Tecnologia | Função na Arquitetura |
| :--- | :--- | :--- |
| **Backend / BFF** | **PHP 8.2+ (Strict Types + cURL)** | Validação de payloads, verificação de *magic bytes* (`finfo`), proteção CSRF, Rate Limiting e comunicação segura com o BaaS. |
| **Banco & Geoprocessamento** | **Supabase (PostgreSQL + PostGIS)** | Armazenamento relacional e espacial (`GEOGRAPHY(Point, 4326)`), índices GIST e *Row Level Security* (RLS). |
| **Autenticação & Storage** | **Supabase Auth & Storage** | Hash de senhas com `bcrypt`, emissão de tokens JWT e bucket privado/público com limite rígido de 2 MB por imagem. |
| **Mapas & UI** | **HTML5, CSS3, JavaScript + Leaflet.js** | Renderização de mapa interativo com *OpenStreetMap*, trava de limites (`maxBounds`), dashboard de métricas e modal CRUD. |
| **Borda, DNS & Anti-Bot** | **Cloudflare (Proxy, SSL, Turnstile)** | Terminação TLS/HTTPS forçada, ocultação do IP de origem, proteção contra DDoS/bots e automação de *keep-alive* via GitHub Actions. |

---

## 🔒 Os 20 Pilares de Segurança Implementados

Este projeto aplica diretamente os seguintes controles de segurança de ponta a ponta:

1. **Ocultação de Chaves de API:** Credenciais isoladas em arquivo `.env` fora do diretório público (`public_html`).
2. **Repositório Limpo de Segredos:** `.gitignore` configurado para bloquear `.env`, logs e arquivos temporários.
3. **Uso Exclusivo da Chave Pública (`anon`):** A chave administrativa (`service_role`) nunca é exposta na aplicação; toda escrita depende do JWT do usuário autenticado.
4. **Row Level Security (RLS) Ativo:** Políticas habilitadas nas tabelas `profiles`, `trees` e no bucket `storage.objects`.
5. **Criptografia de Dados Sensíveis:** Tráfego protegido via TLS 1.3 na borda da Cloudflare e dados criptografados em repouso no Supabase.
6. **Autenticação Validada no Servidor:** Sessões vinculadas ao JWT emitido pelo Supabase Auth e verificadas a cada requisição de escrita.
7. **Bloqueio de Acesso Anônimo:** Políticas `WITH CHECK` e `USING` impedem alterações não autenticadas diretamente na API do banco.
8. **Isolamento entre Usuários (IDOR Prevention):** Políticas RLS garantem que o *Usuário A* jamais edite ou exclua registros pertencentes ao *Usuário B* (`auth.uid() = user_id`).
9. **Cookies de Sessão Seguros:** Sessões PHP configuradas com flags `HttpOnly`, `Secure` e `SameSite=Strict`, além de regeneração de ID no login (`session_regenerate_id`).
10. **Hash Seguro de Senhas:** Credenciais processadas nativamente com `bcrypt` pelo Supabase Auth.
11. **Limite de Tentativas (Rate Limiting):** Controle por IP (`CF-Connecting-IP`) limitando requisições de autenticação e operações CRUD.
12. **Proteção Contra Bots:** Integração nativa com **Cloudflare Turnstile** (validação *server-side* via `siteverify`).
13. **Consultas Parametrizadas:** Comunicação via PostgREST e codificação estrita de parâmetros (`rawurlencode` / JSON), eliminando riscos de SQL Injection.
14. **Validação Rigorosa de Entrada:** Verificação de tipos, comprimento de strings, lista fechada de municípios e coordenadas dentro do *Bounding Box* da RMN (`-6.0500` a `-5.6000` Lat / `-35.4800` a `-35.1500` Lng).
15. **Escape de Conteúdo do Usuário (Anti-XSS):** Sanitização via `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` no backend e manipulação segura via `textContent` nos popups do mapa.
16. **Restrição Estrita de Uploads:** Validação do MIME real pelos *magic bytes* do arquivo (`finfo_file`) no PHP + restrição no bucket do Supabase para `image/jpeg`, `image/png` e `image/webp` com teto de **2 MB**.
17. **Continuidade e Backup/Keep-Alive:** Workflow automatizado no GitHub Actions (`.github/workflows/keepalive.yml`) para manter o banco ativo e evitar hibernação por inatividade.
18. **Cabeçalhos de Segurança HTTP:** Envio de `Content-Security-Policy` (CSP), `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy` e `Permissions-Policy`.
19. **HTTPS Forçado:** Redirecionamento automático HTTP $\rightarrow$ HTTPS baseado no cabeçalho `X-Forwarded-Proto` da Cloudflare.
20. **Zero Dependências Vulneráveis de Terceiros:** Backend construído em PHP 8.2+ nativo sem pacotes externos desnecessários.

---

## 📂 Estrutura do Projeto

```text
rede-interamb/
├── .gitignore                  # Proteção contra vazamento de arquivos sensíveis
├── .env.example                # Modelo de variáveis de ambiente
├── schema_supabase.sql         # Script completo (PostGIS, Tabelas, RLS e Storage)
├── .github/
│   └── workflows/
│       └── keepalive.yml       # Automação periódica para evitar pausa do plano Free
├── rede_app/                   # Camada privada (fora da raiz pública da web)
│   ├── .env                    # Variáveis reais (não versionado)
│   └── src/
│       ├── config.php          # Carregador de ambiente e limites geográficos da RMN
│       ├── security.php        # Headers HTTP, Sessão, CSRF, Rate Limit e Turnstile
│       └── SupabaseClient.php  # Cliente HTTP cURL para Auth, PostgREST e Storage
└── public_html/
    └── rede/                   # Raiz pública do subdomínio rede.interamb.online
        ├── .htaccess           # Bloqueio de listagem e arquivos ocultos
        ├── index.php           # Dashboard, Mapa Leaflet, Feed e Modal de Edição
        ├── auth.php            # Controlador de Login, Cadastro e Logout
        └── api.php             # Endpoints CRUD (Create, Update, Delete) e Upload
```

---

## 🚀 Guia Rápido de Implantação

### 1. Banco de Dados (Supabase)
1. Crie um projeto gratuito no [Supabase](https://supabase.com).
2. Abra o **SQL Editor**, cole o conteúdo de `schema_supabase.sql` e execute-o.
3. Em **Authentication > Providers > Email**, desative *Confirm email* para liberar acesso imediato após o cadastro.
4. Em **Project Settings > API**, copie a `Project URL` e a chave `anon public`.

### 2. Rede e Anti-Bot (Cloudflare)
1. No painel DNS do domínio `interamb.online`, crie um registro apontando o subdomínio `rede` para o servidor de hospedagem com o **Proxy (nuvem laranja)** ativado.
2. Em **Turnstile**, crie um widget para `rede.interamb.online` e copie a **Site Key** e a **Secret Key**.

### 3. Aplicação (Hospedagem PHP 8.2+)
1. Envie a pasta `rede_app/` para um nível acima da pasta pública da web (ex.: `/home/usuario/rede_app/`).
2. Renomeie `.env.example` para `.env` dentro de `rede_app/` e preencha as 4 chaves obtidas nas etapas anteriores.
3. Envie o conteúdo de `public_html/rede/` para o diretório raiz do subdomínio `rede.interamb.online`.
4. No GitHub, adicione os *Secrets* `SUPABASE_URL` e `SUPABASE_ANON_KEY` em **Settings > Secrets and variables > Actions** para ativar o workflow `keepalive.yml`.

---

## 📄 Licença

Projeto desenvolvido para fins de portfólio técnico e mapeamento ambiental colaborativo na Região Metropolitana de Natal.