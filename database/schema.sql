-- Importe em um banco vazio selecionado no phpMyAdmin (MariaDB 10.4+ / MySQL 8+).
SET NAMES utf8mb4;
CREATE TABLE users (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL, role ENUM('admin','operator','viewer') NOT NULL DEFAULT 'viewer',
 active TINYINT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE suppliers (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL, document VARCHAR(30), contact VARCHAR(150), email VARCHAR(190)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE cost_centers (
 id INT AUTO_INCREMENT PRIMARY KEY, code VARCHAR(30) NOT NULL UNIQUE, name VARCHAR(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE products (
 id INT AUTO_INCREMENT PRIMARY KEY, sku VARCHAR(40) NOT NULL UNIQUE, name VARCHAR(150) NOT NULL,
 category VARCHAR(80) NOT NULL, unit VARCHAR(15) NOT NULL, location VARCHAR(100), minimum DECIMAL(15,3) NOT NULL DEFAULT 0,
 stock DECIMAL(15,3) NOT NULL DEFAULT 0, avg_cost DECIMAL(15,4) NOT NULL DEFAULT 0,
 track_lot TINYINT NOT NULL DEFAULT 0,
 CHECK (stock >= 0 AND avg_cost >= 0 AND minimum >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE lots (
 id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, code VARCHAR(60) NOT NULL, expires_on DATE NOT NULL,
 stock DECIMAL(15,3) NOT NULL DEFAULT 0, UNIQUE(product_id,code), FOREIGN KEY(product_id) REFERENCES products(id),
 CHECK (stock >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE movements (
 id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, lot_id INT NULL, kind ENUM('IN','OUT','ADJ_IN','ADJ_OUT','RETURN') NOT NULL,
 quantity DECIMAL(15,3) NOT NULL, unit_cost DECIMAL(15,4) NOT NULL, total DECIMAL(20,4) NOT NULL,
 stock_after DECIMAL(15,3) NOT NULL, avg_after DECIMAL(15,4) NOT NULL,
 supplier_id INT NULL, center_id INT NULL, document VARCHAR(80), recipient VARCHAR(120), notes VARCHAR(255),
 origin_move_id INT NULL, user_id INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(origin_move_id) REFERENCES movements(id), FOREIGN KEY(product_id) REFERENCES products(id), FOREIGN KEY(lot_id) REFERENCES lots(id),
 FOREIGN KEY(supplier_id) REFERENCES suppliers(id), FOREIGN KEY(center_id) REFERENCES cost_centers(id),
 FOREIGN KEY(user_id) REFERENCES users(id), CHECK(quantity > 0 AND unit_cost >= 0),
 INDEX(created_at), INDEX(product_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE counts (
 id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, lot_id INT NULL, expected DECIMAL(15,3) NOT NULL,
 counted DECIMAL(15,3) NOT NULL, difference DECIMAL(15,3) NOT NULL, notes VARCHAR(255) NOT NULL,
 movement_id INT NULL, user_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(product_id) REFERENCES products(id), FOREIGN KEY(lot_id) REFERENCES lots(id),
 FOREIGN KEY(movement_id) REFERENCES movements(id), FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE assets (
 id INT AUTO_INCREMENT PRIMARY KEY, tag VARCHAR(40) NOT NULL UNIQUE, name VARCHAR(150) NOT NULL,
 serial_number VARCHAR(100), acquired_on DATE NOT NULL, acquisition_cost DECIMAL(15,2) NOT NULL,
 residual_value DECIMAL(15,2) NOT NULL DEFAULT 0, useful_months INT NOT NULL, location VARCHAR(120) NOT NULL,
 custodian VARCHAR(120) NOT NULL, center_id INT NOT NULL, status ENUM('Em uso','Reserva','Manutenção','Baixado') NOT NULL DEFAULT 'Em uso',
 disposed_on DATE NULL, FOREIGN KEY(center_id) REFERENCES cost_centers(id),
 CHECK(acquisition_cost >= residual_value AND residual_value >= 0 AND useful_months > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE audit_log (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, action VARCHAR(80) NOT NULL, detail VARCHAR(255) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id), INDEX(created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE login_limits (
 client_key CHAR(64) PRIMARY KEY, failures INT NOT NULL DEFAULT 0,
 window_start DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE purchase_requests (
 id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, center_id INT NOT NULL,
 quantity DECIMAL(15,3) NOT NULL, needed_on DATE NOT NULL, reason VARCHAR(255) NOT NULL,
 status ENUM('Solicitada','Aprovada','Recebida','Cancelada') NOT NULL DEFAULT 'Solicitada',
 chosen_quote_id INT NULL, requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 requested_by INT NOT NULL, approved_by INT NULL,
 received_at DATETIME NULL, invoice VARCHAR(80) NULL, movement_id INT NULL,
 FOREIGN KEY(product_id) REFERENCES products(id), FOREIGN KEY(center_id) REFERENCES cost_centers(id),
 FOREIGN KEY(requested_by) REFERENCES users(id), FOREIGN KEY(approved_by) REFERENCES users(id),
 FOREIGN KEY(movement_id) REFERENCES movements(id), CHECK(quantity>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE purchase_quotes (
 id INT AUTO_INCREMENT PRIMARY KEY, request_id INT NOT NULL, supplier_id INT NOT NULL,
 unit_cost DECIMAL(15,4) NOT NULL, delivery_days INT NOT NULL, reference VARCHAR(120) NOT NULL,
 quoted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(request_id) REFERENCES purchase_requests(id), FOREIGN KEY(supplier_id) REFERENCES suppliers(id),
 UNIQUE(request_id,supplier_id), CHECK(unit_cost>0 AND delivery_days>=0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE purchase_requests ADD FOREIGN KEY(chosen_quote_id) REFERENCES purchase_quotes(id);
CREATE TABLE payable_documents (
 id INT AUTO_INCREMENT PRIMARY KEY, supplier_id INT NOT NULL, center_id INT NOT NULL,
 purchase_id INT NULL UNIQUE, document VARCHAR(80) NOT NULL, description VARCHAR(150) NOT NULL,
 category VARCHAR(80) NOT NULL, total DECIMAL(15,2) NOT NULL, issued_on DATE NOT NULL,
 FOREIGN KEY(supplier_id) REFERENCES suppliers(id), FOREIGN KEY(center_id) REFERENCES cost_centers(id),
 FOREIGN KEY(purchase_id) REFERENCES purchase_requests(id), UNIQUE(supplier_id,document),
 CHECK(total>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE payable_titles (
 id INT AUTO_INCREMENT PRIMARY KEY, document_id INT NOT NULL, installment INT NOT NULL,
 amount DECIMAL(15,2) NOT NULL, due_on DATE NOT NULL, paid_on DATE NULL,
 payment_method VARCHAR(40) NULL, payment_reference VARCHAR(120) NULL, paid_by INT NULL,
 FOREIGN KEY(document_id) REFERENCES payable_documents(id), FOREIGN KEY(paid_by) REFERENCES users(id),
 UNIQUE(document_id,installment), CHECK(amount>0), INDEX(due_on,paid_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE tool_loans (
 id INT AUTO_INCREMENT PRIMARY KEY, asset_id INT NOT NULL, center_id INT NOT NULL,
 borrower VARCHAR(120) NOT NULL, registration VARCHAR(40) NOT NULL, due_on DATE NOT NULL,
 checkout_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, returned_at DATETIME NULL,
 checkout_by INT NOT NULL, returned_by INT NULL, return_condition VARCHAR(30) NULL,
 previous_location VARCHAR(120) NOT NULL, previous_custodian VARCHAR(120) NOT NULL, previous_center INT NOT NULL,
 FOREIGN KEY(asset_id) REFERENCES assets(id), FOREIGN KEY(center_id) REFERENCES cost_centers(id),
 FOREIGN KEY(previous_center) REFERENCES cost_centers(id), FOREIGN KEY(checkout_by) REFERENCES users(id),
 FOREIGN KEY(returned_by) REFERENCES users(id), INDEX(asset_id,returned_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
