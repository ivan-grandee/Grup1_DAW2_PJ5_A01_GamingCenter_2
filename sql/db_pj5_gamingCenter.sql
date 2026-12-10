DROP DATABASE IF EXISTS gaming_center_app;
CREATE DATABASE gaming_center_app
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
USE gaming_center_app;


CREATE TABLE personal (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    cognom VARCHAR(50) NOT NULL,
    username VARCHAR(30) UNIQUE NULL,
    password VARCHAR(255) NULL,
    rol ENUM('gamemaster', 'gerente','personal de mantenimiento','admin') NOT NULL
) ENGINE=InnoDB;


CREATE TABLE salas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(30) NOT NULL UNIQUE,
    foto_sala_ruta VARCHAR(255) NULL,
    tipus ENUM('PC Standard','Simuladores/Consolas','VIP') NOT NULL
) ENGINE=InnoDB;


CREATE TABLE modulos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sala_id INT NOT NULL,
    nom VARCHAR(40) NOT NULL,
    tipus VARCHAR(40) NOT NULL,
    capacitat TINYINT UNSIGNED NOT NULL,
    CHECK (capacitat > 0),
    UNIQUE (sala_id, nom),
    FOREIGN KEY (sala_id)
        REFERENCES salas(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;


CREATE TABLE sitios_juego (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL UNIQUE,
    tipus VARCHAR(40) NOT NULL,
    estado ENUM('Disponible','Asignado','Bajo mantenimiento') NOT NULL DEFAULT 'Disponible'
) ENGINE=InnoDB;


CREATE TABLE modulos_sitios (
    sitio_id INT PRIMARY KEY,
    modulo_id INT NOT NULL,
    FOREIGN KEY (sitio_id)
        REFERENCES sitios_juego(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    FOREIGN KEY (modulo_id)
        REFERENCES modulos(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    INDEX idx_modulo (modulo_id)
) ENGINE=InnoDB;



CREATE TABLE ocupaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    modulo_id INT NOT NULL,
    personal_id INT NULL,
    num_jugadors TINYINT UNSIGNED NOT NULL,
    data_inici DATETIME NOT NULL,
    data_fi DATETIME NOT NULL,
    estado ENUM('Reservado','Ocupado','Finalizado') NOT NULL,
    CHECK (num_jugadors > 0),
    CHECK (data_fi > data_inici),
    FOREIGN KEY (modulo_id)
        REFERENCES modulos(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    FOREIGN KEY (personal_id)
        REFERENCES personal(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    INDEX idx_modulo_interval (
        modulo_id,
        data_inici,
        data_fi
    ),
    INDEX idx_estado_fechas (
        estado,
        data_inici,
        data_fi
    ),
    INDEX idx_personal (personal_id)
) ENGINE=InnoDB;
