"""
Response Formatter
Formats SQL query results into human-readable responses.
No LLM, no API - pure template-based formatting.
"""

from typing import List, Dict, Any, Optional
from decimal import Decimal
from datetime import date, datetime


def format_value(value: Any) -> str:
    """Format a single value for display."""
    if value is None:
        return "-"
    if isinstance(value, Decimal):
        return f"{float(value):,.2f}"
    if isinstance(value, (date, datetime)):
        return value.strftime("%Y-%m-%d %H:%M") if isinstance(value, datetime) else value.strftime("%Y-%m-%d")
    if isinstance(value, float):
        return f"{value:,.2f}"
    return str(value)


def format_response(intent: str, results: List[Dict], entities: Dict[str, Optional[str]]) -> str:
    """
    Format query results into a human-readable response.
    """
    if not results:
        return format_no_results(intent, entities)
    
    # Use intent-specific formatters
    formatters = {
        "get_product_quantity": format_product_quantity,
        "list_products": format_product_list,
        "get_product_info": format_product_info,
        "count_products": format_count,
        "list_branches": format_branch_list,
        "get_branch_info": format_branch_info,
        "get_branch_inventory": format_inventory_list,
        "count_branches": format_count,
        "get_sales_today": format_sales_summary,
        "get_sales_by_branch": format_sales_by_branch,
        "get_total_sales": format_sales_summary,
        "list_users": format_user_list,
        "get_users_by_role": format_user_list,
        "get_users_by_branch": format_user_list,
        "count_users": format_user_count,
        "list_categories": format_category_list,
        "get_low_stock": format_low_stock,
    }
    
    formatter = formatters.get(intent, format_generic)
    return formatter(results, entities)


def format_no_results(intent: str, entities: Dict) -> str:
    """Format response when no results found."""
    entity_str = ", ".join([f"{k}='{v}'" for k, v in entities.items() if v])
    if entity_str:
        return f"No data found for: {entity_str}"
    return "No data found."


def format_generic(results: List[Dict], entities: Dict) -> str:
    """Generic formatter for any result set."""
    if len(results) == 1:
        row = results[0]
        lines = [f"  • {key}: {format_value(value)}" for key, value in row.items()]
        return "Result:\n" + "\n".join(lines)
    
    # Multiple results - show as table
    output = f"Found {len(results)} result(s):\n\n"
    for i, row in enumerate(results[:10], 1):
        output += f"{i}. "
        parts = [f"{k}: {format_value(v)}" for k, v in row.items()]
        output += " | ".join(parts[:4]) + "\n"
    
    if len(results) > 10:
        output += f"\n... and {len(results) - 10} more."
    
    return output


def format_product_quantity(results: List[Dict], entities: Dict) -> str:
    """Format product quantity response."""
    if not results:
        product = entities.get("product", "the product")
        return f"No product found matching '{product}'."
    
    row = results[0]
    name = row.get("product_name", "Product")
    code = row.get("product_code", "")
    qty = format_value(row.get("total_quantity", 0))
    branches = row.get("branches_count", 0)
    
    return f"📦 {name} ({code})\n   Quantity: {qty} units\n   Available in {branches} branch(es)"


def format_product_list(results: List[Dict], entities: Dict) -> str:
    """Format product list response."""
    output = f"📋 Products ({len(results)} items):\n\n"
    for i, row in enumerate(results, 1):
        name = row.get("product_name", "")
        code = row.get("product_code", "")
        category = row.get("category_name", "-")
        unit = row.get("unit", "-")
        output += f"  {i}. {name} [{code}] - {category} ({unit})\n"
    return output


def format_product_info(results: List[Dict], entities: Dict) -> str:
    """Format product info response."""
    if not results:
        return "Product not found."
    
    row = results[0]
    output = f"📦 Product Details:\n"
    output += f"   Name: {row.get('product_name', '-')}\n"
    output += f"   Code: {row.get('product_code', '-')}\n"
    output += f"   Category: {row.get('category_name', '-')}\n"
    output += f"   Unit: {row.get('unit', '-')}\n"
    output += f"   Total Stock: {format_value(row.get('total_stock', 0))}\n"
    output += f"   Reorder Level: {row.get('reorder_level', '-')}\n"
    return output


def format_branch_list(results: List[Dict], entities: Dict) -> str:
    """Format branch list response."""
    output = f"🏪 Branches ({len(results)} total):\n\n"
    for i, row in enumerate(results, 1):
        name = row.get("branch_name", "")
        code = row.get("branch_code", "")
        city = row.get("city", "-")
        output += f"  {i}. {name} [{code}] - {city}\n"
    return output


def format_branch_info(results: List[Dict], entities: Dict) -> str:
    """Format branch info response."""
    if not results:
        return "Branch not found."
    
    row = results[0]
    output = f"🏪 Branch Details:\n"
    output += f"   Name: {row.get('branch_name', '-')}\n"
    output += f"   Code: {row.get('branch_code', '-')}\n"
    output += f"   City: {row.get('city', '-')}\n"
    output += f"   Address: {row.get('address', '-')}\n"
    output += f"   Phone: {row.get('phone', '-')}\n"
    output += f"   Manager: {row.get('manager_name', '-')}\n"
    return output


def format_inventory_list(results: List[Dict], entities: Dict) -> str:
    """Format inventory list response."""
    output = f"📦 Inventory ({len(results)} items):\n\n"
    for i, row in enumerate(results[:15], 1):
        name = row.get("product_name", "")
        qty = format_value(row.get("quantity", 0))
        price = format_value(row.get("selling_price", 0))
        output += f"  {i}. {name}: {qty} units @ ${price}\n"
    
    if len(results) > 15:
        output += f"\n... and {len(results) - 15} more items."
    return output


def format_sales_summary(results: List[Dict], entities: Dict) -> str:
    """Format sales summary response."""
    if not results:
        return "No sales data found."
    
    row = results[0]
    output = f"💰 Sales Summary:\n"
    
    if "transactions_count" in row:
        output += f"   Transactions: {row.get('transactions_count', 0)}\n"
    if "total_sales" in row:
        output += f"   Total Sales: ${format_value(row.get('total_sales', 0))}\n"
    if "average_sale" in row:
        output += f"   Average Sale: ${format_value(row.get('average_sale', 0))}\n"
    if "total_discounts" in row:
        output += f"   Total Discounts: ${format_value(row.get('total_discounts', 0))}\n"
    
    return output


def format_sales_by_branch(results: List[Dict], entities: Dict) -> str:
    """Format sales by branch response."""
    if not results:
        branch = entities.get("branch", "the branch")
        return f"No sales data found for '{branch}'."
    
    row = results[0]
    output = f"💰 Sales for {row.get('branch_name', 'Branch')}:\n"
    output += f"   Transactions: {row.get('transactions_count', 0)}\n"
    output += f"   Total Sales: ${format_value(row.get('total_sales', 0))}\n"
    return output


def format_user_list(results: List[Dict], entities: Dict) -> str:
    """Format user list response."""
    output = f"👥 Users ({len(results)} total):\n\n"
    for i, row in enumerate(results, 1):
        name = row.get("full_name", "")
        role = row.get("role", "-")
        branch = row.get("branch_name", "-")
        output += f"  {i}. {name} - {role} @ {branch}\n"
    return output


def format_user_count(results: List[Dict], entities: Dict) -> str:
    """Format user count response."""
    if not results:
        return "No user data found."
    
    row = results[0]
    output = f"👥 User Statistics:\n"
    output += f"   Total Users: {row.get('total_users', 0)}\n"
    output += f"   Admins: {row.get('admins', 0)}\n"
    output += f"   Managers: {row.get('managers', 0)}\n"
    output += f"   Cashiers: {row.get('cashiers', 0)}\n"
    return output


def format_category_list(results: List[Dict], entities: Dict) -> str:
    """Format category list response."""
    output = f"📂 Categories ({len(results)} total):\n\n"
    for i, row in enumerate(results, 1):
        name = row.get("category_name", "")
        count = row.get("products_count", 0)
        output += f"  {i}. {name} ({count} products)\n"
    return output


def format_count(results: List[Dict], entities: Dict) -> str:
    """Format simple count response."""
    if not results:
        return "Count: 0"
    
    row = results[0]
    # Get the first numeric value
    for key, value in row.items():
        if isinstance(value, (int, float, Decimal)):
            return f"Count: {int(value)}"
    
    return format_generic(results, entities)


def format_low_stock(results: List[Dict], entities: Dict) -> str:
    """Format low stock alert response."""
    if not results:
        return "✅ No low stock items found. All products are well stocked."
    
    output = f"⚠️ Low Stock Alert ({len(results)} items):\n\n"
    for i, row in enumerate(results, 1):
        name = row.get("product_name", "")
        current = format_value(row.get("current_stock", 0))
        min_level = row.get("min_stock_level", 0)
        output += f"  {i}. {name}: {current} units (min: {min_level})\n"
    return output
