# Roteiro de testes — EletroGestão 1.0
Utilize uma instalação de demonstração e dados fictícios.
1. Login administrador, cadastrar fornecedor, material sem lote e frente de obra.
2. Compras: solicitar 10 unidades; registrar duas cotações (R$ 10 e R$ 12). Aprovar a primeira. Conferir pedido PC e valor R$ 100.
3. Receber integralmente com documento novo, 3 parcelas e vencimento no dia 31, se possível. Conferir estoque +10, custo médio, duas parcelas de R$ 33,33 e uma de R$ 33,34, vencimentos mensais ajustados ao último dia. Repetir recebimento: deve ser bloqueado.
4. Testar nota duplicada do mesmo fornecedor: transação deve falhar sem aumentar estoque nem gerar títulos duplicados.
5. Contas a pagar: registrar despesa de R$ 60 em 2 parcelas; conferir R$ 30 cada. Baixar uma pelo administrador, conferir status e total. Repetir baixa: bloqueio.
6. Criar conta consulta; verificar que não pode aprovar, cadastrar, receber, baixar ou retirar ferramenta. Operador pode registrar cotações, mas não aprovar ou baixar.
7. Saída de 4 unidades, devolução de 2; saldo deve subir 2. Tente devolver 3 adicionais: bloqueio.
8. Patrimônio: escolher um bem em Reserva. Retirar por matrícula, conferir situação Em uso; nova retirada deve ser bloqueada. Devolver em manutenção, conferir estado. Ajustar patrimônio de volta a Reserva após manutenção.
9. Testar entradas por lote, saída acima do saldo, lote vencido, ajustes físicos, exportações CSV, impressão, auditoria.
10. Testar navegação em celular e acesso em outro navegador HTTPS. Remover setup.php após criar administrador. Não use dados pessoais reais na avaliação.
