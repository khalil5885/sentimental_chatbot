from flask import Flask, request, jsonify
from transformers import pipeline, MarianMTModel, MarianTokenizer
import threading

app = Flask(__name__)
classifier = None
tokenizer = None
mt_model = None
model_lock = threading.Lock()

def load_models():
    global classifier, tokenizer, mt_model
    print("Loading emotion model...")
    classifier = pipeline(
        "text-classification",
        model="SamLowe/roberta-base-go_emotions",
        top_k=None,
        device=-1
    )
    print("Emotion model loaded!")

    print("Loading French->English translation model...")
    model_name = "Helsinki-NLP/opus-mt-fr-en"
    tokenizer = MarianTokenizer.from_pretrained(model_name)
    mt_model = MarianMTModel.from_pretrained(model_name)
    print("All models loaded successfully!")

threading.Thread(target=load_models, daemon=True).start()

def translate_fr_to_en(text: str) -> str:
    inputs = tokenizer([text], return_tensors="pt", padding=True, truncation=True, max_length=512)
    translated = mt_model.generate(**inputs)
    return tokenizer.decode(translated[0], skip_special_tokens=True)

@app.route('/health', methods=['GET'])
def health():
    if classifier is None or mt_model is None:
        return jsonify({'status': 'loading'}), 503
    return jsonify({
        'status': 'ok',
        'emotion_model': 'SamLowe/roberta-base-go_emotions',
        'translation_model': 'Helsinki-NLP/opus-mt-fr-en',
    })

@app.route('/detect', methods=['POST'])
def detect_emotion():
    if classifier is None or mt_model is None:
        return jsonify({'error': 'Models still loading, please wait'}), 503

    data = request.get_json()
    text = data.get('text', '').strip()

    if not text:
        return jsonify({'error': 'No text provided'}), 400

    with model_lock:
        translated = translate_fr_to_en(text)
        results = classifier(translated)

    formatted = sorted([
        {
            'label': item['label'],
            'score': round(item['score'], 4),
        }
        for item in results[0]
    ], key=lambda x: x['score'], reverse=True)

    return jsonify({
        'results': formatted,
        'original_text': text,
        'translated_text': translated,
    })

if __name__ == '__main__':
    app.run(host='127.0.0.1', port=7000, debug=False, threaded=True)