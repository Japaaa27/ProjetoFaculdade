CREATE DATABASE IF NOT EXISTS sistema_chamados
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE sistema_chamados;

CREATE TABLE usuarios (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nome       VARCHAR(100) NOT NULL,
  email      VARCHAR(100) NOT NULL UNIQUE,
  senha      VARCHAR(255) NOT NULL,
  cargo      VARCHAR(80)  DEFAULT '',
  acesso     ENUM('admin','tecnico','usuario') DEFAULT 'usuario',
  ativo      TINYINT(1) DEFAULT 1,
  criado_em  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categorias (
  id    INT AUTO_INCREMENT PRIMARY KEY,
  nome  VARCHAR(60) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE chamados (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  titulo         VARCHAR(150) NOT NULL,
  descricao      TEXT,
  id_categoria   INT,
  prioridade     ENUM('baixa','media','alta','critica') DEFAULT 'media',
  status         ENUM('aberto','em_andamento','aguardando','resolvido','fechado') DEFAULT 'aberto',
  id_solicitante INT NOT NULL,
  id_responsavel INT,
  criado_em      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  atualizado_em  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  fechado_em     DATETIME,
  FOREIGN KEY (id_categoria)   REFERENCES categorias(id) ON DELETE SET NULL,
  FOREIGN KEY (id_solicitante) REFERENCES usuarios(id),
  FOREIGN KEY (id_responsavel) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE historico (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  id_chamado INT NOT NULL,
  id_usuario INT NOT NULL,
  acao       VARCHAR(100),
  observacao TEXT,
  criado_em  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_chamado) REFERENCES chamados(id) ON DELETE CASCADE,
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
) ENGINE=InnoDB;

INSERT INTO categorias (nome) VALUES
  ('Hardware'),
  ('Software'),
  ('Rede / Internet'),
  ('Acesso e Permissões'),
  ('Impressora'),
  ('E-mail'),
  ('Sistema ERP'),
  ('Outros');

INSERT INTO usuarios (nome, email, senha, cargo, acesso) VALUES
  ('Administrador',  'admin@empresa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Gerente de TI',              'admin'),
  ('João Silva',     'joao@empresa.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Analista de Suporte',        'tecnico'),
  ('Maria Santos',   'maria@empresa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Assistente Administrativo',  'usuario');

INSERT INTO chamados (titulo, descricao, id_categoria, prioridade, status, id_solicitante, id_responsavel) VALUES
  ('Computador não liga',       'Máquina da recepção não está ligando desde esta manhã.',           1, 'alta',    'aberto',       3, 2),
  ('Sem acesso à internet',     'Toda a ala administrativa perdeu o acesso à internet.',             3, 'critica', 'em_andamento', 3, 2),
  ('Instalação do Pacote Office','Preciso do Office instalado no meu computador.',                   2, 'baixa',   'resolvido',    3, 2),
  ('Impressora offline',        'A impressora do 2º andar aparece como offline.',                   5, 'media',   'aberto',       3, NULL),
  ('Erro no sistema ERP',       'Módulo financeiro retorna erro ao gerar relatórios mensais.',      7, 'alta',    'aguardando',   3, 2);
