"""
Main entry to answer user questions via RAG + SQL.
"""

from rag_engine import answer_question


def answer_user_question(question: str) -> str:
    return answer_question(question)


if __name__ == "__main__":
    example = "قديش كمية Pepsi بفرع حاصبيا؟"
    print(answer_user_question(example))
