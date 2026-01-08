"""
CLI Chat Interface for Local Chatbot.
Terminal-based interactive chat - no APIs required.
"""

from local_chatbot import answer_question, get_help


def main():
    """Main CLI chat loop."""
    print("=" * 60)
    print("🤖 Local Chatbot - Branch System Database")
    print("=" * 60)
    print("No external APIs - fully local!")
    print("Type 'help' for examples, 'exit' to quit.\n")
    
    while True:
        try:
            # Get user input
            question = input("❓ You: ").strip()
            
            if not question:
                continue
            
            # Check for exit commands
            if question.lower() in ['exit', 'quit', 'q', 'خروج']:
                print("👋 Goodbye!")
                break
            
            # Check for help command
            if question.lower() in ['help', '?', 'مساعدة']:
                print(get_help())
                continue
            
            # Get answer from local chatbot
            print("\n🔄 Processing...\n")
            answer = answer_question(question)
            print(f"🤖 Bot: {answer}\n")
            print("-" * 60)
            
        except KeyboardInterrupt:
            print("\n\n👋 Goodbye!")
            break
        except Exception as e:
            print(f"\n❌ Error: {e}\n")


if __name__ == "__main__":
    main()
