CREATE TABLE colaborador (
  id int(11) NOT NULL,
  contrasena varchar(255) NOT NULL,
  nombre varchar(35) NOT NULL,
  num_colab int(15) NOT NULL,
  id_tipo_usuario int(11) NOT NULL,
  id_status_colab int(11) NOT NULL
) ENGINE=InnoDB;

INSERT INTO colaborador (id, contrasena, nombre, num_colab, id_tipo_usuario, id_status_colab) VALUES
(1, "$2y$10$Dncu06VXFUJ28dmc7G6F0eAkqbB18kktPV9ycK8zR/COp62PinOTa", "Luis Meza", 12345678, 1, 3);

CREATE TABLE mesa (
  id int(11) NOT NULL,
  pax int(2) DEFAULT NULL,
  estacion int(2) NOT NULL,
  num_mesa varchar(8) NOT NULL,
  hora_entrada datetime DEFAULT NULL,
  hora_salida datetime DEFAULT NULL,
  id_status_mesa int(11) NOT NULL,
  id_colaborador int(11) DEFAULT NULL,
  id_restaurante int(11) NOT NULL,
  fecha_actualizacion datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB;

INSERT INTO mesa (id, pax, estacion, num_mesa, hora_entrada, hora_salida, id_status_mesa, id_colaborador, id_restaurante, fecha_actualizacion) VALUES
(1, NULL, 1, "10", NULL, NULL, 1, 1, 1, NULL),
(2, NULL, 1, "11", NULL, NULL, 1, 7, 1, NULL),
(3, NULL, 1, "12", NULL, NULL, 1, 1, 1, NULL),
(4, NULL, 1, "14", NULL, NULL, 1, 1, 1, NULL),
(5, NULL, 1, "15", NULL, NULL, 1, 1, 1, NULL),
(6, NULL, 1, "20", NULL, NULL, 1, NULL, 1, NULL),
(7, NULL, 1, "21", NULL, NULL, 1, NULL, 1, NULL),
(8, NULL, 1, "22", NULL, NULL, 1, NULL, 1, NULL),
(9, NULL, 2, "23", NULL, "2026-11-22 00:42:10", 1, 1, 1, "2026-11-22 00:42:12"),
(10, NULL, 2, "30", "2026-11-21 23:49:15", "2026-11-22 01:04:23", 1, 1, 1, "2026-11-22 01:04:25"),
(11, NULL, 2, "31", "2026-11-21 23:49:13", "2026-11-22 01:04:20", 1, 1, 1, "2026-11-22 01:04:24"),
(12, NULL, 2, "32", "2026-11-21 23:49:11", "2026-11-22 00:42:26", 1, 1, 1, "2026-11-22 01:04:21"),
(13, NULL, 2, "33", "2026-11-21 23:49:09", "2026-11-22 00:40:14", 1, 1, 1, "2026-11-22 00:40:15"),
(14, NULL, 2, "50", "2026-11-21 23:49:17", "2026-11-22 00:41:40", 1, 1, 1, "2026-11-22 00:41:44"),
(15, NULL, 2, "51", "2026-11-21 23:49:19", "2026-11-22 00:42:13", 1, 1, 1, "2026-11-22 00:42:15"),
(16, NULL, 2, "52", "2026-11-21 23:49:34", "2026-11-22 00:42:14", 1, 1, 1, "2026-11-22 00:42:16"),
(17, NULL, 2, "60", "2026-11-21 23:49:22", "2026-11-22 00:41:41", 1, 1, 1, "2026-11-22 00:41:43"),
(18, NULL, 3, "B2", "2026-11-21 23:49:38", "2026-11-21 23:49:39", 1, 1, 1, "2026-11-22 00:42:24"),
(19, NULL, 3, "B1", "2026-11-21 23:49:42", "2026-11-22 01:04:29", 1, 1, 1, "2026-11-22 01:04:31"),
(20, NULL, 3, "40", "2026-11-21 23:49:44", "2026-11-22 01:04:27", 1, 1, 1, "2026-11-22 01:04:30"),
(21, NULL, 3, "41", "2026-11-21 23:49:46", "2026-11-22 01:04:32", 1, 1, 1, "2026-11-22 01:04:34"),
(22, NULL, 3, "42", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(23, NULL, 3, "43", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(24, NULL, 3, "53", "2026-11-21 20:10:29", "2026-11-21 21:15:39", 1, 1, 1, "2026-11-21 21:15:43"),
(25, NULL, 4, "70", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(26, 1, 4, "71", "2026-11-22 01:18:06", NULL, 2, 7, 1, "2026-11-22 01:18:06"),
(27, NULL, 4, "72", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(28, NULL, 4, "73", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(29, NULL, 4, "74", "2026-11-21 23:48:35", "2026-11-22 01:17:14", 1, 1, 1, "2026-11-22 01:17:15"),
(30, NULL, 4, "75", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(31, NULL, 4, "76", "2026-11-21 23:48:32", "2026-11-22 01:17:16", 1, 1, 1, "2026-11-22 01:17:18"),
(32, NULL, 4, "77", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(33, NULL, 5, "80", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(34, NULL, 5, "81", "2026-11-21 23:48:38", "2026-11-22 01:16:41", 1, 1, 1, "2026-11-22 01:16:43"),
(35, NULL, 5, "82", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(36, NULL, 5, "83", "2026-11-21 23:48:48", "2026-11-22 01:16:42", 1, 1, 1, "2026-11-22 01:16:44"),
(37, NULL, 5, "84", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(38, NULL, 5, "85", "2026-11-21 23:48:53", "2026-11-22 01:16:46", 1, 1, 1, "2026-11-22 01:16:47"),
(39, NULL, 5, "86", NULL, NULL, 1, NULL, 1, "2026-11-21 22:17:16"),
(40, NULL, 5, "87", NULL, NULL, 1, NULL, 1, "2026-11-21 22:17:17"),
(41, NULL, 5, "88", NULL, NULL, 1, NULL, 1, "2026-11-22 01:16:38"),
(42, NULL, 5, "89", NULL, NULL, 1, NULL, 1, "2026-11-22 01:16:39"),
(43, NULL, 5, "90", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(44, NULL, 6, "91", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(45, NULL, 6, "92", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(46, NULL, 6, "93", NULL, NULL, 1, 1, 1, "2026-11-22 01:17:41"),
(47, NULL, 6, "94", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(48, NULL, 6, "95", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(49, NULL, 6, "96", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(50, NULL, 6, "97", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(51, NULL, 6, "98", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51"),
(52, NULL, 6, "99", NULL, NULL, 1, NULL, 1, "2026-11-21 19:49:51");

CREATE TABLE restaurante (
  id int(11) NOT NULL,
  nombre varchar(20) NOT NULL,
  cap_max int(2) NOT NULL,
  id_status_restaurante int(11) NOT NULL
) ENGINE=InnoDB;

INSERT INTO restaurante (id, nombre, cap_max, id_status_restaurante) VALUES
(1, "L'Alsace", 60, 1);

CREATE TABLE status_colab (
  id int(11) NOT NULL,
  statusc varchar(20) NOT NULL
) ENGINE=InnoDB;

INSERT INTO status_colab (id, statusc) VALUES
(1, "pendiente"),
(2, "inactivo"),
(3, "activo");


CREATE TABLE status_mesa (
  id int(11) NOT NULL,
  statusm varchar(20) NOT NULL
) ENGINE=InnoDB;

INSERT INTO status_mesa (id, statusm) VALUES
(1, "libre"),
(2, "ocupada"),
(3, "limpieza"),
(4, "reservada");

CREATE TABLE status_restaurante (
  id int(11) NOT NULL,
  statusr varchar(20) NOT NULL
) ENGINE=InnoDB;

INSERT INTO status_restaurante (id, statusr) VALUES
(1, "abierto"),
(2, "cerrado"),
(3, "fuera de servicio");

CREATE TABLE tipo_usuario (
  id int(11) NOT NULL,
  tipo_usuario_ varchar(20) NOT NULL
) ENGINE=InnoDB;


INSERT INTO tipo_usuario (id, tipo_usuario_) VALUES
(1, "admin"),
(2, "supervisor"),
(3, "gerente"),
(4, "capitan"),
(5, "hoste"),
(6, "mesero"),
(7, "garrotero");


CREATE TABLE union_mesa (
  id int(11) NOT NULL,
  pax int(2) DEFAULT NULL,
  fecha_union datetime NOT NULL DEFAULT current_timestamp(),
  fecha_separacion datetime DEFAULT NULL,
  id_colaborador int(11) DEFAULT NULL,
  id_mesa1 int(11) NOT NULL,
  id_mesa2 int(11) NOT NULL
) ENGINE=InnoDB;


INSERT INTO union_mesa (id, pax, fecha_union, fecha_separacion, id_colaborador, id_mesa1, id_mesa2) VALUES
(1, 7, "2026-11-21 21:58:13", "2026-11-21 22:16:44", 7, 2, 1),
(2, 7, "2026-11-21 21:59:44", "2026-11-21 22:16:40", 7, 8, 7),
(3, 5, "2026-11-21 21:59:50", "2026-11-21 22:16:48", 7, 4, 5),
(4, 8, "2026-11-21 21:59:55", "2026-11-21 22:16:52", 7, 6, 3),
(5, 7, "2026-11-21 22:17:08", "2026-11-21 22:17:14", 7, 40, 39),
(6, 6, "2026-11-21 23:01:19", "2026-11-21 23:01:43", 1, 7, 2),
(7, 8, "2026-11-21 23:48:11", "2026-11-22 00:42:06", 1, 8, 3),
(8, 5, "2026-11-21 23:48:13", "2026-11-22 00:41:59", 1, 6, 7),
(9, 7, "2026-11-21 23:48:26", "2026-11-22 01:16:37", 1, 41, 42);

ALTER TABLE colaborador
  ADD PRIMARY KEY (id),
  ADD UNIQUE KEY uq_num_colab (num_colab),
  ADD KEY fk_tipo_usuario (id_tipo_usuario),
  ADD KEY fk_status_colab (id_status_colab);

ALTER TABLE mesa
  ADD PRIMARY KEY (id),
  ADD UNIQUE KEY uq_mesa_restaurante (id_restaurante,num_mesa),
  ADD KEY fk_status_mesa (id_status_mesa),
  ADD KEY fk_colaborador (id_colaborador);

ALTER TABLE restaurante
  ADD PRIMARY KEY (id),
  ADD KEY fk_status_restaurante (id_status_restaurante);

ALTER TABLE status_colab
  ADD PRIMARY KEY (id);

ALTER TABLE status_mesa
  ADD PRIMARY KEY (id);

ALTER TABLE status_restaurante
  ADD PRIMARY KEY (id);

ALTER TABLE tipo_usuario
  ADD PRIMARY KEY (id);

ALTER TABLE union_mesa
  ADD PRIMARY KEY (id),
  ADD KEY fk_mesa1 (id_mesa1),
  ADD KEY fk_mesa2 (id_mesa2),
  ADD KEY fk_colaborador_union (id_colaborador);

ALTER TABLE colaborador
  MODIFY id int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

ALTER TABLE mesa
  MODIFY id int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

ALTER TABLE restaurante
  MODIFY id int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE status_colab
  MODIFY id int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE status_mesa
  MODIFY id int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

ALTER TABLE status_restaurante
  MODIFY id int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE tipo_usuario
  MODIFY id int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

ALTER TABLE union_mesa
  MODIFY id int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

ALTER TABLE colaborador
  ADD CONSTRAINT fk_status_colab FOREIGN KEY (id_status_colab) REFERENCES status_colab (id),
  ADD CONSTRAINT fk_tipo_usuario FOREIGN KEY (id_tipo_usuario) REFERENCES tipo_usuario (id);

ALTER TABLE mesa
  ADD CONSTRAINT fk_colaborador FOREIGN KEY (id_colaborador) REFERENCES colaborador (id),
  ADD CONSTRAINT fk_restaurante FOREIGN KEY (id_restaurante) REFERENCES restaurante (id),
  ADD CONSTRAINT fk_status_mesa FOREIGN KEY (id_status_mesa) REFERENCES status_mesa (id);

ALTER TABLE restaurante
  ADD CONSTRAINT fk_status_restaurante FOREIGN KEY (id_status_restaurante) REFERENCES status_restaurante (id);

ALTER TABLE union_mesa
  ADD CONSTRAINT fk_colaborador_union FOREIGN KEY (id_colaborador) REFERENCES colaborador (id),
  ADD CONSTRAINT fk_mesa1 FOREIGN KEY (id_mesa1) REFERENCES mesa (id),
  ADD CONSTRAINT fk_mesa2 FOREIGN KEY (id_mesa2) REFERENCES mesa (id);
COMMIT;
