CREATE DATABASE IF NOT EXISTS library_management_system;
USE library_management_system;

DROP TABLE IF EXISTS borrow;
DROP TABLE IF EXISTS book_copies;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS librarians;
DROP TABLE IF EXISTS students;

CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    tc_no VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE librarians (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO librarians (username, password)
VALUES ('Librarian', 'Librarian12345');

CREATE TABLE books (
    isbn VARCHAR(20) PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(150) NOT NULL,
    total_copies INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE book_copies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    accession_no VARCHAR(20) UNIQUE NOT NULL,
    isbn VARCHAR(20) NOT NULL,
    status ENUM('Available','Borrowed') DEFAULT 'Available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (isbn) REFERENCES books(isbn) ON DELETE CASCADE
);

CREATE TABLE borrow (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    accession_no VARCHAR(20) NOT NULL,
    date_borrowed DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_approved DATETIME NULL,
    date_returned DATETIME NULL,
    status ENUM('Pending','Approved','Rejected','Return Pending','Returned') DEFAULT 'Pending',
    lib_seen TINYINT(1) DEFAULT 0,
    student_seen TINYINT(1) DEFAULT 0,
    notif_type ENUM('Borrow','Status','Return') DEFAULT 'Borrow',

    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (accession_no) REFERENCES book_copies(accession_no) ON DELETE CASCADE
);

CREATE INDEX idx_borrow_status ON borrow(status);
CREATE INDEX idx_borrow_lib_seen ON borrow(lib_seen);
CREATE INDEX idx_borrow_student_seen ON borrow(student_seen);
CREATE INDEX idx_accession_no ON book_copies(accession_no);