"""
SQL Query Templates
Predefined SQL templates for each intent.
No LLM, no API - direct SQL execution.
"""

from typing import Dict, Optional

# SQL templates for each intent
# Use {entity} placeholders that will be replaced with actual values
QUERY_TEMPLATES = {
    
    # === Product Queries ===
    
    "get_product_quantity": """
        SELECT 
            p.product_name,
            p.product_code,
            COALESCE(SUM(bi.quantity), 0) as total_quantity,
            COUNT(DISTINCT bi.branch_id) as branches_count
        FROM products p
        LEFT JOIN branch_inventory bi ON p.product_id = bi.product_id
        WHERE p.product_name LIKE '%{product}%' OR p.product_code LIKE '%{product}%'
        GROUP BY p.product_id, p.product_name, p.product_code
    """,
    
    "list_products": """
        SELECT 
            p.product_id,
            p.product_code,
            p.product_name,
            c.category_name,
            p.unit
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.is_active = 1
        ORDER BY p.product_name
        LIMIT 20
    """,
    
    "get_product_info": """
        SELECT 
            p.product_id,
            p.product_code,
            p.product_name,
            p.description,
            c.category_name,
            p.unit,
            p.reorder_level,
            p.min_stock_level,
            COALESCE(SUM(bi.quantity), 0) as total_stock
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN branch_inventory bi ON p.product_id = bi.product_id
        WHERE p.product_name LIKE '%{product}%' OR p.product_code LIKE '%{product}%'
        GROUP BY p.product_id
    """,
    
    "count_products": """
        SELECT COUNT(*) as total_products 
        FROM products 
        WHERE is_active = 1
    """,
    
    # === Branch Queries ===
    
    "list_branches": """
        SELECT 
            branch_id,
            branch_code,
            branch_name,
            city,
            phone,
            email
        FROM branches
        WHERE is_active = 1
        ORDER BY branch_name
    """,
    
    "get_branch_info": """
        SELECT 
            b.branch_id,
            b.branch_code,
            b.branch_name,
            b.address,
            b.city,
            b.phone,
            b.email,
            u.full_name as manager_name
        FROM branches b
        LEFT JOIN users u ON b.manager_id = u.user_id
        WHERE b.branch_name LIKE '%{branch}%' OR b.branch_code LIKE '%{branch}%'
    """,
    
    "get_branch_inventory": """
        SELECT 
            p.product_name,
            p.product_code,
            bi.quantity,
            bi.cost_price,
            bi.selling_price,
            bi.location,
            bi.last_updated
        FROM branch_inventory bi
        JOIN products p ON bi.product_id = p.product_id
        JOIN branches b ON bi.branch_id = b.branch_id
        WHERE b.branch_name LIKE '%{branch}%' OR b.branch_code LIKE '%{branch}%'
        ORDER BY p.product_name
        LIMIT 30
    """,
    
    "count_branches": """
        SELECT COUNT(*) as total_branches 
        FROM branches 
        WHERE is_active = 1
    """,
    
    # === Sales Queries ===
    
    "get_sales_today": """
        SELECT 
            COUNT(*) as transactions_count,
            COALESCE(SUM(total_amount), 0) as total_sales,
            COALESCE(SUM(discount), 0) as total_discounts
        FROM sales_transactions
        WHERE DATE(sale_date) = CURDATE()
    """,
    
    "get_sales_by_branch": """
        SELECT 
            b.branch_name,
            COUNT(st.transaction_id) as transactions_count,
            COALESCE(SUM(st.total_amount), 0) as total_sales
        FROM sales_transactions st
        JOIN branches b ON st.branch_id = b.branch_id
        WHERE b.branch_name LIKE '%{branch}%' OR b.branch_code LIKE '%{branch}%'
        GROUP BY b.branch_id, b.branch_name
    """,
    
    "get_total_sales": """
        SELECT 
            COUNT(*) as total_transactions,
            COALESCE(SUM(total_amount), 0) as total_sales,
            COALESCE(AVG(total_amount), 0) as average_sale
        FROM sales_transactions
        WHERE payment_status = 'paid'
    """,
    
    # === User Queries ===
    
    "list_users": """
        SELECT 
            u.user_id,
            u.username,
            u.full_name,
            u.email,
            u.role,
            b.branch_name
        FROM users u
        LEFT JOIN branches b ON u.branch_id = b.branch_id
        WHERE u.is_active = 1
        ORDER BY u.full_name
        LIMIT 20
    """,
    
    "get_users_by_role": """
        SELECT 
            u.user_id,
            u.username,
            u.full_name,
            u.email,
            u.phone,
            b.branch_name
        FROM users u
        LEFT JOIN branches b ON u.branch_id = b.branch_id
        WHERE u.role = '{role}' AND u.is_active = 1
        ORDER BY u.full_name
    """,
    
    "get_users_by_branch": """
        SELECT 
            u.user_id,
            u.username,
            u.full_name,
            u.role,
            u.email
        FROM users u
        JOIN branches b ON u.branch_id = b.branch_id
        WHERE (b.branch_name LIKE '%{branch}%' OR b.branch_code LIKE '%{branch}%')
          AND u.is_active = 1
        ORDER BY u.full_name
    """,
    
    "count_users": """
        SELECT 
            COUNT(*) as total_users,
            SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins,
            SUM(CASE WHEN role = 'manager' THEN 1 ELSE 0 END) as managers,
            SUM(CASE WHEN role = 'cashier' THEN 1 ELSE 0 END) as cashiers
        FROM users
        WHERE is_active = 1
    """,
    
    # === Category Queries ===
    
    "list_categories": """
        SELECT 
            c.category_id,
            c.category_name,
            c.description,
            COUNT(p.product_id) as products_count
        FROM categories c
        LEFT JOIN products p ON c.category_id = p.category_id AND p.is_active = 1
        WHERE c.is_active = 1
        GROUP BY c.category_id, c.category_name, c.description
        ORDER BY c.category_name
    """,
    
    # === Stock Alerts ===
    
    "get_low_stock": """
        SELECT 
            p.product_name,
            p.product_code,
            p.min_stock_level,
            COALESCE(SUM(bi.quantity), 0) as current_stock
        FROM products p
        LEFT JOIN branch_inventory bi ON p.product_id = bi.product_id
        WHERE p.is_active = 1
        GROUP BY p.product_id, p.product_name, p.product_code, p.min_stock_level
        HAVING current_stock <= p.min_stock_level OR current_stock = 0
        ORDER BY current_stock ASC
        LIMIT 20
    """,
}


def get_query(intent: str, entities: Dict[str, Optional[str]]) -> Optional[str]:
    """
    Get the SQL query for an intent, with entities filled in.
    Returns None if intent not found.
    """
    if intent not in QUERY_TEMPLATES:
        return None
    
    query = QUERY_TEMPLATES[intent]
    
    # Replace entity placeholders
    for key, value in entities.items():
        if value:
            # Escape single quotes to prevent SQL injection
            safe_value = value.replace("'", "''")
            query = query.replace(f"{{{key}}}", safe_value)
        else:
            # Replace with empty string or wildcard
            query = query.replace(f"{{{key}}}", "")
    
    return query.strip()


def list_available_intents() -> list:
    """Return list of all available intents."""
    return list(QUERY_TEMPLATES.keys())


# Test function
if __name__ == "__main__":
    print("Available Intents:")
    for intent in list_available_intents():
        print(f"  - {intent}")
    
    print("\nExample Query (list_products):")
    query = get_query("list_products", {})
    print(query)
    
    print("\nExample Query (get_product_quantity with entity):")
    query = get_query("get_product_quantity", {"product": "Pepsi"})
    print(query)
