import os
from typing import Optional

import mysql.connector
from dotenv import load_dotenv

# Load environment variables from .env (should contain DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME)
load_dotenv()


def get_db_connection():
    """
    Create and return a MySQL connection using credentials from .env.
    This keeps credentials out of code and lets you manage them securely.
    """
    host = os.getenv("DB_HOST", "localhost")
    port = int(os.getenv("DB_PORT", "3306"))
    user = os.getenv("DB_USER", "root")
    password = os.getenv("DB_PASS", "")
    database = os.getenv("DB_NAME", "branch_system")

    return mysql.connector.connect(
        host=host,
        port=port,
        user=user,
        password=password,
        database=database,
        autocommit=True,
    )


def run_query(sql: str, params: Optional[tuple] = None):
    """
    Execute a SELECT (read-only) query and return rows as dictionaries.
    Intended for chatbot retrieval; avoids writes/transactions here.
    """
    # Debug: Print the SQL query before execution
    print(f"\n🔍 Executing SQL:\n{sql}\n")
    
    conn = get_db_connection()
    try:
        cursor = conn.cursor(dictionary=True)
        cursor.execute(sql, params or ())
        results = cursor.fetchall()
        print(f"📊 Results: {len(results)} row(s) returned\n")
        return results
    finally:
        cursor.close()
        conn.close()
