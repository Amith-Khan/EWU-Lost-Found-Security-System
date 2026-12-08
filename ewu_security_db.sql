CREATE DATABASE IF NOT EXISTS ewu_security_db;
USE ewu_security_db;

-- Drop tables in reverse order of dependencies
DROP TABLE IF EXISTS VISITOR_PASS;
DROP TABLE IF EXISTS CLAIM_REQUEST;
DROP TABLE IF EXISTS FOUND_ITEM;
DROP TABLE IF EXISTS LOST_REPORT;
DROP TABLE IF EXISTS CAMPUS_LOCATION;
DROP TABLE IF EXISTS SECURITY_OFFICER;
DROP TABLE IF EXISTS CAMPUS_USER;

-- 1. Master Table: CAMPUS_USER (Includes Specialization via user_type & login credentials)
CREATE TABLE CAMPUS_USER (
    user_id VARCHAR(15) PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    ewu_email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    user_type VARCHAR(20) NOT NULL CHECK (user_type IN ('Student', 'Faculty', 'Staff'))
);

-- 2. Master Table: SECURITY_OFFICER
CREATE TABLE SECURITY_OFFICER (
    officer_id VARCHAR(15) PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    badge_no VARCHAR(20) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    assigned_gate VARCHAR(50) NOT NULL
);

-- 3. Master Table: CAMPUS_LOCATION
CREATE TABLE CAMPUS_LOCATION (
    loc_id INT AUTO_INCREMENT PRIMARY KEY,
    building_name VARCHAR(80) NOT NULL,
    floor_room VARCHAR(80) NOT NULL
);

-- 4. Transaction Table: LOST_REPORT
CREATE TABLE LOST_REPORT (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(15) NOT NULL,
    loc_id INT NOT NULL,
    item_name VARCHAR(100) NOT NULL,
    description TEXT,
    lost_date DATE NOT NULL,
    status VARCHAR(20) DEFAULT 'Searching' CHECK (status IN ('Searching', 'Resolved')),
    FOREIGN KEY (user_id) REFERENCES CAMPUS_USER(user_id) ON DELETE CASCADE,
    FOREIGN KEY (loc_id) REFERENCES CAMPUS_LOCATION(loc_id)
);

-- 5. Transaction Table: FOUND_ITEM
CREATE TABLE FOUND_ITEM (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    officer_id VARCHAR(15) NOT NULL,
    loc_id INT NOT NULL,
    item_name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    found_date DATE NOT NULL,
    status VARCHAR(20) DEFAULT 'Unclaimed' CHECK (status IN ('Unclaimed', 'Claimed', 'Archived')),
    FOREIGN KEY (officer_id) REFERENCES SECURITY_OFFICER(officer_id),
    FOREIGN KEY (loc_id) REFERENCES CAMPUS_LOCATION(loc_id)
);

-- 6. M:N Associative Transaction Table: CLAIM_REQUEST
CREATE TABLE CLAIM_REQUEST (
    claim_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(15) NOT NULL,
    item_id INT NOT NULL,
    claim_date DATE NOT NULL,
    proof_details TEXT NOT NULL,
    claim_status VARCHAR(20) DEFAULT 'Pending' CHECK (claim_status IN ('Pending', 'Approved', 'Rejected')),
    FOREIGN KEY (user_id) REFERENCES CAMPUS_USER(user_id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES FOUND_ITEM(item_id) ON DELETE CASCADE
);

-- 7. Transaction Table: VISITOR_PASS
CREATE TABLE VISITOR_PASS (
    pass_id INT AUTO_INCREMENT PRIMARY KEY,
    officer_id VARCHAR(15) NOT NULL,
    host_user_id VARCHAR(15) NOT NULL,
    visitor_name VARCHAR(100) NOT NULL,
    nid_or_phone VARCHAR(25) NOT NULL,
    purpose VARCHAR(150) NOT NULL,
    entry_time DATETIME NOT NULL,
    exit_time DATETIME NULL,
    FOREIGN KEY (officer_id) REFERENCES SECURITY_OFFICER(officer_id),
    FOREIGN KEY (host_user_id) REFERENCES CAMPUS_USER(user_id)
);

-- SAMPLE DATA (5+ in Master, 10+ in Main Transaction)

INSERT INTO CAMPUS_USER VALUES
('2024-3-60-607','Amith','2024-3-60-607','pass123','01711000000','Student'),
('2024-3-60-494','Oyshe','2024-3-60-494','pass123','01711000009','Student'),
('2024-3-60-056','Rafi','2024-3-60-056','pass123','01711000010','Student'),
('2023-1-60-011', 'Tanvir Ahmed', '2023-1-60-011@std.ewubd.edu', 'pass123', '01711000001', 'Student'),
('2023-1-60-045', 'Nusrat Jahan', '2023-1-60-045@std.ewubd.edu', 'pass123', '01711000002', 'Student'),
('2022-3-60-102', 'Sadia Islam', '2022-3-60-102@std.ewubd.edu', 'pass123', '01711000003', 'Student'),
('FAC-CSE-09', 'Dr. Mahbub Alam', 'mahbub@ewubd.edu', 'fac123', '01811000004', 'Faculty'),
('STF-ADM-03', 'Kamrul Hasan', 'kamrul@ewubd.edu', 'stf123', '01911000005', 'Staff');

INSERT INTO SECURITY_OFFICER VALUES
('SEC-01', 'Abdul Karim', 'BDG-101', 'admin123', 'Main Gate (Aftabnagar)'),
('SEC-02', 'Rafiqul Islam', 'BDG-102', 'admin123', 'Gate 2 (Parking)'),
('SEC-03', 'Jahangir Alam', 'BDG-103', 'admin123', 'Library Entrance'),
('SEC-04', 'Mizanur Rahman', 'BDG-104', 'admin123', 'FUB Building Gate'),
('SEC-05', 'Delwar Hossain', 'BDG-105', 'admin123', 'Medical & Cafeteria Zone');

INSERT INTO CAMPUS_LOCATION (building_name, floor_room) VALUES
('Main Building', 'Room 402 (CSE Lab)'),
('Dr. S. R. Lasker Library', '2nd Floor Silent Zone'),
('FUB Building', 'Ground Floor Lobby'),
('Main Building', 'Cafeteria Extension'),
('Admin Building', '1st Floor ICS Helpdesk');

INSERT INTO LOST_REPORT (user_id, loc_id, item_name, description, lost_date, status) VALUES
('2023-1-60-011', 1, 'Casio Scientific Calculator', 'fx-991EX with name sticker on back', '2026-11-10', 'Searching'),
('2023-1-60-045', 2, 'EWU Student ID Card', 'Lanyard with blue EWU logo', '2026-11-12', 'Resolved'),
('2022-3-60-102', 4, 'Lenovo Laptop Charger', '65W Type-C black adapter', '2026-11-15', 'Searching'),
('FAC-CSE-09', 1, 'Wireless Presenter', 'Logitech R400 black remote', '2026-11-18', 'Searching'),
('STF-ADM-03', 5, 'Keychain with 3 Keys', 'Silver keyring with green tag', '2026-11-20', 'Searching');

-- 10 Rows in FOUND_ITEM (Main Transaction Table)
INSERT INTO FOUND_ITEM (officer_id, loc_id, item_name, category, found_date, status) VALUES
('SEC-03', 2, 'EWU Student ID Card', 'ID/Cards', '2026-11-12', 'Unclaimed'),
('SEC-01', 1, 'Casio fx-991EX Calculator', 'Electronics', '2026-11-11', 'Unclaimed'),
('SEC-05', 4, 'Lenovo 65W Type-C Charger', 'Electronics', '2026-11-15', 'Unclaimed'),
('SEC-04', 3, 'Black Leather Wallet', 'Personal', '2026-10-15', 'Unclaimed'),
('SEC-02', 2, 'Blue Stainless Water Bottle', 'Accessories', '2026-11-19', 'Unclaimed'),
('SEC-01', 1, 'Kingston 64GB Pendrive', 'Electronics', '2026-11-21', 'Unclaimed'),
('SEC-03', 2, 'Eyeglasses in Brown Case', 'Personal', '2026-11-22', 'Unclaimed'),
('SEC-04', 3, 'Umbrella (Navy Blue)', 'Accessories', '2026-10-10', 'Unclaimed'),
('SEC-05', 4, 'AirPods Pro Case', 'Electronics', '2026-11-25', 'Unclaimed'),
('SEC-01', 5, 'Spiral Notebook (CSE302)', 'Stationery', '2026-11-28', 'Unclaimed');

INSERT INTO CLAIM_REQUEST (user_id, item_id, claim_date, proof_details, claim_status) VALUES
('2023-1-60-045', 1, '2026-11-13', 'ID number 2023-1-60-045 printed on card', 'Pending'),
('2023-1-60-011', 2, '2026-11-14', 'Has scratch on top right corner', 'Pending'),
('2022-3-60-102', 2, '2026-11-14', 'Lost similar calculator in Room 402', 'Pending'),
('2022-3-60-102', 3, '2026-11-16', 'Serial ends with 89A', 'Pending'),
('2023-1-60-011', 6, '2026-11-22', 'Contains folder named CSE302_Project', 'Pending');

INSERT INTO VISITOR_PASS (officer_id, host_user_id, visitor_name, nid_or_phone, purpose, entry_time, exit_time) VALUES
('SEC-01', 'FAC-CSE-09', 'Ariful Haque', '01712345678', 'Guest Seminar Speaker', '2026-11-25 10:00:00', '2026-11-25 13:30:00'),
('SEC-01', 'STF-ADM-03', 'Sumon Mia', '01812345679', 'AC Maintenance Vendor', '2026-11-26 11:15:00', '2026-11-26 14:00:00'),
('SEC-02', '2023-1-60-011', 'Mahmudul Hasan', '01912345680', 'Guardian Visit (Accounts)', '2026-11-28 09:45:00', '2026-11-28 11:20:00'),
('SEC-04', 'FAC-CSE-09', 'Dr. Rezaul Karim', '01612345681', 'Thesis Defense External', '2026-11-30 14:00:00', '2026-11-30 17:10:00'),
('SEC-01', 'STF-ADM-03', 'Tariqul Islam', '01512345682', 'Network Cable Delivery', '2026-12-01 10:30:00', NULL);

-- TRIGGERS & STORED PROCEDURES

-- Trigger 1 (BR3): Approving a claim automatically marks the FOUND_ITEM as 'Claimed'
-- (Competing claims on the same item are rejected by the application transaction to avoid MySQL Error 1442)
DROP TRIGGER IF EXISTS trg_approve_claim_handover;
DELIMITER //
CREATE TRIGGER trg_approve_claim_handover
AFTER UPDATE ON CLAIM_REQUEST
FOR EACH ROW
BEGIN
    IF NEW.claim_status = 'Approved' AND OLD.claim_status <> 'Approved' THEN
        UPDATE FOUND_ITEM 
        SET status = 'Claimed' 
        WHERE item_id = NEW.item_id;
    END IF;
END //
DELIMITER ;

-- Trigger 2 (BR4): Reject duplicate active visitor pass for same phone/NID
DROP TRIGGER IF EXISTS trg_prevent_duplicate_visitor_pass;
DELIMITER //
CREATE TRIGGER trg_prevent_duplicate_visitor_pass
BEFORE INSERT ON VISITOR_PASS
FOR EACH ROW
BEGIN
    IF EXISTS (
        SELECT 1 FROM VISITOR_PASS
        WHERE nid_or_phone = NEW.nid_or_phone AND exit_time IS NULL
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Rule Violation: Visitor already has an active pass inside EWU campus.';
    END IF;
END //
DELIMITER ;

-- Stored Procedure (BR5): Archive unclaimed items older than 30 days
DROP PROCEDURE IF EXISTS sp_archive_old_unclaimed_items;
DELIMITER //
CREATE PROCEDURE sp_archive_old_unclaimed_items(OUT archived_count INT)
BEGIN
    SELECT COUNT(*) INTO archived_count 
    FROM FOUND_ITEM 
    WHERE status = 'Unclaimed' AND DATEDIFF(CURDATE(), found_date) > 30;

    UPDATE FOUND_ITEM
    SET status = 'Archived'
    WHERE status = 'Unclaimed' AND DATEDIFF(CURDATE(), found_date) > 30;
END //
DELIMITER ;

-- 6 VALIDATION QUERIES (Report Section 5.3)

-- Q1 (Join + Aggregation): Total found items logged per campus building
SELECT l.building_name, COUNT(f.item_id) AS total_found_items
FROM CAMPUS_LOCATION l
LEFT JOIN FOUND_ITEM f ON l.loc_id = f.loc_id
GROUP BY l.building_name;

-- Q2 (Subquery): Users who claimed items found in the Library
SELECT user_id, full_name, user_type FROM CAMPUS_USER
WHERE user_id IN (
    SELECT cr.user_id FROM CLAIM_REQUEST cr
    JOIN FOUND_ITEM fi ON cr.item_id = fi.item_id
    JOIN CAMPUS_LOCATION cl ON fi.loc_id = cl.loc_id
    WHERE cl.building_name LIKE '%Library%'
);

-- Q3 (CTE): Security officers who have logged 2 or more found items
WITH OfficerLogCounts AS (
    SELECT officer_id, COUNT(item_id) AS logged_count
    FROM FOUND_ITEM GROUP BY officer_id
)
SELECT so.full_name, so.assigned_gate, olc.logged_count
FROM SECURITY_OFFICER so
JOIN OfficerLogCounts olc ON so.officer_id = olc.officer_id
WHERE olc.logged_count >= 2;

-- Q4 (Window Function): Rank item categories by frequency
SELECT category, COUNT(*) AS total_items,
       DENSE_RANK() OVER (ORDER BY COUNT(*) DESC) AS category_rank
FROM FOUND_ITEM
GROUP BY category;

-- Q5 (Multi-table Join): Active visitors currently inside campus with host details
SELECT vp.pass_id, vp.visitor_name, vp.purpose, vp.entry_time,
       cu.full_name AS host_name, so.assigned_gate
FROM VISITOR_PASS vp
JOIN CAMPUS_USER cu ON vp.host_user_id = cu.user_id
JOIN SECURITY_OFFICER so ON vp.officer_id = so.officer_id
WHERE vp.exit_time IS NULL;

-- Q6 (Aggregation with HAVING): Items that received multiple competing claims
SELECT fi.item_id, fi.item_name, COUNT(cr.claim_id) AS claim_count
FROM FOUND_ITEM fi
JOIN CLAIM_REQUEST cr ON fi.item_id = cr.item_id
GROUP BY fi.item_id, fi.item_name
HAVING COUNT(cr.claim_id) > 1;