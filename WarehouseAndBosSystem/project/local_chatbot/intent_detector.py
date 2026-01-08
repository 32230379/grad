"""
Rule-based Intent Detection
Maps user questions to predefined intents using keywords and regex patterns.
No LLM, no API, no ML models - pure pattern matching.
"""

import re
from typing import Tuple, Optional, Dict, List

# Intent definitions with keywords (English and Arabic)
INTENTS = {
    # Inventory queries
    "get_product_quantity": {
        "keywords": [
            "quantity", "stock", "how many", "كمية", "كم", "مخزون",
            "available", "متوفر", "موجود", "عدد"
        ],
        "patterns": [
            r"(how many|quantity|stock|كمية|كم).*(product|item|منتج|صنف)",
            r"(product|item|منتج).*(quantity|stock|كمية|مخزون)",
            r"(available|متوفر|موجود).*(product|منتج)",
        ],
        "requires": ["product"],  # Required entities
    },
    
    "get_branch_inventory": {
        "keywords": [
            "inventory", "branch", "فرع", "مخزون", "جرد"
        ],
        "patterns": [
            r"(inventory|مخزون|جرد).*(branch|فرع)",
            r"(branch|فرع).*(inventory|مخزون|stock)",
            r"(what|ما|شو).*(branch|فرع).*(have|عند)",
        ],
        "requires": ["branch"],
    },
    
    # Product queries
    "list_products": {
        "keywords": [
            "list products", "all products", "show products",
            "المنتجات", "كل المنتجات", "عرض المنتجات"
        ],
        "patterns": [
            r"(list|show|all|عرض|كل).*(products|منتجات)",
            r"(what|ما).*(products|منتجات)",
        ],
        "requires": [],
    },
    
    "get_product_info": {
        "keywords": [
            "product info", "product details", "price", "سعر",
            "معلومات المنتج", "تفاصيل"
        ],
        "patterns": [
            r"(info|details|price|سعر|معلومات|تفاصيل).*(product|منتج)",
            r"(what is|ما هو|شو).*(price|سعر)",
        ],
        "requires": ["product"],
    },
    
    # Branch queries
    "list_branches": {
        "keywords": [
            "list branches", "all branches", "show branches",
            "الفروع", "كل الفروع", "عرض الفروع"
        ],
        "patterns": [
            r"(list|show|all|عرض|كل).*(branches|فروع)",
            r"(what|how many|ما|كم).*(branches|فروع)",
        ],
        "requires": [],
    },
    
    "get_branch_info": {
        "keywords": [
            "branch info", "branch details", "معلومات الفرع"
        ],
        "patterns": [
            r"(info|details|معلومات|تفاصيل).*(branch|فرع)",
            r"(where is|أين).*(branch|فرع)",
        ],
        "requires": ["branch"],
    },
    
    # Sales queries
    "get_sales_today": {
        "keywords": [
            "sales today", "today sales", "مبيعات اليوم"
        ],
        "patterns": [
            r"(sales|مبيعات).*(today|اليوم)",
            r"(today|اليوم).*(sales|مبيعات)",
            r"(how much|كم).*(sold|بعنا|مبيعات).*(today|اليوم)",
        ],
        "requires": [],
    },
    
    "get_sales_by_branch": {
        "keywords": [
            "sales branch", "branch sales", "مبيعات فرع"
        ],
        "patterns": [
            r"(sales|مبيعات).*(branch|فرع)",
            r"(branch|فرع).*(sales|مبيعات)",
        ],
        "requires": ["branch"],
    },
    
    "get_total_sales": {
        "keywords": [
            "total sales", "all sales", "إجمالي المبيعات", "كل المبيعات"
        ],
        "patterns": [
            r"(total|all|إجمالي|كل).*(sales|مبيعات)",
            r"(sales|مبيعات).*(total|إجمالي)",
        ],
        "requires": [],
    },
    
    # User queries
    "list_users": {
        "keywords": [
            "list users", "all users", "show users", "employees",
            "المستخدمين", "الموظفين", "العمال"
        ],
        "patterns": [
            r"(list|show|all|عرض|كل).*(users|مستخدمين|موظفين)",
            r"(who|من).*(works|يعمل)",
        ],
        "requires": [],
    },
    
    "get_users_by_role": {
        "keywords": [
            "cashier", "manager", "admin", "كاشير", "مدير"
        ],
        "patterns": [
            r"(list|show|who|من).*(cashier|manager|admin|كاشير|مدير)",
            r"(cashier|manager|admin|كاشير|مدير).*(users|موظفين)?",
        ],
        "requires": ["role"],
    },
    
    "get_users_by_branch": {
        "keywords": [
            "users branch", "employees branch", "موظفين فرع"
        ],
        "patterns": [
            r"(users|employees|موظفين).*(branch|فرع)",
            r"(who|من).*(works|يعمل).*(branch|فرع)",
        ],
        "requires": ["branch"],
    },
    
    # Category queries
    "list_categories": {
        "keywords": [
            "categories", "list categories", "الفئات", "التصنيفات"
        ],
        "patterns": [
            r"(list|show|all|عرض|كل).*(categories|فئات|تصنيفات)",
            r"(what|ما).*(categories|فئات)",
        ],
        "requires": [],
    },
    
    # Count queries
    "count_products": {
        "keywords": [
            "how many products", "count products", "كم منتج", "عدد المنتجات"
        ],
        "patterns": [
            r"(how many|count|كم|عدد).*(products|منتجات)",
        ],
        "requires": [],
    },
    
    "count_branches": {
        "keywords": [
            "how many branches", "count branches", "كم فرع", "عدد الفروع"
        ],
        "patterns": [
            r"(how many|count|كم|عدد).*(branches|فروع)",
        ],
        "requires": [],
    },
    
    "count_users": {
        "keywords": [
            "how many users", "count users", "كم مستخدم", "عدد الموظفين"
        ],
        "patterns": [
            r"(how many|count|كم|عدد).*(users|employees|مستخدمين|موظفين)",
        ],
        "requires": [],
    },
    
    # Low stock alerts
    "get_low_stock": {
        "keywords": [
            "low stock", "out of stock", "نفاد", "مخزون قليل", "running out"
        ],
        "patterns": [
            r"(low|out of|نفاد|قليل).*(stock|مخزون)",
            r"(products|منتجات).*(low|running out|نفاد)",
        ],
        "requires": [],
    },
}


def normalize_text(text: str) -> str:
    """Normalize text for matching (lowercase, remove extra spaces)."""
    text = text.lower().strip()
    text = re.sub(r'\s+', ' ', text)
    return text


def detect_intent(question: str) -> Tuple[Optional[str], float]:
    """
    Detect the intent from a user question.
    Returns (intent_name, confidence_score) or (None, 0) if no match.
    """
    normalized = normalize_text(question)
    
    best_intent = None
    best_score = 0.0
    
    for intent_name, intent_data in INTENTS.items():
        score = 0.0
        
        # Check keywords
        keywords = intent_data.get("keywords", [])
        keyword_matches = sum(1 for kw in keywords if kw.lower() in normalized)
        if keyword_matches > 0:
            score += keyword_matches * 0.3  # 0.3 points per keyword match
        
        # Check regex patterns
        patterns = intent_data.get("patterns", [])
        for pattern in patterns:
            if re.search(pattern, normalized, re.IGNORECASE):
                score += 0.5  # 0.5 points per pattern match
        
        # Update best match
        if score > best_score:
            best_score = score
            best_intent = intent_name
    
    # Normalize score to 0-1 range (cap at 1.0)
    confidence = min(best_score, 1.0)
    
    # Require minimum confidence threshold
    if confidence < 0.3:
        return None, 0.0
    
    return best_intent, confidence


def get_intent_requirements(intent: str) -> List[str]:
    """Get the required entities for an intent."""
    if intent in INTENTS:
        return INTENTS[intent].get("requires", [])
    return []


# Test function
if __name__ == "__main__":
    test_questions = [
        "How many products are there?",
        "What is the quantity of Pepsi?",
        "List all branches",
        "Show me today's sales",
        "Who are the cashiers?",
        "كم عدد الفروع؟",
        "ما هي كمية المنتج؟",
        "عرض كل المنتجات",
    ]
    
    print("Testing Intent Detection:\n")
    for q in test_questions:
        intent, conf = detect_intent(q)
        print(f"Q: {q}")
        print(f"   Intent: {intent}, Confidence: {conf:.2f}\n")
