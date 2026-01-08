"""
Temporary script to list all available Gemini models that support generateContent.
Run this to find the exact model names you can use.
"""

import os
import google.generativeai as genai
from dotenv import load_dotenv

load_dotenv()

def main():
    # Get API key from environment
    api_key = os.getenv("GEMINI_API_KEY")
    if not api_key:
        print("❌ Error: GEMINI_API_KEY not found in .env file")
        return
    
    # Configure Gemini
    genai.configure(api_key=api_key)
    
    print("=" * 70)
    print("🔍 Listing all available Gemini models...")
    print("=" * 70)
    print()
    
    try:
        # List all models
        models = genai.list_models()
        
        # Filter models that support generateContent
        generate_content_models = []
        
        for model in models:
            # Check if model supports generateContent
            if 'generateContent' in model.supported_generation_methods:
                generate_content_models.append(model)
        
        if not generate_content_models:
            print("❌ No models found that support generateContent")
            return
        
        print(f"✅ Found {len(generate_content_models)} model(s) that support generateContent:\n")
        print("-" * 70)
        
        for i, model in enumerate(generate_content_models, 1):
            print(f"{i}. Model Name: {model.name}")
            print(f"   Display Name: {model.display_name}")
            print(f"   Description: {model.description}")
            print(f"   Supported Methods: {', '.join(model.supported_generation_methods)}")
            print()
        
        print("-" * 70)
        print("\n📋 Copy these exact model names to use in your code:")
        print()
        for model in generate_content_models:
            # Extract just the model ID (e.g., "gemini-1.5-flash-001" from "models/gemini-1.5-flash-001")
            model_id = model.name.split('/')[-1] if '/' in model.name else model.name
            print(f'   "{model.name}"  # or just "{model_id}"')
        
        print()
        print("=" * 70)
        print("💡 Recommended: Use the shortest model name that works")
        print("=" * 70)
        
    except Exception as e:
        print(f"❌ Error listing models: {e}")
        print("\nTroubleshooting:")
        print("1. Check that your GEMINI_API_KEY is correct in .env")
        print("2. Check your internet connection")
        print("3. Verify your API key has access to Gemini models")

if __name__ == "__main__":
    main()
