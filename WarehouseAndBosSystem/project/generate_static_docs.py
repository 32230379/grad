"""
Generate static RAG documents (table descriptions, column meanings, business rules, and sample SQL hints)
and store their embeddings in ChromaDB (rag_store).
"""

from vector_store import add_texts


def build_documents():
    docs = []
    metas = []

    # Core tables descriptions
    core_tables = {
        "branches": "branches: branch_id PK, branch_code UNIQUE, branch_name, address, city, phone, email, manager_id, is_active.",
        "products": "products: product_id PK, product_code UNIQUE, product_name, description, category_id FK, unit, barcode, reorder_level, min_stock_level, is_active.",
        "categories": "categories: category_id PK, category_name, description, parent_category_id, is_active.",
        "branch_inventory": "branch_inventory: inventory_id PK, branch_id FK, product_id FK, batch_number, quantity, expiry_date, cost_price, selling_price, location, last_updated.",
        "sales_transactions": "sales_transactions: transaction_id PK, transaction_number UNIQUE, branch_id FK, sale_date, sale_time, cashier_id FK, subtotal, discount, tax, total_amount, payment_method, payment_status.",
        "sales_items": "sales_items: item_id PK, transaction_id FK -> sales_transactions, product_id FK -> products, batch_number, quantity, unit_price, discount, subtotal.",
    }
    for name, text in core_tables.items():
        docs.append(text)
        metas.append({"type": "table", "name": name})

    # Business rules (provided)
    rules = [
        "branch_inventory stores the quantity of each product in each branch.",
        "sales_items + sales_transactions contain the sold items and total sales.",
        "When a user asks 'كمية Pepsi بفرع صيدا؟' extract product=Pepsi, branch=Saida, query from branch_inventory.",
        "Branch name should map to branches.branch_name.",
        "Product name should map to products.product_name.",
    ]
    for i, rule in enumerate(rules):
        docs.append(rule)
        metas.append({"type": "business_rule", "id": i})

    # Sample SQL hints
    sql_hints = [
        "To get quantity of a product in a branch: SELECT bi.quantity FROM branch_inventory bi JOIN branches b ON bi.branch_id=b.branch_id JOIN products p ON bi.product_id=p.product_id WHERE b.branch_name=? AND p.product_name=?;",
        "To list total sales amount per branch per day: SELECT b.branch_name, st.sale_date, SUM(st.total_amount) total FROM sales_transactions st JOIN branches b ON st.branch_id=b.branch_id GROUP BY b.branch_name, st.sale_date;",
        "To get sold quantity of a product in a branch and date range: SELECT SUM(si.quantity) FROM sales_items si JOIN sales_transactions st ON si.transaction_id=st.transaction_id JOIN products p ON si.product_id=p.product_id JOIN branches b ON st.branch_id=b.branch_id WHERE p.product_name=? AND b.branch_name=? AND st.sale_date BETWEEN ? AND ?;",
    ]
    for i, hint in enumerate(sql_hints):
        docs.append(hint)
        metas.append({"type": "sql_hint", "id": i})

    return docs, metas


def main():
    docs, metas = build_documents()
    add_texts(docs, metas)
    print(f"Inserted {len(docs)} documents into Chroma collection.")


if __name__ == "__main__":
    main()
