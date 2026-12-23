# EletroGestão — Gestão integrada de obras elétricas industriais

Projeto demonstrativo de Hilton Martins com apoio do ChatGPT, baseado na experiência de almoxarifado, compras e contas a pagar em obras elétricas industriais.

## Funcionalidades
- Materiais, fornecedores, frentes de obra, entrada, requisição, devolução vinculada, lotes, inventário físico e financeiro com custo médio.
- Patrimônio com depreciação gerencial linear e ferramentas por colaborador/matrícula (retirada e devolução).
- Compras: solicitação por item, cotações concorrentes com preço e prazo, escolha e aprovação por administrador, pedido numerado, recebimento integral via nota fiscal.
- Recebimento integrado: estoque + títulos a pagar na mesma transação. Parcelamento mensal em até 36 parcelas, com centavos distribuídos de forma exata.
- Contas a pagar: despesas avulsas, filtro de situação, vencimento, baixa integral da parcela pelo administrador, referência de pagamento, exportação CSV e impressão.
- Perfis administrador, operador e consulta; auditoria, senha com hash, CSRF, consultas parametrizadas.

## Instalação no XAMPP (PHP 8.1+ com PDO MySQL, MySQL 8 ou MariaDB 10.4+)
1. Extraia a pasta `eletrogestao` em `C:\xampp\htdocs`.
2. Inicie Apache e MySQL. No phpMyAdmin crie banco **eletrogestao** (utf8mb4).
3. Selecione o banco e importe `database/schema.sql`; opcionalmente importe `database/demo.sql` UMA vez, somente em banco novo.
4. Abra http://localhost/eletrogestao/setup.php. Crie o administrador com senha de pelo menos 12 caracteres; a chave fica vazia no localhost padrão. Depois faça login.
5. Execute o roteiro em `tests/ROTEIRO.md`.

## Hospedagem
Crie domínio e banco separados dos do AquaGestão. Importe schema.sql e demo.sql no banco novo. Envie o conteúdo da pasta (não a pasta externa) ao htdocs: app, assets, index.php, setup.php e .htaccess; mantenha também app/.htaccess. Não envie database, tests ou documentação à raiz pública. Configure app/config.php no servidor com host, banco, usuário, senha MySQL, porta e https_only=true. Defina setup_key com pelo menos 24 caracteres aleatórios privados. Abra setup.php via HTTPS e crie o administrador; exclua setup.php do servidor após a instalação. Crie conta de consulta para avaliação, sem compartilhar senha de administrador. Não publique credenciais em GitHub. Para configuração local alternativa, use app/config.local.php (ignorado no Git).
 
## Escopo e limites
Protótipo demonstrativo com dados fictícios. Cada pedido é de um material e recebe integralmente uma nota/documento exclusivo por fornecedor; não há pedidos multi-itens, recebimentos parciais, estorno de pagamentos, impostos, juros/descontos, anexos fiscais ou integração bancária. Pagamentos são registrados manualmente, não executados. Patrimônio e estoque de consumo são independentes. A aprovação e a baixa são restritas ao administrador. A depreciação é apenas gerencial. Testar e validar antes de uso produtivo.
