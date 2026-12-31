CREATE TABLE equipment (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    location VARCHAR(150) NOT NULL,
    replacement_value INT UNSIGNED NOT NULL,
    CONSTRAINT equipment_name_unique UNIQUE (name),
    CONSTRAINT equipment_replacement_value_positive CHECK (replacement_value > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE loans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT UNSIGNED NOT NULL,
    borrower VARCHAR(100) NOT NULL,
    purpose VARCHAR(200) NOT NULL,
    borrowed_at DATETIME NOT NULL,
    due_at DATETIME NOT NULL,
    CONSTRAINT loans_room_fk FOREIGN KEY (equipment_id) REFERENCES equipment (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT loans_chronological CHECK (due_at > borrowed_at),
    INDEX loans_start_idx (borrowed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO equipment (id, name, location, replacement_value) VALUES
    (1, 'กล้อง Canon EOS R50', 'ตู้กล้อง A1', 22000),
    (2, 'ชุดไมค์ไร้สาย DJI', 'ตู้เสียง B2', 9600),
    (3, 'ขาตั้งกล้อง Manfrotto', 'ชั้นอุปกรณ์ C1', 3900);

INSERT INTO loans (equipment_id, borrower, purpose, borrowed_at, due_at) VALUES
    (1, 'พลอย วัฒนะ', 'ถ่ายวิดีโอโครงงาน', '2027-01-12 09:00:00', '2027-01-12 16:00:00'),
    (2, 'ธีร์ สุขใจ', 'บันทึกเสียงสัมภาษณ์', '2027-01-13 13:00:00', '2027-01-14 10:00:00');
