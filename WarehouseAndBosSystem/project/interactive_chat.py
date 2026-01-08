"""
Interactive terminal chat for asking questions to the RAG system.
Run this after generating static docs with: python generate_static_docs.py
"""

from app import answer_user_question
from vector_store import preload_model


def main():
    print("=" * 60)
    print("🤖 RAG Chatbot - Branch System Database")
    print("=" * 60)
    
    # Preload model at startup (downloads/loads once, then all queries are fast)
    preload_model()
    
    print("Type your questions in Arabic (or English).")
    print("Type 'exit' or 'quit' to stop.\n")
    
    while True:
        try:
            question = input("❓ Your question: ").strip()
            
            if not question:
                continue
                
            if question.lower() in ['exit', 'quit', 'خروج']:
                print("👋 Goodbye!")
                break
            
            print("\n🔄 Processing...")
            answer = answer_user_question(question)
            print(f"\n✅ Answer:\n{answer}\n")
            print("-" * 60)
            
        except KeyboardInterrupt:
            print("\n\n👋 Goodbye!")
            break
        except Exception as e:
            print(f"\n❌ Error: {e}\n")


if __name__ == "__main__":
    main()
