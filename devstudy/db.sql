-- Banco de dados para futuro uso (MySQL)
CREATE DATABASE IF NOT EXISTS devstudy CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE devstudy;

-- Progresso por usuário (sem login por enquanto; chave pode ser fingerprint futuramente)
CREATE TABLE IF NOT EXISTS progress (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tracker VARCHAR(64) NOT NULL,
  topic VARCHAR(32) NOT NULL,
  attempts INT NOT NULL DEFAULT 0,
  correct INT NOT NULL DEFAULT 0,
  streak INT NOT NULL DEFAULT 0,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_tracker_topic (tracker, topic)
);

-- Exercícios customizados (opcional)
CREATE TABLE IF NOT EXISTS custom_exercises (
  id VARCHAR(64) PRIMARY KEY,
  topic VARCHAR(32) NOT NULL,
  difficulty VARCHAR(16) NOT NULL,
  prompt TEXT NOT NULL,
  starterCode TEXT,
  solution TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
