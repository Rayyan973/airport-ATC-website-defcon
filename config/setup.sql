-- ============================================================
--  AIRPORT OPERATIONS & AIR TRAFFIC CONTROL SYSTEM
--  Database Setup Script
--  Run this once to initialise the CTF environment
-- ============================================================

CREATE DATABASE IF NOT EXISTS airport_db;
USE airport_db;

-- -------------------------------------------------------
-- EMPLOYEES (includes admin, ATC, and ground staff)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS employees (
    Employee_ID   INT AUTO_INCREMENT PRIMARY KEY,
    Username      VARCHAR(50)  NOT NULL UNIQUE,
    Password      VARCHAR(255) NOT NULL,
    Name          VARCHAR(100),
    Role          VARCHAR(30)  NOT NULL DEFAULT 'employee',
    TwoFA_Secret  VARCHAR(64)
);

-- -------------------------------------------------------
-- FLIGHTS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS flights (
    Flight_ID    VARCHAR(10)  PRIMARY KEY,
    Origin       VARCHAR(100),
    Destination  VARCHAR(100),
    Status       VARCHAR(50),
    Gate         VARCHAR(10),
    Altitude     INT DEFAULT 0
);

-- -------------------------------------------------------
-- PASSENGERS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS passengers (
    Passenger_ID  INT AUTO_INCREMENT PRIMARY KEY,
    Name          VARCHAR(100),
    Passport      VARCHAR(50),
    Risk_Level    VARCHAR(20) DEFAULT 'Low'
);

-- -------------------------------------------------------
-- TICKETS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS tickets (
    Ticket_ID     INT AUTO_INCREMENT PRIMARY KEY,
    Passenger_ID  INT,
    Flight_ID     VARCHAR(10),
    Seat          VARCHAR(10),
    Status        VARCHAR(20) DEFAULT 'Confirmed'
);

-- -------------------------------------------------------
-- RUNWAY STATUS
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS runway_status (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    Runway_Name  VARCHAR(30),
    Status       VARCHAR(30) DEFAULT 'Active'
);

-- -------------------------------------------------------
-- AIRPORT STATUS (singleton row)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS airport_status (
    id           INT PRIMARY KEY DEFAULT 1,
    is_shutdown  TINYINT(1)   DEFAULT 0,
    shutdown_by  VARCHAR(50),
    shutdown_time DATETIME
);

-- -------------------------------------------------------
-- FLAGS (CTF flags hidden in the database)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS flags (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    flag_name  VARCHAR(100),
    flag_value VARCHAR(255)
);

-- -------------------------------------------------------
-- SEED DATA
-- -------------------------------------------------------

-- Passwords are MD5 hashed (intentionally weak for CTF)
-- admin:admin123 | emp_jones:employee123 | atc_sara:atc2024 | passenger:pass123
INSERT INTO employees (Username, Password, Name, Role, TwoFA_Secret) VALUES
('admin',     MD5('admin123'),    'Airport Administrator', 'admin',     'JBSWY3DPEHPK3PXP'),
('emp_jones', MD5('employee123'), 'Robert Jones',          'employee',  'EMP2FASECRET1234'),
('atc_sara',  MD5('atc2024'),     'Sara Mitchell',         'atc',       'ATCBASE32SECRET0'),
('passenger', MD5('pass123'),     'Guest Passenger',       'passenger', NULL);

INSERT INTO flights (Flight_ID, Origin, Destination, Status, Gate, Altitude) VALUES
('FL001', 'New York (JFK)',    'London (LHR)',   'In Flight',  'A1', 37000),
('FL002', 'Paris (CDG)',       'Dubai (DXB)',    'Delayed',    'B3', 0),
('FL003', 'Tokyo (HND)',       'Sydney (SYD)',   'Boarding',   'C2', 0),
('FL004', 'London (LHR)',      'New York (JFK)', 'In Flight',  'D5', 41000),
('FL005', 'Dubai (DXB)',       'Mumbai (BOM)',   'In Flight',  'E1', 32000),
('FL006', 'Sydney (SYD)',      'Singapore (SIN)','On Time',    'F4', 0),
('FL007', 'Singapore (SIN)',   'Hong Kong (HKG)','Scheduled',  'G2', 0);

INSERT INTO passengers (Name, Passport, Risk_Level) VALUES
('John Smith',        'US123456A', 'Low'),
('Ahmed Al-Rashid',   'AE789012B', 'High'),
('Maria Garcia',      'ES345678C', 'Low'),
('Yuki Tanaka',       'JP901234D', 'Medium'),
('Elena Volkov',      'RU567890E', 'High'),
('Carlos Mendez',     'MX111222F', 'Low'),
('SHADOW_OPERATIVE',  'XX000000Z', 'Critical');

INSERT INTO tickets (Passenger_ID, Flight_ID, Seat, Status) VALUES
(1, 'FL001', '14A', 'Confirmed'),
(2, 'FL002', '1B',  'Confirmed'),
(3, 'FL001', '23C', 'Confirmed'),
(4, 'FL004', '7D',  'Confirmed'),
(7, 'FL001', '1A',  'Confirmed');

INSERT INTO runway_status (Runway_Name, Status) VALUES
('Runway 09L', 'Active'),
('Runway 27R', 'Active'),
('Runway 18',  'Maintenance'),
('Runway 36',  'Active');

INSERT INTO airport_status (id, is_shutdown) VALUES (1, 0);

-- Hidden CTF flags
INSERT INTO flags (flag_name, flag_value) VALUES
('hidden_atc_flag',     'FLAG{4TC_C0NTR0L_T0W3R_PWN3D}'),
('passenger_data_flag', 'FLAG{P4SS3NG3R_DB_C0MPR0M1S3D}'),
('admin_access_flag',   'FLAG{4DM1N_PR1V1L3G3_3SC4L4T3D}'),
('shutdown_flag',       'FLAG{41RPORT_SYST3M_SH4TT3R3D}');
