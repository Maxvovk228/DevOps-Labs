import os
from flask import Flask, jsonify

app = Flask(__name__)

@app.route('/')
def home():
    return jsonify({
        "application": os.getenv("APP_NAME", "Flask App"),
        "version": "2.0",
        "environment": os.getenv("APP_ENV", "default"),
        "message": os.getenv("APP_MESSAGE", "Hello Kubernetes!")
    })

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000)
