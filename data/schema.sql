CREATE TABLE users (
  username      VARCHAR(40) PRIMARY KEY,          -- always lowercase
  name          VARCHAR(80) NOT NULL,
  role          ENUM('staff','admin') NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  must_change   TINYINT(1) NOT NULL DEFAULT 0
);

CREATE TABLE passes (
  nr        VARCHAR(10) PRIMARY KEY,              -- 1001, 1002...
  uid       VARCHAR(20) NOT NULL UNIQUE,          -- RFID uid, uppercase hex
  pin_hash  VARCHAR(255) NOT NULL,
  name      VARCHAR(80) NOT NULL DEFAULT '',
  note      VARCHAR(255) NULL,
  active    TINYINT(1) NOT NULL DEFAULT 1,
  ver       INT UNSIGNED NOT NULL DEFAULT 1       -- session version, bumped on new pincode
);

CREATE TABLE login_attempts (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  attempt_key VARCHAR(100) NOT NULL,
  created_at  INT UNSIGNED NOT NULL,              -- unix time, same as now
  INDEX (attempt_key, created_at)
);

CREATE TABLE facilities (
  id              VARCHAR(20) PRIMARY KEY,
  is_open         TINYINT(1) NOT NULL DEFAULT 1,
  is_defect       TINYINT(1) NOT NULL DEFAULT 0,
  last_cleaned_at DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE units (
  grp     CHAR(1) NOT NULL,                  -- d, w, m
  nr      TINYINT UNSIGNED NOT NULL,         -- 0-based
  working TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (grp, nr)
) ENGINE=InnoDB;

CREATE TABLE occupancies (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  facility_id    VARCHAR(20) NOT NULL,
  uid            VARCHAR(20) NOT NULL,
  source         ENUM('scan','web') NOT NULL,
  checked_in_at  DATETIME NOT NULL,
  checked_out_at DATETIME NULL,              -- NULL = nog binnen
  FOREIGN KEY (facility_id) REFERENCES facilities(id),
  INDEX (facility_id, checked_out_at),
  INDEX (facility_id, uid)
) ENGINE=InnoDB;

CREATE TABLE reports (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  item_key    VARCHAR(20) NOT NULL,
  label       VARCHAR(60) NOT NULL,
  type        ENUM('defect','maintenance') NOT NULL DEFAULT 'defect',
  reported_by ENUM('gast','beheer') NOT NULL,
  created_at  DATETIME NOT NULL,
  done_at     DATETIME NULL,
  INDEX (item_key, type, done_at)
) ENGINE=InnoDB;

CREATE TABLE closet_log (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  person    VARCHAR(40) NOT NULL,
  item      VARCHAR(40) NOT NULL,
  action    ENUM('uit','terug') NOT NULL,
  logged_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE pool_schedules (
  day        DATE PRIMARY KEY,
  open_time  TIME NOT NULL,
  close_time TIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE pressure_dismissals (
  facility_id  VARCHAR(20) PRIMARY KEY,
  dismissed_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE occupancy_clear_log (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  facility_id VARCHAR(20) NOT NULL,
  uid         VARCHAR(20) NOT NULL,
  label       VARCHAR(80) NOT NULL,
  cleared_by  VARCHAR(40) NOT NULL,
  cleared_at  DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE rate_limits (
  ip_hash    CHAR(32) NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  INDEX (ip_hash, created_at)
) ENGINE=InnoDB;