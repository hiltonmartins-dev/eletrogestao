-- Opcional: executar UMA VEZ após schema.sql, somente no banco novo para demonstração.
START TRANSACTION;
INSERT INTO suppliers(id,name,document,contact,email) VALUES
(1,'Elétrica Industrial Demo','FICTÍCIO-001','Equipe comercial','eletrica@example.test'),
(2,'Resinas e Isolantes Demo','FICTÍCIO-002','Atendimento','resinas@example.test'),
(3,'Ferramentas e EPI Demo','FICTÍCIO-003','Vendas','manutencao@example.test');
INSERT INTO cost_centers(id,code,name) VALUES (1,'SUB','Montagem de subestação'),(2,'CAB','Lançamento de cabos'),(3,'PAI','Montagem de painéis'),(4,'ALM','Almoxarifado');
INSERT INTO products(id,sku,name,category,unit,location,minimum,stock,avg_cost,track_lot) VALUES
(1,'ELE-001','Cabo de cobre 35 mm²','Cabos','m','A-01',50,150,42.50,0),
(2,'ELE-002','Disjuntor tripolar 100 A','Componentes elétricos','un','A-02',8,20,385,0),
(3,'ISO-001','Resina isolante epóxi','Isolantes','kg','Q-01',100,320,6.80,1),
(4,'ELE-003','Contator 32 A','Comando','un','B-01',20,15,98.90,0),
(5,'ELE-004','Terminal de compressão 35 mm²','Montagem','un','B-03',10,30,37.50,0),
(6,'EPI-001','Luva de proteção','Segurança','par','C-01',15,10,15.90,0),
(7,'ISO-002','Composto de vedação isolante','Isolantes','kg','Q-02',80,200,3.20,1),
(8,'ELE-005','Eletroduto galvanizado 1 polegada','Componentes elétricos','un','A-03',20,85,12.00,0);
INSERT INTO lots(id,product_id,code,expires_on,stock) VALUES
(1,3,'DEMO-H01',DATE_ADD(CURDATE(),INTERVAL 24 DAY),320),(2,7,'DEMO-S01',DATE_ADD(CURDATE(),INTERVAL 180 DAY),200);
INSERT INTO movements(product_id,lot_id,kind,quantity,unit_cost,total,stock_after,avg_after,supplier_id,document,notes,created_at) VALUES
(1,NULL,'IN',200,42.50,8500,200,42.50,1,'DEMO-001','Carga inicial fictícia',DATE_SUB(NOW(),INTERVAL 7 DAY)),
(2,NULL,'IN',20,385,7700,20,385,1,'DEMO-002','Carga inicial fictícia',DATE_SUB(NOW(),INTERVAL 6 DAY)),
(3,1,'IN',320,6.80,2176,320,6.80,2,'DEMO-003','Carga inicial fictícia',DATE_SUB(NOW(),INTERVAL 5 DAY)),
(4,NULL,'IN',15,98.90,1483.5,15,98.90,1,'DEMO-004','Carga inicial fictícia',DATE_SUB(NOW(),INTERVAL 4 DAY)),
(5,NULL,'IN',30,37.50,1125,30,37.50,3,'DEMO-005','Carga inicial fictícia',DATE_SUB(NOW(),INTERVAL 3 DAY)),
(6,NULL,'IN',10,15.90,159,10,15.90,3,'DEMO-006','Carga inicial fictícia',DATE_SUB(NOW(),INTERVAL 2 DAY)),
(7,2,'IN',200,3.20,640,200,3.20,2,'DEMO-007','Carga inicial fictícia',DATE_SUB(NOW(),INTERVAL 2 DAY)),
(8,NULL,'IN',85,12,1020,85,12,1,'DEMO-008','Carga inicial fictícia',DATE_SUB(NOW(),INTERVAL 1 DAY));
INSERT INTO movements(product_id,kind,quantity,unit_cost,total,stock_after,avg_after,center_id,document,recipient,notes) VALUES
(1,'OUT',50,42.50,2125,150,42.50,2,'REQ-DEMO-001','Equipe de cablagem','Lançamento de cabos fictício');
INSERT INTO assets(tag,name,serial_number,acquired_on,acquisition_cost,residual_value,useful_months,location,custodian,center_id,status) VALUES
('PAT-0001','Máquina de prensar terminais hidráulica','DEMO-B01',DATE_SUB(CURDATE(),INTERVAL 18 MONTH),18000,1800,120,'Subestação','Equipe de montagem',1,'Em uso'),
('PAT-0002','Megômetro digital','DEMO-M02',DATE_SUB(CURDATE(),INTERVAL 8 MONTH),6500,650,120,'Almoxarifado','Almoxarife',3,'Reserva'),
('PAT-0003','Notebook de inventário','DEMO-N03',DATE_SUB(CURDATE(),INTERVAL 12 MONTH),4200,0,60,'Almoxarifado','Equipe almoxarifado',4,'Em uso');
INSERT INTO payable_documents(id,supplier_id,center_id,document,description,category,total,issued_on) VALUES
(1,1,2,'NF-DEMO-001','Nota fictícia de cabos','Materiais',8500,DATE_SUB(CURDATE(),INTERVAL 7 DAY)),
(2,3,3,'FAT-DEMO-001','Locação de equipamento','Locação',2400,DATE_SUB(CURDATE(),INTERVAL 20 DAY)),
(3,2,1,'FAT-DEMO-002','Serviço de apoio técnico','Serviços',1200,DATE_SUB(CURDATE(),INTERVAL 10 DAY));
INSERT INTO payable_titles(document_id,installment,amount,due_on,paid_on,payment_method,payment_reference) VALUES
(1,1,4250,DATE_ADD(CURDATE(),INTERVAL 15 DAY),NULL,NULL,NULL),
(1,2,4250,DATE_ADD(CURDATE(),INTERVAL 45 DAY),NULL,NULL,NULL),
(2,1,1200,DATE_SUB(CURDATE(),INTERVAL 5 DAY),NULL,NULL,NULL),
(2,2,1200,DATE_ADD(CURDATE(),INTERVAL 25 DAY),NULL,NULL,NULL),
(3,1,1200,CURDATE(),CURDATE(),'PIX','DEMO-FICTÍCIO');
INSERT INTO audit_log(action,detail) VALUES ('DEMO','Carga de dados fictícios');
COMMIT;
