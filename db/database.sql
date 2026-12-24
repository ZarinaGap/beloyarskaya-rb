-- =====================================================
-- Электронная регистратура стоматологического отделения
-- Белоярской районной больницы
-- ФИНАЛЬНЫЙ СКРИПТ (24.12.2026)
-- =====================================================

DROP DATABASE IF EXISTS beloyarskaya_rb;
CREATE DATABASE beloyarskaya_rb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE beloyarskaya_rb;

-- =====================================================
-- 1. ТАБЛИЦЫ
-- =====================================================

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    birth_date DATE DEFAULT NULL,
    oms_number VARCHAR(16) DEFAULT NULL UNIQUE,
    phone VARCHAR(20) DEFAULT NULL,
    email VARCHAR(255) DEFAULT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('patient', 'doctor') NOT NULL DEFAULT 'patient',
    doctor_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    full_name_short VARCHAR(100) NOT NULL,
    full_name_long VARCHAR(255) NOT NULL,
    specialty VARCHAR(100) NOT NULL,
    department VARCHAR(100) DEFAULT 'Стоматологическое отделение',
    category VARCHAR(50) DEFAULT 'Высшая',
    office VARCHAR(10) NOT NULL,
    registry_phone VARCHAR(20) DEFAULT '8 (34670) 2-08-14',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE schedule (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    slot_date DATE NOT NULL,
    time_start TIME NOT NULL,
    time_end TIME NOT NULL,
    total_places INT NOT NULL DEFAULT 1,
    booked INT NOT NULL DEFAULT 0,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    UNIQUE KEY unique_slot (doctor_id, slot_date, time_start)
);

CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    schedule_id INT NOT NULL,
    parent_id INT DEFAULT NULL,
    child_name VARCHAR(255) DEFAULT NULL,
    child_oms VARCHAR(16) DEFAULT NULL,
    child_birth_year YEAR DEFAULT NULL,
    status ENUM('booked', 'visited', 'cancelled') NOT NULL DEFAULT 'booked',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (schedule_id) REFERENCES schedule(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- 2. ПОЛЬЗОВАТЕЛИ
-- =====================================================

SET @hash = '$2y$10$kb328m9VtfS.CV4NT70Gue3JPUdb9u3fEAcXO6ITfwyqxjwMZKsZy';

-- id=1: основной демо-пациент
INSERT INTO users (full_name, birth_date, oms_number, phone, email, password_hash, role)
VALUES ('Иванов Иван Иванович', '1990-05-15', '8600000000000001', '+7 (900) 123-45-67', 'ivanov@mail.ru', @hash, 'patient');

-- id=2..7: 6 врачей
INSERT INTO users (full_name, birth_date, phone, email, password_hash, role)
VALUES 
('Иванова Анна Сергеевна', '1985-03-20', '+7 (900) 111-11-11', 'ivanova@test.ru', @hash, 'doctor'),
('Петров Борис Владимирович', '1978-11-10', '+7 (900) 222-22-22', 'petrov@test.ru', @hash, 'doctor'),
('Сидорова Вера Геннадьевна', '1992-07-05', '+7 (900) 333-33-33', 'sidorova@test.ru', @hash, 'doctor'),
('Тимофеева Ирина Владимировна', '1980-01-15', '+7 (900) 444-44-44', 'timofeeva@hospital.ru', @hash, 'doctor'),
('Копус Надежда Петровна', '1975-06-20', '+7 (900) 555-55-55', 'kopus@hospital.ru', @hash, 'doctor'),
('Мазур Ксения Игоревна', '1988-09-10', '+7 (900) 666-66-66', 'mazur@hospital.ru', @hash, 'doctor');

-- id=8..12: вымышленные пациенты для демо-записей
INSERT INTO users (full_name, birth_date, oms_number, phone, email, password_hash, role)
VALUES 
('Петрова Мария Сергеевна', '1995-02-10', '8600000000000008', '+7 (900) 700-00-08', 'petrova.m@mail.ru', @hash, 'patient'),
('Сидоров Алексей Петрович', '1982-08-25', '8600000000000009', '+7 (900) 700-00-09', 'sidorov.a@mail.ru', @hash, 'patient'),
('Кузнецова Ольга Дмитриевна', '1990-11-30', '8600000000000010', '+7 (900) 700-00-10', 'kuznetsova.o@mail.ru', @hash, 'patient'),
('Морозов Дмитрий Андреевич', '1977-04-18', '8600000000000011', '+7 (900) 700-00-11', 'morozov.d@mail.ru', @hash, 'patient'),
('Волкова Анна Михайловна', '1993-07-22', '8600000000000012', '+7 (900) 700-00-12', 'volkova.a@mail.ru', @hash, 'patient');

-- таблица doctors
INSERT INTO doctors (user_id, full_name_short, full_name_long, specialty, office)
VALUES 
(2, 'Иванова А. С.', 'Иванова Анна Сергеевна', 'Стоматолог-терапевт', '201'),
(3, 'Петров Б. В.', 'Петров Борис Владимирович', 'Стоматолог-хирург', '202'),
(4, 'Сидорова В. Г.', 'Сидорова Вера Геннадьевна', 'Зубной врач', '203'),
(5, 'Тимофеева И. В.', 'Тимофеева Ирина Владимировна', 'Стоматолог-хирург', '204'),
(6, 'Копус Н. П.', 'Копус Надежда Петровна', 'Зубной врач', '205'),
(7, 'Мазур К. И.', 'Мазур Ксения Игоревна', 'Стоматолог', '206');

UPDATE users SET doctor_id = 1 WHERE id = 2;
UPDATE users SET doctor_id = 2 WHERE id = 3;
UPDATE users SET doctor_id = 3 WHERE id = 4;
UPDATE users SET doctor_id = 4 WHERE id = 5;
UPDATE users SET doctor_id = 5 WHERE id = 6;
UPDATE users SET doctor_id = 6 WHERE id = 7;

-- =====================================================
-- 3. РАСПИСАНИЕ НА 14 ДНЕЙ
-- Число слотов в день = "мест" врача
-- 1 слот = 1 пациент (total_places = 1)
-- =====================================================

DELIMITER //
CREATE PROCEDURE build_schedule()
BEGIN
    DECLARE i INT DEFAULT 0;
    DECLARE d DATE;
    DECLARE dow INT;
    DECLARE doc INT;
    DECLARE h INT;
    DECLARE cnt INT;
    DECLARE places INT;

    WHILE i < 14 DO
        SET d = DATE_ADD(CURDATE(), INTERVAL i DAY);
        SET dow = DAYOFWEEK(d);  -- 1=вс, 7=сб

        IF dow != 1 THEN  -- воскресенье — выходной
            SET doc = 1;
            WHILE doc <= 6 DO
                SET places = CASE doc
                    WHEN 1 THEN 9
                    WHEN 2 THEN 9
                    WHEN 3 THEN 9
                    WHEN 4 THEN 5
                    WHEN 5 THEN 6
                    WHEN 6 THEN 7
                END;

                -- суббота короче: максимум 6 слотов
                IF dow = 7 AND places > 6 THEN
                    SET places = 6;
                END IF;

                SET h = 9;
                SET cnt = 0;
                WHILE cnt < places DO
                    IF h != 13 THEN  -- пропуск обеда
                        INSERT INTO schedule (doctor_id, slot_date, time_start, time_end, total_places, booked)
                        VALUES (doc, d, MAKETIME(h,0,0), MAKETIME(h,45,0), 1, 0);
                        SET cnt = cnt + 1;
                    END IF;
                    SET h = h + 1;
                END WHILE;

                SET doc = doc + 1;
            END WHILE;
        END IF;
        SET i = i + 1;
    END WHILE;
END //
DELIMITER ;

CALL build_schedule();
DROP PROCEDURE build_schedule;

-- =====================================================
-- 4. ДЕМО-ЗАПИСИ НА КОНКРЕТНЫЕ ДАТЫ (28.12 и 29.12)
-- =====================================================

-- 28.12: Петрова → Тимофеева 09:00
INSERT INTO appointments (user_id, schedule_id, status)
SELECT 8, s.id, 'booked'
FROM schedule s
WHERE s.doctor_id = 4 AND s.slot_date = '2026-12-28' AND s.time_start = '09:00:00';

-- 28.12: Сидоров → Копус 10:00
INSERT INTO appointments (user_id, schedule_id, status)
SELECT 9, s.id, 'booked'
FROM schedule s
WHERE s.doctor_id = 5 AND s.slot_date = '2026-12-28' AND s.time_start = '10:00:00';

-- 28.12: Иванов → Иванова 11:00 (для демонстрации кабинета врача)
INSERT INTO appointments (user_id, schedule_id, status)
SELECT 1, s.id, 'booked'
FROM schedule s
WHERE s.doctor_id = 1 AND s.slot_date = '2026-12-28' AND s.time_start = '11:00:00';

-- 29.12: Волкова → Петров 09:00
INSERT INTO appointments (user_id, schedule_id, status)
SELECT 12, s.id, 'booked'
FROM schedule s
WHERE s.doctor_id = 2 AND s.slot_date = '2026-12-29' AND s.time_start = '09:00:00';

-- 29.12: Кузнецова → Мазур 11:00
INSERT INTO appointments (user_id, schedule_id, status)
SELECT 10, s.id, 'booked'
FROM schedule s
WHERE s.doctor_id = 6 AND s.slot_date = '2026-12-29' AND s.time_start = '11:00:00';

-- 29.12: Морозов → Иванова 14:00
INSERT INTO appointments (user_id, schedule_id, status)
SELECT 11, s.id, 'booked'
FROM schedule s
WHERE s.doctor_id = 1 AND s.slot_date = '2026-12-29' AND s.time_start = '14:00:00';

-- 29.12: Иванов → Петров 15:00 (для демонстрации кабинета врача)
INSERT INTO appointments (user_id, schedule_id, status)
SELECT 1, s.id, 'booked'
FROM schedule s
WHERE s.doctor_id = 2 AND s.slot_date = '2026-12-29' AND s.time_start = '15:00:00';

-- =====================================================
-- 5. ПЕРЕСЧЁТ booked ПО РЕАЛЬНЫМ ЗАПИСЯМ
-- =====================================================

UPDATE schedule s
SET s.booked = (
    SELECT COUNT(*) 
    FROM appointments a 
    WHERE a.schedule_id = s.id AND a.status = 'booked'
);

-- =====================================================
-- 6. ПРОВЕРКА
-- =====================================================

SELECT '=== ПОЛЬЗОВАТЕЛИ ===' AS info;
SELECT id, full_name, email, role FROM users;

SELECT '=== ВРАЧИ ===' AS info;
SELECT d.id, d.full_name_short, d.specialty, d.office, u.email 
FROM doctors d JOIN users u ON d.user_id = u.id;

SELECT '=== СЛОТОВ ПО ВРАЧАМ ===' AS info;
SELECT doctor_id, COUNT(*) AS slots_per_period
FROM schedule GROUP BY doctor_id;

SELECT '=== ЗАНЯТЫЕ СЛОТЫ (серые) ===' AS info;
SELECT d.full_name_short AS doctor, s.slot_date, s.time_start, s.booked
FROM schedule s JOIN doctors d ON d.id = s.doctor_id
WHERE s.booked > 0
ORDER BY s.slot_date, s.doctor_id, s.time_start;

SELECT '=== ВСЕ ЗАПИСИ ===' AS info;
SELECT a.id, u.full_name AS patient, d.full_name_short AS doctor, 
       s.slot_date, s.time_start, a.status
FROM appointments a
JOIN users u ON a.user_id = u.id
JOIN schedule s ON a.schedule_id = s.id
JOIN doctors d ON s.doctor_id = d.id
ORDER BY s.slot_date, s.time_start;

-- =====================================================
-- ВХОД:
--   ПАЦИЕНТ: 8600000000000001 / test12345
-- 
-- ВРАЧИ (пароль test12345):
--   Иванова А. С.  → ivanova@test.ru       (9 слотов/день)
--   Петров Б. В.   → petrov@test.ru        (9 слотов/день)
--   Сидорова В. Г. → sidorova@test.ru      (9 слотов/день)
--   Тимофеева И. В.→ timofeeva@hospital.ru (5 слотов/день)
--   Копус Н. П.    → kopus@hospital.ru     (6 слотов/день)
--   Мазур К. И.    → mazur@hospital.ru     (7 слотов/день)
-- 
-- РЕЖИМ РАБОТЫ:
--   Пн-Пт: 09:00 - 20:00 (обед 13:00 пропуск)
--   Сб:    09:00 - 15:00
--   Вс:    выходной
-- 
-- ПРАВИЛО: 1 слот = 1 пациент
-- =====================================================