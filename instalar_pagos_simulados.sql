USE melvinstore;

ALTER TABLE products
ADD COLUMN IF NOT EXISTS productStock INT NOT NULL DEFAULT 100;

CREATE TABLE IF NOT EXISTS store_transactions (
    transactionId INT NOT NULL AUTO_INCREMENT,
    usercod BIGINT(10) NOT NULL,
    transactionReference VARCHAR(40) NOT NULL,
    transactionDate DATETIME NOT NULL,
    transactionTotal DECIMAL(12,2) NOT NULL,
    paymentMethod VARCHAR(30) NOT NULL DEFAULT 'SIMULATED',
    transactionStatus VARCHAR(20) NOT NULL,
    customerEmail VARCHAR(80) NOT NULL,
    PRIMARY KEY (transactionId),
    UNIQUE KEY uq_store_transaction_reference (transactionReference),
    KEY idx_store_transaction_user_date (usercod, transactionDate),
    CONSTRAINT fk_store_transaction_user
        FOREIGN KEY (usercod) REFERENCES usuario (usercod)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS store_transaction_items (
    itemId INT NOT NULL AUTO_INCREMENT,
    transactionId INT NOT NULL,
    productId INT NOT NULL,
    productName VARCHAR(255) NOT NULL,
    unitPrice DECIMAL(12,2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (itemId),
    KEY idx_store_transaction_items_transaction (transactionId),
    CONSTRAINT fk_store_transaction_items_transaction
        FOREIGN KEY (transactionId) REFERENCES store_transactions (transactionId)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
