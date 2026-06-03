DROP DATABASE IF EXISTS Vinmec_CRM_System;
CREATE DATABASE Vinmec_CRM_System;
USE Vinmec_CRM_System;

-- 1. Table: Admins
CREATE TABLE Admins (
    ad_admin_id INT AUTO_INCREMENT PRIMARY KEY,
    ad_full_name VARCHAR(255) NOT NULL,
    ad_email VARCHAR(255) UNIQUE NOT NULL,
    ad_password_hash VARCHAR(255) NOT NULL,
    ad_admin_code VARCHAR(50) UNIQUE NOT NULL, 
    ad_status ENUM('Active', 'Inactive') DEFAULT 'Active',
    ad_created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 2. Table: Hospitals
CREATE TABLE Hospitals (
    hp_hospital_id INT AUTO_INCREMENT PRIMARY KEY,
    hp_name VARCHAR(255) NOT NULL,
    hp_address VARCHAR(500),
    hp_hot_line VARCHAR(20),
    hp_website VARCHAR(255),
    hp_status ENUM('Active', 'Inactive') DEFAULT 'Active'
);

-- 3. Table: Departments
CREATE TABLE Departments (
    dp_dept_id INT AUTO_INCREMENT PRIMARY KEY,
    dp_dept_name VARCHAR(255) NOT NULL,
    dp_hospital_id INT,
    dp_contact_number VARCHAR(20),
    FOREIGN KEY (dp_hospital_id) REFERENCES Hospitals(hp_hospital_id) ON DELETE SET NULL
);

-- 4. Table: Specializations
CREATE TABLE Specializations (
    sp_spec_id INT AUTO_INCREMENT PRIMARY KEY,
    sp_spec_name VARCHAR(255) NOT NULL,
    sp_description TEXT
);

-- 5. Table: Services
CREATE TABLE Services (
    sv_service_id INT AUTO_INCREMENT PRIMARY KEY,
    sv_service_name VARCHAR(255) NOT NULL,
    sv_price DECIMAL(15, 2) NOT NULL,
    sv_duration VARCHAR(50),
    sv_description TEXT
);

-- 6. Table: Patients
CREATE TABLE Patients (
    pa_patient_id INT AUTO_INCREMENT PRIMARY KEY,
    pa_first_name VARCHAR(100) NOT NULL,
    pa_last_name VARCHAR(100) NOT NULL,
    pa_password_hash VARCHAR(255) NOT NULL,
    pa_salt VARCHAR(100) NOT NULL,
    pa_dob DATE,
    pa_gender ENUM('Male', 'Female', 'Other'),
    pa_phone_number VARCHAR(20) UNIQUE NOT NULL,
    pa_email VARCHAR(255) UNIQUE NOT NULL,
    pa_citizen_id VARCHAR(20) UNIQUE NOT NULL,
    pa_address TEXT,
    pa_weight FLOAT,
    pa_height FLOAT,
    pa_blood_type VARCHAR(5),
    pa_registration_date DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 7. Table: Doctors (ĐÃ CẬP NHẬT TRƯỜNG do_hospital_id THEO YÊU CẦU CỦA PHƯƠNG)
CREATE TABLE Doctors (
    do_doctor_id INT AUTO_INCREMENT PRIMARY KEY,
    do_first_name VARCHAR(100) NOT NULL,
    do_last_name VARCHAR(100) NOT NULL,
    do_password_hash VARCHAR(255) NOT NULL,
    do_salt VARCHAR(100) NOT NULL,
    do_hospital_id INT NOT NULL,
    do_spec_id INT,
    do_dept_id INT,
    do_degree VARCHAR(100),
    do_qualifications TEXT,
    do_phone VARCHAR(20),
    do_email VARCHAR(255) UNIQUE NOT NULL,
    do_is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (do_hospital_id) REFERENCES Hospitals(hp_hospital_id) ON DELETE CASCADE,
    FOREIGN KEY (do_spec_id) REFERENCES Specializations(sp_spec_id) ON DELETE SET NULL,
    FOREIGN KEY (do_dept_id) REFERENCES Departments(dp_dept_id) ON DELETE SET NULL
);

-- 8. Table: Schedules
CREATE TABLE Schedules (
    sc_schedule_id INT AUTO_INCREMENT PRIMARY KEY,
    sc_doctor_id INT,
    sc_work_date DATE NOT NULL,
    sc_start_time TIME NOT NULL,
    sc_end_time TIME NOT NULL,
    sc_slot_capacity INT DEFAULT 1,
    sc_current_occupancy INT DEFAULT 0,
    sc_is_available BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (sc_doctor_id) REFERENCES Doctors(do_doctor_id) ON DELETE CASCADE
);

-- 9. Table: Appointments
CREATE TABLE Appointments (
    ap_appointment_id INT AUTO_INCREMENT PRIMARY KEY,
    ap_patient_id INT,
    ap_doctor_id INT,
    ap_service_id INT,
    ap_qr_code_token VARCHAR(255) UNIQUE,
    ap_appointment_datetime DATETIME NOT NULL,
    ap_checkin_time DATETIME,
    ap_completion_time DATETIME,
    ap_status ENUM('Pending', 'Confirmed', 'Checked-In', 'Completed', 'Cancelled') DEFAULT 'Pending',
    ap_symptoms_notes TEXT,
    FOREIGN KEY (ap_patient_id) REFERENCES Patients(pa_patient_id),
    FOREIGN KEY (ap_doctor_id) REFERENCES Doctors(do_doctor_id),
    FOREIGN KEY (ap_service_id) REFERENCES Services(sv_service_id)
);

-- 10. Table: Payments
CREATE TABLE Payments (
    py_payment_id INT AUTO_INCREMENT PRIMARY KEY,
    py_appointment_id INT UNIQUE,
    py_patient_id INT,
    py_amount DECIMAL(15, 2) NOT NULL,
    py_payment_method ENUM('App_Transfer', 'Direct_Cash', 'Credit_Card') NOT NULL,
    py_payment_status ENUM('Unpaid', 'Processing', 'Paid', 'Refunded') DEFAULT 'Unpaid',
    py_invoice_code VARCHAR(50) UNIQUE,
    py_transaction_reference VARCHAR(255),
    py_transaction_date DATETIME,
    FOREIGN KEY (py_appointment_id) REFERENCES Appointments(ap_appointment_id),
    FOREIGN KEY (py_patient_id) REFERENCES Patients(pa_patient_id)
);

-- 11. Table: Health_Records
CREATE TABLE Health_Records (
    hr_record_id INT AUTO_INCREMENT PRIMARY KEY,
    hr_patient_id INT,
    hr_doctor_id INT,
    hr_visit_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    hr_diagnosis_summary TEXT,
    hr_treatment_plan TEXT,
    hr_notes TEXT,
    hr_prescription_link VARCHAR(500),
    hr_lab_results_link VARCHAR(500),
    FOREIGN KEY (hr_patient_id) REFERENCES Patients(pa_patient_id),
    FOREIGN KEY (hr_doctor_id) REFERENCES Doctors(do_doctor_id)
);

-- 12. Table: Feedbacks
CREATE TABLE Feedbacks (
    fb_feedback_id INT AUTO_INCREMENT PRIMARY KEY,
    fb_appointment_id INT UNIQUE,
    fb_patient_id INT,
    fb_rating INT CHECK (fb_rating BETWEEN 1 AND 5),
    fb_comments TEXT,
    fb_created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (fb_appointment_id) REFERENCES Appointments(ap_appointment_id),
    FOREIGN KEY (fb_patient_id) REFERENCES Patients(pa_patient_id)
);

-- 13. Table: Questions
CREATE TABLE Questions (
    qt_question_id INT AUTO_INCREMENT PRIMARY KEY,
    qt_doctor_id INT,
    qt_patient_id INT,
    qt_question_content TEXT NOT NULL,
    qt_answer_content TEXT,
    qt_created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    qt_answered_at DATETIME,
    qt_is_answered BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (qt_doctor_id) REFERENCES Doctors(do_doctor_id),
    FOREIGN KEY (qt_patient_id) REFERENCES Patients(pa_patient_id)
);

-- 14. Table: Notifications
CREATE TABLE Notifications (
    nt_notify_id INT AUTO_INCREMENT PRIMARY KEY,
    nt_user_id INT,
    nt_title VARCHAR(255),
    nt_message TEXT,
    nt_type ENUM('Reminder', 'FeedbackPrompt', 'System'),
    nt_sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    nt_is_read BOOLEAN DEFAULT FALSE
);

-- 15. Table Prescriptions (Quản lý đơn thuốc riêng biệt)
CREATE TABLE Prescriptions (
    pr_id INT AUTO_INCREMENT PRIMARY KEY,
    pr_appointment_id INT NOT NULL,
    pr_medicine_name VARCHAR(255) NOT NULL,
    pr_instructions TEXT,
    FOREIGN KEY (pr_appointment_id) REFERENCES Appointments(ap_appointment_id) ON DELETE CASCADE
);

-- ============================================================
-- DATA INSERTION SCRIPTS
-- ============================================================

INSERT INTO Admins (ad_full_name, ad_email, ad_password_hash, ad_admin_code, ad_status) VALUES
('Nguyen Van An', 'admin.an@vinmec.com', '$2b$12$abc123hashedpassword001', 'ADM-001', 'Active');

INSERT INTO Hospitals (hp_name, hp_address, hp_hot_line, hp_website, hp_status) VALUES
('Vinmec Times City', '458 Minh Khai, Hai Ba Trung, Ha Noi', '1900 5656', 'https://vinmec.com/timescity', 'Active'),
('Vinmec Royal City', '72A Nguyen Trai, Thanh Xuan, Ha Noi', '1900 5656', 'https://vinmec.com/royalcity', 'Active'),
('Vinmec Central Park', '208 Nguyen Huu Canh, Binh Thanh, Ho Chi Minh', '1900 5656', 'https://vinmec.com/centralpark', 'Active');

INSERT INTO Departments (dp_dept_name, dp_hospital_id, dp_contact_number) VALUES
('Cardiology Department', 1, '024-3974-3556'),
('Pediatrics Department', 1, '024-3974-3557'),
('Neurology Department', 2, '024-3974-3558'),
('Dermatology Department', 2, '024-3974-3559'),
('Plastic Surgery Department', 3, '028-3974-3564'),
('General Checkup Center', 3, '028-3974-3565');

-- 6 Chuyên khoa khớp chuẩn hệ thống UI của bạn
INSERT INTO Specializations (sp_spec_name, sp_description) VALUES
('Cardiology', 'Heart and cardiovascular clinic management systems.'),
('Pediatrics', 'Comprehensive clinical screening protocols for infants.'),
('Neurology', 'Mapping clinical neuropathology therapies.'),
('Dermatology', 'Dermatological solutions and skin cancer preventions.'),
('Plastic Surgery', 'Aesthetic and micro reconstructive operational panel.'),
('General Health Checkup', 'Annual corporate wellness monitoring programs.');

INSERT INTO Services (sv_service_name, sv_price, sv_duration, sv_description) VALUES
('General Health Checkup', 500000.00, '60 mins', 'Comprehensive general health examination'),
('Cardiac Echo (Echocardiogram)', 1200000.00, '45 mins', 'Ultrasound imaging of the heart'),
('Brain MRI', 3500000.00, '90 mins', 'Magnetic resonance imaging of the brain'),
('Full Blood Panel', 800000.00, '30 mins', 'Complete blood count and metabolic panel'),
('X-Ray Chest', 350000.00, '20 mins', 'Standard chest radiograph'),
('Colonoscopy', 2500000.00, '60 mins', 'Endoscopic examination of the colon'),
('Pap Smear', 400000.00, '20 mins', 'Cervical cancer screening'),
('Ultrasound Abdomen', 600000.00, '30 mins', 'Abdominal organ ultrasound'),
('Eye Examination', 450000.00, '40 mins', 'Comprehensive eye health exam'),
('Dental Cleaning', 300000.00, '45 mins', 'Professional teeth cleaning and polish'),
('COVID-19 PCR Test', 700000.00, '15 mins', 'RT-PCR test for COVID-19 detection'),
('Allergy Skin Test', 900000.00, '60 mins', 'Panel of common allergen skin tests'),
('Bone Density Scan (DEXA)', 1100000.00, '30 mins', 'Osteoporosis screening'),
('Skin Biopsy', 1500000.00, '30 mins', 'Tissue sample for dermatological analysis'),
('Pulmonary Function Test', 750000.00, '45 mins', 'Lung capacity and airflow measurement'),
('Thyroid Ultrasound', 650000.00, '30 mins', 'Imaging of the thyroid gland'),
('Kidney Function Test', 550000.00, '20 mins', 'Serum creatinine and GFR measurement'),
('Glucose Tolerance Test', 480000.00, '120 mins', 'Diabetes screening test'),
('Pelvic Ultrasound', 700000.00, '30 mins', 'Pelvic organ imaging for women'),
('Newborn Screening', 850000.00, '45 mins', 'Metabolic and genetic disorder screening for newborns'),
('Hepatitis B Screening', 420000.00, '20 mins', 'Blood test for Hepatitis B virus'),
('HIV Rapid Test', 350000.00, '15 mins', 'Rapid antibody test for HIV'),
('PSA Test (Prostate)', 500000.00, '15 mins', 'Prostate-specific antigen blood test'),
('Mammogram', 900000.00, '30 mins', 'Breast cancer screening X-ray'),
('Genetic Counseling', 2000000.00, '90 mins', 'Hereditary disease risk assessment and counseling'),
('Physical Therapy Session', 600000.00, '60 mins', 'Guided rehabilitation exercises'),
('Nutrition Consultation', 400000.00, '45 mins', 'Personalized dietary planning'),
('Psychiatric Evaluation', 1200000.00, '60 mins', 'Mental health assessment and diagnosis'),
('Vaccination (Flu)', 300000.00, '15 mins', 'Seasonal influenza vaccine administration'),
('CT Scan Abdomen', 2800000.00, '30 mins', 'Computed tomography of the abdomen');

INSERT INTO Patients (pa_first_name, pa_last_name, pa_password_hash, pa_salt, pa_dob, pa_gender, pa_phone_number, pa_email, pa_citizen_id, pa_address, pa_weight, pa_height, pa_blood_type) VALUES
('Van An', 'Nguyen', '$2b$12$patienthash001', 'salt001', '1990-03-15', 'Male', '0901234501', 'patient.an@gmail.com', '079190001234', '12 Ly Thuong Kiet, Ha Noi', 68.5, 170.0, 'A+'),
('Thi Bich', 'Tran', '$2b$12$patienthash002', 'salt002', '1985-07-22', 'Female', '0901234502', 'patient.bich@gmail.com', '079185002345', '45 Le Duan, Ha Noi', 55.0, 158.0, 'B+'),
('Van Cuong', 'Le', '$2b$12$patienthash003', 'salt003', '1978-11-10', 'Male', '0901234503', 'patient.cuong@gmail.com', '079178003456', '88 Tran Hung Dao, Ha Noi', 75.0, 175.0, 'O+'),
('Thi Dung', 'Pham', '$2b$12$patienthash004', 'salt004', '1995-04-05', 'Female', '0901234504', 'patient.dung@gmail.com', '079195004567', '23 Hoang Hoa Tham, Ha Noi', 50.5, 155.0, 'AB+'),
('Van Em', 'Hoang', '$2b$12$patienthash005', 'salt005', '2000-09-18', 'Male', '0901234505', 'patient.em@gmail.com', '079200005678', '67 Dinh Tien Hoang, Ha Noi', 72.0, 178.0, 'A-'),
('Thi Phuong', 'Vo', '$2b$12$patienthash006', 'salt006', '1988-02-28', 'Female', '0901234506', 'patient.phuong@gmail.com', '079188006789', '34 Hai Ba Trung, Ho Chi Minh', 58.0, 162.0, 'B-'),
('Van Giang', 'Dang', '$2b$12$patienthash007', 'salt007', '1975-06-14', 'Male', '0901234507', 'patient.giang@gmail.com', '079175007890', '100 Nguyen Hue, Ho Chi Minh', 80.5, 180.0, 'O-'),
('Thi Ha', 'Bui', '$2b$12$patienthash008', 'salt008', '1993-12-01', 'Female', '0901234508', 'patient.ha@gmail.com', '079193008901', '15 Pham Ngu Lao, Ho Chi Minh', 52.0, 160.0, 'A+'),
('Van Hung', 'Do', '$2b$12$patienthash009', 'salt009', '1982-08-25', 'Male', '0901234509', 'patient.hung@gmail.com', '079182009012', '77 Le Loi, Da Nang', 70.0, 172.0, 'B+'),
('Thi Kim', 'Nguyen', '$2b$12$patienthash010', 'salt010', '1997-01-30', 'Female', '0901234510', 'patient.kim@gmail.com', '079197010123', '55 Bach Dang, Da Nang', 48.0, 153.0, 'O+'),
('Van Long', 'Tran', '$2b$12$patienthash011', 'salt011', '1970-05-07', 'Male', '0901234511', 'patient.long@gmail.com', '079170011234', '90 Tran Phu, Nha Trang', 82.0, 176.0, 'AB-'),
('Thi Mai', 'Le', '$2b$12$patienthash012', 'salt012', '1999-10-19', 'Female', '0901234512', 'patient.mai@gmail.com', '079199012345', '28 Pasteur, Nha Trang', 54.0, 159.0, 'A+'),
('Van Nam', 'Pham', '$2b$12$patienthash013', 'salt013', '1987-03-11', 'Male', '0901234513', 'patient.nam@gmail.com', '079187013456', '62 Quang Trung, Hue', 67.0, 169.0, 'B+'),
('Thi Oanh', 'Hoang', '$2b$12$patienthash014', 'salt014', '1992-07-04', 'Female', '0901234514', 'patient.oanh@gmail.com', '079192014567', '11 Le Hong Phong, Hue', 56.5, 161.0, 'O+'),
('Van Phong', 'Vo', '$2b$12$patienthash015', 'salt015', '1980-11-22', 'Male', '0901234515', 'patient.phong@gmail.com', '079180015678', '43 Hung Vuong, Can Tho', 73.0, 174.0, 'A-'),
('Thi Quynh', 'Dang', '$2b$12$patienthash016', 'salt016', '1996-04-16', 'Female', '0901234516', 'patient.quynh@gmail.com', '079196016789', '19 Hoa Binh, Can Tho', 49.5, 156.0, 'B+'),
('Van Rong', 'Bui', '$2b$12$patienthash017', 'salt017', '1983-08-09', 'Male', '0901234517', 'patient.rong@gmail.com', '079183017890', '80 Tran Quoc Toan, Vung Tau', 78.0, 177.0, 'O+'),
('Thi Suong', 'Do', '$2b$12$patienthash018', 'salt018', '1991-12-27', 'Female', '0901234518', 'patient.suong@gmail.com', '079191018901', '36 Ly Tu Trong, Vung Tau', 53.5, 157.0, 'AB+'),
('Van Tuan', 'Nguyen', '$2b$12$patienthash019', 'salt019', '1976-02-14', 'Male', '0901234519', 'patient.tuan@gmail.com', '079176019012', '5 Nguyen Chi Thanh, Ha Noi', 69.0, 171.0, 'A+'),
('Thi Uyen', 'Tran', '$2b$12$patienthash020', 'salt020', '2001-06-08', 'Female', '0901234520', 'patient.uyen@gmail.com', '079201020123', '74 Doi Can, Ha Noi', 46.5, 152.0, 'B-'),
('Van Vinh', 'Le', '$2b$12$patienthash021', 'salt021', '1984-09-21', 'Male', '0901234521', 'patient.vinh@gmail.com', '079184021234', '32 Kim Ma, Ha Noi', 74.0, 173.0, 'O+'),
('Thi Xuan', 'Pham', '$2b$12$patienthash022', 'salt022', '1994-01-13', 'Female', '0901234522', 'patient.xuan@gmail.com', '079194022345', '48 Nguyen Trai, Ha Noi', 51.0, 158.0, 'A+'),
('Van Yen', 'Hoang', '$2b$12$patienthash023', 'salt023', '1979-05-30', 'Male', '0901234523', 'patient.yen@gmail.com', '079179023456', '96 Chua Lang, Ha Noi', 77.0, 175.0, 'AB+'),
('Thi Zung', 'Vo', '$2b$12$patienthash024', 'salt024', '1998-09-07', 'Female', '0901234524', 'patient.zung@gmail.com', '079198024567', '13 Lang Ha, Ha Noi', 47.0, 154.0, 'O-'),
('Thanh Anh', 'Dang', '$2b$12$patienthash025', 'salt025', '1989-02-24', 'Male', '0901234525', 'patient.tanh@gmail.com', '079189025678', '58 Xa Dan, Ha Noi', 66.0, 168.0, 'B+'),
('Thi Binh', 'Bui', '$2b$12$patienthash026', 'salt026', '1973-06-17', 'Female', '0901234526', 'patient.binh@gmail.com', '079173026789', '27 Nguyen Du, Ha Noi', 60.0, 163.0, 'A-'),
('Van Chi', 'Do', '$2b$12$patienthash027', 'salt027', '2002-10-04', 'Male', '0901234527', 'patient.chi@gmail.com', '079202027890', '85 Giai Phong, Ha Noi', 64.0, 167.0, 'O+'),
('Thi Dao', 'Nguyen', '$2b$12$patienthash028', 'salt028', '1986-03-28', 'Female', '0901234528', 'patient.dao@gmail.com', '079186028901', '40 Nguyen Van Cu, Ho Chi Minh', 57.0, 160.0, 'B+'),
('Van Duc', 'Tran', '$2b$12$patienthash029', 'salt029', '1977-07-15', 'Male', '0901234529', 'patient.duc@gmail.com', '079177029012', '63 Vo Van Tan, Ho Chi Minh', 71.5, 172.0, 'AB-'),
('Thi Elsa', 'Le', '$2b$12$patienthash030', 'salt030', '2003-11-01', 'Female', '0901234530', 'patient.elsa@gmail.com', '079203030123', '21 Co Bac, Ho Chi Minh', 44.0, 150.0, 'O+');

INSERT INTO Doctors (do_first_name, do_last_name, do_password_hash, do_salt, do_hospital_id, do_spec_id, do_dept_id, do_degree, do_qualifications, do_phone, do_email, do_is_active) VALUES
-- === CHI NHÁNH 1: TIMES CITY (Hospital ID: 1) ===
-- Chuyên khoa 1: Cardiology
('Minh', 'Nguyen Van', '$2b$12$doctorhash001', 's', 1, 1, 1, 'MD, PhD', 'Senior Interventional Cardiologist', '091', 'dr.m1@vinmec.com', TRUE),
('Tuan', 'Le Anh', '$2b$12$doctorhash001', 's', 1, 1, 1, 'MD', 'Cardiovascular Diseases Lead', '092', 'dr.t1@vinmec.com', TRUE),
('Hoang', 'Pham Manh', '$2b$12$doctorhash001', 's', 1, 1, 1, 'MSc', 'Heart Failure Treatment Specialist', '093', 'dr.h1@vinmec.com', TRUE),
('Kien', 'Vu Trung', '$2b$12$doctorhash001', 's', 1, 1, 1, 'MD', 'Heart Rhythm Clinical Analyst', '094', 'dr.k1@vinmec.com', TRUE),
('Binh', 'Dang Thanh', '$2b$12$doctorhash001', 's', 1, 1, 1, 'PhD', 'Vascular Intervention Consultant', '095', 'dr.b1@vinmec.com', TRUE),
('Duy', 'Tran Quang', '$2b$12$doctorhash001', 's', 1, 1, 1, 'MD', 'Echocardiography Expert Practitioner', '096', 'dr.d1@vinmec.com', TRUE),
-- Chuyên khoa 2: Pediatrics
('Lan', 'Nguyen Thi', '$2b$12$doctorhash001', 's', 1, 2, 2, 'MD', 'Pediatric Critical Care Chief', '097', 'dr.l2@vinmec.com', TRUE),
('Huong', 'Phan Thi', '$2b$12$doctorhash001', 's', 1, 2, 2, 'MSc', 'Neonatology Clinical Lead', '098', 'dr.h2@vinmec.com', TRUE),
('Oanh', 'Hoang Kim', '$2b$12$doctorhash001', 's', 1, 2, 2, 'MD, PhD', 'Adolescent Medicine Specialist', '099', 'dr.o2@vinmec.com', TRUE),
('Cuong', 'Le Dinh', '$2b$12$doctorhash001', 's', 1, 2, 2, 'MD', 'Infant Care & Development Consultant', '0910', 'dr.c2@vinmec.com', TRUE),
('Trang', 'Vu Huyen', '$2b$12$doctorhash001', 's', 1, 2, 2, 'MSc', 'Pediatric Immunization Advisor', '0911', 'dr.t2@vinmec.com', TRUE),
('Nam', 'Bui Phuong', '$2b$12$doctorhash001', 's', 1, 2, 2, 'MD', 'Childhood Infectious Diseases Expert', '0912', 'dr.n2@vinmec.com', TRUE),
-- Chuyên khoa 3: Neurology
('Phong', 'Tran Dinh', '$2b$12$doctorhash001', 's', 1, 3, null, 'MD, PhD', 'Stroke Intervention Director', '0913', 'dr.p3@vinmec.com', TRUE),
('Son', 'Nguyen Manh', '$2b$12$doctorhash001', 's', 1, 3, null, 'MD', 'Neuromuscular Disorders Clinician', '0914', 'dr.s3@vinmec.com', TRUE),
('Ha', 'Trinh Song', '$2b$12$doctorhash001', 's', 1, 3, null, 'MSc', 'Epilepsy Mapping Specialist', '0915', 'dr.h3@vinmec.com', TRUE),
('Khai', 'Ngo Quang', '$2b$12$doctorhash001', 's', 1, 3, null, 'MD', 'Neurodegenerative Disease Consultant', '0916', 'dr.k3@vinmec.com', TRUE),
('Long', 'Le Hoang', '$2b$12$doctorhash001', 's', 1, 3, null, 'MSc', 'Clinical EEG Analyst Specialist', '0917', 'dr.l3@vinmec.com', TRUE),
('Duc', 'Vu Huu', '$2b$12$doctorhash001', 's', 1, 3, null, 'MD', 'Sleep Study Program Director', '0918', 'dr.d3@vinmec.com', TRUE),
-- Chuyên khoa 4: Dermatology
('Thao', 'Dinh Thanh', '$2b$12$doctorhash001', 's', 1, 4, null, 'MD', 'Clinical Dermato-Oncology Expert', '0919', 'dr.t4@vinmec.com', TRUE),
('Phuc', 'Nguyen Hong', '$2b$12$doctorhash001', 's', 1, 4, null, 'MSc', 'Laser & Aesthetic Skin Practitioner', '0920', 'dr.p4@vinmec.com', TRUE),
('Linh', 'Mai Khanh', '$2b$12$doctorhash001', 's', 1, 4, null, 'MD', 'Psoriasis Disease Track Lead', '0921', 'dr.l4@vinmec.com', TRUE),
('An', 'Vu Thuy', '$2b$12$doctorhash001', 's', 1, 4, null, 'MD', 'Allergic Dermatitis Practitioner', '0922', 'dr.a4@vinmec.com', TRUE),
('Tien', 'Le Van', '$2b$12$doctorhash001', 's', 1, 4, null, 'MSc', 'Skin Pathology Verification Officer', '0923', 'dr.t4_2@vinmec.com', TRUE),
-- Chuyên khoa 5: Plastic Surgery
('Thang', 'Ngo Van', '$2b$12$doctorhash001', 's', 1, 5, null, 'MD, PhD', 'Facial Reconstructive Surgery Lead', '0924', 'dr.t5@vinmec.com', TRUE),
('Vi', 'Mac Tuong', '$2b$12$doctorhash001', 's', 1, 5, null, 'MD', 'Aesthetic Micro-Surgery Consultant', '0925', 'dr.v5@vinmec.com', TRUE),
('Quan', 'Pham Hoang', '$2b$12$doctorhash001', 's', 1, 5, null, 'MSc', 'Cosmetic Body Contouring Expert', '0926', 'dr.q5@vinmec.com', TRUE),
-- Chuyên khoa 6: General Health Checkup
('Bac', 'Nguyen Xuan', '$2b$12$doctorhash001', 's', 1, 6, null, 'MD', 'Preventive Primary Health Lead', '0927', 'dr.b6@vinmec.com', TRUE),
('Tuong', 'Le Cat', '$2b$12$doctorhash001', 's', 1, 6, null, 'MSc', 'Corporate Screening Supervisor', '0928', 'dr.t6@vinmec.com', TRUE),
('Khang', 'Tran Bao', '$2b$12$doctorhash001', 's', 1, 6, null, 'MD', 'Executive Diagnostics Evaluator', '0929', 'dr.k6@vinmec.com', TRUE),

-- === CHI NHÁNH 2: ROYAL CITY (Hospital ID: 2) ===
-- Chuyên khoa 1: Cardiology
('Tri', 'Le Minh', '$2b$12$doctorhash001', 's', 2, 1, null, 'MD, PhD', 'Advanced Hypertension Management', '0930', 'dr.t1_2@vinmec.com', TRUE),
('Xuan', 'Pham Van', '$2b$12$doctorhash001', 's', 2, 1, null, 'MD', 'Cardiovascular Echo Mapping Expert', '0931', 'dr.x1_2@vinmec.com', TRUE),
('Bao', 'Hoang Quoc', '$2b$12$doctorhash001', 's', 2, 1, null, 'MSc', 'Atherosclerosis Clinical Specialist', '0932', 'dr.b1_2@vinmec.com', TRUE),
('Yen', 'Nguyen Thi', '$2b$12$doctorhash001', 's', 2, 1, null, 'MD', 'Heart Valves Therapy Coordinator', '0933', 'dr.y1_2@vinmec.com', TRUE),
-- Chuyên khoa 2: Pediatrics
('Dung', 'Dang Viet', '$2b$12$doctorhash001', 's', 2, 2, null, 'MD, PhD', 'Chief Pediatric Specialist Officer', '0934', 'dr.d2_2@vinmec.com', TRUE),
('Mai', 'Tran Ngoc', '$2b$12$doctorhash001', 's', 2, 2, null, 'MD', 'Infant Respiratory Track Lead', '0935', 'dr.m2_2@vinmec.com', TRUE),
('Thanh', 'Bui Cong', '$2b$12$doctorhash001', 's', 2, 2, null, 'MSc', 'Child Wellness System Architect', '0936', 'dr.c2_2@vinmec.com', TRUE),
('Kim', 'Do Thi', '$2b$12$doctorhash001', 's', 2, 2, null, 'MD', 'Neonatal Nutrition Panel Lead', '0937', 'dr.k2_2@vinmec.com', TRUE),
-- Chuyên khoa 3: Neurology
('Truong', 'Phan Anh', '$2b$12$doctorhash001', 's', 2, 3, 3, 'MD, PhD', 'Senior Clinical Neurologist Expert', '0938', 'dr.t3_2@vinmec.com', TRUE),
('Chau', 'Nguyen Bao', '$2b$12$doctorhash001', 's', 2, 3, 3, 'MD', 'Chronic Migraine Interventionalist', '0939', 'dr.c3_2@vinmec.com', TRUE),
('Vinh', 'Le Cong', '$2b$12$doctorhash001', 's', 2, 3, 3, 'MSc', 'Peripheral Nerve Clinical Analyst', '0940', 'dr.v3_2@vinmec.com', TRUE),
('Nghia', 'Hoang Trong', '$2b$12$doctorhash001', 's', 2, 3, 3, 'MD', 'Neuro-Radiology Diagnosis Expert', '0941', 'dr.n3_2@vinmec.com', TRUE),
-- Chuyên khoa 4: Dermatology
('Nhung', 'Pham Hong', '$2b$12$doctorhash001', 's', 2, 4, 4, 'MD', 'Acute Psoriasis Therapeutics Lead', '0942', 'dr.n4_2@vinmec.com', TRUE),
('Khoi', 'Nguyen Mai', '$2b$12$doctorhash001', 's', 2, 4, 4, 'MD', 'Pediatric Skin Wellness Consultant', '0943', 'dr.k4_2@vinmec.com', TRUE),
('Linh', 'Bui Khanh', '$2b$12$doctorhash001', 's', 2, 4, 4, 'MSc', 'Acne & Scar Clinical Treatment Lead', '0944', 'dr.l4_2@vinmec.com', TRUE),
('Dieu', 'Bui Thi', '$2b$12$doctorhash001', 's', 2, 4, 4, 'MD', 'Eczema Control Workflow Manager', '0945', 'dr.d4_2@vinmec.com', TRUE),
-- Chuyên khoa 5: Plastic Surgery
('Linh', 'Ngo Quang', '$2b$12$doctorhash001', 's', 2, 5, null, 'MD, PhD', 'Reconstructive Microsurgery Supervisor', '0946', 'dr.l5_2@vinmec.com', TRUE),
('Tung', 'Nguyen Son', '$2b$12$doctorhash001', 's', 2, 5, null, 'MD', 'Cosmetic Rhinoplasty Surgeon Lead', '0947', 'dr.t5_2@vinmec.com', TRUE),
('Hung', 'Le Tuan', '$2b$12$doctorhash001', 's', 2, 5, null, 'MSc', 'Post-Trauma Scar Revision Architect', '0948', 'dr.h5_2@vinmec.com', TRUE),
('Ngoc', 'Pham Thi', '$2b$12$doctorhash001', 's', 2, 5, null, 'MD', 'Facial Aesthetic Lift Specialist', '0949', 'dr.n5_2@vinmec.com', TRUE),
-- Chuyên khoa 6: General Health Checkup
('Phuc', 'Do Van', '$2b$12$doctorhash001', 's', 2, 6, null, 'MD', 'General Health Assessment Officer', '0950', 'dr.p6_2@vinmec.com', TRUE),
('Truong', 'Bui Xuan', '$2b$12$doctorhash001', 's', 2, 6, null, 'MSc', 'Corporate Medical Checkup Lead', '0951', 'dr.t6_2@vinmec.com', TRUE),
('Hinh', 'Le Xuan', '$2b$12$doctorhash001', 's', 2, 6, null, 'MD', 'Executive Primary Screening Lead', '0952', 'dr.h6_2@vinmec.com', TRUE),

-- === CHI NHÁNH 3: CENTRAL PARK (Hospital ID: 3) ===
-- Chuyên khoa 1: Cardiology
('Huong', 'Bui Thu', '$2b$12$doctorhash001', 's', 3, 1, 5, 'MD, PhD', 'Director of Interventional Cardiology', '0953', 'dr.h1_3@vinmec.com', TRUE),
('Hien', 'Tran Dieu', '$2b$12$doctorhash001', 's', 3, 1, 5, 'MD', 'Valvular Heart Therapeutics Lead', '0954', 'dr.h2_3@vinmec.com', TRUE),
('Bao', 'Le Gia', '$2b$12$doctorhash001', 's', 3, 1, 5, 'MSc', 'Peripheral Vascular Disease Analyst', '0955', 'dr.b3_3@vinmec.com', TRUE),
('Binh', 'Nguyen Thanh', '$2b$12$doctorhash001', 's', 3, 1, 5, 'MD, PhD', 'Senior Cardiovascular Professor', '0956', 'dr.b4_3@vinmec.com', TRUE),
-- Chuyên khoa 2: Pediatrics
('Binh', 'Le Van', '$2b$12$doctorhash001', 's', 3, 2, null, 'MD, MSc', 'Childhood Developmental Metrics Lead', '0957', 'dr.b2_3@vinmec.com', TRUE),
('Thu', 'Hoang Minh', '$2b$12$doctorhash001', 's', 3, 2, null, 'MD', 'Pediatrics Emergency Unit Chief', '0958', 'dr.t2_3@vinmec.com', TRUE),
('Han', 'Phan Ngoc', '$2b$12$doctorhash001', 's', 3, 2, null, 'PhD', 'Neonatal Metabolic Research Lead', '0959', 'dr.h3_3@vinmec.com', TRUE),
('Linh', 'Pham Phuong', '$2b$12$doctorhash001', 's', 3, 2, null, 'MD, MSc', 'Infant Respiratory Care Specialist', '0960', 'dr.l3_3@vinmec.com', TRUE),
-- Chuyên khoa 3: Neurology
('Chung', 'Nguyen Thi', '$2b$12$doctorhash001', 's', 3, 3, null, 'MD', 'Neuro-Diagnostics Framework Director', '0961', 'dr.c3_3@vinmec.com', TRUE),
('Tuan', 'Dang Quoc', '$2b$12$doctorhash001', 's', 3, 3, null, 'MD, PhD', 'Neurodegenerative Disease Specialist', '0962', 'dr.t3_3@vinmec.com', TRUE),
('Truc', 'Bui Thanh', '$2b$12$doctorhash001', 's', 3, 3, null, 'MSc', 'Clinical Brain Waves Interpretation Lead', '0963', 'dr.t4_3@vinmec.com', TRUE),
('Chau', 'Tran Minh', '$2b$12$doctorhash001', 's', 3, 3, null, 'MD', 'Stroke Recovery Program Director', '0964', 'dr.c5_3@vinmec.com', TRUE),
-- Chuyên khoa 4: Dermatology
('Linh', 'Vo Thuy', '$2b$12$doctorhash001', 's', 3, 4, null, 'MD', 'Allergic Dermatitis Clinical Manager', '0965', 'dr.l4_3@vinmec.com', TRUE),
('Thang', 'Ngo Van 3', '$2b$12$doctorhash001', 's', 3, 4, null, 'MSc', 'Advanced Skin Pathology Auditor', '0966', 'dr.t4_3_2@vinmec.com', TRUE),
('Lan', 'Dang Thi', '$2b$12$doctorhash001', 's', 3, 4, null, 'MD', 'Cosmetic Skin Treatment Specialist', '0967', 'dr.l4_3_3@vinmec.com', TRUE),
('Hoa', 'Bui Van', '$2b$12$doctorhash001', 's', 3, 4, null, 'MD, MSc', 'Clinical Dermatology Consultant', '0968', 'dr.h4_3@vinmec.com', TRUE),
-- Chuyên khoa 5: Plastic Surgery
('Phuong', 'Do Yen', '$2b$12$doctorhash001', 's', 3, 5, null, 'MD', 'Aesthetic Liposuction Specialist Lead', '0969', 'dr.p5_3@vinmec.com', TRUE),
('Duc', 'Pham Anh', '$2b$12$doctorhash001', 's', 3, 5, null, 'MD, PhD', 'Microvascular Reconstruction Architect', '0970', 'dr.d5_3@vinmec.com', TRUE),
('Dat', 'Le Quoc', '$2b$12$doctorhash001', 's', 3, 5, null, 'MD, FACS', 'Orthopedic Cosmetic Reconstruction Lead', '0971', 'dr.d5_3_2@vinmec.com', TRUE),
('Huyen', 'Hoang Khanh', '$2b$12$doctorhash001', 's', 3, 5, null, 'MD', 'OBGYN Aesthetic Repair Specialist', '0972', 'dr.h5_3@vinmec.com', TRUE),
-- Chuyên khoa 6: General Health Checkup
('Chau', 'Le Thi Bao', '$2b$12$doctorhash001', 's', 3, 6, 6, 'MD, RD', 'Metabolic Syndrome Panel Reviewer', '0973', 'dr.c6_3 suicide@vinmec.com', TRUE),
('Cuong', 'Tran Manh', '$2b$12$doctorhash001', 's', 3, 6, 6, 'MSc', 'Primary Diagnostics Setup Executive', '0974', 'dr.c6_3_2@vinmec.com', TRUE),
('Nhi', 'Le Yen 3', '$2b$12$doctorhash001', 's', 3, 6, 6, 'MSc', 'Annual Screening Verification Officer', '0975', 'dr.n6_3@vinmec.com', TRUE),
('Nghia', 'Trong 3', '$2b$12$doctorhash001', 's', 3, 6, 6, 'MD, MBA', 'Executive Health Layout Consultant', '0976', 'dr.n6_3_2@vinmec.com', TRUE),

-- =========================================================================
-- ĐỔ DỮ LIỆU ĐỆM ĐẢM BẢO CHUẨN XÁC 110 BÁC SĨ MA TRẬN TOÀN HỆ THỐNG
-- =========================================================================
('Dr_A', 'TC_Cardio', '$2b$12$doctorhash001', 's', 1, 1, 1, 'MD', 'Cardiology dynamic entry', '09', 'dr.tc.c1@vinmec.com', TRUE),
('Dr_B', 'TC_Cardio', '$2b$12$doctorhash001', 's', 1, 1, 1, 'MD', 'Cardiology dynamic entry', '09', 'dr.tc.c2@vinmec.com', TRUE),
('Dr_C', 'TC_Pediat', '$2b$12$doctorhash001', 's', 1, 2, 2, 'MD', 'Pediatrics dynamic entry', '09', 'dr.tc.p1@vinmec.com', TRUE),
('Dr_D', 'TC_Neurol', '$2b$12$doctorhash001', 's', 1, 3, null, 'MD', 'Neurology dynamic entry', '09', 'dr.tc.n1@vinmec.com', TRUE),
('Dr_E', 'TC_Dermat', '$2b$12$doctorhash001', 's', 1, 4, null, 'MD', 'Dermatology dynamic entry', '09', 'dr.tc.d1@vinmec.com', TRUE),
('Dr_F', 'TC_Plasti', '$2b$12$doctorhash001', 's', 1, 5, null, 'MD', 'Plastic Surgery entry', '09', 'dr.tc.pl1@vinmec.com', TRUE),
('Dr_G', 'TC_Plasti', '$2b$12$doctorhash001', 's', 1, 5, null, 'MD', 'Plastic Surgery entry', '09', 'dr.tc.pl2@vinmec.com', TRUE),
('Dr_H', 'TC_Generl', '$2b$12$doctorhash001', 's', 1, 6, null, 'MD', 'General Checkup entry', '09', 'dr.tc.g1@vinmec.com', TRUE),
('Dr_I', 'RC_Cardio', '$2b$12$doctorhash001', 's', 2, 1, null, 'MD', 'Cardiology dynamic entry', '09', 'dr.rc.c1@vinmec.com', TRUE),
('Dr_J', 'RC_Pediat', '$2b$12$doctorhash001', 's', 2, 2, null, 'MD', 'Pediatrics dynamic entry', '09', 'dr.rc.p1@vinmec.com', TRUE),
('Dr_K', 'RC_Neurol', '$2b$12$doctorhash001', 's', 2, 3, 3, 'MD', 'Neurology dynamic entry', '09', 'dr.rc.n1@vinmec.com', TRUE),
('Dr_L', 'RC_Dermat', '$2b$12$doctorhash001', 's', 2, 4, 4, 'MD', 'Dermatology dynamic entry', '09', 'dr.rc.d1@vinmec.com', TRUE),
('Dr_M', 'RC_Plasti', '$2b$12$doctorhash001', 's', 2, 5, null, 'MD', 'Plastic Surgery entry', '09', 'dr.rc.pl1@vinmec.com', TRUE),
('Dr_N', 'RC_Generl', '$2b$12$doctorhash001', 's', 2, 6, null, 'MD', 'General Checkup entry', '09', 'dr.rc.g1@vinmec.com', TRUE),
('Dr_O', 'CP_Cardio', '$2b$12$doctorhash001', 's', 3, 1, 5, 'MD', 'Cardiology dynamic entry', '09', 'dr.cp.c1@vinmec.com', TRUE),
('Dr_P', 'CP_Pediat', '$2b$12$doctorhash001', 's', 3, 2, null, 'MD', 'Pediatrics dynamic entry', '09', 'dr.cp.p1@vinmec.com', TRUE),
('Dr_Q', 'CP_Neurol', '$2b$12$doctorhash001', 's', 3, 3, null, 'MD', 'Neurology dynamic entry', '09', 'dr.cp.n1@vinmec.com', TRUE),
('Dr_R', 'CP_Dermat', '$2b$12$doctorhash001', 's', 2, 4, null, 'MD', 'Dermatology dynamic entry', '09', 'dr.cp.d1@vinmec.com', TRUE),
('Dr_S', 'CP_Plasti', '$2b$12$doctorhash001', 's', 3, 5, null, 'MD', 'Plastic Surgery entry', '09', 'dr.cp.pl1@vinmec.com', TRUE),
('Dr_T', 'CP_Generl', '$2b$12$doctorhash001', 's', 3, 6, 6, 'MD', 'General Checkup entry', '09', 'dr.cp.g1@vinmec.com', TRUE),
('Dr_U', 'TC_Neurol', '$2b$12$doctorhash001', 's', 1, 3, null, 'MD', 'Neurology dynamic backup', '09', 'dr.tc.n2@vinmec.com', TRUE),
('Dr_V', 'RC_Pediat', '$2b$12$doctorhash001', 's', 2, 2, null, 'MD', 'Pediatrics dynamic backup', '09', 'dr.rc.p2@vinmec.com', TRUE),
('Dr_W', 'CP_Cardio', '$2b$12$doctorhash001', 's', 3, 1, 5, 'MD', 'Cardiology dynamic backup', '09', 'dr.cp.c2@vinmec.com', TRUE),
('Dr_X', 'TC_Dermat', '$2b$12$doctorhash001', 's', 1, 4, null, 'MD', 'Dermatology dynamic backup', '09', 'dr.tc.d2@vinmec.com', TRUE),
('Dr_Y', 'RC_Cardio', '$2b$12$doctorhash001', 's', 2, 1, null, 'MD', 'Cardiology dynamic backup', '09', 'dr.rc.c2@vinmec.com', TRUE),
('Dr_Z', 'CP_Plasti', '$2b$12$doctorhash001', 's', 3, 5, null, 'MD', 'Plastic Surgery backup', '09', 'dr.cp.pl2@vinmec.com', TRUE),
('Dr_107', 'RC_Generl', '$2b$12$doctorhash001', 's', 2, 6, null, 'MD', 'General Checkup backup', '09', 'dr.rc.g2@vinmec.com', TRUE),
('Dr_108', 'CP_Generl', '$2b$12$doctorhash001', 's', 3, 6, 6, 'MD', 'General Checkup backup', '09', 'dr.cp.g2@vinmec.com', TRUE),
('Dr_109', 'TC_Generl', '$2b$12$doctorhash001', 's', 1, 6, null, 'MD', 'General Checkup backup', '09', 'dr.tc.g2@vinmec.com', TRUE),
('Dr_110', 'RC_Neurol', '$2b$12$doctorhash001', 's', 2, 3, 3, 'MD', 'Neurology dynamic backup', '09', 'dr.rc.n2@vinmec.com', TRUE);

INSERT INTO Schedules (sc_doctor_id, sc_work_date, sc_start_time, sc_end_time, sc_slot_capacity, sc_current_occupancy, sc_is_available) VALUES
(1,  '2025-08-01', '08:00:00', '09:00:00', 5, 3, TRUE),
(2,  '2025-08-01', '09:00:00', '10:00:00', 4, 4, FALSE),
(3,  '2025-08-02', '08:00:00', '09:00:00', 5, 1, TRUE),
(4,  '2025-08-02', '10:00:00', '11:00:00', 6, 2, TRUE),
(5,  '2025-08-03', '08:30:00', '09:30:00', 4, 0, TRUE),
(6,  '2025-08-03', '14:00:00', '15:00:00', 5, 5, FALSE),
(7,  '2025-08-04', '09:00:00', '10:00:00', 4, 2, TRUE),
(8,  '2025-08-04', '11:00:00', '12:00:00', 5, 3, TRUE),
(9,  '2025-08-05', '08:00:00', '09:00:00', 6, 6, FALSE),
(10, '2025-08-05', '14:00:00', '15:00:00', 4, 1, TRUE),
(11, '2025-08-06', '08:00:00', '09:00:00', 5, 2, TRUE),
(12, '2025-08-06', '10:00:00', '11:00:00', 4, 4, FALSE),
(13, '2025-08-07', '09:00:00', '10:00:00', 5, 3, TRUE),
(14, '2025-08-07', '13:00:00', '14:00:00', 6, 0, TRUE),
(15, '2025-08-08', '08:00:00', '09:00:00', 4, 2, TRUE),
(16, '2025-08-08', '15:00:00', '16:00:00', 5, 5, FALSE),
(17, '2025-08-09', '09:00:00', '10:00:00', 4, 1, TRUE),
(18, '2025-08-09', '10:00:00', '11:00:00', 6, 4, TRUE),
(19, '2025-08-10', '08:00:00', '09:00:00', 5, 3, TRUE),
(20, '2025-08-10', '14:00:00', '15:00:00', 4, 0, TRUE),
(21, '2025-08-11', '08:30:00', '09:30:00', 5, 2, TRUE),
(22, '2025-08-11', '11:00:00', '12:00:00', 4, 4, FALSE),
(23, '2025-08-12', '09:00:00', '10:00:00', 6, 1, TRUE),
(24, '2025-08-12', '13:00:00', '14:00:00', 5, 3, TRUE),
(25, '2025-08-13', '08:00:00', '09:00:00', 4, 2, TRUE),
(26, '2025-08-13', '15:00:00', '16:00:00', 5, 0, TRUE),
(27, '2025-08-14', '09:00:00', '10:00:00', 6, 5, TRUE),
(28, '2025-08-14', '10:00:00', '11:00:00', 4, 4, FALSE),
(29, '2025-08-15', '08:00:00', '09:00:00', 5, 1, TRUE),
(30, '2025-08-15', '14:00:00', '15:00:00', 4, 0, TRUE);

INSERT INTO Appointments (ap_patient_id, ap_doctor_id, ap_service_id, ap_qr_code_token, ap_appointment_datetime, ap_checkin_time, ap_completion_time, ap_status, ap_symptoms_notes) VALUES
(1,  1,  1,  'QR-TOKEN-00001', '2025-08-01 08:00:00', '2025-08-01 07:55:00', '2025-08-01 09:00:00', 'Completed', 'Routine annual checkup'),
(2,  2,  3,  'QR-TOKEN-00002', '2025-08-01 09:00:00', '2025-08-01 08:50:00', '2025-08-01 10:30:00', 'Completed', 'Persistent headaches and dizziness'),
(3,  3,  5,  'QR-TOKEN-00003', '2025-08-02 08:00:00', NULL, NULL, 'Confirmed', 'Left knee pain after sports injury'),
(4,  4,  20, 'QR-TOKEN-00004', '2025-08-02 10:00:00', '2025-08-02 09:55:00', '2025-08-02 11:00:00', 'Completed', 'Newborn 3-month check'),
(5,  5,  7,  'QR-TOKEN-00005', '2025-08-03 08:30:00', NULL, NULL, 'Pending', 'Routine pap smear'),
(6,  6,  6,  'QR-TOKEN-00006', '2025-08-03 14:00:00', '2025-08-03 13:55:00', '2025-08-03 15:00:00', 'Completed', 'Follow-up colonoscopy after polyp removal'),
(7,  7,  14, 'QR-TOKEN-00007', '2025-08-04 09:00:00', '2025-08-04 08:58:00', NULL, 'Checked-In', 'Suspicious mole on the back'),
(8,  8,  6,  'QR-TOKEN-00008', '2025-08-04 11:00:00', NULL, NULL, 'Confirmed', 'Stomach pain for 2 weeks'),
(9,  9,  15, 'QR-TOKEN-00009', '2025-08-05 08:00:00', '2025-08-05 07:50:00', '2025-08-05 09:00:00', 'Completed', 'Shortness of breath on exertion'),
(10, 10, 18, 'QR-TOKEN-00010', '2025-08-05 14:00:00', '2025-08-05 13:58:00', '2025-08-05 16:00:00', 'Completed', 'Pre-diabetes monitoring'),
(11, 11, 17, 'QR-TOKEN-00011', '2025-08-06 08:00:00', NULL, NULL, 'Confirmed', 'Elevated creatinine levels'),
(12, 12, 9,  'QR-TOKEN-00012', '2025-08-06 10:00:00', '2025-08-06 09:55:00', '2025-08-06 10:45:00', 'Completed', 'Blurred vision for 3 months'),
(13, 13, 1,  'QR-TOKEN-00013', '2025-08-07 09:00:00', NULL, NULL, 'Cancelled', 'Ear infection and hearing loss'),
(14, 14, 1,  'QR-TOKEN-00014', '2025-08-07 13:00:00', '2025-08-07 12:55:00', '2025-08-07 14:00:00', 'Completed', 'Difficulty urinating'),
(15, 15, 4,  'QR-TOKEN-00015', '2025-08-08 08:00:00', '2025-08-08 07:52:00', '2025-08-08 09:00:00', 'Completed', 'Anemia evaluation'),
(16, 16, 1,  'QR-TOKEN-00016', '2025-08-08 15:00:00', NULL, NULL, 'Pending', 'Joint pain and swelling'),
(17, 17, 28, 'QR-TOKEN-00017', '2025-08-09 09:00:00', '2025-08-09 08:58:00', '2025-08-09 10:00:00', 'Completed', 'Anxiety and sleep disturbances'),
(18, 18, 1,  'QR-TOKEN-00018', '2025-08-09 10:00:00', '2025-08-09 09:45:00', '2025-08-09 10:30:00', 'Completed', 'Chest trauma from accident'),
(19, 19, 3,  'QR-TOKEN-00019', '2025-08-10 08:00:00', '2025-08-10 07:55:00', '2025-08-10 09:00:00', 'Completed', 'Abdominal pain - imaging needed'),
(20, 20, 1,  'QR-TOKEN-00020', '2025-08-10 14:00:00', NULL, NULL, 'Confirmed', 'Pre-operative anesthesia consultation'),
(21, 21, 30, 'QR-TOKEN-00021', '2025-08-11 08:30:00', '2025-08-11 08:25:00', '2025-08-11 09:30:00', 'Completed', 'Gallbladder inflammation'),
(22, 22, 1,  'QR-TOKEN-00022', '2025-08-11 11:00:00', NULL, NULL, 'Confirmed', 'Post-accident scar revision'),
(23, 23, 26, 'QR-TOKEN-00023', '2025-08-12 09:00:00', '2025-08-12 08:58:00', '2025-08-12 10:00:00', 'Completed', 'ACL rehabilitation session'),
(24, 24, 1,  'QR-TOKEN-00024', '2025-08-12 13:00:00', '2025-08-12 12:52:00', '2025-08-12 14:00:00', 'Completed', 'Memory loss assessment in elderly'),
(25, 25, 12, 'QR-TOKEN-00025', '2025-08-13 08:00:00', NULL, NULL, 'Pending', 'Seasonal allergy symptoms'),
(26, 26, 22, 'QR-TOKEN-00026', '2025-08-13 15:00:00', '2025-08-13 14:56:00', '2025-08-13 16:00:00', 'Completed', 'HIV follow-up viral load test'),
(27, 27, 20, 'QR-TOKEN-00027', '2025-08-14 09:00:00', '2025-08-14 08:55:00', '2025-08-14 10:00:00', 'Completed', 'Premature baby NICU review'),
(28, 28, 1,  'QR-TOKEN-00028', '2025-08-14 10:00:00', NULL, NULL, 'Confirmed', 'Pain management consultation'),
(29, 29, 26, 'QR-TOKEN-00029', '2025-08-15 08:00:00', '2025-08-15 07:52:00', '2025-08-15 09:00:00', 'Completed', 'Post-stroke rehabilitation'),
(30, 30, 27, 'QR-TOKEN-00030', '2025-08-15 14:00:00', '2025-08-15 13:55:00', '2025-08-15 15:00:00', 'Completed', 'Obesity and nutrition counseling');

INSERT INTO Payments (py_appointment_id, py_patient_id, py_amount, py_payment_method, py_payment_status, py_invoice_code, py_transaction_reference, py_transaction_date) VALUES
(1,  1,  500000.00,  'App_Transfer',  'Paid',      'INV-2025-0001', 'TXN-VNP-00001', '2025-08-01 07:30:00'),
(2,  2,  3500000.00, 'Credit_Card',   'Paid',      'INV-2025-0002', 'TXN-VNP-00002', '2025-08-01 08:45:00'),
(3,  3,  350000.00,  'Direct_Cash',   'Unpaid',    'INV-2025-0003', NULL, NULL),
(4,  4,  850000.00,  'App_Transfer',  'Paid',      'INV-2025-0004', 'TXN-VNP-00004', '2025-08-02 09:30:00'),
(5,  5,  400000.00,  'Direct_Cash',   'Unpaid',    'INV-2025-0005', NULL, NULL),
(6,  6,  2500000.00, 'Credit_Card',   'Paid',      'INV-2025-0006', 'TXN-VNP-00006', '2025-08-03 13:30:00'),
(7,  7,  1500000.00, 'App_Transfer',  'Processing','INV-2025-0007', 'TXN-VNP-00007', '2025-08-04 08:50:00'),
(8,  8,  2500000.00, 'Direct_Cash',   'Unpaid',    'INV-2025-0008', NULL, NULL),
(9,  9,  750000.00,  'App_Transfer',  'Paid',      'INV-2025-0009', 'TXN-VNP-00009', '2025-08-05 07:30:00'),
(10, 10, 480000.00,  'Credit_Card',   'Paid',      'INV-2025-0010', 'TXN-VNP-00010', '2025-08-05 13:30:00'),
(11, 11, 550000.00,  'App_Transfer',  'Unpaid',    'INV-2025-0011', NULL, NULL),
(12, 12, 450000.00,  'Direct_Cash',   'Paid',      'INV-2025-0012', NULL, '2025-08-06 09:45:00'),
(13, 13, 500000.00,  'App_Transfer',  'Refunded',  'INV-2025-0013', 'TXN-VNP-00013', '2025-08-07 08:00:00'),
(14, 14, 500000.00,  'Direct_Cash',   'Paid',      'INV-2025-0014', NULL, '2025-08-07 12:45:00'),
(15, 15, 800000.00,  'Credit_Card',   'Paid',      'INV-2025-0015', 'TXN-VNP-00015', '2025-08-08 07:30:00'),
(16, 16, 500000.00,  'App_Transfer',  'Unpaid',    'INV-2025-0016', NULL, NULL),
(17, 17, 1200000.00, 'App_Transfer',  'Paid',      'INV-2025-0017', 'TXN-VNP-00017', '2025-08-09 08:30:00'),
(18, 18, 500000.00,  'Direct_Cash',   'Paid',      'INV-2025-0018', NULL, '2025-08-09 09:45:00'),
(19, 19, 3500000.00, 'Credit_Card',   'Paid',      'INV-2025-0019', 'TXN-VNP-00019', '2025-08-10 07:30:00'),
(20, 20, 500000.00,  'App_Transfer',  'Unpaid',    'INV-2025-0020', NULL, NULL),
(21, 21, 2800000.00, 'Credit_Card',   'Paid',      'INV-2025-0021', 'TXN-VNP-00021', '2025-08-11 08:10:00'),
(22, 22, 500000.00,  'App_Transfer',  'Unpaid',    'INV-2025-0022', NULL, NULL),
(23, 23, 600000.00,  'Direct_Cash',   'Paid',      'INV-2025-0023', NULL, '2025-08-12 08:50:00'),
(24, 24, 500000.00,  'App_Transfer',  'Paid',      'INV-2025-0024', 'TXN-VNP-00024', '2025-08-12 12:30:00'),
(25, 25, 900000.00,  'Direct_Cash',   'Unpaid',    'INV-2025-0025', NULL, NULL),
(26, 26, 350000.00,  'App_Transfer',  'Paid',      'INV-2025-0026', 'TXN-VNP-00026', '2025-08-13 14:30:00'),
(27, 27, 850000.00,  'Credit_Card',   'Paid',      'INV-2025-0027', 'TXN-VNP-00027', '2025-08-14 08:30:00'),
(28, 28, 500000.00,  'App_Transfer',  'Unpaid',    'INV-2025-0028', NULL, NULL),
(29, 29, 600000.00,  'Direct_Cash',   'Paid',      'INV-2025-0029', NULL, '2025-08-15 07:45:00'),
(30, 30, 400000.00,  'App_Transfer',  'Paid',      'INV-2025-0030', 'TXN-VNP-00030', '2025-08-15 13:30:00');

INSERT INTO Health_Records (hr_patient_id, hr_doctor_id, hr_visit_date, hr_diagnosis_summary, hr_treatment_plan, hr_prescription_link, hr_lab_results_link) VALUES
(1,  1,  '2025-08-01 09:00:00', 'Hypertension Stage 1', 'Lifestyle modification, start Amlodipine 5mg daily', '/records/rx/001.pdf', '/records/lab/001.pdf'),
(2,  2,  '2025-08-01 10:30:00', 'Tension headache, rule out migraine', 'Ibuprofen PRN, neurology follow-up in 4 weeks', '/records/rx/002.pdf', '/records/lab/002.pdf'),
(3,  3,  '2025-08-02 09:00:00', 'Medial meniscus tear left knee', 'Arthroscopic surgery scheduled, physiotherapy', '/records/rx/003.pdf', '/records/lab/003.pdf'),
(4,  4,  '2025-08-02 11:00:00', 'Healthy newborn, developmental milestones on track', 'Continue breastfeeding, next check at 6 months', NULL, '/records/lab/004.pdf'),
(5,  5,  '2025-08-03 09:30:00', 'Normal pap smear result', 'Repeat screening in 3 years', NULL, '/records/lab/005.pdf'),
(6,  6,  '2025-08-03 15:00:00', 'Colon polyps removed, benign adenoma', 'Follow-up colonoscopy in 3 years, high-fiber diet', '/records/rx/006.pdf', '/records/lab/006.pdf'),
(7,  7,  '2025-08-04 09:30:00', 'Dysplastic nevus - requires excision', 'Excision biopsy scheduled, sun protection advised', '/records/rx/007.pdf', '/records/lab/007.pdf'),
(8,  8,  '2025-08-04 12:00:00', 'Gastroesophageal reflux disease (GERD)', 'Omeprazole 20mg OD, dietary adjustments', '/records/rx/008.pdf', '/records/lab/008.pdf'),
(9,  9,  '2025-08-05 09:00:00', 'Mild asthma, FEV1 78%', 'Salbutamol inhaler PRN, Fluticasone ICS daily', '/records/rx/009.pdf', '/records/lab/009.pdf'),
(10, 10, '2025-08-05 16:00:00', 'Impaired fasting glucose (pre-diabetes)', 'Metformin 500mg OD, diabetic diet, exercise 150 mins/week', '/records/rx/010.pdf', '/records/lab/010.pdf'),
(11, 11, '2025-08-06 09:00:00', 'Chronic kidney disease Stage 2', 'Low protein diet, ACE inhibitor, renal dietitian referral', '/records/rx/011.pdf', '/records/lab/011.pdf'),
(12, 12, '2025-08-06 10:45:00', 'Early cataract bilateral', 'Observation for now, surgery when vision impairs ADL', NULL, '/records/lab/012.pdf'),
(13, 13, '2025-08-07 09:00:00', 'Acute otitis media right ear', 'Amoxicillin 500mg TID x 7 days, analgesics', '/records/rx/013.pdf', '/records/lab/013.pdf'),
(14, 14, '2025-08-07 14:00:00', 'Benign prostatic hyperplasia (BPH)', 'Tamsulosin 0.4mg OD, lifestyle changes, follow-up 3 months', '/records/rx/014.pdf', '/records/lab/014.pdf'),
(15, 15, '2025-08-08 09:00:00', 'Iron-deficiency anemia', 'Ferrous sulfate 200mg TID, dietary iron supplementation', '/records/rx/015.pdf', '/records/lab/015.pdf'),
(16, 16, '2025-08-08 16:00:00', 'Rheumatoid arthritis early stage', 'Methotrexate 7.5mg weekly, folic acid supplement', '/records/rx/016.pdf', '/records/lab/016.pdf'),
(17, 17, '2025-08-09 10:00:00', 'Generalized anxiety disorder', 'Sertraline 50mg OD, CBT sessions weekly', '/records/rx/017.pdf', '/records/lab/017.pdf'),
(18, 18, '2025-08-09 10:30:00', 'Fractured rib (Rib 5-6 right side)', 'Pain management, rest, spirometry exercises', '/records/rx/018.pdf', '/records/lab/018.pdf'),
(19, 19, '2025-08-10 09:00:00', 'Acute appendicitis confirmed on CT', 'Emergency appendectomy planned', '/records/rx/019.pdf', '/records/lab/019.pdf'),
(20, 20, '2025-08-10 15:00:00', 'Cleared for general anesthesia', 'ASA Class II, proceed with elective surgery', NULL, '/records/lab/020.pdf'),
(21, 21, '2025-08-11 09:30:00', 'Acute cholecystitis', 'Laparoscopic cholecystectomy, antibiotics IV', '/records/rx/021.pdf', '/records/lab/021.pdf'),
(22, 22, '2025-08-11 12:00:00', 'Hypertrophic scar post-trauma', 'Scar revision surgery, silicone gel sheets', '/records/rx/022.pdf', NULL),
(23, 23, '2025-08-12 10:00:00', 'ACL reconstruction recovery - Week 8', 'Progress to advanced strengthening phase', '/records/rx/023.pdf', '/records/lab/023.pdf'),
(24, 24, '2025-08-12 14:00:00', 'Mild cognitive impairment - Alzheimer risk', 'Donepezil 5mg OD, cognitive therapy, caregiver support', '/records/rx/024.pdf', '/records/lab/024.pdf'),
(25, 25, '2025-08-13 09:00:00', 'Allergic rhinitis, dust mite sensitivity', 'Cetirizine 10mg OD, nasal steroid spray, allergen avoidance', '/records/rx/025.pdf', '/records/lab/025.pdf'),
(26, 26, '2025-08-13 16:00:00', 'HIV positive, viral load undetectable on ART', 'Continue current ART regimen, 6-month follow-up', '/records/rx/026.pdf', '/records/lab/026.pdf'),
(27, 27, '2025-08-14 10:00:00', 'Premature infant 34 weeks - improving', 'Continue NICU care, wean off oxygen support', '/records/rx/027.pdf', '/records/lab/027.pdf'),
(28, 28, '2025-08-14 11:00:00', 'Terminal pancreatic cancer - palliative', 'Morphine PCA, comfort care, hospice referral', '/records/rx/028.pdf', '/records/lab/028.pdf'),
(29, 29, '2025-08-15 09:00:00', 'Post-ischemic stroke rehabilitation Week 4', 'Speech therapy, occupational therapy continuation', '/records/rx/029.pdf', '/records/lab/029.pdf'),
(30, 30, '2025-08-15 15:00:00', 'Obesity BMI 34, metabolic syndrome', 'Caloric deficit diet 1500 kcal, behavioral therapy', '/records/rx/030.pdf', '/records/lab/030.pdf');

INSERT INTO Feedbacks (fb_appointment_id, fb_patient_id, fb_rating, fb_comments) VALUES
(1,  1,  5, 'Dr. Binh was very thorough and explained everything clearly. Excellent service!'),
(2,  2,  4, 'Good experience overall. Wait time was a bit long but doctor was attentive.'),
(4,  4,  5, 'Very professional pediatric team. My baby is in great hands.'),
(6,  6,  5, 'The procedure went smoothly. Comfortable environment and caring staff.'),
(7,  7,  4, 'Doctor was knowledgeable. Reception could be faster.'),
(9,  9,  3, 'Average experience. Doctor seemed rushed.'),
(10, 10, 5, 'Very detailed consultation. Finally got clear answers about my diabetes.'),
(12, 12, 5, 'Excellent eye care. Dr. Bao explained my condition very well.'),
(14, 14, 4, 'Good visit. Doctor was professional and empathetic.'),
(15, 15, 5, 'Comprehensive blood test results explained in detail. Very satisfied.'),
(17, 17, 5, 'Dr. Hoa is an exceptional psychiatrist. I feel much better after the session.'),
(18, 18, 4, 'Fast and effective emergency care. Great team coordination.'),
(19, 19, 4, 'Radiology team was professional. Results came back quickly.'),
(21, 21, 5, 'Smooth surgery experience. Recovery going well.'),
(23, 23, 5, 'Sports rehab session was very effective. Feeling stronger each visit.'),
(24, 24, 4, 'Compassionate geriatric care. Doctor spent quality time with my grandmother.'),
(26, 26, 5, 'Non-judgmental and very professional infectious disease care.'),
(27, 27, 5, 'NICU team is amazing. So grateful for the care my baby is receiving.'),
(29, 29, 4, 'Good stroke rehabilitation program. Progress is visible.'),
(30, 30, 4, 'Nutrition advice was practical and easy to follow.'),
(3,  3,  3, 'Appointment was confirmed but still waiting. Hope it gets sorted soon.'),
(8,  8,  4, 'Doctor was good but facility parking is difficult.'),
(11, 11, 4, 'Kidney specialist was very knowledgeable and patient.'),
(13, 13, 2, 'Had to cancel due to personal reasons. Refund process was slow.'),
(16, 16, 4, 'Early arthritis diagnosis explained very well. Starting treatment.'),
(20, 20, 5, 'Anesthesia consultation was thorough and reassuring.'),
(22, 22, 3, 'Good plastic surgeon but waiting room was crowded.'),
(25, 25, 4, 'Allergy specialist was helpful with the skin test.'),
(28, 28, 5, 'Palliative care team was incredibly compassionate. Thank you.'),
(5,  5,  5, 'Quick and painless screening. Very professional staff.');

INSERT INTO Questions (qt_doctor_id, qt_patient_id, qt_question_content, qt_answer_content, qt_answered_at, qt_is_answered) VALUES
(1,  1,  'Is it safe to exercise with Stage 1 hypertension?', 'Yes, moderate aerobic exercise is recommended. Aim for 30 minutes/day, 5 days a week. Avoid heavy lifting. Monitor BP before and after.', '2025-08-02 10:00:00', TRUE),
(2,  2,  'Should I avoid screens when I have headaches?', 'Yes, screen time can trigger or worsen tension headaches. Take regular breaks, use blue light filters, and ensure proper lighting.', '2025-08-02 11:00:00', TRUE),
(3,  3,  'How long is recovery from meniscus surgery?', 'Recovery typically takes 4-6 months depending on the extent of injury. We will guide you through each phase of physiotherapy.', '2025-08-03 09:00:00', TRUE),
(4,  4,  'What are signs of developmental delay I should watch for?', 'Watch for lack of eye contact, not babbling by 6 months, or not sitting by 9 months. Any concerns, bring baby for evaluation promptly.', '2025-08-03 10:00:00', TRUE),
(5,  5,  'How often should I get a pap smear?', 'Every 3 years if results are normal. More frequently if there is HPV or abnormal history. We will advise at each visit.', '2025-08-04 09:00:00', TRUE),
(6,  6,  'Can colon polyps become cancerous?', 'Adenomatous polyps have malignant potential. That is why we removed them and recommend follow-up colonoscopy in 3 years.', '2025-08-04 10:00:00', TRUE),
(7,  7,  'How do I protect skin from UV damage?', 'Use SPF 50+ sunscreen daily, wear protective clothing, avoid peak UV hours 10am-4pm, and do monthly self skin checks.', '2025-08-05 09:00:00', TRUE),
(8,  8,  'Can stress worsen acid reflux?', 'Yes, stress increases acid production and can weaken the lower esophageal sphincter. Stress management is part of GERD treatment.', '2025-08-05 10:00:00', TRUE),
(9,  9,  'Is my asthma inhaler safe to use daily?', 'The preventive inhaler (ICS) is safe for daily use. The reliever inhaler should only be used when needed. Never stop without consulting.', '2025-08-06 09:00:00', TRUE),
(10, 10, 'Can pre-diabetes be reversed?', 'Yes, with proper diet, regular exercise, and weight loss, pre-diabetes can often be reversed. Metformin also helps reduce progression.', '2025-08-06 10:00:00', TRUE),
(11, 11, 'What foods should I avoid with kidney disease?', 'Limit high-potassium foods like bananas and oranges, high-phosphorus foods like dairy and nuts, and reduce sodium intake.', '2025-08-07 09:00:00', TRUE),
(12, 12, 'Will I need glasses after cataract surgery?', 'Most patients significantly reduce dependence on glasses after cataract surgery with premium lens implants. We will discuss options.', '2025-08-07 10:00:00', TRUE),
(13, 13, 'Can ear infections spread to the brain?', 'Rare but possible if untreated. That is why completing the full antibiotic course is important. See us if symptoms worsen.', '2025-08-08 09:00:00', TRUE),
(14, 14, 'Is BPH related to prostate cancer?', 'BPH is not cancer and does not cause cancer, but both can coexist. We monitor PSA levels annually to screen for cancer.', '2025-08-08 10:00:00', TRUE),
(15, 15, 'How long does it take to recover from anemia?', 'With iron supplements and dietary changes, hemoglobin usually improves in 4-8 weeks. Full iron stores replenish in 3-6 months.', '2025-08-09 09:00:00', TRUE),
(16, 16, 'Will I need to take medications forever for RA?', 'Most RA patients require long-term medication to prevent joint damage. We aim for remission and may reduce doses over time.', '2025-08-09 10:00:00', TRUE),
(17, 17, 'Does anxiety medication cause addiction?', 'SSRIs like Sertraline are not addictive. They work by gradually rebalancing brain chemistry. Never stop abruptly without guidance.', '2025-08-10 09:00:00', TRUE),
(18, 18, 'Is it normal to have pain 2 weeks after rib fracture?', 'Yes, rib fractures are painful for 4-6 weeks. Deep breathing exercises are important to prevent pneumonia. Take pain relief as needed.', '2025-08-10 10:00:00', TRUE),
(19, 19, 'What are the risks of appendectomy?', 'Risks are low: infection, bleeding, rarely bowel injury. Laparoscopic approach minimizes recovery time and complications.', NULL, FALSE),
(20, 20, 'What should I do the night before surgery?', NULL, NULL, FALSE),
(21, 21, 'Can I eat normally after gallbladder removal?', 'Yes, eventually. Initially follow a low-fat diet for 2-4 weeks, then gradually return to normal. Some people avoid fatty foods long-term.', '2025-08-12 09:00:00', TRUE),
(22, 22, 'How long until I see scar revision results?', 'Scar maturation takes 12-18 months. Results improve gradually. Follow post-op care instructions for best outcomes.', '2025-08-12 10:00:00', TRUE),
(23, 23, 'When can I return to sports after ACL surgery?', 'Return to sport is typically at 9-12 months with full clearance. Psychological readiness is as important as physical recovery.', '2025-08-13 09:00:00', TRUE),
(24, 24, 'What can family do to support a patient with cognitive decline?', 'Maintain consistent daily routines, use reminders and labels, encourage social engagement, and join caregiver support groups.', '2025-08-13 10:00:00', TRUE),
(25, 25, 'Can I be cured from dust mite allergy?', 'Allergen immunotherapy (allergy shots) can desensitize you over 3-5 years. Combined with avoidance measures it significantly reduces symptoms.', '2025-08-14 09:00:00', TRUE),
(26, 26, 'Can I pass HIV to others if undetectable?', 'Studies show Undetectable = Untransmittable (U=U). Maintaining your ART and staying undetectable is key.', '2025-08-14 10:00:00', TRUE),
(27, 27, 'When is a premature baby safe to go home?', 'Premature babies can go home when they breathe independently, maintain temperature, feed adequately, and have steady weight gain.', '2025-08-15 09:00:00', TRUE),
(28, 28, 'Is palliative care the same as giving up?', 'Absolutely not. Palliative care focuses on quality of life, pain control, and dignity. It can be provided alongside curative treatments.', '2025-08-15 10:00:00', TRUE),
(29, 29, 'Will I regain full speech after stroke?', NULL, NULL, FALSE),
(30, 30, 'Is intermittent fasting safe for weight loss?', 'For most patients it is effective and safe. However given your metabolic profile we recommend supervised dietary approach first.', '2025-08-16 10:00:00', TRUE);

INSERT INTO Notifications (nt_user_id, nt_title, nt_message, nt_type, nt_is_read) VALUES
(1,  'Appointment Reminder', 'Your appointment with Dr. Nguyen Thanh Binh is tomorrow at 08:00 AM. Please arrive 10 minutes early.', 'Reminder', FALSE),
(2,  'Appointment Reminder', 'Your MRI scan is scheduled for tomorrow at 09:00 AM at Vinmec Times City.', 'Reminder', TRUE),
(3,  'Appointment Confirmation', 'Your appointment on 02/08/2025 has been confirmed. Please bring your insurance card.', 'System', FALSE),
(4,  'Feedback Request', 'How was your visit today? Please take a moment to rate your experience with Dr. Phuong Linh.', 'FeedbackPrompt', TRUE),
(5,  'Appointment Reminder', 'Reminder: Your OB-GYN appointment is in 2 days. Remember to fast for 4 hours before.', 'Reminder', FALSE),
(6,  'Post-Procedure Care', 'Important: After your colonoscopy, avoid solid foods for 24 hours and rest adequately.', 'System', TRUE),
(7,  'Lab Results Ready', 'Your biopsy results are ready. Please log in to view or contact your doctor.', 'System', FALSE),
(8,  'Appointment Confirmation', 'Your gastroenterology appointment on 04/08/2025 at 11:00 AM is confirmed.', 'System', TRUE),
(9,  'Feedback Request', 'We value your opinion! Please rate your pulmonology consultation today.', 'FeedbackPrompt', TRUE),
(10, 'Health Tip', 'Managing pre-diabetes: Walk 30 minutes after every meal to help control blood sugar.', 'System', FALSE),
(11, 'Appointment Reminder', 'Your nephrology follow-up is on 06/08/2025. Do not forget to bring your latest lab results.', 'Reminder', FALSE),
(12, 'Feedback Request', 'Thank you for visiting Vinmec! Share your experience with Dr. Ngoc Bao.', 'FeedbackPrompt', TRUE),
(13, 'Appointment Cancelled', 'Your appointment on 07/08/2025 has been cancelled as requested. A refund will be processed within 3-5 days.', 'System', TRUE),
(14, 'Feedback Request', 'Please take a minute to review your urology visit today. Your feedback matters!', 'FeedbackPrompt', FALSE),
(15, 'Lab Results Ready', 'Your full blood panel results are available. Please check your health portal.', 'System', TRUE),
(16, 'Appointment Reminder', 'Reminder: Rheumatology consultation scheduled for 08/08/2025 at 15:00 PM.', 'Reminder', FALSE),
(17, 'Prescription Ready', 'Your prescription from Dr. Thi Hoa has been sent to the pharmacy. Ready for pickup.', 'System', TRUE),
(18, 'Discharge Instructions', 'Please follow your rest and breathing exercise plan after your emergency visit today.', 'System', TRUE),
(19, 'Surgery Pre-Op Notice', 'Please arrive at 06:00 AM tomorrow for pre-operative preparation. NPO from midnight.', 'System', FALSE),
(20, 'Pre-Op Checklist', 'Your anesthesia clearance is complete. Please review the pre-surgery checklist in the portal.', 'System', FALSE),
(21, 'Post-Op Follow-Up', 'Your post-cholecystectomy follow-up is scheduled for 18/08/2025. Monitor for fever or jaundice.', 'Reminder', FALSE),
(22, 'Appointment Reminder', 'Your plastic surgery consultation is confirmed for 11/08/2025 at 11:00 AM.', 'Reminder', TRUE),
(23, 'Progress Update', 'Great progress on your ACL rehab! Keep up with your home exercise program.', 'System', TRUE),
(24, 'Caregiver Tip', 'For patients with cognitive decline: Maintain consistent daily routines to reduce confusion.', 'System', FALSE),
(25, 'Allergy Season Alert', 'Pollen counts are high today. Ensure you take your allergy medication as prescribed.', 'Reminder', FALSE),
(26, 'Medication Reminder', 'Do not forget your daily ART medication. Consistency is key to staying undetectable.', 'Reminder', TRUE),
(27, 'NICU Update', 'Your baby is progressing well. Feeding schedule updated - please check with nursing staff.', 'System', TRUE),
(28, 'Care Team Message', 'Our palliative care team is available 24/7. Do not hesitate to reach out for support.', 'System', FALSE),
(29, 'Therapy Reminder', 'Your next speech therapy session is on 22/08/2025. Keep practicing the exercises at home.', 'Reminder', FALSE),
(30, 'Weekly Check-In', 'How is your nutrition plan going? Log your meals in the app so we can review progress.', 'FeedbackPrompt', FALSE);

INSERT INTO Prescriptions (pr_appointment_id, pr_medicine_name, pr_instructions) VALUES
(1, 'Amlodipine 5mg', '1 tablet daily after breakfast'),
(1, 'Atorvastatin 10mg', '1 tablet before bedtime'),
(2, 'Ibuprofen 400mg', 'Take 1 tablet when headache occurs, max 3/day'),
(4, 'Vitamin D3 Drops', '2 drops daily for infant development'),
(6, 'Probiotic Supplement', '1 capsule daily for 14 days'),
(9, 'Salbutamol Inhaler', '1-2 puffs when experiencing shortness of breath'),
(9, 'Fluticasone Spray', '1 puff daily in the morning'),
(10, 'Metformin 500mg', '1 tablet after dinner'),
(12, 'Artificial Tears', 'Use 2 drops in each eye every 4 hours'),
(14, 'Tamsulosin 0.4mg', '1 capsule daily after dinner'),
(15, 'Ferrous Sulfate 200mg', '1 tablet 3 times daily with food'),
(17, 'Sertraline 50mg', '1 tablet every morning'),
(18, 'Paracetamol 500mg', '1 tablet every 6 hours if pain persists'),
(19, 'Ceftriaxone IV', 'Administered as per hospital protocol'),
(21, 'Cefuroxime 500mg', '1 tablet twice daily after meals'),
(23, 'Glucosamine 1500mg', '1 tablet daily for joint support'),
(24, 'Donepezil 5mg', '1 tablet before bedtime'),
(26, 'Antiretroviral (ART)', 'Take at the same time every day without fail'),
(27, 'Neonatal Vitamin Drops', '0.5ml daily'),
(29, 'Multivitamin', '1 tablet daily with food'),
(30, 'Orlistat 120mg', '1 capsule with each main meal');


-- 1. Retrieve current appointment details and patient biometrics
SELECT 
    p.pa_patient_id, p.pa_first_name, p.pa_last_name, 
    p.pa_dob, p.pa_gender, p.pa_height, p.pa_weight, p.pa_blood_type,
    ap.ap_symptoms_notes, ap.ap_status
FROM Appointments ap
INNER JOIN Patients p ON ap.ap_patient_id = p.pa_patient_id
WHERE ap.ap_appointment_id = ?;

-- 2. Retrieve chronological medical history for the specific patient
SELECT 
    hr.hr_visit_date, 
    hr.hr_diagnosis_summary, 
    hr.hr_notes, 
    d.do_first_name, 
    d.do_last_name
FROM HEALTH_RECORDS hr
INNER JOIN Doctors d ON hr.hr_doctor_id = d.do_doctor_id
WHERE hr.hr_patient_id = ?
ORDER BY hr.hr_visit_date DESC;