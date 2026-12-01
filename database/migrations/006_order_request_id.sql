ALTER TABLE orders
    ADD COLUMN request_id CHAR(32) DEFAULT NULL,
ADD UNIQUE INDEX uq_orders_request_id (request_id);