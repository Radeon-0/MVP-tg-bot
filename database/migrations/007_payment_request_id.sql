ALTER TABLE payments
    ADD COLUMN request_id CHAR(32) DEFAULT NULL,
ADD UNIQUE INDEX uq_payments_request_id (request_id);