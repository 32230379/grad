
import os
import time
from typing import List

import google.generativeai as genai
from dotenv import load_dotenv

load_dotenv()

# Models to try (will rotate on quota errors)
AVAILABLE_MODELS = [
    "gemini-2.5-flash",
    "gemini-2.0-flash",
    "gemini-2.0-flash-lite",
    "gemini-flash-latest",
    "gemini-2.5-pro",
]

# Track which model to use next (rotate on quota errors)
_current_model_index = 0


SYSTEM_SQL_PROMPT = """You are an expert SQL assistant. Use the following schema to write safe, read-only queries:
- Main tables: branches(branch_id, branch_name, branch_code, city, ...),
  products(product_id, product_code, product_name, category_id, ...),
  categories(category_id, category_name, ...),
  branch_inventory(inventory_id, branch_id, product_id, batch_number, quantity, expiry_date, cost_price, selling_price, location, last_updated),
  sales_transactions(transaction_id, transaction_number, branch_id, sale_date, sale_time, cashier_id, subtotal, discount, tax, total_amount, payment_method, payment_status),
  sales_items(item_id, transaction_id, product_id, batch_number, quantity, unit_price, discount, subtotal).
- Join branches via branches.branch_id, products via products.product_id.
- Do NOT use DML/DDL (no INSERT/UPDATE/DELETE/ALTER).
- Keep queries simple and safe.
- Assume MySQL syntax.

IMPORTANT SEARCH RULES:
- For text fields (names, descriptions), ALWAYS use LIKE with wildcards for partial matching.
- Use LIKE '%value%' instead of = 'value' for product_name, branch_name, category_name, etc.
- Make searches case-insensitive using LIKE (MySQL LIKE is case-insensitive by default).
- Example: WHERE product_name LIKE '%pepsi%' instead of WHERE product_name = 'Pepsi'
- Example: WHERE branch_name LIKE '%main%' instead of WHERE branch_name = 'Main Branch'
- For numeric IDs, you can use exact matching with =.
"""


def _get_model():
    """Get the current model, rotating through available models."""
    global _current_model_index
    
    api_key = os.getenv("GEMINI_API_KEY")
    if not api_key:
        raise RuntimeError("GEMINI_API_KEY not found in environment.")
    genai.configure(api_key=api_key)
    
    model_name = AVAILABLE_MODELS[_current_model_index % len(AVAILABLE_MODELS)]
    return genai.GenerativeModel(model_name), model_name


def _rotate_model():
    """Rotate to the next model (called on quota errors)."""
    global _current_model_index
    _current_model_index = (_current_model_index + 1) % len(AVAILABLE_MODELS)


def _call_with_retry(prompt: str, max_retries: int = 3) -> str:
    """Call Gemini API with retry logic and model rotation on quota errors."""
    global _current_model_index
    
    for attempt in range(max_retries * len(AVAILABLE_MODELS)):
        try:
            model, model_name = _get_model()
            resp = model.generate_content(prompt)
            
            # Get content from response
            if hasattr(resp, 'text'):
                return resp.text.strip()
            elif hasattr(resp, 'candidates') and len(resp.candidates) > 0:
                return resp.candidates[0].content.parts[0].text.strip()
            else:
                return str(resp).strip()
                
        except Exception as e:
            error_str = str(e).lower()
            
            # Check if it's a quota/rate limit error
            if '429' in str(e) or 'quota' in error_str or 'rate' in error_str:
                print(f"⚠️  Quota exceeded for {model_name}, trying next model...")
                _rotate_model()
                
                # Wait longer for quota errors (10 seconds), shorter for rate limits (4 seconds)
                if '429' in str(e) or 'quota' in error_str:
                    wait_time = 10
                    print(f"⏳ Waiting {wait_time} seconds before retry (quota error)...")
                else:
                    wait_time = 4
                    print(f"⏳ Waiting {wait_time} seconds before retry...")
                
                time.sleep(wait_time)
                continue
            else:
                # For other errors, raise immediately
                raise e
    
    raise RuntimeError(
        f"All models exhausted or quota exceeded. Tried: {', '.join(AVAILABLE_MODELS)}. "
        f"Please wait a few minutes or upgrade your API plan."
    )


def generate_sql(question: str, contexts: List[str]) -> str:
    """
    Generate a SQL SELECT statement based on the natural language question and RAG contexts.
    """
    context_block = "\n".join(contexts)
    user_prompt = f"""Context:
{context_block}

Question: {question}

Give me a single SQL statement (SELECT only) that retrieves the answer. Do not include any explanation."""

    full_prompt = f"""{SYSTEM_SQL_PROMPT}

{user_prompt}"""

    # Call with retry logic and model rotation
    sql = _call_with_retry(full_prompt)
    
    # In case the model wraps SQL in code fences, strip them.
    if sql.startswith("```"):
        sql = sql.strip("`").strip()
        if sql.lower().startswith("sql"):
            sql = sql[3:].strip()
    return sql
