"""
Rule-based Intent Detection Module.
Maps natural language questions to predefined intents using keywords and regex.
No ML models or external APIs required.
"""

import re
from typing import Tuple, Optional, Dict, List


# Intent definitions with keywords (English + Arabic)
INTENT_PATTERNS = {
    # Inventory/Stock queries
    "get_product_quantity": {
        "keywords": [
            "quantity", "stock", "how many", "count", "available",
            "كمية", "مخزون", "كم", "عدد", "متوفر", "قديش"
        ],
        "patterns": [
            r"(how many|what.*quantity|stock.*of|quantity.*of)",
            r"(كم|قديش|كمية).*(موجود|متوفر|بالمخزن)?",
        ],
        "requires": ["product"]
    },
    
    "get_branch_inventory": {
        "keywords": [
            "inventory", "branch stock", "products in branch",
            "مخزون الفرع", "منتجات الفرع", "بضاعة الفرع"
        ],
        "patterns": [
            r"(inventory|stock|products).*(in|at|for).*branch",
            r"(مخزون|منتجات|بضاعة).*فرع",
        ],
        "requires": ["branch"]
    },
    
    # Branch queries
    "list_branches": {
        "keywords": [
            "list branches", "all branches", "show branches", "branches",
            "الفروع", "كل الفروع", "عرض الفروع", "فروع"
        ],
        "patterns": [
            r"(list|show|all|what).*(branch|branches)",
            r"(عرض|كل|ما هي|شو).*الفروع",
        ],
        "requires": []
    },
    
    "get_branch_info": {
        "keywords": [
            "branch info", "branch details", "about branch",
            "معلومات الفرع", "تفاصيل الفرع", "عن الفرع"
        ],
        "patterns": [
            r"(info|details|about).*(branch)",
            r"(معلومات|تفاصيل|عن).*فرع",
        ],
        "requires": ["branch"]
    },
    
    # Product queries
    "list_products": {
        "keywords": [
            "list products", "all products", "show products",
            "المنتجات", "كل المنتجات", "عرض المنتجات"
        ],
        "patterns": [
            r"(list|show|all|what).*(product|products|items)",
            r"(عرض|كل|ما هي|شو).*المنتجات",
        ],
        "requires": []
    },
    
    "get_product_info": {
        "keywords": [
            "product info", "product details", "about product", "price",
            "معلومات المنتج", "تفاصيل المنتج", "سعر"
        ],
        "patterns": [
            r"(info|details|about|price).*(product)",
            r"(معلومات|تفاصيل|سعر).*منتج",
        ],
        "requires": ["product"]
    },
    
    "count_products": {
        "keywords": [
            "how many products", "total products", "number of products",
            "كم منتج", "عدد المنتجات", "مجموع المنتجات"
        ],
        "patterns": [
            r"(how many|total|count|number of).*(product|products)",
            r"(كم|عدد|مجموع).*منتج",
        ],
        "requires": []
    },
    
    # Category queries
    "list_categories": {
        "keywords": [
            "categories", "list categories", "all categories",
            "الفئات", "التصنيفات", "كل الفئات"
        ],
        "patterns": [
            r"(list|show|all|what).*(categor|categories)",
            r"(عرض|كل|ما هي).*الفئات",
        ],
        "requires": []
    },
    
    "products_in_category": {
        "keywords": [
            "products in category", "category products",
            "منتجات الفئة", "منتجات التصنيف"
        ],
        "patterns": [
            r"(products|items).*(in|under).*categor",
            r"منتجات.*(فئة|تصنيف)",
        ],
        "requires": ["category"]
    },
    
    # Sales queries
    "total_sales": {
        "keywords": [
            "total sales", "sales today", "daily sales", "revenue",
            "المبيعات", "مبيعات اليوم", "الإيرادات"
        ],
        "patterns": [
            r"(total|today|daily|all).*(sale|sales|revenue)",
            r"(مجموع|إجمالي|كل).*المبيعات",
        ],
        "requires": []
    },
    
    "sales_by_branch": {
        "keywords": [
            "sales by branch", "branch sales", "sales in branch",
            "مبيعات الفرع", "مبيعات فرع"
        ],
        "patterns": [
            r"(sales|revenue).*(by|for|in|at).*branch",
            r"مبيعات.*فرع",
        ],
        "requires": ["branch"]
    },
    
    "sales_by_product": {
        "keywords": [
            "sales of product", "product sales", "how many sold",
            "مبيعات المنتج", "كم بيع"
        ],
        "patterns": [
            r"(sales|sold).*(of|for).*product",
            r"(مبيعات|كم بيع).*منتج",
        ],
        "requires": ["product"]
    },
    
    # User queries
    "list_users": {
        "keywords": [
            "users", "list users", "all users", "employees",
            "المستخدمين", "الموظفين", "كل المستخدمين"
        ],
        "patterns": [
            r"(list|show|all|what).*(user|users|employee|employees)",
            r"(عرض|كل|ما هم).*المستخدمين",
        ],
        "requires": []
    },
    
    "users_by_role": {
        "keywords": [
            "cashiers", "managers", "admins", "users by role",
            "الكاشير", "المديرين", "المستلمين"
        ],
        "patterns": [
            r"(list|show|all|who).*(cashier|manager|admin|receiver)",
            r"(من|عرض).*الكاشير|المدير",
        ],
        "requires": ["role"]
    },
    
    "users_in_branch": {
        "keywords": [
            "users in branch", "branch staff", "employees in branch",
            "موظفين الفرع", "عمال الفرع"
        ],
        "patterns": [
            r"(users|employees|staff).*(in|at|for).*branch",
            r"(موظفين|عمال).*فرع",
        ],
        "requires": ["branch"]
    },
    
    # Low stock / Alerts
    "low_stock": {
        "keywords": [
            "low stock", "running out", "reorder", "need to order",
            "مخزون قليل", "نفاد", "إعادة طلب"
        ],
        "patterns": [
            r"(low|running out|need.*order|reorder)",
            r"(قليل|نفاد|إعادة طلب)",
        ],
        "requires": []
    },
    
    "expiring_products": {
        "keywords": [
            "expiring", "expired", "expiry", "about to expire",
            "منتهي الصلاحية", "قريب الانتهاء"
        ],
        "patterns": [
            r"(expir|expiry|expired)",
            r"(انتهاء|منتهي|قريب الانتهاء)",
        ],
        "requires": []
    },
}


def normalize_text(text: str) -> str:
    """Normalize text for better matching."""
    # Convert to lowercase
    text = text.lower()
    # Remove extra whitespace
    text = ' '.join(text.split())
    # Remove common punctuation
    text = re.sub(r'[؟?!.,;:\'\"]+', '', text)
    return text


def detect_intent(question: str) -> Tuple[Optional[str], float]:
    """
    Detect the intent of a user question using keywords and regex patterns.
    Returns (intent_name, confidence_score) or (None, 0) if no match.
    """
    normalized = normalize_text(question)
    best_intent = None
    best_score = 0.0
    
    for intent_name, intent_data in INTENT_PATTERNS.items():
        score = 0.0
        
        # Check keywords (each keyword match adds to score)
        keywords = intent_data.get("keywords", [])
        for keyword in keywords:
            if keyword.lower() in normalized:
                score += 0.3
        
        # Check regex patterns (pattern match adds more weight)
        patterns = intent_data.get("patterns", [])
        for pattern in patterns:
            if re.search(pattern, normalized, re.IGNORECASE):
                score += 0.5
        
        # Cap score at 1.0
        score = min(score, 1.0)
        
        if score > best_score:
            best_score = score
            best_intent = intent_name
    
    # Require minimum confidence
    if best_score < 0.3:
        return None, 0.0
    
    return best_intent, best_score


def get_required_entities(intent: str) -> List[str]:
    """Get list of required entities for an intent."""
    if intent in INTENT_PATTERNS:
        return INTENT_PATTERNS[intent].get("requires", [])
    return []


# Quick test
if __name__ == "__main__":
    test_questions = [
        "How many products are there?",
        "What is the quantity of Pepsi?",
        "List all branches",
        "Show me sales for today",
        "كم كمية البيبسي؟",
        "عرض كل الفروع",
        "Who are the cashiers?",
    ]
    
    for q in test_questions:
        intent, score = detect_intent(q)
        print(f"Q: {q}")
        print(f"   Intent: {intent}, Score: {score:.2f}")
        print()
