-- =====================================================================
--  Gaming Center (PJ2 ampliado)
--  ATENCIÓN: este script borra y vuelve a crear la base de datos.
-- =====================================================================
DROP DATABASE IF EXISTS gaming_center_app;
CREATE DATABASE gaming_center_app
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
USE gaming_center_app;


-- Personal del local. El rol decide qué partes de la web puede usar cada usuario.
CREATE TABLE personal (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    cognom VARCHAR(50) NOT NULL,
    username VARCHAR(30) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('admin','gamemaster','gerente','mantenimiento') NOT NULL
) ENGINE=InnoDB;


-- Salas del local. foto_sala_ruta guarda la ruta de la imagen subida por el administrador.
CREATE TABLE salas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(30) NOT NULL UNIQUE,
    foto_sala_ruta VARCHAR(255) NULL,
    tipus ENUM('PC Standard','Simuladores/Consolas','VIP') NOT NULL
) ENGINE=InnoDB;


-- Módulos de cada sala (1 sala : N módulos).
-- No guardamos la capacidad: se calcula contando los sitios operativos asignados en modulos_sitios.
CREATE TABLE modulos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sala_id INT NOT NULL,
    nom VARCHAR(40) NOT NULL,
    tipus VARCHAR(40) NOT NULL,
    UNIQUE (sala_id, nom),
    FOREIGN KEY (sala_id)
        REFERENCES salas(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;


-- Inventario de todos los sitios de juego (PC, mandos, simuladores...).
-- Un sitio existe aunque no esté en ningún módulo. Si está averiado queda 'Fuera de servicio'.
CREATE TABLE sitios_juego (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL UNIQUE,
    tipus VARCHAR(40) NOT NULL,
    estado ENUM('Operativo','Fuera de servicio') NOT NULL DEFAULT 'Operativo'
) ENGINE=InnoDB;


-- Asignación de sitios a módulos (1 módulo : N sitios).
-- sitio_id es la clave primaria: un sitio solo puede estar en un módulo a la vez.
-- Si un sitio no aparece aquí, está libre en el inventario.
CREATE TABLE modulos_sitios (
    sitio_id INT PRIMARY KEY,
    modulo_id INT NOT NULL,
    FOREIGN KEY (sitio_id)
        REFERENCES sitios_juego(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    FOREIGN KEY (modulo_id)
        REFERENCES modulos(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    INDEX idx_modulo (modulo_id)
) ENGINE=InnoDB;


-- Reservas, ocupaciones e histórico en una sola tabla.
-- El estado no se guarda, se calcula con las fechas y la hora actual:
--   data_inici > ahora                  -> Reservado
--   data_inici <= ahora < data_fi       -> Ocupado
--   data_fi <= ahora                    -> Finalizado
-- Al liberar un módulo, data_fi pasa a ser la hora de liberación.
-- personal_nombre guarda el nombre del gamemaster para no perderlo si se elimina el usuario.
CREATE TABLE ocupaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    modulo_id INT NOT NULL,
    personal_id INT NULL,
    personal_nombre VARCHAR(101) NOT NULL,
    num_jugadors TINYINT UNSIGNED NOT NULL,
    data_inici DATETIME NOT NULL,
    data_fi DATETIME NOT NULL,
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
    INDEX idx_modulo_interval (modulo_id, data_inici, data_fi),
    INDEX idx_personal (personal_id)
) ENGINE=InnoDB;


-- =====================================================================
--  DATOS DE PRUEBA
-- =====================================================================

-- Usuarios (contraseña de todos: qweQWE123)
INSERT INTO personal (nom, cognom, username, password, rol) VALUES
    ('Ivan', '', 'ivan', '$2y$10$gcjwscwfIg98y056Udn2X.SYUX9oRwyS.zo61j/e3ILhwy.DnqSHi', 'admin'),
    ('Esteban', '', 'esteban', '$2y$10$gcjwscwfIg98y056Udn2X.SYUX9oRwyS.zo61j/e3ILhwy.DnqSHi', 'gamemaster'),
    ('Carlos', '', 'carlos', '$2y$10$gcjwscwfIg98y056Udn2X.SYUX9oRwyS.zo61j/e3ILhwy.DnqSHi', 'gamemaster'),
    ('Laura', '', 'laura', '$2y$10$gcjwscwfIg98y056Udn2X.SYUX9oRwyS.zo61j/e3ILhwy.DnqSHi', 'gamemaster'),
    ('Javi', '', 'javi', '$2y$10$gcjwscwfIg98y056Udn2X.SYUX9oRwyS.zo61j/e3ILhwy.DnqSHi', 'gerente'),
    ('Nil', '', 'nil', '$2y$10$gcjwscwfIg98y056Udn2X.SYUX9oRwyS.zo61j/e3ILhwy.DnqSHi', 'mantenimiento');

-- Salas
INSERT INTO salas (nom, foto_sala_ruta, tipus) VALUES
    ('Sala Pikachu', 'assets/salas/pikachu.png', 'PC Standard'),
    ('Sala Bulbasaur', 'assets/salas/bulbasaur.png', 'PC Standard'),
    ('Sala Charmander', 'assets/salas/charmander.png', 'PC Standard'),
    ('Sala Squirtle', 'assets/salas/squirtle.png', 'PC Standard'),
    ('Sala Gengar', 'assets/salas/gengar.png', 'Simuladores/Consolas'),
    ('Sala Eevee', 'assets/salas/eevee.png', 'Simuladores/Consolas'),
    ('Sala Snorlax', 'assets/salas/snorlax.png', 'Simuladores/Consolas'),
    ('Sala Mewtwo', 'assets/salas/mewtwo.png', 'VIP'),
    ('Sala Rayquaza', 'assets/salas/rayquaza.png', 'VIP');

-- Módulos (la capacidad se calcula contando sus sitios asignados)
INSERT INTO modulos (sala_id, nom, tipus) VALUES
    (1, 'Squad 1', 'Squad'),
    (1, 'Dúo 1', 'Dúo'),
    (1, 'Dúo 2', 'Dúo'),
    (2, 'Squad 1', 'Squad'),
    (2, 'Dúo 1', 'Dúo'),
    (2, 'Dúo 2', 'Dúo'),
    (3, 'Squad 1', 'Squad'),
    (3, 'Dúo 1', 'Dúo'),
    (3, 'Dúo 2', 'Dúo'),
    (3, 'Solo 1', 'Solo'),
    (3, 'Solo 2', 'Solo'),
    (4, 'Squad 1', 'Squad'),
    (4, 'Dúo 1', 'Dúo'),
    (4, 'Dúo 2', 'Dúo'),
    (4, 'Solo 1', 'Solo'),
    (4, 'Solo 2', 'Solo'),
    (5, 'Party 1', 'Party'),
    (5, 'Dúo 1', 'Dúo'),
    (5, 'Dúo 2', 'Dúo'),
    (5, 'Solo 1', 'Solo'),
    (5, 'Solo 2', 'Solo'),
    (6, 'Party 1', 'Party'),
    (6, 'Dúo VR 1', 'Dúo VR'),
    (6, 'Dúo VR 2', 'Dúo VR'),
    (6, 'Solo VR 1', 'Solo VR'),
    (6, 'Solo VR 2', 'Solo VR'),
    (7, 'Party 1', 'Party'),
    (7, 'Dúo 1', 'Dúo'),
    (7, 'Dúo 2', 'Dúo'),
    (7, 'Solo 1', 'Solo'),
    (7, 'Solo 2', 'Solo'),
    (8, 'Squad VIP 1', 'Squad VIP'),
    (8, 'Dúo VIP 1', 'Dúo VIP'),
    (8, 'Dúo VIP 2', 'Dúo VIP'),
    (9, 'Squad VIP 1', 'Squad VIP'),
    (9, 'Dúo VIP 1', 'Dúo VIP'),
    (9, 'Dúo VIP 2', 'Dúo VIP');

-- Inventario de sitios de juego (los últimos no están asignados a ningún módulo)
INSERT INTO sitios_juego (nom, tipus, estado) VALUES
    ('PC-01', 'PC', 'Operativo'),
    ('PC-02', 'PC', 'Operativo'),
    ('PC-03', 'PC', 'Operativo'),
    ('PC-04', 'PC', 'Operativo'),
    ('PC-05', 'PC', 'Operativo'),
    ('PC-06', 'PC', 'Operativo'),
    ('PC-07', 'PC', 'Operativo'),
    ('PC-08', 'PC', 'Operativo'),
    ('PC-09', 'PC', 'Operativo'),
    ('PC-10', 'PC', 'Operativo'),
    ('PC-11', 'PC', 'Operativo'),
    ('PC-12', 'PC', 'Operativo'),
    ('PC-13', 'PC', 'Operativo'),
    ('PC-14', 'PC', 'Operativo'),
    ('PC-15', 'PC', 'Operativo'),
    ('PC-16', 'PC', 'Operativo'),
    ('PC-17', 'PC', 'Operativo'),
    ('PC-18', 'PC', 'Operativo'),
    ('PC-19', 'PC', 'Operativo'),
    ('PC-20', 'PC', 'Operativo'),
    ('PC-21', 'PC', 'Operativo'),
    ('PC-22', 'PC', 'Operativo'),
    ('PC-23', 'PC', 'Operativo'),
    ('PC-24', 'PC', 'Operativo'),
    ('PC-25', 'PC', 'Operativo'),
    ('PC-26', 'PC', 'Operativo'),
    ('PC-27', 'PC', 'Operativo'),
    ('PC-28', 'PC', 'Operativo'),
    ('PC-29', 'PC', 'Operativo'),
    ('PC-30', 'PC', 'Operativo'),
    ('PC-31', 'PC', 'Operativo'),
    ('PC-32', 'PC', 'Operativo'),
    ('PC-33', 'PC', 'Operativo'),
    ('PC-34', 'PC', 'Operativo'),
    ('PC-35', 'PC', 'Operativo'),
    ('PC-36', 'PC', 'Operativo'),
    ('PC-37', 'PC', 'Operativo'),
    ('PC-38', 'PC', 'Operativo'),
    ('PC-39', 'PC', 'Operativo'),
    ('PC-40', 'PC', 'Operativo'),
    ('MND-01', 'Mando', 'Operativo'),
    ('MND-02', 'Mando', 'Operativo'),
    ('MND-03', 'Mando', 'Operativo'),
    ('MND-04', 'Mando', 'Operativo'),
    ('SIM-01', 'Simulador', 'Operativo'),
    ('SIM-02', 'Simulador', 'Operativo'),
    ('SIM-03', 'Simulador', 'Operativo'),
    ('SIM-04', 'Simulador', 'Operativo'),
    ('SIM-05', 'Simulador', 'Operativo'),
    ('SIM-06', 'Simulador', 'Operativo'),
    ('MND-05', 'Mando', 'Operativo'),
    ('MND-06', 'Mando', 'Operativo'),
    ('MND-07', 'Mando', 'Operativo'),
    ('MND-08', 'Mando', 'Operativo'),
    ('VR-01', 'Realidad virtual', 'Operativo'),
    ('VR-02', 'Realidad virtual', 'Operativo'),
    ('VR-03', 'Realidad virtual', 'Operativo'),
    ('VR-04', 'Realidad virtual', 'Operativo'),
    ('VR-05', 'Realidad virtual', 'Operativo'),
    ('VR-06', 'Realidad virtual', 'Operativo'),
    ('MND-09', 'Mando', 'Operativo'),
    ('MND-10', 'Mando', 'Operativo'),
    ('MND-11', 'Mando', 'Operativo'),
    ('MND-12', 'Mando', 'Operativo'),
    ('SIM-07', 'Simulador', 'Operativo'),
    ('SIM-08', 'Simulador', 'Operativo'),
    ('SIM-09', 'Simulador', 'Operativo'),
    ('SIM-10', 'Simulador', 'Operativo'),
    ('SIM-11', 'Simulador', 'Operativo'),
    ('SIM-12', 'Simulador', 'Operativo'),
    ('VIP-01', 'PC VIP', 'Operativo'),
    ('VIP-02', 'PC VIP', 'Operativo'),
    ('VIP-03', 'PC VIP', 'Operativo'),
    ('VIP-04', 'PC VIP', 'Operativo'),
    ('VIP-05', 'PC VIP', 'Operativo'),
    ('VIP-06', 'PC VIP', 'Operativo'),
    ('VIP-07', 'PC VIP', 'Operativo'),
    ('VIP-08', 'PC VIP', 'Operativo'),
    ('VIP-09', 'PC VIP', 'Operativo'),
    ('VIP-10', 'PC VIP', 'Operativo'),
    ('VIP-11', 'PC VIP', 'Operativo'),
    ('VIP-12', 'PC VIP', 'Operativo'),
    ('VIP-13', 'PC VIP', 'Operativo'),
    ('VIP-14', 'PC VIP', 'Operativo'),
    ('VIP-15', 'PC VIP', 'Operativo'),
    ('VIP-16', 'PC VIP', 'Operativo'),
    ('VIP-17', 'PC VIP', 'Operativo'),
    ('VIP-18', 'PC VIP', 'Operativo'),
    ('PC-41', 'PC', 'Operativo'),
    ('PC-42', 'PC', 'Operativo'),
    ('PC-43', 'PC', 'Operativo'),
    ('PC-44', 'PC', 'Operativo'),
    ('MND-13', 'Mando', 'Operativo'),
    ('SIM-13', 'Simulador', 'Operativo'),
    ('VR-07', 'Realidad virtual', 'Operativo'),
    ('VIP-19', 'PC VIP', 'Operativo'),
    ('PC-45', 'PC', 'Fuera de servicio');

-- Asignación actual de sitios a módulos
INSERT INTO modulos_sitios (sitio_id, modulo_id) VALUES
    (1, 1),
    (2, 1),
    (3, 1),
    (4, 1),
    (5, 1),
    (6, 2),
    (7, 2),
    (8, 3),
    (9, 3),
    (10, 4),
    (11, 4),
    (12, 4),
    (13, 4),
    (14, 4),
    (15, 5),
    (16, 5),
    (17, 6),
    (18, 6),
    (19, 7),
    (20, 7),
    (21, 7),
    (22, 7),
    (23, 7),
    (24, 8),
    (25, 8),
    (26, 9),
    (27, 9),
    (28, 10),
    (29, 11),
    (30, 12),
    (31, 12),
    (32, 12),
    (33, 12),
    (34, 12),
    (35, 13),
    (36, 13),
    (37, 14),
    (38, 14),
    (39, 15),
    (40, 16),
    (41, 17),
    (42, 17),
    (43, 17),
    (44, 17),
    (45, 18),
    (46, 18),
    (47, 19),
    (48, 19),
    (49, 20),
    (50, 21),
    (51, 22),
    (52, 22),
    (53, 22),
    (54, 22),
    (55, 23),
    (56, 23),
    (57, 24),
    (58, 24),
    (59, 25),
    (60, 26),
    (61, 27),
    (62, 27),
    (63, 27),
    (64, 27),
    (65, 28),
    (66, 28),
    (67, 29),
    (68, 29),
    (69, 30),
    (70, 31),
    (71, 32),
    (72, 32),
    (73, 32),
    (74, 32),
    (75, 32),
    (76, 33),
    (77, 33),
    (78, 34),
    (79, 34),
    (80, 35),
    (81, 35),
    (82, 35),
    (83, 35),
    (84, 35),
    (85, 36),
    (86, 36),
    (87, 37),
    (88, 37);


-- Ocupaciones con fechas relativas a hoy, así siempre hay ejemplos de cada estado
INSERT INTO ocupaciones (modulo_id, personal_id, personal_nombre, num_jugadors, data_inici, data_fi) VALUES
    -- Finalizadas
    (1, 2, 'Esteban', 5, DATE_SUB(CURDATE(), INTERVAL 3 DAY) + INTERVAL 17 HOUR, DATE_SUB(CURDATE(), INTERVAL 3 DAY) + INTERVAL 19 HOUR),
    (5, 3, 'Carlos', 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY) + INTERVAL 18 HOUR, DATE_SUB(CURDATE(), INTERVAL 2 DAY) + INTERVAL 20 HOUR),
    (17, 4, 'Laura', 4, DATE_SUB(CURDATE(), INTERVAL 1 DAY) + INTERVAL 16 HOUR, DATE_SUB(CURDATE(), INTERVAL 1 DAY) + INTERVAL 18 HOUR),
    (4, 3, 'Carlos', 3, DATE_SUB(CURDATE(), INTERVAL 1 DAY) + INTERVAL 20 HOUR, DATE_SUB(CURDATE(), INTERVAL 1 DAY) + INTERVAL 22 HOUR),
    -- En curso
    (1, 2, 'Esteban', 4, DATE_SUB(NOW(), INTERVAL 30 MINUTE), DATE_ADD(NOW(), INTERVAL 90 MINUTE)),
    (5, 3, 'Carlos', 2, DATE_SUB(NOW(), INTERVAL 15 MINUTE), DATE_ADD(NOW(), INTERVAL 105 MINUTE)),
    -- Reservas para más tarde hoy (en el panel salen como Reservado)
    (3, 2, 'Esteban', 2, DATE_ADD(NOW(), INTERVAL 2 HOUR), DATE_ADD(NOW(), INTERVAL 3 HOUR)),
    (12, 4, 'Laura', 2, DATE_ADD(NOW(), INTERVAL 3 HOUR), DATE_ADD(NOW(), INTERVAL 4 HOUR)),
    -- Reservas futuras (mañana)
    (2, 2, 'Esteban', 2, CURDATE() + INTERVAL 1 DAY + INTERVAL 16 HOUR, CURDATE() + INTERVAL 1 DAY + INTERVAL 18 HOUR),
    (7, 3, 'Carlos', 5, CURDATE() + INTERVAL 1 DAY + INTERVAL 19 HOUR, CURDATE() + INTERVAL 1 DAY + INTERVAL 21 HOUR);
