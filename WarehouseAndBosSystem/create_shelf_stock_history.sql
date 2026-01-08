-- Create shelf_stock_history table for tracking Hall stock changes
CREATE TABLE IF NOT EXISTS shelf_stock_history (
    history_id INT PRIMARY KEY AUTO_INCREMENT,
    branch_id INT NOT NULL,
    product_id INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    quantity_change INT,
    old_shelf_qty INT,
    new_shelf_qty INT,
    old_inventory_qty INT DEFAULT NULL,
    new_inventory_qty INT DEFAULT NULL,
    performed_by INT,
    reference_id INT,
    reference_type VARCHAR(50),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    FOREIGN KEY (performed_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_branch_product (branch_id, product_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
);

