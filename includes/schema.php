<?php
declare(strict_types=1);

/** Creates all tables if they do not exist. Amounts are stored in paise (integers). */
function migrate(PDO $pdo): void {
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS enquiries (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  parent_name TEXT NOT NULL, phone TEXT NOT NULL, email TEXT, child_name TEXT,
  class_applying TEXT NOT NULL, visit_date TEXT, message TEXT, source TEXT,
  status TEXT NOT NULL DEFAULT 'new', ip_hash TEXT
);
CREATE INDEX IF NOT EXISTS idx_enq_created ON enquiries(created_at);

CREATE TABLE IF NOT EXISTS guardians (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL, mobile TEXT NOT NULL UNIQUE, email TEXT,
  created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS otp_codes (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  mobile TEXT NOT NULL, code_hash TEXT NOT NULL,
  expires_at INTEGER NOT NULL, attempts INTEGER NOT NULL DEFAULT 0, created_at INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_otp_mobile ON otp_codes(mobile, created_at);

CREATE TABLE IF NOT EXISTS applications (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  app_no TEXT NOT NULL UNIQUE,
  guardian_id INTEGER NOT NULL REFERENCES guardians(id),
  academic_year TEXT NOT NULL,
  child_name TEXT, dob TEXT, gender TEXT, class_applying TEXT, previous_school TEXT,
  father_name TEXT, mother_name TEXT, address TEXT, notes TEXT,
  status TEXT NOT NULL DEFAULT 'draft',      -- draft, submitted, under_review, offered, accepted, rejected
  step INTEGER NOT NULL DEFAULT 1,
  decision_note TEXT,
  created_at TEXT NOT NULL, updated_at TEXT NOT NULL, submitted_at TEXT
);
CREATE INDEX IF NOT EXISTS idx_app_guardian ON applications(guardian_id);
CREATE INDEX IF NOT EXISTS idx_app_status ON applications(status);

CREATE TABLE IF NOT EXISTS documents (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  application_id INTEGER NOT NULL REFERENCES applications(id) ON DELETE CASCADE,
  kind TEXT NOT NULL,                         -- birth_certificate, transfer_certificate, other
  original_name TEXT NOT NULL, stored_name TEXT NOT NULL, mime TEXT NOT NULL, size INTEGER NOT NULL,
  verified INTEGER NOT NULL DEFAULT 0, uploaded_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS students (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  enrollment_no TEXT NOT NULL UNIQUE,
  application_id INTEGER UNIQUE REFERENCES applications(id),
  guardian_id INTEGER NOT NULL REFERENCES guardians(id),
  name TEXT NOT NULL, dob TEXT, gender TEXT,
  status TEXT NOT NULL DEFAULT 'active',      -- active, left
  admitted_on TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_student_guardian ON students(guardian_id);

CREATE TABLE IF NOT EXISTS class_enrollments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  student_id INTEGER NOT NULL REFERENCES students(id),
  academic_year TEXT NOT NULL, class_name TEXT NOT NULL, section TEXT NOT NULL, roll_no INTEGER NOT NULL,
  UNIQUE (student_id, academic_year),
  UNIQUE (academic_year, class_name, section, roll_no)
);

CREATE TABLE IF NOT EXISTS fee_structures (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  academic_year TEXT NOT NULL, class_name TEXT NOT NULL,
  head TEXT NOT NULL, kind TEXT NOT NULL,     -- admission, term
  amount_paise INTEGER NOT NULL, due_date TEXT NOT NULL,
  UNIQUE (academic_year, class_name, head)
);

CREATE TABLE IF NOT EXISTS invoices (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  invoice_no TEXT NOT NULL UNIQUE,
  guardian_id INTEGER NOT NULL REFERENCES guardians(id),
  student_id INTEGER REFERENCES students(id),
  application_id INTEGER REFERENCES applications(id),
  academic_year TEXT NOT NULL, head TEXT NOT NULL, kind TEXT NOT NULL,
  amount_paise INTEGER NOT NULL, due_date TEXT NOT NULL,
  status TEXT NOT NULL DEFAULT 'unpaid',      -- unpaid, paid, void
  paid_at TEXT, created_at TEXT NOT NULL,
  UNIQUE (student_id, academic_year, head),
  UNIQUE (application_id, head)
);
CREATE INDEX IF NOT EXISTS idx_inv_guardian ON invoices(guardian_id, status);

CREATE TABLE IF NOT EXISTS payments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  invoice_id INTEGER NOT NULL REFERENCES invoices(id),
  gateway TEXT NOT NULL,                      -- razorpay, mock, offline
  order_id TEXT NOT NULL UNIQUE,
  gateway_payment_id TEXT UNIQUE,
  amount_paise INTEGER NOT NULL,
  status TEXT NOT NULL DEFAULT 'created',     -- created, paid, failed
  method TEXT, raw TEXT, created_at TEXT NOT NULL, paid_at TEXT
);
CREATE INDEX IF NOT EXISTS idx_pay_invoice ON payments(invoice_id);

CREATE TABLE IF NOT EXISTS receipts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  receipt_no TEXT NOT NULL UNIQUE,
  payment_id INTEGER NOT NULL UNIQUE REFERENCES payments(id),
  issued_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS counters (name TEXT PRIMARY KEY, value INTEGER NOT NULL);

CREATE TABLE IF NOT EXISTS staff_users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE,
  role TEXT NOT NULL,
  password_hash TEXT NOT NULL,
  active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL,
  last_login_at TEXT
);

-- Who teaches which class, and for what dates. A class teacher holds a class for a period; a substitute holds it for the days they claimed.
CREATE TABLE IF NOT EXISTS teacher_assignments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  staff_id INTEGER NOT NULL REFERENCES staff_users(id),
  academic_year TEXT NOT NULL,
  class_name TEXT NOT NULL, section TEXT NOT NULL,
  kind TEXT NOT NULL DEFAULT 'class_teacher', -- class_teacher, substitute
  covers_staff_id INTEGER REFERENCES staff_users(id),
  starts_on TEXT NOT NULL, ends_on TEXT NOT NULL,
  status TEXT NOT NULL DEFAULT 'active',      -- active, cancelled
  created_by TEXT NOT NULL, created_at TEXT NOT NULL
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_one_substitute ON teacher_assignments(class_name, section, starts_on) WHERE kind = 'substitute' AND status = 'active';

CREATE TABLE IF NOT EXISTS teacher_absences (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  staff_id INTEGER NOT NULL REFERENCES staff_users(id),
  on_date TEXT NOT NULL, reason TEXT, marked_by TEXT NOT NULL, created_at TEXT NOT NULL,
  UNIQUE (staff_id, on_date)
);

CREATE TABLE IF NOT EXISTS attendance (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  student_id INTEGER NOT NULL REFERENCES students(id),
  on_date TEXT NOT NULL,
  status TEXT NOT NULL,                        -- present, absent, late
  marked_by INTEGER NOT NULL REFERENCES staff_users(id),
  assignment_id INTEGER REFERENCES teacher_assignments(id),
  marked_at TEXT NOT NULL,
  UNIQUE (student_id, on_date)
);

CREATE TABLE IF NOT EXISTS attendance_registers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  academic_year TEXT NOT NULL, class_name TEXT NOT NULL, section TEXT NOT NULL, on_date TEXT NOT NULL,
  marked_by INTEGER NOT NULL REFERENCES staff_users(id),
  assignment_id INTEGER REFERENCES teacher_assignments(id),
  submitted_at TEXT NOT NULL,
  UNIQUE (class_name, section, on_date)
);

-- School day layout: the periods and their times (editable by the administrator).
CREATE TABLE IF NOT EXISTS timetable_periods (
  period_no INTEGER PRIMARY KEY, starts TEXT NOT NULL, ends TEXT NOT NULL
);
-- Timetable: which teacher takes which class, in which period, on which weekday, for which subject.
CREATE TABLE IF NOT EXISTS timetable_slots (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  academic_year TEXT NOT NULL,
  class_name TEXT NOT NULL, section TEXT NOT NULL,
  day_no INTEGER NOT NULL,                     -- 1 = Monday ... 6 = Saturday
  period_no INTEGER NOT NULL REFERENCES timetable_periods(period_no),
  subject TEXT NOT NULL,
  staff_id INTEGER NOT NULL REFERENCES staff_users(id),
  created_by TEXT NOT NULL, created_at TEXT NOT NULL,
  UNIQUE (academic_year, class_name, section, day_no, period_no),
  UNIQUE (academic_year, staff_id, day_no, period_no)   -- a teacher cannot be in two classes at once
);

-- School holidays and closures. Dates are inclusive; a one-day holiday has the same start and end.
CREATE TABLE IF NOT EXISTS holidays (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  starts_on TEXT NOT NULL, ends_on TEXT NOT NULL, name TEXT NOT NULL,
  kind TEXT NOT NULL DEFAULT 'holiday',        -- holiday, closure (unplanned), event
  created_by TEXT NOT NULL, created_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_hol_dates ON holidays(starts_on, ends_on);

-- Messages to parents (school-wide, a class, a section or one student) and what happened to each delivery.
CREATE TABLE IF NOT EXISTS messages (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  sender_id INTEGER NOT NULL REFERENCES staff_users(id),
  audience TEXT NOT NULL,                      -- school, class, section, student
  class_name TEXT, section TEXT, student_id INTEGER,
  only_due INTEGER NOT NULL DEFAULT 0,
  channels TEXT NOT NULL,                      -- e.g. portal,whatsapp,email,sms
  subject TEXT NOT NULL, body TEXT NOT NULL,
  parent_count INTEGER NOT NULL DEFAULT 0, created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS message_deliveries (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  message_id INTEGER NOT NULL REFERENCES messages(id),
  guardian_id INTEGER NOT NULL REFERENCES guardians(id),
  channel TEXT NOT NULL, address TEXT,
  status TEXT NOT NULL,                        -- delivered, simulated, skipped, failed
  detail TEXT, rendered TEXT NOT NULL, created_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_md_msg ON message_deliveries(message_id);
CREATE INDEX IF NOT EXISTS idx_md_guardian ON message_deliveries(guardian_id, created_at);

CREATE TABLE IF NOT EXISTS audit_log (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  at TEXT NOT NULL, actor TEXT NOT NULL, action TEXT NOT NULL,
  entity TEXT NOT NULL, entity_id TEXT, detail TEXT
);
SQL);
    if ((int)$pdo->query('SELECT COUNT(*) FROM timetable_periods')->fetchColumn() === 0) {
        $ins = $pdo->prepare('INSERT INTO timetable_periods(period_no, starts, ends) VALUES (?,?,?)');
        foreach ([[1, '07:30', '08:10'], [2, '08:10', '08:50'], [3, '08:50', '09:30'], [4, '09:50', '10:30'], [5, '10:30', '11:10'], [6, '11:10', '11:50'], [7, '12:20', '13:00'], [8, '13:00', '13:40']] as $p) $ins->execute($p);
    }
    // Older databases: add the columns that describe who paid and who recorded an office payment.
    $have = array_column($pdo->query('PRAGMA table_info(payments)')->fetchAll(PDO::FETCH_ASSOC), 'name');
    $sh = array_column($pdo->query('PRAGMA table_info(staff_users)')->fetchAll(PDO::FETCH_ASSOC), 'name');
    if (!in_array('shared', $sh, true)) { $pdo->exec('ALTER TABLE staff_users ADD COLUMN shared INTEGER NOT NULL DEFAULT 0'); $pdo->exec("UPDATE staff_users SET shared = 1 WHERE role <> 'teacher'"); }
    if (!in_array('removed_at', $sh, true)) $pdo->exec('ALTER TABLE staff_users ADD COLUMN removed_at TEXT');
    foreach (['payer_name', 'recorded_by', 'note'] as $col) if (!in_array($col, $have, true)) $pdo->exec("ALTER TABLE payments ADD COLUMN $col TEXT");
}
