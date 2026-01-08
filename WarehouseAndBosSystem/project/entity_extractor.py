"""
Entity Extraction Module.
Extracts entities (product names, branch names, roles, etc.) from user questions.
Uses pattern matching and database lookups - no ML models.
"""

import re
from typing import Dict, Optional, List
from db_connection import run_query


# Role mappings (English + Arabic)
ROLE_MAPPINGS = {
    "admin": ["admin", "administrator", "مدير", "أدمن"],
    "manager": ["manager", "مدير", "مدير الفرع"],
    "cashier": ["cashier", "كاشير", "محاسب", "صراف"],
    "receiver": ["receiver", "مستلم", "استلام"],
}

# Common words to ignore when extracting entities
STOP_WORDS = {
    "the", "a", "an", "in", "at", "for", "of", "to", "is", "are", "what", "how",
    "many", "much", "show", "list", "get", "find", "tell", "me", "please",
    "quantity", "stock", "inventory", "sales", "total", "all", "branch", "product",
    "في", "من", "الى", "على", "هل", "كم", "ما", "هو", "هي", "عرض", "كل",
    "المخزون", "الكمية", "المبيعات", "الفرع", "المنتج"
}


def extract_entities(question: str, intent: str) -> Dict[str, Optional[str]]:
    """
    Extract entities from a question based on the detected intent.
    Returns a dictionary of entity types to their values.
    """
    entities = {}
    normalized = question.lower()
    
    # Extract based on what the intent requires
    if "product" in intent or "quantity" in intent or "sales_by_product" in intent:
        entities["product"] = extract_product_name(question)
    
    if "branch" in intent or "inventory" in intent or "users_in_branch" in intent:
        entities["branch"] = extract_branch_name(question)
    
    if "category" in intent:
        entities["category"] = extract_category_name(question)
    
    if "role" in intent or "users_by_role" in intent:
        entities["role"] = extract_role(question)
    
    if "date" in intent or "sales" in intent:
        entities["date"] = extract_date(question)
    
    return entities


def extract_product_name(question: str) -> Optional[str]:
    """Extract product name from question."""
    # Try to find product by matching against database
    try:
        products = run_query("SELECT product_name, product_code FROM products")
        normalized = question.lower()
        
        for product in products:
            name = product["product_name"].lower()
            code = product.get("product_code", "").lower()
            
            # Check if product name or code is in the question
            if name in normalized or code in normalized:
                return product["product_name"]
            
            # Check for partial match (at least 3 characters)
            words = name.split()
            for word in words:
                if len(word) >= 3 and word in normalized:
                    return product["product_name"]
    except:
        pass
    
    # Fallback: Try to extract quoted text or capitalized words
    quoted = re.findall(r'["\']([^"\']+)["\']', question)
    if quoted:
        return quoted[0]
    
    # Try to find after common phrases
    patterns = [
        r"(?:of|for|about|quantity of|stock of)\s+(\w+(?:\s+\w+)?)",
        r"(\w+(?:\s+\w+)?)\s+(?:stock|quantity|inventory)",
        r"(?:كمية|مخزون)\s+(\w+)",
    ]
    for pattern in patterns:
        match = re.search(pattern, question, re.IGNORECASE)
        if match:
            extracted = match.group(1).strip()
            if extracted.lower() not in STOP_WORDS:
                return extracted
    
    return None


def extract_branch_name(question: str) -> Optional[str]:
    """Extract branch name from question."""
    # Try to find branch by matching against database
    try:
        branches = run_query("SELECT branch_name, branch_code FROM branches")
        normalized = question.lower()
        
        for branch in branches:
            name = branch["branch_name"].lower()
            code = branch.get("branch_code", "").lower()
            
            # Check if branch name or code is in the question
            if name in normalized or code in normalized:
                return branch["branch_name"]
            
            # Check for partial match
            words = name.split()
            for word in words:
                if len(word) >= 3 and word in normalized:
                    return branch["branch_name"]
    except:
        pass
    
    # Try to extract after "branch" keyword
    patterns = [
        r"(?:branch|at|in|for)\s+(\w+(?:\s+\w+)?)",
        r"(\w+)\s+branch",
        r"(?:فرع|في فرع)\s+(\w+)",
    ]
    for pattern in patterns:
        match = re.search(pattern, question, re.IGNORECASE)
        if match:
            extracted = match.group(1).strip()
            if extracted.lower() not in STOP_WORDS:
                return extracted
    
    return None


def extract_category_name(question: str) -> Optional[str]:
    """Extract category name from question."""
    try:
        categories = run_query("SELECT category_name FROM categories")
        normalized = question.lower()
        
        for category in categories:
            name = category["category_name"].lower()
            if name in normalized:
                return category["category_name"]
    except:
        pass
    
    # Try patterns
    patterns = [
        r"(?:category|in|under)\s+(\w+(?:\s+\w+)?)",
        r"(?:فئة|تصنيف)\s+(\w+)",
    ]
    for pattern in patterns:
        match = re.search(pattern, question, re.IGNORECASE)
        if match:
            extracted = match.group(1).strip()
            if extracted.lower() not in STOP_WORDS:
                return extracted
    
    return None


def extract_role(question: str) -> Optional[str]:
    """Extract user role from question."""
    normalized = question.lower()
    
    for role, keywords in ROLE_MAPPINGS.items():
        for keyword in keywords:
            if keyword.lower() in normalized:
                return role
    
    return None


def extract_date(question: str) -> Optional[str]:
    """Extract date from question. Returns SQL date format or keyword."""
    normalized = question.lower()
    
    # Check for relative dates
    if any(word in normalized for word in ["today", "اليوم"]):
        return "CURDATE()"
    if any(word in normalized for word in ["yesterday", "أمس", "البارحة"]):
        return "DATE_SUB(CURDATE(), INTERVAL 1 DAY)"
    if any(word in normalized for word in ["this week", "هذا الأسبوع"]):
        return "WEEK"
    if any(word in normalized for word in ["this month", "هذا الشهر"]):
        return "MONTH"
    if any(word in normalized for word in ["this year", "هذه السنة"]):
        return "YEAR"
    
    # Try to find date pattern (YYYY-MM-DD or DD/MM/YYYY)
    date_patterns = [
        r"(\d{4}-\d{2}-\d{2})",
        r"(\d{2}/\d{2}/\d{4})",
    ]
    for pattern in date_patterns:
        match = re.search(pattern, question)
        if match:
            return match.group(1)
    
    return None


# Quick test
if __name__ == "__main__":
    test_cases = [
        ("What is the quantity of Pepsi in Main Branch?", "get_product_quantity"),
        ("Show me all cashiers", "users_by_role"),
        ("Total sales today", "total_sales"),
        ("كم كمية البيبسي بفرع صيدا؟", "get_product_quantity"),
    ]
    
    for question, intent in test_cases:
        entities = extract_entities(question, intent)
        print(f"Q: {question}")
        print(f"   Intent: {intent}")
        print(f"   Entities: {entities}")
        print()
