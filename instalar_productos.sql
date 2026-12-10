-- Importar en phpMyAdmin usando la misma base definida en parameters.env
CREATE TABLE IF NOT EXISTS products (
 productId INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 productName VARCHAR(150) NOT NULL,
 productDescription TEXT NOT NULL,
 productPrice DECIMAL(12,2) NOT NULL,
 productImgUrl VARCHAR(500) NOT NULL,
 productStatus CHAR(3) NOT NULL DEFAULT 'ACT',
 productStock INT NOT NULL DEFAULT 100
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO products (productName,productDescription,productPrice,productImgUrl,productStatus)
SELECT 'Laptop Gamer RTX','Computadora portátil para juegos y edición',25999.00,'https://placehold.co/250x200/111827/ffffff?text=Laptop','ACT'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE productName='Laptop Gamer RTX');
INSERT INTO products (productName,productDescription,productPrice,productImgUrl,productStatus)
SELECT 'Audífonos Bluetooth','Audio inalámbrico con cancelación de ruido',1850.00,'https://placehold.co/250x200/111827/ffffff?text=Audifonos','ACT'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE productName='Audífonos Bluetooth');
