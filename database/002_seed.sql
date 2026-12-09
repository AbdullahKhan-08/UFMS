-- UFMS seed data: roles, SLA rules, offices, categories, holidays
USE ufms;

INSERT INTO roles (role_name) VALUES
 ('student'), ('office_operator'), ('office_incharge'), ('chairperson'),
 ('registrar'), ('super_admin'), ('management');

INSERT INTO sla_rules (priority, resolution_value, resolution_unit, first_reminder_pct, second_reminder_pct, next_level_after_hours) VALUES
 ('critical', 24, 'hours',        50, 80, 12),
 ('high',      2, 'working_days', 50, 80, 24),
 ('normal',    5, 'working_days', 50, 80, 24),
 ('low',       7, 'working_days', 50, 80, 48);

INSERT INTO offices (office_name, email, is_default) VALUES
 ('Directorate of Admissions',     'admissions@university.edu', 0),
 ('Treasurer / Finance Office',    'finance@university.edu',    0),
 ('Student Financial Aid Office',  'aid@university.edu',        0),
 ('Controller of Examinations',    'exams@university.edu',      0),
 ('Examination Branch',            'branch@university.edu',     0),
 ('Registrar Office',              'registrar@university.edu',  0),
 ('IT Services',                   'it@university.edu',         0),
 ('Hostel Administration',         'hostel@university.edu',     0),
 ('Transport Office',              'transport@university.edu',  0),
 ('Central Library',               'library@university.edu',    0),
 ('Department / Faculty',          'faculty@university.edu',    0),
 ('Student Welfare Office',        'welfare@university.edu',    0),
 ('Student Affairs',               'affairs@university.edu',    1);

INSERT INTO query_categories (category_name, office_id, default_priority) VALUES
 ('Admission and eligibility',    (SELECT office_id FROM offices WHERE office_name='Directorate of Admissions'),    'high'),
 ('Fee submission / refund',      (SELECT office_id FROM offices WHERE office_name='Treasurer / Finance Office'),   'high'),
 ('Scholarship',                  (SELECT office_id FROM offices WHERE office_name='Student Financial Aid Office'), 'normal'),
 ('Examination result',           (SELECT office_id FROM offices WHERE office_name='Controller of Examinations'),   'critical'),
 ('Transcript / Degree',          (SELECT office_id FROM offices WHERE office_name='Examination Branch'),           'normal'),
 ('Registration / Enrollment',    (SELECT office_id FROM offices WHERE office_name='Registrar Office'),             'critical'),
 ('Migration / NOC',              (SELECT office_id FROM offices WHERE office_name='Registrar Office'),             'normal'),
 ('LMS / Portal problems',        (SELECT office_id FROM offices WHERE office_name='IT Services'),                  'high'),
 ('Hostel issues',                (SELECT office_id FROM offices WHERE office_name='Hostel Administration'),        'normal'),
 ('Transport issues',             (SELECT office_id FROM offices WHERE office_name='Transport Office'),            'normal'),
 ('Library matters',              (SELECT office_id FROM offices WHERE office_name='Central Library'),              'low'),
 ('Attendance / Course issues',   (SELECT office_id FROM offices WHERE office_name='Department / Faculty'),         'normal'),
 ('Harassment / Student welfare', (SELECT office_id FROM offices WHERE office_name='Student Welfare Office'),       'critical'),
 ('General complaints',           (SELECT office_id FROM offices WHERE office_name='Student Affairs'),              'low');

-- Sample holidays (edit to the university calendar)
INSERT INTO holidays (holiday_date, description) VALUES
 ('2026-12-25', 'Quaid-e-Azam Day'),
 ('2027-02-05', 'Kashmir Solidarity Day');
