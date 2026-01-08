import json
import os
import time
from decimal import Decimal
from datetime import date, datetime
from typing import List

import google.generativeai as genai
from dotenv import load_dotenv

from db_connection import run_query
from sql_generator import generate_sql
from vector_store import similarity_search

load_dotenv()

# Models to try (will rotate on quota errors)
AVAILABLE_MODELS = [
    "gemini-2.5-flash",
    "gemini-2.0-flash",
    "gemini-2.0-flash-lite",
    "gemini-flash-latest",
    "gemini-2.5-pro",
]

# Track which model to use next
_current_model_index = 0


class CustomJSONEncoder(json.JSONEncoder):
    """Custom JSON encoder to handle Decimal, date, and datetime types."""
    def default(self, obj):
        if isinstance(obj, Decimal):
            return float(obj)
        if isinstance(obj, (date, datetime)):
            return obj.isoformat()
        return super().default(obj)


def build_context(question: str, k: int = 5) -> List[str]:
    """
    Retrieve top-k relevant static docs from Chroma and return as list of strings.
    """
    hits = similarity_search(question, k=k)
    return [doc for doc, _ in hits]


def _call_with_retry(prompt: str, max_retries: int = 3) -> str:
    """Call Gemini API with retry logic and model rotation on quota errors."""
    global _current_model_index
    
    api_key = os.getenv("GEMINI_API_KEY")
    if not api_key:
        raise RuntimeError("GEMINI_API_KEY not found in environment.")
    genai.configure(api_key=api_key)
    
    for attempt in range(max_retries * len(AVAILABLE_MODELS)):
        model_name = AVAILABLE_MODELS[_current_model_index % len(AVAILABLE_MODELS)]
        
        try:
            model = genai.GenerativeModel(model_name)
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
                _current_model_index = (_current_model_index + 1) % len(AVAILABLE_MODELS)
                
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
        f"All models exhausted or quota exceeded. Please wait a few minutes or upgrade your API plan."
    )


def summarize_answer(question: str, sql: str, rows: List[dict]) -> str:
    """
    Use LLM to summarize SQL result into a concise English answer.
    """
    rows_json = json.dumps(rows, ensure_ascii=False, cls=CustomJSONEncoder)
    system_prompt = "You are an assistant that provides short and accurate answers in English based on SQL results."
    user_prompt = f"""Question: {question}
Executed query:
{sql}
Results (JSON):
{rows_json}

Write a brief answer in English that gives the user the requested values. If there are no results, explain that no data was found."""

    full_prompt = f"""{system_prompt}

{user_prompt}"""

    return _call_with_retry(full_prompt)


def answer_question(question: str) -> str:
    """
    Full RAG + SQL pipeline:
    1) استرجاع سياقات ثابتة من Chroma.
    2) توليد SQL.
    3) تنفيذ SQL على قاعدة branch_system.
    4) تلخيص النتائج بالعربية.
    """
    contexts = build_context(question, k=6)
    sql = generate_sql(question, contexts)
    try:
        rows = run_query(sql)
    except Exception as e:
        return f"حدث خطأ أثناء تنفيذ الاستعلام: {e}"

    return summarize_answer(question, sql, rows)
