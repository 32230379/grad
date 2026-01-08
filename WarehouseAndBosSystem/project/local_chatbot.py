"""
Local Chatbot Engine.
Processes user questions using rule-based intent detection and SQL execution.
No external APIs, no ML models - fully local.
"""

from typing import Dict, Any, Optional
from intent_detector import detect_intent, get_required_entities
from entity_extractor import extract_entities
from query_templates import get_query
from db_connection import run_query


def format_results(rows: list, intent: str, entities: Dict, format_template: str) -> str:
    """Format SQL results into a human-readable response."""
    if not rows:
        return "No data found for your query."
    
    # Single result queries
    if len(rows) == 1:
        row = rows[0]
        
        # Try to format using template
        try:
            # Add count if needed
            if "{count}" in format_template:
                format_template = format_template.replace("{count}", "1")
            
            # Replace placeholders with actual values
            response = format_template
            for key, value in row.items():
                placeholder = "{" + key + "}"
                if placeholder in response:
                    response = response.replace(placeholder, str(value) if value else "N/A")
            
            # Add entity values
            for key, value in entities.items():
                placeholder = "{" + key + "}"
                if placeholder in response:
                    response = response.replace(placeholder, str(value) if value else "")
            
            # Add details
            details = []
            for key, value in row.items():
                if value is not None:
                    details.append(f"• {key.replace('_', ' ').title()}: {value}")
            
            if details:
                response += "\n\n" + "\n".join(details)
            
            return response
        except:
            pass
    
    # Multiple results - format as table-like output
    count = len(rows)
    response = format_template.replace("{count}", str(count))
    
    # Add entity values
    for key, value in entities.items():
        placeholder = "{" + key + "}"
        if placeholder in response:
            response = response.replace(placeholder, str(value) if value else "")
    
    response += "\n"
    
    # Show first few results
    max_show = min(10, count)
    for i, row in enumerate(rows[:max_show]):
        line_parts = []
        for key, value in row.items():
            if value is not None:
                line_parts.append(f"{key}: {value}")
        response += f"\n{i+1}. " + " | ".join(line_parts[:4])  # Show max 4 columns
    
    if count > max_show:
        response += f"\n\n... and {count - max_show} more."
    
    return response


def answer_question(question: str) -> str:
    """
    Main entry point for the local chatbot.
    Takes a natural language question and returns an answer from the database.
    """
    # Step 1: Detect intent
    intent, confidence = detect_intent(question)
    
    if not intent:
        return (
            "I'm sorry, I didn't understand your question. "
            "Try asking about:\n"
            "• Products (list, quantity, info)\n"
            "• Branches (list, info, inventory)\n"
            "• Sales (total, by branch, by product)\n"
            "• Users (list, by role, by branch)\n"
            "• Low stock or expiring products"
        )
    
    # Step 2: Extract entities
    entities = extract_entities(question, intent)
    
    # Step 3: Check required entities
    required = get_required_entities(intent)
    missing = [r for r in required if not entities.get(r)]
    
    if missing:
        return (
            f"I understood you want to know about '{intent.replace('_', ' ')}', "
            f"but I need more information: {', '.join(missing)}.\n"
            f"Please specify the {', '.join(missing)} in your question."
        )
    
    # Step 4: Get SQL query
    sql, params, format_template = get_query(intent, entities)
    
    if not sql:
        return f"Sorry, I don't have a query for '{intent}'."
    
    # Step 5: Execute query
    try:
        if params:
            rows = run_query(sql, params)
        else:
            rows = run_query(sql)
    except Exception as e:
        return f"Database error: {str(e)}"
    
    # Step 6: Format and return results
    return format_results(rows, intent, entities, format_template)


def get_help() -> str:
    """Return help message with example questions."""
    return """
📚 **Local Chatbot - Help**

I can answer questions about your branch_system database.
Here are some examples:

**Products:**
• How many products are there?
• List all products
• What is the quantity of Pepsi?
• Show products in Electronics category

**Branches:**
• List all branches
• Show inventory for Main Branch
• What is the info for branch Main?

**Sales:**
• What are the total sales?
• Total sales today
• Sales for Main Branch
• How many units of Pepsi were sold?

**Users:**
• List all users
• Show all cashiers
• Who works at Main Branch?

**Alerts:**
• Show low stock products
• What products are expiring soon?

**Tips:**
• Use product/branch names from your database
• Be specific in your questions
• Type 'help' to see this message again
"""


# Quick test
if __name__ == "__main__":
    test_questions = [
        "How many products are there?",
        "List all branches",
        "Show all cashiers",
        "What products are low in stock?",
    ]
    
    for q in test_questions:
        print(f"Q: {q}")
        print(f"A: {answer_question(q)}")
        print("-" * 50)
