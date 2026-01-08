import os
from typing import List, Tuple
import numpy as np

import chromadb
from chromadb.utils import embedding_functions
from dotenv import load_dotenv
from sentence_transformers import SentenceTransformer

# Try to import torch for tensor detection
try:
    import torch
    TORCH_AVAILABLE = True
except ImportError:
    TORCH_AVAILABLE = False

load_dotenv()


RAG_PATH = os.path.join(os.path.dirname(__file__), "rag_store")
COLLECTION_NAME = "branch_rag_local"  # Changed to use local embeddings


# Global model cache to avoid reloading
_model_cache = None

class LocalEmbeddingFunction(embedding_functions.EmbeddingFunction):
    """
    Local embedding function using sentence-transformers (no API calls, no quota limits).
    Uses 'all-MiniLM-L6-v2' model - fast and efficient for English/Arabic text.
    Properly handles PyTorch tensors and converts them to lists for ChromaDB.
    """
    def __init__(self):
        global _model_cache
        if _model_cache is None:
            # Load model once and cache it
            self.model = SentenceTransformer('all-MiniLM-L6-v2')
            _model_cache = self.model
        else:
            # Reuse cached model
            self.model = _model_cache
    
    def __call__(self, input_texts: List[str]) -> List[List[float]]:
        """
        Generate embeddings and ensure they are returned as lists of floats.
        Handles PyTorch tensors, NumPy arrays, and regular lists.
        This function MUST return List[List[float]] for ChromaDB compatibility.
        """
        # Generate embeddings locally (no API calls)
        # Use convert_to_numpy=True to get numpy arrays, then convert to lists
        embeddings = self.model.encode(input_texts, convert_to_numpy=True)
        
        # Step 1: Convert PyTorch tensors to NumPy arrays if needed
        if TORCH_AVAILABLE and isinstance(embeddings, torch.Tensor):
            embeddings = embeddings.detach().cpu().numpy()
        
        # Step 2: Ensure we have a NumPy array
        if not isinstance(embeddings, np.ndarray):
            # Try to convert to numpy
            if hasattr(embeddings, 'numpy'):
                embeddings = embeddings.numpy()
            elif hasattr(embeddings, 'cpu'):
                # PyTorch tensor on CPU
                embeddings = embeddings.cpu().numpy()
            else:
                # Try to convert to numpy array
                embeddings = np.array(embeddings)
        
        # Step 3: Convert NumPy array to list of lists
        # Ensure proper shape handling
        if embeddings.ndim == 1:
            # Single embedding (1D array) - wrap in list
            return [embeddings.tolist()]
        elif embeddings.ndim == 2:
            # Batch embeddings (2D array) - convert each row to list
            return [row.tolist() for row in embeddings]
        else:
            # Unexpected shape - flatten and wrap
            return [embeddings.flatten().tolist()]


def preload_model():
    """
    Preload the embedding model at startup to avoid delay on first question.
    This downloads/loads the model once, so all subsequent queries are fast.
    """
    global _model_cache
    if _model_cache is None:
        print("⏳ Loading embedding model (this happens once at startup)...")
        print("   First time download may take a few minutes (~90MB)...")
        _model_cache = SentenceTransformer('all-MiniLM-L6-v2')
        print("✅ Model loaded and ready!\n")
    return _model_cache


def get_client():
    """
    Return a persistent ChromaDB client pointing to rag_store.
    """
    os.makedirs(RAG_PATH, exist_ok=True)
    return chromadb.PersistentClient(path=RAG_PATH)


def get_collection():
    """
    Get (or create) the collection used for static RAG documents.
    Uses local sentence-transformers embeddings (no API calls, no quota limits).
    """
    client = get_client()
    # Use local embeddings - no API key needed
    embedding_fn = LocalEmbeddingFunction()

    return client.get_or_create_collection(
        name=COLLECTION_NAME,
        embedding_function=embedding_fn,
    )


def add_texts(texts: List[str], metadatas: List[dict]):
    """
    Add documents to the collection. IDs are auto-generated sequentially.
    """
    col = get_collection()
    ids = [f"doc_{i}" for i in range(len(texts))]
    col.add(documents=texts, metadatas=metadatas, ids=ids)


def similarity_search(query: str, k: int = 5) -> List[Tuple[str, dict]]:
    """
    Return top-k documents (text, metadata) similar to the query.
    """
    col = get_collection()
    res = col.query(query_texts=[query], n_results=k)
    docs = res.get("documents", [[]])[0]
    metas = res.get("metadatas", [[]])[0]
    return list(zip(docs, metas))
