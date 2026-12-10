import cv2
import os
import numpy as np
import imutils
from flask import Flask, jsonify, Response
from flask_cors import CORS

app = Flask(__name__)
CORS(app)

DATAPATH = os.path.join(os.getcwd(), "data")
faceClassif = cv2.CascadeClassifier(cv2.data.haarcascades + 'haarcascade_frontalface_default.xml')

# Variables globales de control
ultimo_usuario_detectado = "unknown"
estado_sistema = {"registro": "esperando", "nombre_registro": "", "contador": 0}

def entrenar_modelo():
    if not os.path.exists(DATAPATH): return False
    peopleList = os.listdir(DATAPATH)
    labels, facesData, label = [], [], 0
    for nameDir in peopleList:
        personPath = os.path.join(DATAPATH, nameDir)
        for fileName in os.listdir(personPath):
            labels.append(label)
            facesData.append(cv2.imread(os.path.join(personPath, fileName), 0))
        label += 1
    if len(facesData) == 0: return False
    
    face_recognizer = cv2.face.LBPHFaceRecognizer_create()
    face_recognizer.train(facesData, np.array(labels))
    face_recognizer.write('modeloAsistencia.xml')
    return True

def generar_frames():
    global ultimo_usuario_detectado, estado_sistema
    
    if os.path.exists('modeloAsistencia.xml'):
        imagePaths = os.listdir(DATAPATH)
        face_recognizer = cv2.face.LBPHFaceRecognizer_create()
        face_recognizer.read('modeloAsistencia.xml')
    else:
        face_recognizer = None

    cap = cv2.VideoCapture(0, cv2.CAP_DSHOW)
    
    while True:
        ret, frame = cap.read()
        if not ret: break
        
        frame = imutils.resize(frame, width=640)
        gray = cv2.cvtColor(frame, cv2.COLOR_BGR2GRAY)
        faces = faceClassif.detectMultiScale(gray, 1.3, 5)
        
        for (x, y, w, h) in faces:
            # --- MODO REGISTRO EN VIVO ---
            if estado_sistema["registro"] == "capturando" and estado_sistema["contador"] < 100:
                personPath = os.path.join(DATAPATH, estado_sistema["nombre_registro"])
                rostro_guardar = frame[y:y+h, x:x+w]
                rostro_guardar = cv2.resize(rostro_guardar, (100, 100), interpolation=cv2.INTER_CUBIC)
                
                # Guarda la foto directo desde el flujo de video activo
                foto_path = os.path.join(personPath, f'rostro_{estado_sistema["contador"]}.jpg')
                cv2.imwrite(foto_path, rostro_guardar)
                estado_sistema["contador"] += 1
                
                # Dibujamos recuadro rojo de captura
                cv2.rectangle(frame, (x, y), (x+w, y+h), (0, 0, 255), 2)
                cv2.putText(frame, f"Capturando: {estado_sistema['contador']}/100", (x, y-10), 
                            cv2.FONT_HERSHEY_SIMPLEX, 0.8, (0, 0, 255), 2)
            
            # --- MODO IDENTIFICACIÓN NORMAL ---
            else:
                cv2.rectangle(frame, (x, y), (x+w, y+h), (0, 255, 0), 2)
                if face_recognizer is not None:
                    rostro = gray[y:y+h, x:x+w]
                    rostro = cv2.resize(rostro, (100, 100), interpolation=cv2.INTER_CUBIC)
                    try:
                        result = face_recognizer.predict(rostro)
                        if result[1] < 80:
                            nombre_detectado = imagePaths[result[0]]
                            ultimo_usuario_detectado = nombre_detectado
                            cv2.putText(frame, f"{nombre_detectado}", (x, y-10), 
                                        cv2.FONT_HERSHEY_SIMPLEX, 0.8, (0, 255, 0), 2)
                        else:
                            cv2.putText(frame, "Desconocido", (x, y-10), 
                                        cv2.FONT_HERSHEY_SIMPLEX, 0.8, (0, 0, 255), 2)
                    except:
                        pass
                        
        # Si ya se completaron las 100 fotos del nuevo registro, entrena el modelo
        if estado_sistema["registro"] == "capturando" and estado_sistema["contador"] >= 100:
            estado_sistema["registro"] = "entrenando"
            entrenar_modelo()
            estado_sistema["registro"] = "finalizado"

        ret, buffer = cv2.imencode('.jpg', frame)
        if not ret: continue
        frame_bytes = buffer.tobytes()
        
        yield (b'--frame\r\n'
               b'Content-Type: image/jpeg\r\n\r\n' + frame_bytes + b'\r\n')
               
    cap.release()

@app.route('/')
def index():
    return jsonify({"status": "running", "message": "Microservicio Activo"}), 200

@app.route('/video_feed')
def video_feed():
    return Response(generar_frames(), mimetype='multipart/x-mixed-replace; boundary=frame')

@app.route('/api/identificar')
def identificar_rostro():
    global ultimo_usuario_detectado
    user = ultimo_usuario_detectado
    
    # Si detectó a alguien válido, lo retornamos y limpiamos el estado inmediato
    if user and user != "unknown":
        ultimo_usuario_detectado = "unknown"
        response = jsonify({"usuario": user})
    else:
        response = jsonify({"usuario": "unknown"})
        
    # Forzar a que el navegador de Laragon no guarde en caché el resultado de la petición
    response.headers["Cache-Control"] = "no-cache, no-store, must-revalidate"
    return response

@app.route('/api/registro/<nombre>')
def iniciar_registro(nombre):
    global estado_sistema
    personPath = os.path.join(DATAPATH, nombre)
    if not os.path.exists(personPath): os.makedirs(personPath)
    
    # Seteamos las variables globales para que el generador de frames empiece a guardar fotos
    estado_sistema["nombre_registro"] = nombre
    estado_sistema["contador"] = 0
    estado_sistema["registro"] = "capturando"
    
    return jsonify({"status": "captura_iniciada"})

@app.route('/api/status')
def consultar_status():
    return jsonify(estado_sistema)

if __name__ == '__main__':
    app.run(port=5001, debug=True, use_reloader=False)