"""
Entity Extraction Module
Extracts entities (branch names, product names, roles, etc.) from user questions.
No LLM, no API - pure regex and keyword matching.
"""

import re
from typing import Dict, List, Optional

# Role mappings (English and Arabic)
ROLE_KEYWORDS = {
    "admin": ["admin", "administrator", "مدير النظام", "ادمن"],
    "manager": ["manager", "مدير", "مسؤول"],
    "cashier": ["cashier", "كاشير", "محاسب", "صراف"],
}

# Time period keywords
TIME_KEYWORDS = {
    "today": ["today", "اليوم", "هذا اليوم"],
    "yesterday": ["yesterday", "أمس", "البارحة"],
    "this_week": ["this week", "هذا الأسبوع"],
    "this_month": ["this month", "هذا الشهر"],
    "this_year": ["this year", "هذه السنة", "هذا العام"],
}


def normalize_text(text: str) -> str:
    """Normalize text for matching."""
    text = text.lower().strip()
    text = re.sub(r'\s+', ' ', text)
    return text


def extract_entities(question: str, db_connection=None) -> Dict[str, Optional[str]]:
    """
    Extract entities from the user question.
    If db_connection is provided, validates entities against database.
    
    Returns dict with keys: product, branch, role, category, time_period
    """
    normalized = normalize_text(question)
    entities = {
        "product": None,
        "branch": None,
        "role": None,
        "category": None,
        "time_period": None,
    }
    
    # Extract role
    entities["role"] = extract_role(normalized)
    
    # Extract time period
    entities["time_period"] = extract_time_period(normalized)
    
    # Extract product (if db_connection provided)
    if db_connection:
        entities["product"] = extract_product_from_db(normalized, db_connection)
        entities["branch"] = extract_branch_from_db(normalized, db_connection)
        entities["category"] = extract_category_from_db(normalized, db_connection)
    else:
        # Fallback: try to extract quoted strings or common patterns
        entities["product"] = extract_quoted_entity(normalized, "product")
        entities["branch"] = extract_quoted_entity(normalized, "branch")
    
    return entities


def extract_role(text: str) -> Optional[str]:
    """Extract role from text."""
    for role, keywords in ROLE_KEYWORDS.items():
        for kw in keywords:
            if kw.lower() in text:
                return role
    return None


def extract_time_period(text: str) -> Optional[str]:
    """Extract time period from text."""
    for period, keywords in TIME_KEYWORDS.items():
        for kw in keywords:
            if kw.lower() in text:
                return period
    return None


def extract_quoted_entity(text: str, entity_type: str) -> Optional[str]:
    """Extract entity from quoted strings in text."""
    # Look for quoted strings
    quoted = re.findall(r'"([^"]+)"|\'([^\']+)\'', text)
    if quoted:
        # Return first non-empty match
        for match in quoted:
            value = match[0] or match[1]
            if value:
                return value
    return None


def extract_product_from_db(text: str, db_connection) -> Optional[str]:
    """Extract product name by matching against database products."""
    try:
        cursor = db_connection.cursor(dictionary=True)
        cursor.execute("SELECT product_name, product_code FROM products WHERE is_active = 1")
        products = cursor.fetchall()
        cursor.close()
        
        # Check each product name against the text
        for product in products:
            name = product['product_name'].lower()
            code = product['product_code'].lower()
            
            # Check if product name or code appears in text
            if name in text or code in text:
                return product['product_name']
            
            # Check for partial matches (at least 3 chars)
            words = name.split()
            for word in words:
                if len(word) >= 3 and word in text:
                    return product['product_name']
        
        return None
    except Exception as e:
        print(f"Error extracting product: {e}")
        return None


def extract_branch_from_db(text: str, db_connection) -> Optional[str]:
    """Extract branch name by matching against database branches."""
    try:
        cursor = db_connection.cursor(dictionary=True)
        cursor.execute("SELECT branch_name, branch_code, city FROM branches WHERE is_active = 1")
        branches = cursor.fetchall()
        cursor.close()
        
        # Check each branch against the text
        for branch in branches:
            name = branch['branch_name'].lower()
            code = branch['branch_code'].lower()
            city = (branch['city'] or '').lower()
            
            if name in text or code in text or city in text:
                return branch['branch_name']
            
            # Check partial matches
            words = name.split()
            for word in words:
                if len(word) >= 3 and word in text:
                    return branch['branch_name']
        
        return None
    except Exception as e:
        print(f"Error extracting branch: {e}")
        return None


def extract_category_from_db(text: str, db_connection) -> Optional[str]:
    """Extract category name by matching against database categories."""
    try:
        cursor = db_connection.cursor(dictionary=True)
        cursor.execute("SELECT category_name FROM categories WHERE is_active = 1")
        categories = cursor.fetchall()
        cursor.close()
        
        for category in categories:
            name = category['category_name'].lower()
            if name in text:
                return category['category_name']
            
            # Check partial matches
            words = name.split()
            for word in words:
                if len(word) >= 3 and word in text:
                    return category['category_name']
        
        return None
    except Exception as e:
        print(f"Error extracting category: {e}")
        return None


# Test function
if __name__ == "__main__":
    test_texts = [
        "Who are the cashiers?",
        "Show me today's sales",
        "What is the quantity of 'Pepsi' in stock?",
        "List users in 'Main Branch'",
        "كم عدد الكاشير؟",
    ]
    
    print("Testing Entity Extraction:\n")
    for text in test_texts:
        entities = extract_entities(text)
        print(f"Text: {text}")
        print(f"   Entities: {entities}\n")
