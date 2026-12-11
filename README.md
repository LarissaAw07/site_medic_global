# MedicGLOBAL 2.0 — novo site institucional

Site estático (HTML/CSS/JS sem framework), mobile first, gerado a partir de `src/`.

## Como usar

```bash
node build.js   # gera as páginas .html na raiz a partir de src/
node serve.js   # abre em http://localhost:8080
```

- `src/pages/*.html`: conteúdo de cada página (metadados SEO no cabeçalho `<!--@{...}@-->`)
- `src/partials/`: layout global (header, mega menus, rodapé, cookies), logo, cards de planos, mockup do app
- `src/data/site.json`: **fonte única** de telefones, WhatsApp, links de sistemas, PDFs e registro ANS
- `src/data/rn565.json`: histórico da RN 565 transcrito do site antigo; gera `rn565.html` e `rn565-agrupamento-AAAA.html` (via `src/gen-rn565.js`)
- `src/data/idss.json`: histórico do IDSS transcrito do site antigo (textos, notas e imagens em `assets/img/idss/`); gera `idss.html` e `idss-AAAA.html` (via `src/gen-idss.js`)
- `src/data/migracao.tsv`: inventário de migração; gera `mapa-de-migracao.html` (interno, noindex)
- `assets/css/main.css`: design system (tokens, grid 4/8/12, componentes)
- `assets/js/main.js`: navegação por necessidade, busca (Ctrl+K), filtros, formulários, consentimento LGPD, eventos GA4
- `assets/js/rede.js`: mapa da área de atuação (Leaflet + OpenStreetMap)
- `assets/js/rede-busca.live.js`: **busca ao vivo** (em uso) — Busca combinada e Busca avançada consultando o sistema oficial (app.medicglobal.com.br) a cada pesquisa, igual à página de prod (`rede_credenciada.php`). Como o sistema antigo não libera CORS, as chamadas passam por um proxy same-origin `/rede-api/` (local: embutido no `serve.js`; produção: `deploy/nginx-medicglobal-rede-api.conf`). Combinada usa `ajax_combinada_resultado.php`; a Avançada usa os endpoints dedicados `ajax_isolada_resultado_*.php` (plano, tipo, especialidade, qualificação, urgência), com nome (texto livre) e região (todos os bairros) pelo endpoint combinado.
- `assets/js/rede-busca.js`: versão anterior (fallback) que busca sobre o retrato estático `assets/data/rede.json`. Para voltar a ela, troque o `<script>` em `src/pages/rede-credenciada.html` (e `src/en/...`).
- `src/rede-sync.js`: baixa a rede do sistema oficial (app.medicglobal.com.br) e gera `assets/data/rede.json` — hoje só alimenta o fallback acima (local: `node src/rede-sync.js`)
- `assets/js/guia-medico.js`: **guia médico ao vivo** (igual `app.medicglobal.com.br/manual/`) — Tipo de guia → Estado → Cidade (carregada ao vivo de `buscacidade.php`) → "Visualizar manual", que gera o manual oficial (`manual.php`) e o exibe embutido num `<iframe>` (via `srcdoc`). O proxy `/guia-api/` (local: `serve.js`; produção: `deploy/nginx-medicglobal-guia-api.conf`) serve o sistema oficial same-origin e injeta um `<base>` para os assets (css/imagens/logos) carregarem de extremamedic. **"Todas as cidades" e "Todos os estados":** o `manual.php` oficial só gera guia de uma cidade, então nesses casos o guia busca o manual de cada cidade e os combina num documento único no cliente (uma capa, os blocos de todas as cidades, uma legenda e um rodapé; cidades sem prestadores são omitidas). Botões Imprimir (`iframe.print()`) e Abrir em nova aba (Blob).

## Painel administrativo (`/admin`)

Servidor Node sem dependências (`cms/`) que permite editar o conteúdo sem mexer no código: textos, títulos, imagens, links e CTAs de todas as páginas, SEO, notícias, logotipo/favicon, formulários (campos e destinos de envio) e Google Analytics. **Menu principal e rodapé (`src/partials/layout.html`) não são editáveis pelo painel.**

- **Só português no painel; inglês automático.** Cada campo alterado em português é traduzido para a página em `/en/` ao salvar (`cms/translate.js`: Google Tradutor por padrão; DeepL se `CMS_DEEPL_KEY` estiver definida). O resto do inglês continua o texto revisado de `src/en/`. Traduções ficam em cache em `<dados>/translations.json`. Se o tradutor falhar, o português é salvo e a tradução é tentada de novo ao salvar ou publicar.
- **Informação repetida muda junto.** Endereços, telefones, e-mails e links são dados compartilhados (`{{L.x}}` de `site.json`), editados dentro do próprio campo da página onde aparecem; o endereço completo e os links do mapa são remontados a partir de rua/bairro/cidade/UF/CEP. Textos iguais em outras páginas podem ser atualizados todos de uma vez.
- **Usuários:** até 3, cada um com as áreas que pode ver (o primeiro é o administrador principal). **Auditoria:** quem alterou o quê (antes → depois), com data e hora.

- As edições ficam em `CMS_DATA_DIR` (fora do repositório): `src/` nunca é alterado pelo painel e um deploy de código não apaga o que foi editado.
- Fluxo: salvar rascunho → visualizar → publicar (gera o site em `CMS_PUBLIC_DIR`). Cada publicação guarda a versão anterior.
- Cada edição guarda o valor original do campo: se o template mudar depois, ela só é aplicada se o elemento ainda existir (senão o painel avisa).
- Segurança: senha com hash scrypt, sessão no servidor (cookie HttpOnly/SameSite=Strict), token anti-CSRF, bloqueio após 5 erros, troca obrigatória da senha provisória, segredos (GA, SMTP, webhooks) cifrados com `CMS_SECRET_KEY`.

### Local

```bash
node cms/setup.js admin@medicglobal.com.br   # cria o administrador e mostra a senha provisória uma única vez
node cms/server.js                           # http://127.0.0.1:8788/admin (site com o conteúdo do painel em http://127.0.0.1:8788/)
```

### Produção (VPS) — uma vez

1. Node 22 ou 24 (LTS com suporte) na VPS; usuário de sistema `medicglobal`; pastas `/opt/medicglobal/app` (código), `/var/lib/medicglobal-cms` (dados, permissão 700) e a pasta atual do nginx (`VPS_PATH`) com escrita para `medicglobal`.
2. `/etc/medicglobal-cms.env` a partir de `deploy/medicglobal-cms.env.example` (gerar `CMS_SECRET_KEY` com `openssl rand -hex 32`).
3. Serviço: `deploy/medicglobal-cms.service` → `systemctl enable --now medicglobal-cms`.
4. nginx: criar as zonas de limite no `http {}` (ver o topo de `deploy/nginx-medicglobal-cms.conf`) e incluir `deploy/nginx-medicglobal-cms.conf` no `server {}` do site.
5. Administrador: `sudo -u medicglobal env $(cat /etc/medicglobal-cms.env | xargs) node /opt/medicglobal/app/cms/setup.js email@dominio` (anote a senha provisória exibida).
6. GitHub: segredos `VPS_APP_PATH=/opt/medicglobal/app` e `VPS_KNOWN_HOSTS` (identidade da VPS, gerada uma vez com `ssh-keyscan -p PORTA -H HOST`), variável `CMS_ENABLED=true` e permissão para o usuário do deploy rodar `sudo systemctl restart medicglobal-cms` sem senha. Com isso, o deploy envia o código e reinicia o serviço (que regera o site com o conteúdo do painel). Sem `CMS_ENABLED`, o deploy continua 100% estático, como antes.

## Pendências antes de publicar (detalhes em `mapa-de-migracao.html`)

1. Razão social e CNPJ (o rodapé tem um espaço reservado, sinalizado).
2. Vetor oficial do logo e arquivos WOFF2 da Agenor Neue.
3. Planos: diferença entre BLUE 300 e 400, segmentação, contratação e nº de registro de cada produto.
4. Telefones: todos os canais (central, autorizações, financeiro, comercial) usam o número único (35) 3435-4442, definido em `src/data/site.json`.
5. E-mail da ouvidoria no domínio antigo; nome e contato do DPO.
6. Política de Privacidade: texto-modelo, precisa de validação jurídica.
7. Programas de saúde, nomes dos 5 hospitais e textos dos posts marcados "Em atualização".
8. Destinos dos formulários (e-mail/webhook) e ID do GA4/GTM: configurar no painel (`/admin` › Formulários e Google Analytics).
9. Fotos provisórias (Unsplash): substituir por um banco de imagens próprio ou licenciado.
10. Portais em IP sem HTTPS (beneficiário legado, empresa, autorizador, boleto): avaliar migração.
