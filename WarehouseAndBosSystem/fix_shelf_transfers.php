<?php
require_once 'config.php';

$sql = "CREATE TABLE IF NOT EXISTS shelf_transfers (
    transfer_id INT PRIMARY KEY AUTO_INCREMENT,
    branch_id INT NOT NULL,
    product_id INT NOT NULL,
    batch_number VARCHAR(50),
    quantity_transferred INT NOT NULL,
    from_location VARCHAR(50),
    to_location VARCHAR(50),
    transferred_by INT NOT NULL,
    transfer_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    FOREIGN KEY (transferred_by) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_branch_product (branch_id, product_id),
    INDEX idx_transfer_date (transfer_date)
)";

if (mysqli_query($conn, $sql)) {
    echo "✅ shelf_transfers table created successfully!<br>";
    echo "<a href='bos/shelf_management.php'>Go to Shelf Management</a>";
} else {
    echo "❌ Error: " . mysqli_error($conn);
}
?>

