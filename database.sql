CREATE DATABASE Montealegre_Angel;

USE Montealegre_Angel;


CREATE TABLE personas (
    codigo CHAR(10) NOT NULL PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    saldo DECIMAL(10,2) NOT NULL
);

CREATE TABLE destinos (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ciudad VARCHAR(50) NOT NULL,
    precio DECIMAL(10,2) NOT NULL
);

CREATE TABLE ventas (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    codigo CHAR(10) NOT NULL,
    destino_id INT NOT NULL,
    fecha_hora DATETIME NOT NULL,
    valor_pagado DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (codigo) REFERENCES personas(codigo),
    FOREIGN KEY (destino_id) REFERENCES destinos(id)
);


INSERT INTO personas (codigo, nombre, saldo) VALUES
('ABC1234567', 'Juan Perez',        500000.00),
('DEF2345678', 'Maria Garcia',      350000.00),
('GHI3456789', 'Carlos Martinez',   120000.00),
('JKL4567890', 'Ana Sanchez',       800000.00),
('MNO5678901', 'Luis Hernandez',     45000.00),
('PQR6789012', 'Laura Ramirez',     600000.00),
('STU7890123', 'Pedro Gomez',       250000.00),
('VWX8901234', 'Sofia Morales',     900000.00),
('YZA9012345', 'Diego Torres',       90000.00),
('BCD0123456', 'Valentina Cruz',    700000.00);


INSERT INTO destinos (ciudad, precio) VALUES
('Bogota',       180000.00),
('Medellin',     150000.00),
('Cali',         160000.00),
('Cartagena',    220000.00),
('Barranquilla', 210000.00),
('Bucaramanga',  140000.00),
('Pereira',      130000.00),
('Santa Marta',  230000.00),
('Cucuta',       170000.00),
('Armenia',      135000.00);
