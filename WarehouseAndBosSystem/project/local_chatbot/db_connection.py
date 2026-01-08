"""
Database Connection Module
Manages MySQL connection to branch_system database.
"""

import os
from typing import Optional, List, Dict, Any

import mysql.connector
from dotenv import load_dotenv

# Load environment variables
load_dotenv()


def get_db_connection():
    """
    Create and return a MySQL connection using credentials from .env.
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


def run_query(sql: str, params: Optional[tuple] = None, debug: bool = False) -> List[Dict[str, Any]]:
    """
    Execute a SELECT query and return rows as dictionaries.
    """
    if debug:
        print(f"\n🔍 Executing SQL:\n{sql}\n")
    
    conn = get_db_connection()
    try:
        cursor = conn.cursor(dictionary=True)
        cursor.execute(sql, params or ())
        results = cursor.fetchall()
        
        if debug:
            print(f"📊 Results: {len(results)} row(s) returned\n")
        
        return results
    except mysql.connector.Error as e:
        if debug:
            print(f"❌ SQL Error: {e}")
        raise e
    finally:
        cursor.close()
        conn.close()


def test_connection() -> bool:
    """Test if database connection works."""
    try:
        conn = get_db_connection()
        cursor = conn.cursor()
        cursor.execute("SELECT 1")
        cursor.fetchone()
        cursor.close()
        conn.close()
        return True
    except Exception as e:
        print(f"Database connection failed: {e}")
        return False


# Test function
if __name__ == "__main__":
    print("Testing database connection...")
    if test_connection():
        print("✅ Database connection successful!")
        
        # Test a simple query
        results = run_query("SELECT COUNT(*) as count FROM branches", debug=True)
        print(f"Branches count: {results[0]['count']}")
    else:
        print("❌ Database connection failed!")
