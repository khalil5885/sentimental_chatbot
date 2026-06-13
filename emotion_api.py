from flask import Flask, request, jsonify
from transformers import pipeline

app = Flask(__name__)

# Load the emotion detection model (downloads on first run ~500MB)
print("Loading emotion model... This may take a minute on first run.")
classifier = pipeline(
    "text-classification",
    model="SamLowe/roberta-base-go_emotions",
    top_k=None,
    device=-1  # Use CPU. Set to 0 if you have a GPU
)
print("Model loaded successfully!")

@app.route('/detect', methods=['POST'])
def detect_emotion():
    data = request.get_json()
    text = data.get('text', '')
    
    if not text:
        return jsonify({'error': 'No text provided'}), 400
    
    # Run inference
    results = classifier(text)
    
    # Format response to match Hugging Face API structure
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
    return jsonify({'status': 'ok', 'model': 'SamLowe/roberta-base-go_emotions'})

if __name__ == '__main__':
    # Runs on localhost:5000
    app.run(host='127.0.0.1', port=5000, debug=False)