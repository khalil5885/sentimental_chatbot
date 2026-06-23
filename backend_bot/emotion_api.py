import threading
from flask import Flask, request, jsonify
from transformers import pipeline

app = Flask(__name__)

# MULTILINGUAL model — supports French, English, Spanish, Arabic, Dutch, Turkish
MODEL_NAME = "AnasAlokla/multilingual_go_emotions"
classifier = None
model_error = None
model_lock = threading.Lock()

def load_model():
    global classifier, model_error

    if classifier is None:
        with model_lock:
            if classifier is None:
                print(f"Loading {MODEL_NAME}... This may take a minute on first run.", flush=True)
                try:
                    classifier = pipeline(
                        "text-classification",
                        model=MODEL_NAME,
                        top_k=None,
                        device=-1
                    )
                    model_error = None
                    print("Model loaded successfully!", flush=True)
                except Exception as exc:
                    model_error = str(exc)
                    print(f"Model failed to load: {model_error}", flush=True)
                    raise

    return classifier

def warm_model():
    try:
        load_model()
    except Exception:
        pass

@app.route('/detect', methods=['POST'])
def detect_emotion():
    data = request.get_json()
    text = data.get('text', '')
    
    if not text:
        return jsonify({'error': 'No text provided'}), 400
    
    # Run inference
    results = load_model()(text)
    
    # Format response — same structure as before for compatibility
    formatted = []
    for item in results[0]:
        formatted.append({
            'label': item['label'],
            'score': round(item['score'], 4)
        })
    
    # Sort by score descending
    formatted.sort(key=lambda x: x['score'], reverse=True)
    
    return jsonify(formatted)

@app.route('/health', methods=['GET'])
def health():
    return jsonify({
        'status': 'healthy',
        'model': MODEL_NAME,
        'model_loaded': classifier is not None,
        'model_error': model_error
    })

if __name__ == '__main__':
    threading.Thread(target=warm_model, daemon=True).start()
    app.run(host='0.0.0.0', port=5000, debug=False)