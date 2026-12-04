ALTER TABLE inquiries
    ADD COLUMN response_text TEXT NULL,
    ADD COLUMN responded_by BIGINT UNSIGNED NULL,
    ADD COLUMN responded_at DATETIME NULL,
    ADD CONSTRAINT fk_inquiries_responder FOREIGN KEY (responded_by) REFERENCES users(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS donation_options (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(190) NOT NULL,
    description TEXT NULL,
    suggested_amount DECIMAL(12,2) NULL,
    currency VARCHAR(10) NOT NULL DEFAULT 'KES',
    sort_order INT NOT NULL DEFAULT 0,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_donation_options_published (is_published, sort_order)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS donations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    donor_name VARCHAR(150) NULL,
    donor_email VARCHAR(190) NULL,
    amount DECIMAL(12,2) NOT NULL,
    currency VARCHAR(10) NOT NULL DEFAULT 'KES',
    donation_option_id BIGINT UNSIGNED NULL,
    payment_method VARCHAR(50) NULL,
    payment_reference VARCHAR(190) NULL,
    status ENUM('pledged','received','cancelled') NOT NULL DEFAULT 'pledged',
    notes TEXT NULL,
    received_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_donations_option FOREIGN KEY (donation_option_id) REFERENCES donation_options(id) ON DELETE SET NULL,
    INDEX idx_donations_status_date (status, created_at)
) ENGINE=InnoDB;
