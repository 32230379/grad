# RAG Chatbot for Branch System Database

AI-powered chatbot that answers questions about the `branch_system` MySQL database using RAG (Retrieval-Augmented Generation) + SQL generation.

## 🚀 Quick Start

### 1. Install Dependencies
```bash
pip install -r requirements.txt
```

### 2. Setup Environment Variables
Make sure your `.env` file contains:
```
DB_HOST=localhost
DB_PORT=3306
DB_USER=root
DB_PASS=your_password
DB_NAME=branch_system
GEMINI_API_KEY=your_gemini_api_key
```

### 3. Generate Static RAG Documents (First Time Only)
```bash
python generate_static_docs.py
```
This creates embeddings for table descriptions, business rules, and SQL hints.

### 4. Ask Questions

**Single Question:**
```bash
python app.py
```

**Interactive Chat:**
```bash
python interactive_chat.py
```

## 📝 Example Questions

- `قديش كمية Pepsi بفرع حاصبيا؟`
- `كم عدد المنتجات في الفرع الرئيسي؟`
- `ما هي إجمالي المبيعات اليوم؟`
- `أعطني قائمة بجميع الفروع النشطة`

## 📁 Project Structure

```
project/
├── rag_store/              # ChromaDB storage (auto-created)
├── db_connection.py       # MySQL connection
├── vector_store.py         # ChromaDB operations
├── generate_static_docs.py # Build static RAG docs
├── sql_generator.py        # Generate SQL from questions
├── rag_engine.py          # Main RAG pipeline
├── app.py                 # Main entry point
├── interactive_chat.py    # Interactive terminal chat
├── requirements.txt       # Python dependencies
└── .env                   # Environment variables (not in git)
```

## 🔧 How It Works

1. **Static RAG**: Retrieves relevant context from ChromaDB (table schemas, business rules)
2. **SQL Generation**: Uses Google Gemini to generate SQL queries from natural language
3. **Query Execution**: Runs SQL on `branch_system` database
4. **Answer Summarization**: Uses Google Gemini to format results in Arabic

## ⚠️ Important Notes

- The system only executes **SELECT** queries (read-only)
- Make sure MySQL is running and accessible
- Google Gemini API key is required for embeddings and SQL generation
- Run `generate_static_docs.py` before first use
- Get your Gemini API key from: https://makersuite.google.com/app/apikey
