"""
Script to delete old ChromaDB collection and recreate with local embeddings.
Run this once to fix the embedding function conflict.
"""

import os
import chromadb
from chromadb.utils import embedding_functions
from dotenv import load_dotenv
from sentence_transformers import SentenceTransformer

load_dotenv()

RAG_PATH = os.path.join(os.path.dirname(__file__), "rag_store")
OLD_COLLECTION = "branch_rag"
NEW_COLLECTION = "branch_rag_local"


class LocalEmbeddingFunction(embedding_functions.EmbeddingFunction):
    def __init__(self):
        print("Loading local embedding model...")
        self.model = SentenceTransformer('all-MiniLM-L6-v2')
        print("✅ Model loaded!")
    
    def __call__(self, input_texts):
        embeddings = self.model.encode(input_texts, convert_to_numpy=False)
        return embeddings.tolist() if hasattr(embeddings, 'tolist') else list(embeddings)


def main():
    os.makedirs(RAG_PATH, exist_ok=True)
    client = chromadb.PersistentClient(path=RAG_PATH)
    
    # Try to delete old collection if it exists
    try:
        client.delete_collection(name=OLD_COLLECTION)
        print(f"✅ Deleted old collection: {OLD_COLLECTION}")
    except Exception as e:
        print(f"ℹ️  Old collection not found or already deleted: {e}")
    
    # Create new collection with local embeddings (no API key needed)
    embedding_fn = LocalEmbeddingFunction()
    
    try:
        client.delete_collection(name=NEW_COLLECTION)
        print(f"✅ Deleted existing {NEW_COLLECTION} collection")
    except:
        pass
    
    collection = client.create_collection(
        name=NEW_COLLECTION,
        embedding_function=embedding_fn,
    )
    
    print(f"✅ Created new collection: {NEW_COLLECTION} with local embeddings (sentence-transformers)")
    print("Now run: python generate_static_docs.py")


if __name__ == "__main__":
    main()
