-- Create Database
CREATE DATABASE IF NOT EXISTS knscl_db;
USE knscl_db;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    role ENUM('admin', 'team_manager', 'referee') NOT NULL,
    team_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Teams Table
CREATE TABLE IF NOT EXISTS teams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    logo VARCHAR(255),
    manager VARCHAR(100),
    coach VARCHAR(100),
    secretary VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    password VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Players Table
CREATE TABLE IF NOT EXISTS players (
    id INT AUTO_INCREMENT PRIMARY KEY,
    player_id VARCHAR(20) UNIQUE NOT NULL,
    team_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    position VARCHAR(50),
    number VARCHAR(10),
    date_of_birth DATE,
    card_number VARCHAR(50),
    photo VARCHAR(255),
    is_verified BOOLEAN DEFAULT FALSE,
    goals INT DEFAULT 0,
    games_played INT DEFAULT 0,
    cards_yellow INT DEFAULT 0,
    cards_red INT DEFAULT 0,
    cards_two_yellows INT DEFAULT 0,
    suspension_matches INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
);

-- Pending Players Table
CREATE TABLE IF NOT EXISTS pending_players (
    id INT AUTO_INCREMENT PRIMARY KEY,
    team_id INT NOT NULL,
    team_name VARCHAR(100),
    name VARCHAR(100) NOT NULL,
    position VARCHAR(50),
    number VARCHAR(10),
    date_of_birth DATE,
    card_number VARCHAR(50),
    photo VARCHAR(255),
    submitted_by VARCHAR(100),
    submitted_date DATE,
    rejection_reason TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
);

-- Matches Table
CREATE TABLE IF NOT EXISTS matches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date DATE NOT NULL,
    home_team_id INT NOT NULL,
    away_team_id INT NOT NULL,
    venue VARCHAR(100),
    home_score INT,
    away_score INT,
    is_completed BOOLEAN DEFAULT FALSE,
    referee_id INT,
    referee_name VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (home_team_id) REFERENCES teams(id) ON DELETE CASCADE,
    FOREIGN KEY (away_team_id) REFERENCES teams(id) ON DELETE CASCADE,
    FOREIGN KEY (referee_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Match Goalscorers Table
CREATE TABLE IF NOT EXISTS match_goalscorers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    match_id INT NOT NULL,
    player_id INT NOT NULL,
    player_name VARCHAR(100),
    team_name VARCHAR(100),
    team_side ENUM('home', 'away'),
    goals INT DEFAULT 1,
    FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE
);

-- Match Cards Table
CREATE TABLE IF NOT EXISTS match_cards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    match_id INT NOT NULL,
    player_id INT NOT NULL,
    player_name VARCHAR(100),
    team_name VARCHAR(100),
    card_type ENUM('yellow', 'red', '2yellows'),
    FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE
);

-- News Table
CREATE TABLE IF NOT EXISTS news (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    image VARCHAR(255),
    date DATE NOT NULL,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Referees Table
CREATE TABLE IF NOT EXISTS referees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- League Settings Table
CREATE TABLE IF NOT EXISTS league_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    league_name VARCHAR(100) DEFAULT 'Premier League',
    season VARCHAR(50) DEFAULT '2024/2025',
    logo VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password, email, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@knscl.co.ke', 'admin');

-- Insert default league settings
INSERT INTO league_settings (league_name, season) VALUES ('Premier League', '2024/2025');