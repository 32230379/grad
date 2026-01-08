"""
Simple test script to verify RAG system is working.
"""

import sys
from app import answer_user_question

def test_simple():
    """Test with a simple question"""
    print("=" * 60)
    print("🧪 Testing RAG System")
    print("=" * 60)
    
    # Test question
    question = "قديش كمية Pepsi بفرع حاصبيا؟"
    print(f"\n❓ Question: {question}\n")
    print("🔄 Processing...\n")
    
    try:
        answer = answer_user_question(question)
        print("✅ Answer:")
        print(answer)
        print("\n" + "=" * 60)
        print("✅ Test completed successfully!")
        return True
    except Exception as e:
        print(f"\n❌ Error: {e}")
        import traceback
        traceback.print_exc()
        return False

if __name__ == "__main__":
    success = test_simple()
    sys.exit(0 if success else 1)
