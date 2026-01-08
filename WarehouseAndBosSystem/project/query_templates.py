"""
SQL Query Templates Module.
Predefined SQL templates for each intent with placeholders for entities.
No dynamic SQL generation - all queries are safe and predefined.
"""

from typing import Dict, Optional, List


# SQL query templates for each intent
QUERY_TEMPLATES = {
    # Product quantity queries
    "get_product_quantity": {
        "with_branch": """
            SELECT p.product_name, b.branch_name, SUM(bi.quantity) as total_quantity
            FROM branch_inventory bi
            JOIN products p ON bi.product_id = p.product_id
            JOIN branches b ON bi.branch_id = b.branch_id
            WHERE p.product_name LIKE %s AND b.branch_name LIKE %s
            GROUP BY p.product_name, b.branch_name
        """,
        "without_branch": """
            SELECT p.product_name, SUM(bi.quantity) as total_quantity
            FROM branch_inventory bi
            JOIN products p ON bi.product_id = p.product_id
            WHERE p.product_name LIKE %s
            GROUP BY p.product_name
        """,
        "format": "The quantity of {product_name} is {total_quantity} units."
    },
    
    "get_branch_inventory": {
        "default": """
            SELECT p.product_name, p.product_code, bi.quantity, bi.selling_price, bi.location
            FROM branch_inventory bi
            JOIN products p ON bi.product_id = p.product_id
            JOIN branches b ON bi.branch_id = b.branch_id
            WHERE b.branch_name LIKE %s
            ORDER BY p.product_name
            LIMIT 50
        """,
        "format": "Branch inventory listing for {branch_name}."
    },
    
    # Branch queries
    "list_branches": {
        "default": """
            SELECT branch_id, branch_name, branch_code, city, phone, email, is_active
            FROM branches
            WHERE is_active = 1
            ORDER BY branch_name
        """,
        "format": "Found {count} active branches."
    },
    
    "get_branch_info": {
        "default": """
            SELECT b.*, u.full_name as manager_name
            FROM branches b
            LEFT JOIN users u ON b.manager_id = u.user_id
            WHERE b.branch_name LIKE %s
        """,
        "format": "Branch information for {branch_name}."
    },
    
    # Product queries
    "list_products": {
        "default": """
            SELECT p.product_id, p.product_code, p.product_name, c.category_name, p.unit
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            WHERE p.is_active = 1
            ORDER BY p.product_name
            LIMIT 50
        """,
        "format": "Found {count} active products."
    },
    
    "get_product_info": {
        "default": """
            SELECT p.*, c.category_name,
                   (SELECT SUM(quantity) FROM branch_inventory WHERE product_id = p.product_id) as total_stock
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            WHERE p.product_name LIKE %s
        """,
        "format": "Product information for {product_name}."
    },
    
    "count_products": {
        "default": """
            SELECT COUNT(*) as product_count
            FROM products
            WHERE is_active = 1
        """,
        "format": "There are {product_count} active products in the system."
    },
    
    # Category queries
    "list_categories": {
        "default": """
            SELECT category_id, category_name, description,
                   (SELECT COUNT(*) FROM products WHERE category_id = c.category_id) as product_count
            FROM categories c
            WHERE is_active = 1
            ORDER BY category_name
        """,
        "format": "Found {count} categories."
    },
    
    "products_in_category": {
        "default": """
            SELECT p.product_name, p.product_code, p.unit
            FROM products p
            JOIN categories c ON p.category_id = c.category_id
            WHERE c.category_name LIKE %s AND p.is_active = 1
            ORDER BY p.product_name
        """,
        "format": "Products in category {category_name}."
    },
    
    # Sales queries
    "total_sales": {
        "today": """
            SELECT COUNT(*) as transaction_count, 
                   COALESCE(SUM(total_amount), 0) as total_revenue
            FROM sales_transactions
            WHERE sale_date = CURDATE()
        """,
        "all": """
            SELECT COUNT(*) as transaction_count,
                   COALESCE(SUM(total_amount), 0) as total_revenue
            FROM sales_transactions
        """,
        "format": "Total sales: {transaction_count} transactions, ${total_revenue} revenue."
    },
    
    "sales_by_branch": {
        "default": """
            SELECT b.branch_name, COUNT(st.transaction_id) as transaction_count,
                   COALESCE(SUM(st.total_amount), 0) as total_revenue
            FROM sales_transactions st
            JOIN branches b ON st.branch_id = b.branch_id
            WHERE b.branch_name LIKE %s
            GROUP BY b.branch_name
        """,
        "format": "Sales for branch {branch_name}."
    },
    
    "sales_by_product": {
        "default": """
            SELECT p.product_name, SUM(si.quantity) as units_sold,
                   SUM(si.subtotal) as total_revenue
            FROM sales_items si
            JOIN products p ON si.product_id = p.product_id
            WHERE p.product_name LIKE %s
            GROUP BY p.product_name
        """,
        "format": "Sales for product {product_name}."
    },
    
    # User queries
    "list_users": {
        "default": """
            SELECT u.user_id, u.username, u.full_name, u.email, u.role,
                   b.branch_name, u.is_active
            FROM users u
            LEFT JOIN branches b ON u.branch_id = b.branch_id
            WHERE u.is_active = 1
            ORDER BY u.full_name
            LIMIT 50
        """,
        "format": "Found {count} active users."
    },
    
    "users_by_role": {
        "default": """
            SELECT u.user_id, u.username, u.full_name, u.email,
                   b.branch_name
            FROM users u
            LEFT JOIN branches b ON u.branch_id = b.branch_id
            WHERE u.role = %s AND u.is_active = 1
            ORDER BY u.full_name
        """,
        "format": "Found {count} {role}s."
    },
    
    "users_in_branch": {
        "default": """
            SELECT u.user_id, u.username, u.full_name, u.email, u.role
            FROM users u
            JOIN branches b ON u.branch_id = b.branch_id
            WHERE b.branch_name LIKE %s AND u.is_active = 1
            ORDER BY u.full_name
        """,
        "format": "Users in branch {branch_name}."
    },
    
    # Alerts
    "low_stock": {
        "default": """
            SELECT p.product_name, p.product_code, p.reorder_level,
                   COALESCE(SUM(bi.quantity), 0) as current_stock
            FROM products p
            LEFT JOIN branch_inventory bi ON p.product_id = bi.product_id
            WHERE p.is_active = 1
            GROUP BY p.product_id
            HAVING current_stock <= p.reorder_level
            ORDER BY current_stock ASC
            LIMIT 20
        """,
        "format": "Found {count} products with low stock."
    },
    
    "expiring_products": {
        "default": """
            SELECT p.product_name, b.branch_name, bi.quantity, bi.expiry_date,
                   DATEDIFF(bi.expiry_date, CURDATE()) as days_until_expiry
            FROM branch_inventory bi
            JOIN products p ON bi.product_id = p.product_id
            JOIN branches b ON bi.branch_id = b.branch_id
            WHERE bi.expiry_date IS NOT NULL
              AND bi.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
              AND bi.quantity > 0
            ORDER BY bi.expiry_date ASC
            LIMIT 20
        """,
        "format": "Found {count} products expiring within 30 days."
    },
}


def get_query(intent: str, entities: Dict[str, Optional[str]]) -> tuple:
    """
    Get the appropriate SQL query for an intent and entities.
    Returns (sql_query, params, format_string).
    """
    if intent not in QUERY_TEMPLATES:
        return None, None, "I don't understand that question."
    
    template = QUERY_TEMPLATES[intent]
    
    # Select the right query variant based on available entities
    if intent == "get_product_quantity":
        if entities.get("branch"):
            sql = template["with_branch"]
            params = (f"%{entities['product']}%", f"%{entities['branch']}%")
        else:
            sql = template["without_branch"]
            params = (f"%{entities.get('product', '')}%",)
    
    elif intent == "total_sales":
        date = entities.get("date")
        if date and "CURDATE" in date:
            sql = template["today"]
            params = None
        else:
            sql = template["all"]
            params = None
    
    elif intent in ["get_branch_inventory", "get_branch_info", "sales_by_branch", "users_in_branch"]:
        sql = template["default"]
        params = (f"%{entities.get('branch', '')}%",)
    
    elif intent in ["get_product_info", "sales_by_product"]:
        sql = template["default"]
        params = (f"%{entities.get('product', '')}%",)
    
    elif intent == "products_in_category":
        sql = template["default"]
        params = (f"%{entities.get('category', '')}%",)
    
    elif intent == "users_by_role":
        sql = template["default"]
        params = (entities.get("role", ""),)
    
    else:
        sql = template.get("default", "")
        params = None
    
    format_str = template.get("format", "Query executed successfully.")
    
    return sql, params, format_str


# Quick test
if __name__ == "__main__":
    test_cases = [
        ("get_product_quantity", {"product": "Pepsi", "branch": "Main"}),
        ("list_branches", {}),
        ("users_by_role", {"role": "cashier"}),
    ]
    
    for intent, entities in test_cases:
        sql, params, fmt = get_query(intent, entities)
        print(f"Intent: {intent}")
        print(f"Entities: {entities}")
        print(f"SQL: {sql[:100]}..." if sql and len(sql) > 100 else f"SQL: {sql}")
        print(f"Params: {params}")
        print()
